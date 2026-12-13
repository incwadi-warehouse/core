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
    }
}
