<?php

namespace App\Entity;

use App\Repository\ZoneRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ZoneRepository::class)]
class Zone
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom de la zone est obligatoire.')]
    #[Assert\Length(min: 2, max: 100)]
    private ?string $nom = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'La capacité est obligatoire.')]
    #[Assert\Positive(message: 'La capacité doit être supérieure à 0.')]
    private ?int $capacite = null;

    #[ORM\ManyToOne(inversedBy: 'zones')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Le lieu associé est obligatoire.')]
    private ?Venue $venue = null;

    /**
     * @var Collection<int, TypeTicket>
     */
    #[ORM\OneToMany(targetEntity: TypeTicket::class, mappedBy: 'zone')]
    private Collection $typeTickets;

    public function __construct()
    {
        $this->typeTickets = new ArrayCollection();
    }

    #[Assert\Callback]
    public function validateCapaciteLieu(ExecutionContextInterface $context): void
    {
        if ($this->venue === null || $this->capacite === null) {
            return;
        }

        $autresZones = $this->venue->getCapaciteZonesUtilisee($this);
        $capaciteMax = $this->venue->getCapaciteMax() ?? 0;
        if (($autresZones + $this->capacite) > $capaciteMax) {
            $disponible = max(0, $capaciteMax - $autresZones);
            $context->buildViolation(
                sprintf(
                    'La somme des capacités des zones dépasse la capacité maximale du lieu (%d places disponibles pour cette zone).',
                    $disponible
                )
            )
                ->atPath('capacite')
                ->addViolation();
        }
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

    public function getCapacite(): ?int
    {
        return $this->capacite;
    }

    public function setCapacite(int $capacite): static
    {
        $this->capacite = $capacite;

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
            $typeTicket->setZone($this);
        }

        return $this;
    }

    public function removeTypeTicket(TypeTicket $typeTicket): static
    {
        if ($this->typeTickets->removeElement($typeTicket)) {
            if ($typeTicket->getZone() === $this) {
                $typeTicket->setZone(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s — %s (%d pl.)', $this->venue?->getNom() ?? '', $this->nom ?? '', $this->capacite ?? 0);
    }
}
