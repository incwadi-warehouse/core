<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class FormatTest extends WebTestCase
{
    use \Baldeweg\Bundle\ApiBundle\ApiTestTrait;
    use BookFixtureTrait;

    public function testScenario()
    {
        // list
        $request = $this->request('/api/format/', 'GET');

        $this->assertTrue(isset($request));

        // new
        $request = $this->request('/api/format/new', 'POST', [], [
            'name' => 'name',
        ]);

        $this->assertTrue(isset($request->id));
        $this->assertIsInt($request->id);
        $this->assertEquals('name', $request->name);

        $id = $request->id;

        // edit
        $request = $this->request('/api/format/'.$id, 'PUT', [], [
            'name' => 'name',
        ]);

        $this->assertTrue(isset($request->id));
        $this->assertIsInt($request->id);
        $this->assertEquals('name', $request->name);

        // show
        $request = $this->request('/api/format/'.$id, 'GET');

        $this->assertTrue(isset($request->id));
        $this->assertIsInt($request->id);
        $this->assertEquals('name', $request->name);

        // delete
        $request = $this->request('/api/format/'.$id, 'DELETE');

        $this->assertEquals('The format was deleted successfully.', $request->msg);
    }

    public function testDeleteFormatWithReferringBooks()
    {
        // new format
        $request = $this->request('/api/format/new', 'POST', [], [
            'name' => 'name',
        ]);

        $this->assertTrue(isset($request->id));

        $formatId = $request->id;

        $id = $this->createBookFixture($formatId);

        // delete book
        $request = $this->request('/api/book/'.$id, 'DELETE');

        $this->assertEquals('The book was successfully deleted.', $request->msg);

        // delete format
        $request = $this->request('/api/format/' . $formatId, 'DELETE');

        $this->assertEquals('The format was deleted successfully.', $request->msg);
    }
}
