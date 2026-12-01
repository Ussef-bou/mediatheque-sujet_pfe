<?php

namespace App\Entity;

use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTime $date_reservation = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $date_expiration = null;

    #[ORM\Column(enumType: StatutReservation::class)]
    private ?StatutReservation $statut = null;

    #[ORM\Column]
    private ?int $position = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Adherent $adherent = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Oeuvre $oeuvre = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Exemplaire $exemplaire_attribue = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $date_annulation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateReservation(): ?\DateTime
    {
        return $this->date_reservation;
    }

    public function setDateReservation(\DateTime $date_reservation): static
    {
        $this->date_reservation = $date_reservation;

        return $this;
    }

    public function getDateExpiration(): ?\DateTime
    {
        return $this->date_expiration;
    }

    public function setDateExpiration(?\DateTime $date_expiration): static
    {
        $this->date_expiration = $date_expiration;

        return $this;
    }

    public function getStatut(): ?StatutReservation
    {
        return $this->statut;
    }

    public function setStatut(StatutReservation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getAdherent(): ?Adherent
    {
        return $this->adherent;
    }

    public function setAdherent(?Adherent $adherent): static
    {
        $this->adherent = $adherent;

        return $this;
    }

    public function getOeuvre(): ?Oeuvre
    {
        return $this->oeuvre;
    }

    public function setOeuvre(?Oeuvre $oeuvre): static
    {
        $this->oeuvre = $oeuvre;

        return $this;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): static
    {
        $this->edition = $edition;
        if ($edition !== null && $this->oeuvre === null && $edition->getOeuvre() !== null) {
            $this->oeuvre = $edition->getOeuvre();
        }

        return $this;
    }

    public function getExemplaireAttribue(): ?Exemplaire
    {
        return $this->exemplaire_attribue;
    }

    public function setExemplaireAttribue(?Exemplaire $exemplaire_attribue): static
    {
        $this->exemplaire_attribue = $exemplaire_attribue;

        return $this;
    }

    public function getDateAnnulation(): ?\DateTime
    {
        return $this->date_annulation;
    }

    public function setDateAnnulation(?\DateTimeInterface $date_annulation): static
    {
        $this->date_annulation = $date_annulation !== null ? \DateTime::createFromInterface($date_annulation) : null;

        return $this;
    }
}
