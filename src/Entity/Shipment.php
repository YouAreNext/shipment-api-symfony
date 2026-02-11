<?php

namespace App\Entity;

use App\Enum\ShipmentStatus;
use App\Repository\ShipmentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShipmentRepository::class)]
#[ORM\Table(name: 'shipments')]
class Shipment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $destination;

    #[ORM\Column]
    private float $weight;

    #[ORM\Column(length: 50, enumType: ShipmentStatus::class)]
    private ShipmentStatus $status;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private \DateTimeInterface $shippingDate;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): string
    {
        return $this->destination;
    }

    public function setDestination(string $destination): static
    {
        $this->destination = $destination;
        return $this;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }

    public function setWeight(float $weight): static
    {
        $this->weight = $weight;
        return $this;
    }

    public function getStatus(): ShipmentStatus
    {
        return $this->status;
    }

    public function setStatus(ShipmentStatus $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getShippingDate(): \DateTimeInterface
    {
        return $this->shippingDate;
    }

    public function setShippingDate(\DateTimeInterface $shippingDate): static
    {
        $this->shippingDate = $shippingDate;
        return $this;
    }
}
