<?php

namespace App\Tests\Controller\Public;

use App\Entity\Book;
use App\Entity\Branch;
use App\Tests\Controller\BookFixtureTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BookTest extends WebTestCase
{
    use \Baldeweg\Bundle\ApiBundle\ApiTestTrait;
    use BookFixtureTrait;

    private int $branch;

    private string $book;

    protected int $formatId;

    private array $extraBooks = [];

    public function setUp(): void
    {
        $this->buildClient();

        // me
        $request = $this->request('/api/me', 'GET');

        $this->branch = $request->branch->id;

        $request = $this->request('/api/format/new', 'POST', [], [
            'name' => 'name',
        ]);

        $this->assertTrue(isset($request->id));

        $this->formatId = $request->id;

        $date = new \DateTime();
        $this->book = $this->createBookFixture($this->formatId, 'title '.$date->getTimestamp());
    }

    public function tearDown(): void
    {
        foreach ($this->extraBooks as $id) {
            $request = $this->request('/api/book/'.$id, 'DELETE');

            $this->assertEquals('The book was successfully deleted.', $request->msg);
        }

        // delete book
        $request = $this->request('/api/book/'.$this->book, 'DELETE');

        $this->assertEquals('The book was successfully deleted.', $request->msg);

        // delete format
        $request = $this->request('/api/format/' . $this->formatId, 'DELETE');

        $this->assertEquals('The format was deleted successfully.', $request->msg);

        parent::tearDown();
    }

    public function testFind()
    {
        $request = $this->request('/api/public/book/find', 'GET', [
            'options' => json_encode(['term' => 'book', 'filter' => []]),
        ]);

        $this->assertIsArray($request->books);
        $this->assertEquals(14, count((array) $request->books[0]));
        $this->assertIsString($request->books[0]->id);
        $this->assertIsString($request->books[0]->currency);
        $this->assertIsString($request->books[0]->title);
        if (null !== $request->books[0]->shortDescription) {
            $this->assertTrue(isset($request->books[0]->shortDescription));
        }
        $this->assertIsString($request->books[0]->authorFirstname);
        $this->assertIsString($request->books[0]->authorSurname);
        $this->assertIsString($request->books[0]->genre);
        $this->assertNotEmpty($request->books[0]->price);
        $this->assertIsInt($request->books[0]->releaseYear);
        $this->assertIsString($request->books[0]->branchName);
        if (null !== $request->books[0]->branchOrdering) {
            $this->assertIsString($request->books[0]->branchOrdering);
        }
        if (null !== $request->books[0]->subtitle) {
            $this->assertIsString($request->books[0]->subtitle);
        }
    }

    public function testFindReturnsBookWithoutGenre()
    {
        $title = $this->createExtraBook();

        $request = $this->findPublic($title);

        $this->assertEquals(1, $request->counter);
        $this->assertEquals($title, $request->books[0]->title);
        $this->assertNull($request->books[0]->genre);
    }

    public function testFindHidesSoldReservedAndRemovedBooks()
    {
        $title = $this->createExtraBook();
        $id = $this->extraBooks[0];

        $this->assertEquals(1, $this->findPublic($title)->counter);

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $book = $em->getRepository(Book::class)->find($id);
        $book->setReserved(true);
        $em->flush();

        $this->assertEquals(0, $this->findPublic($title)->counter, 'Book visible after reserve');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $book = $em->getRepository(Book::class)->find($id);
        $book->setReserved(false);
        $em->flush();

        $this->assertEquals(1, $this->findPublic($title)->counter, 'Book not visible after reverting reserve');

        foreach ([true, false] as $sold) {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $book = $em->getRepository(Book::class)->find($id);
            $book->setSold($sold);
            $em->flush();

            $this->assertEquals($sold ? 0 : 1, $this->findPublic($title)->counter);
        }

        foreach ([true, false] as $removed) {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $book = $em->getRepository(Book::class)->find($id);
            $book->setRemoved($removed);
            $em->flush();

            $this->assertEquals($removed ? 0 : 1, $this->findPublic($title)->counter);
        }
    }

    public function testFindCannotBypassForcedFiltersWithSoldFilter()
    {
        $title = $this->createExtraBook();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $book = $em->getRepository(Book::class)->find($this->extraBooks[0]);
        $book->setSold(true);
        $em->flush();

        $request = $this->findPublic($title, [
            ['field' => 'sold', 'operator' => 'eq', 'value' => '1'],
        ]);

        $this->assertEquals(0, $request->counter);
        $this->assertEmpty($request->books);
    }

    public function testFindRejectsFilterOnNonPublicBranch()
    {
        $title = $this->createExtraBook();

        $this->setBranchPublic(false);

        try {
            $this->client->request('GET', '/api/public/book/find', [
                'options' => json_encode([
                    'term' => $title,
                    'filter' => [
                        ['field' => 'branch', 'operator' => 'eq', 'value' => $this->branch],
                    ],
                ]),
            ]);

            $this->assertNotEquals(200, $this->client->getResponse()->getStatusCode());
            $this->assertStringContainsString('No valid branch chosen!', $this->client->getResponse()->getContent());
        } finally {
            $this->setBranchPublic(true);
        }
    }

    public function testFindHidesBooksOfNonPublicBranchWithoutBranchFilter()
    {
        $title = $this->createExtraBook();

        $this->setBranchPublic(false);

        try {
            $this->assertEquals(0, $this->findPublic($title)->counter);
        } finally {
            $this->setBranchPublic(true);
        }
    }

    private function findPublic(string $term, array $filter = []): object
    {
        return $this->request('/api/public/book/find', 'GET', [
            'options' => json_encode(['term' => $term, 'filter' => $filter]),
        ]);
    }

    private function createExtraBook(): string
    {
        $title = 'find-'.uniqid();

        $this->extraBooks[] = $this->createBookFixture($this->formatId, $title);

        return $title;
    }

    private function setBranchPublic(bool $public): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $branch = $em->getRepository(Branch::class)->find($this->branch);
        $branch->setPublic($public);
        $em->flush();
    }
}
