<?php

namespace App\Entity;

use App\Enum\CmdStatut;
use App\Enum\EventStatut;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    private string $reference;

    #[ORM\Column]
    private \DateTimeImmutable $dateCommande;

    #[ORM\Column(length: 30, enumType: CmdStatut::class)]
    private CmdStatut $statut = CmdStatut::EN_ATTENTE;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $montantTotal = '0.00';

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    /**
     * @var Collection<int, Ticket>
     */
    #[ORM\OneToMany(targetEntity: Ticket::class, mappedBy: 'order', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $tickets;

    public function __construct()
    {
        $this->dateCommande = new \DateTimeImmutable();
        $this->reference = 'CMD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->tickets = new ArrayCollection();
    }

    public function calculerTotal(): string
    {
        $total = 0.0;
        foreach ($this->tickets as $ticket) {
            $total += (float) $ticket->getPrixUnitaire();
        }
        $this->montantTotal = number_format($total, 2, '.', '');

        return $this->montantTotal;
    }

    public function valider(): void
    {
        $this->calculerTotal();
        $this->statut = CmdStatut::PAYE;
    }

    public function annuler(): void
    {
        $this->statut = CmdStatut::ANNULE;
    }

    public function isCancellable(): bool
    {
        if (!$this->statut->isCancellable()) {
            return false;
        }

        foreach ($this->tickets as $ticket) {
            $event = $ticket->getTypeTicket()?->getEvent();
            if ($event === null) {
                continue;
            }
            if ($event->getStatut() === EventStatut::TERMINE || $event->isPast()) {
                return false;
            }
        }

        return true;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getDateCommande(): \DateTimeImmutable
    {
        return $this->dateCommande;
    }

    public function setDateCommande(\DateTimeImmutable $dateCommande): static
    {
        $this->dateCommande = $dateCommande;

        return $this;
    }

    public function getStatut(): CmdStatut
    {
        return $this->statut;
    }

    public function setStatut(CmdStatut $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getMontantTotal(): string
    {
        return $this->montantTotal;
    }

    public function setMontantTotal(string $montantTotal): static
    {
        $this->montantTotal = $montantTotal;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getTickets(): Collection
    {
        return $this->tickets;
    }

    public function addTicket(Ticket $ticket): static
    {
        if (!$this->tickets->contains($ticket)) {
            $this->tickets->add($ticket);
            $ticket->setOrder($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): static
    {
        if ($this->tickets->removeElement($ticket)) {
            if ($ticket->getOrder() === $this) {
                $ticket->setOrder(null);
            }
        }

        return $this;
    }
}
