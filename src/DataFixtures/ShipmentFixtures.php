<?php

namespace App\DataFixtures;

use App\Entity\Shipment;
use App\Enum\ShipmentStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class ShipmentFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $shipments = [
            ['destination' => 'New York', 'weight' => 12.5, 'status' => ShipmentStatus::SHIPPED, 'date' => '2023-10-25'],
            ['destination' => 'Tokyo', 'weight' => 5.0, 'status' => ShipmentStatus::PENDING, 'date' => '2023-12-01'],
            ['destination' => 'Paris', 'weight' => 2.3, 'status' => ShipmentStatus::DELIVERED, 'date' => '2023-09-15'],
            ['destination' => 'London', 'weight' => 15.0, 'status' => ShipmentStatus::PENDING, 'date' => '2023-11-10'],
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
