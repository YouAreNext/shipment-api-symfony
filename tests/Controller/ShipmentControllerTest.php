<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ShipmentControllerTest extends WebTestCase
{
    public function testGetAllShipments(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/shipments');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($data);
    }

    public function testGetShipmentById(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/shipments/1');

        $response = $client->getResponse();

        if ($response->getStatusCode() === 200) {
            $this->assertResponseHeaderSame('content-type', 'application/json');
            $data = json_decode($response->getContent(), true);
            $this->assertArrayHasKey('id', $data);
            $this->assertArrayHasKey('destination', $data);
            $this->assertArrayHasKey('weight', $data);
            $this->assertArrayHasKey('status', $data);
            $this->assertArrayHasKey('shippingDate', $data);
        } else {
            $this->assertEquals(404, $response->getStatusCode());
        }
    }

    public function testGetShipmentNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/shipments/99999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testCreateShipment(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/shipments', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'destination' => 'Madrid',
            'weight' => 4.5,
            'status' => 'planned',
            'shippingDate' => '2025-05-01',
        ]));

        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('Madrid', $data['destination']);
        $this->assertEquals(4.5, $data['weight']);
        $this->assertEquals('planned', $data['status']);
    }
}
