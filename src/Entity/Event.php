<?php

namespace App\Entity;

use App\Enum\EventStatut;
use App\Repository\EventRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EventRepository::class)]
class Event
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Le titre de l\'événement est obligatoire.')]
    #[Assert\Length(min: 3, max: 180)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    #[Assert\Length(min: 10, minMessage: 'La description doit contenir au moins {{ limit }} caractères.')]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Assert\NotNull(message: 'La date de l\'événement est obligatoire.')]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $affiche = null;

    /**
     * @var list<string>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $images = [];

    #[ORM\Column(length: 30, enumType: EventStatut::class)]
    #[Assert\NotNull]
    private EventStatut $statut = EventStatut::EN_COURS;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'events')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'La catégorie est obligatoire.')]
    private ?Category $category = null;

    #[ORM\ManyToOne(inversedBy: 'events')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le lieu est obligatoire.')]
    private ?Venue $venue = null;

    /**
     * @var Collection<int, TypeTicket>
     */
    #[ORM\OneToMany(targetEntity: TypeTicket::class, mappedBy: 'event', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['prix' => 'ASC'])]
    private Collection $typeTickets;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->typeTickets = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = trim($titre);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getAffiche(): ?string
    {
        return $this->affiche;
    }

    public function setAffiche(?string $affiche): static
    {
        $this->affiche = $affiche;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getImages(): array
    {
        return $this->images ?? [];
    }

    /**
     * @param list<string>|null $images
     */
    public function setImages(?array $images): static
    {
        $this->images = $images ?? [];

        return $this;
    }

    public function getStatut(): EventStatut
    {
        return $this->statut;
    }

    public function setStatut(EventStatut $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getVenue(): ?Venue
    {
        return $this->venue;
    }

    public function setVenue(?Venue $venue): static
    {
        $this->venue = $venue;

        return $this;
    }

    /**
     * @return Collection<int, TypeTicket>
     */
    public function getTypeTickets(): Collection
    {
        return $this->typeTickets;
    }

    public function addTypeTicket(TypeTicket $typeTicket): static
    {
        if (!$this->typeTickets->contains($typeTicket)) {
            $this->typeTickets->add($typeTicket);
            $typeTicket->setEvent($this);
        }

        return $this;
    }

    public function removeTypeTicket(TypeTicket $typeTicket): static
    {
        if ($this->typeTickets->removeElement($typeTicket)) {
            if ($typeTicket->getEvent() === $this) {
                $typeTicket->setEvent(null);
            }
        }

        return $this;
    }

    public function isPast(): bool
    {
        return $this->date !== null && $this->date < new \DateTimeImmutable();
    }

    public function isReservable(): bool
    {
        return $this->statut->isReservable() && !$this->isPast() && $this->getPlacesRestantesTotales() > 0;
    }

    public function getTotalPlaces(): int
    {
        $total = 0;
        foreach ($this->typeTickets as $typeTicket) {
            $total += $typeTicket->getQuantiteTotale() ?? 0;
        }

        return $total;
    }

    public function getTotalVendu(): int
    {
        $total = 0;
        foreach ($this->typeTickets as $typeTicket) {
            $total += $typeTicket->getTotalVendu();
        }

        return $total;
    }

    public function getPlacesRestantesTotales(): int
    {
        return max(0, $this->getTotalPlaces() - $this->getTotalVendu());
    }

    public function getTauxRemplissage(): float
    {
        $total = $this->getTotalPlaces();
        if ($total <= 0) {
            return 0.0;
        }

        return round(($this->getTotalVendu() / $total) * 100, 1);
    }

    public function getMinPrix(): ?string
    {
        $min = null;
        foreach ($this->typeTickets as $typeTicket) {
            $prix = (float) $typeTicket->getPrix();
            if ($min === null || $prix < $min) {
                $min = $prix;
            }
        }

        return $min !== null ? number_format($min, 2, '.', '') : null;
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }
}
