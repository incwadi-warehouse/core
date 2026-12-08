<?php

namespace App\Tests\Controller\Public;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BookTest extends WebTestCase
{
    use \Baldeweg\Bundle\ApiBundle\ApiTestTrait;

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

        // new book
        $date = new \DateTime();
        $request = $this->request('/api/book/new', 'POST', [], [
            'title' => 'title '.$date->getTimestamp(),
            'author' => 'surname,firstname',
            'genre' => null,
            'price' => '1.00',
            'sold' => false,
            'removed' => false,
            'releaseYear' => 2019,
            'added' => 859,
            'cond' => null,
            'tags' => null,
            'subtitle' => 'Subtitle',
            'format' => $this->formatId
        ]);

        $this->assertTrue(isset($request->id));

        $this->book = $request->id;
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

    public function testScenario()
    {
        // find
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
        if (null !== $request->books[0]->cond) {
            $this->assertIsString($request->books[0]->cond);
        }
        if (null !== $request->books[0]->subtitle) {
            $this->assertIsString($request->books[0]->subtitle);
        }

        // show
        $request = $this->request('/api/public/book/'.$this->book, 'GET');

        $this->assertEquals(15, count((array) $request));
        $this->assertIsString($request->id);
        $this->assertIsString($request->currency);
        $this->assertIsString($request->title);
        if (null !== $request->shortDescription) {
            $this->assertTrue(isset($request->shortDescription));
        }
        $this->assertIsString($request->authorFirstname);
        $this->assertIsString($request->authorSurname);
        if (null !== $request->genre) {
            $this->assertIsString($request->genre);
        }
        $this->assertNotEmpty($request->price);
        $this->assertIsInt($request->releaseYear);
        $this->assertIsString($request->branchName);
        if (null !== $request->branchOrdering) {
            $this->assertIsString($request->branchOrdering);
        }
        if (null !== $request->cond) {
            $this->assertIsString($request->cond);
        }
        $this->assertIsBool($request->branchCart);
        $this->assertEquals('Subtitle', $request->subtitle);

        // recommendation
        $request = $this->request('/api/public/book/recommendation/'.$this->branch, 'GET');

        $this->assertIsArray($request->books);
        $this->assertIsInt($request->counter);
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

        foreach (['sell', 'reserve', 'remove'] as $action) {
            $this->request('/api/book/'.$action.'/'.$id, 'PUT');

            $this->assertEquals(0, $this->findPublic($title)->counter, 'Book visible after '.$action);

            $this->request('/api/book/'.$action.'/'.$id, 'PUT');

            $this->assertEquals(1, $this->findPublic($title)->counter, 'Book not visible after reverting '.$action);
        }
    }

    public function testFindCannotBypassForcedFiltersWithSoldFilter()
    {
        $title = $this->createExtraBook();

        $this->request('/api/book/sell/'.$this->extraBooks[0], 'PUT');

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

        $request = $this->request('/api/book/new', 'POST', [], [
            'title' => $title,
            'author' => 'surname,firstname',
            'genre' => null,
            'price' => '1.00',
            'sold' => false,
            'removed' => false,
            'releaseYear' => 2019,
            'added' => 859,
            'cond' => null,
            'tags' => null,
            'subtitle' => 'Subtitle',
            'format' => $this->formatId,
        ]);

        $this->assertIsString($request->id);
        $this->extraBooks[] = $request->id;

        return $title;
    }

    private function setBranchPublic(bool $public): void
    {
        $branch = $this->request('/api/branch/'.$this->branch, 'GET');

        $this->request('/api/branch/'.$this->branch, 'PUT', [], [
            'name' => $branch->name,
            'steps' => $branch->steps,
            'currency' => $branch->currency,
            'ordering' => $branch->ordering,
            'public' => $public,
            'pricelist' => $branch->pricelist,
            'content' => $branch->content,
        ]);
    }
}
