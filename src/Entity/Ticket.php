<?php

namespace App\Entity;

use App\Repository\TicketRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TicketRepository::class)]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 60, unique: true)]
    private string $numTicket;

    #[ORM\Column(length: 40)]
    private string $numPlace;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $prixUnitaire = '0.00';

    #[ORM\ManyToOne(inversedBy: 'tickets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?TypeTicket $typeTicket = null;

    #[ORM\ManyToOne(inversedBy: 'tickets')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Order $order = null;

    public function __construct()
    {
        $this->numTicket = 'TKT-' . strtoupper(bin2hex(random_bytes(5)));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumTicket(): string
    {
        return $this->numTicket;
    }

    public function setNumTicket(string $numTicket): static
    {
        $this->numTicket = $numTicket;

        return $this;
    }

    public function getNumPlace(): string
    {
        return $this->numPlace;
    }

    public function setNumPlace(string $numPlace): static
    {
        $this->numPlace = $numPlace;

        return $this;
    }

    public function getPrixUnitaire(): string
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(string $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;

        return $this;
    }

    public function getTypeTicket(): ?TypeTicket
    {
        return $this->typeTicket;
    }

    public function setTypeTicket(?TypeTicket $typeTicket): static
    {
        $this->typeTicket = $typeTicket;

        return $this;
    }

    public function getOrder(): ?Order
    {
        return $this->order;
    }

    public function setOrder(?Order $order): static
    {
        $this->order = $order;

        return $this;
    }
}
