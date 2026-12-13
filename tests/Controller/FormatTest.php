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

        $this->removeFormat($id);
    }
}
