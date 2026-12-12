<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CoreTest extends WebTestCase
{
    use \Baldeweg\Bundle\ApiBundle\ApiTestTrait;

    /** @var string[] */
    private array $createdUsernames = [];

    protected function tearDown(): void
    {
        if ([] !== $this->createdUsernames) {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            foreach ($this->createdUsernames as $username) {
                $user = $em->getRepository(User::class)->findOneBy(['username' => $username]);
                if (null !== $user) {
                    $em->remove($user);
                }
            }
            $em->flush();
        }

        parent::tearDown();
    }

    public function testMeRequiresAuthentication(): void
    {
        $response = $this->send('GET', '/api/me');

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testMeReturnsOnlyProfileDataOfAuthenticatedUser(): void
    {
        $username = $this->createUser('old-password');
        $token = $this->tokenFor($username, 'old-password');
        $this->assertNotNull($token);

        $response = $this->send('GET', '/api/me', $token);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode($response->getContent());
        $this->assertSame($username, $data->username);
        $this->assertContains('ROLE_USER', $data->roles);
        $this->assertFalse($data->isAdmin);
        $this->assertTrue($data->isUser);
        $this->assertFalse(property_exists($data, 'password'));
    }

    public function testPasswordRequiresAuthentication(): void
    {
        $response = $this->send('PUT', '/api/password', null, ['password' => 'new-password']);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testPasswordChangeStoresHashAndReplacesOldPassword(): void
    {
        $username = $this->createUser('old-password');
        $token = $this->tokenFor($username, 'old-password');
        $this->assertNotNull($token);

        $response = $this->send('PUT', '/api/password', $token, ['password' => 'new-password']);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode($response->getContent());
        $this->assertSame($username, $data->username);

        $user = $this->findUser($username);
        $this->assertNotSame('new-password', $user->getPassword());
        $this->assertTrue(
            static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, 'new-password')
        );

        $this->assertNull($this->tokenFor($username, 'old-password'));
        $this->assertNotNull($this->tokenFor($username, 'new-password'));
    }

    /**
     * @dataProvider invalidPasswordPayloads
     */
    public function testPasswordChangeRejectsInvalidPayloadAndKeepsOldPassword(?array $payload): void
    {
        $username = $this->createUser('old-password');
        $token = $this->tokenFor($username, 'old-password');
        $this->assertNotNull($token);

        $response = $this->send('PUT', '/api/password', $token, $payload);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('The password could not be changed!', json_decode($response->getContent())->msg);
        $this->assertNotNull($this->tokenFor($username, 'old-password'));
    }

    public static function invalidPasswordPayloads(): array
    {
        return [
            'no body' => [null],
            'empty object' => [[]],
            'blank password' => [['password' => '']],
            'null password' => [['password' => null]],
            'array password' => [['password' => ['new-password']]],
        ];
    }

    private function createUser(string $password): string
    {
        $username = 'core-test-'.bin2hex(random_bytes(4));
        $this->createdUsernames[] = $username;

        $user = (new User())->setUsername($username)->setRoles([]);
        $user->setPassword(
            static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $password)
        );

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        return $username;
    }

    private function findUser(string $username): User
    {
        return static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)
            ->findOneBy(['username' => $username]);
    }

    private function tokenFor(string $username, string $password): ?string
    {
        $response = $this->send('POST', '/api/login_check', null, [
            'username' => $username,
            'password' => $password,
        ]);

        if (200 !== $response->getStatusCode()) {
            return null;
        }

        return json_decode($response->getContent(), true)['token'];
    }

    private function send(string $method, string $url, ?string $token = null, ?array $body = null): Response
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        $this->client->setServerParameters($server);
        $this->client->request($method, $url, [], [], $server, null === $body ? null : json_encode($body));

        return $this->client->getResponse();
    }

    public function testScenario()
    {
        // user
        $request = $this->request('/api/me', 'GET', [], []);

        $this->assertIsInt($request->id);
        $this->assertIsString($request->username);
        $this->assertIsArray($request->roles);
        if (null !== $request->branch) {
            $this->assertIsInt($request->branch->id);
            $this->assertIsString($request->branch->name);
        }
        $this->assertTrue($request->isUser);
        $this->assertTrue($request->isAdmin);
    }
}
