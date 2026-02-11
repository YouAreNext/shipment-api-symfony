<?php

namespace App\DataFixtures;

use App\Entity\Shipment;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ShipmentFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $shipments = [
            ['destination' => 'Paris', 'weight' => 2.5, 'status' => 'planned', 'date' => '2025-03-15'],
            ['destination' => 'London', 'weight' => 5.0, 'status' => 'confirmed', 'date' => '2025-03-20'],
            ['destination' => 'Berlin', 'weight' => 1.2, 'status' => 'shipped', 'date' => '2025-03-10'],
            ['destination' => 'Tokyo', 'weight' => 10.0, 'status' => 'delivered', 'date' => '2025-02-28'],
            ['destination' => 'New York', 'weight' => 3.7, 'status' => 'planned', 'date' => '2025-04-01'],
        ];

        foreach ($shipments as $data) {
            $shipment = new Shipment();
            $shipment->setDestination($data['destination']);
            $shipment->setWeight($data['weight']);
            $shipment->setStatus($data['status']);
            $shipment->setShippingDate(new \DateTime($data['date']));

            $manager->persist($shipment);
        }

        $manager->flush();
    }
}
