<?php

namespace App\Entity;

use App\Repository\TypeTicketRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: TypeTicketRepository::class)]
class TypeTicket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom du type de billet est obligatoire.')]
    #[Assert\Length(min: 2, max: 100)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotNull(message: 'Le prix est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'Le prix ne peut pas être négatif.')]
    private ?string $prix = null;

    #[ORM\Column(options: ['default' => 0])]
    #[Assert\PositiveOrZero]
    private int $totalVendu = 0;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La quantité totale est obligatoire.')]
    #[Assert\Positive(message: 'La quantité totale doit être supérieure à 0.')]
    private ?int $quantiteTotale = null;

    #[ORM\ManyToOne(inversedBy: 'typeTickets')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'L\'événement est obligatoire.')]
    private ?Event $event = null;

    #[ORM\ManyToOne(inversedBy: 'typeTickets')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'La zone est obligatoire.')]
    private ?Zone $zone = null;

    /**
     * @var Collection<int, Ticket>
     */
    #[ORM\OneToMany(targetEntity: Ticket::class, mappedBy: 'typeTicket')]
    private Collection $tickets;

    public function __construct()
    {
        $this->tickets = new ArrayCollection();
    }

    #[Assert\Callback]
    public function validateCapaciteZone(ExecutionContextInterface $context): void
    {
        if ($this->zone !== null && $this->event !== null && $this->zone->getVenue() !== $this->event->getVenue()) {
            $context->buildViolation('La zone sélectionnée doit appartenir au lieu de l\'événement.')
                ->atPath('zone')
                ->addViolation();
            return;
        }

        if ($this->quantiteTotale !== null && $this->quantiteTotale < $this->totalVendu) {
            $context->buildViolation(
                sprintf('La quantité totale ne peut pas être inférieure au nombre de billets déjà vendus (%d).', $this->totalVendu)
            )
                ->atPath('quantiteTotale')
                ->addViolation();
        }

        if ($this->zone !== null && $this->event !== null && $this->quantiteTotale !== null) {
            $autresDansZone = 0;
            foreach ($this->event->getTypeTickets() as $autre) {
                if ($autre !== $this && $autre->getZone() === $this->zone) {
                    $autresDansZone += $autre->getQuantiteTotale() ?? 0;
                }
            }

            $capaciteZone = $this->zone->getCapacite() ?? 0;
            if (($autresDansZone + $this->quantiteTotale) > $capaciteZone) {
                $disponible = max(0, $capaciteZone - $autresDansZone);
                $context->buildViolation(
                    sprintf(
                        'La quantité totale pour cette zone ne peut pas dépasser sa capacité (%d places disponibles dans "%s").',
                        $disponible,
                        $this->zone->getNom()
                    )
                )
                    ->atPath('quantiteTotale')
                    ->addViolation();
            }
        }
    }

    public function calculerPlacesRestantes(): int
    {
        return max(0, ($this->quantiteTotale ?? 0) - $this->totalVendu);
    }

    public function verifierDisponibilite(int $quantite = 1): bool
    {
        if ($quantite <= 0) {
            return false;
        }

        if ($this->event !== null && (!$this->event->getStatut()->isReservable() || $this->event->isPast())) {
            return false;
        }

        return $this->calculerPlacesRestantes() >= $quantite;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getPrix(): ?string
    {
        return $this->prix;
    }

    public function setPrix(string $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getTotalVendu(): int
    {
        return $this->totalVendu;
    }

    public function setTotalVendu(int $totalVendu): static
    {
        $this->totalVendu = max(0, $totalVendu);

        return $this;
    }

    public function incrementerTotalVendu(int $quantite): static
    {
        $this->totalVendu += $quantite;

        return $this;
    }

    public function decrementerTotalVendu(int $quantite): static
    {
        $this->totalVendu = max(0, $this->totalVendu - $quantite);

        return $this;
    }

    public function getQuantiteTotale(): ?int
    {
        return $this->quantiteTotale;
    }

    public function setQuantiteTotale(int $quantiteTotale): static
    {
        $this->quantiteTotale = $quantiteTotale;

        return $this;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }

    public function getZone(): ?Zone
    {
        return $this->zone;
    }

    public function setZone(?Zone $zone): static
    {
        $this->zone = $zone;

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
            $ticket->setTypeTicket($this);
        }

        return $this;
    }

    public function removeTicket(Ticket $ticket): static
    {
        if ($this->tickets->removeElement($ticket)) {
            if ($ticket->getTypeTicket() === $this) {
                $ticket->setTypeTicket(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s TND)', $this->nom ?? '', $this->prix ?? '0.00');
    }
}
