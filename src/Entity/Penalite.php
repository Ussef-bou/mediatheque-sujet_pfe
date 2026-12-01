<?php

namespace App\Entity;

use App\Repository\PenaliteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PenaliteRepository::class)]
class Penalite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'penalite')]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?Pret $pret = null;

    #[ORM\ManyToOne(inversedBy: 'penalites')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Adherent $adherent = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    private string $montant = '0.00';

    #[ORM\Column]
    private int $jours_retard = 0;

    #[ORM\Column]
    private ?\DateTime $periode_debut = null;

    #[ORM\Column]
    private ?\DateTime $periode_fin = null;

    #[ORM\Column]
    private ?\DateTime $date_creation = null;

    #[ORM\Column]
    private bool $payee = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPret(): ?Pret
    {
        return $this->pret;
    }

    public function setPret(Pret $pret): static
    {
        $this->pret = $pret;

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

    public function getMontant(): float
    {
        return (float) $this->montant;
    }

    public function setMontant(float|string $montant): static
    {
        $this->montant = number_format((float) $montant, 2, '.', '');

        return $this;
    }

    public function getJoursRetard(): int
    {
        return $this->jours_retard;
    }

    public function setJoursRetard(int $jours_retard): static
    {
        $this->jours_retard = $jours_retard;

        return $this;
    }

    public function getPeriodeDebut(): ?\DateTime
    {
        return $this->periode_debut;
    }

    public function setPeriodeDebut(\DateTimeInterface $periode_debut): static
    {
        $this->periode_debut = \DateTime::createFromInterface($periode_debut);

        return $this;
    }

    public function getPeriodeFin(): ?\DateTime
    {
        return $this->periode_fin;
    }

    public function setPeriodeFin(\DateTimeInterface $periode_fin): static
    {
        $this->periode_fin = \DateTime::createFromInterface($periode_fin);

        return $this;
    }

    public function getDateCreation(): ?\DateTime
    {
        return $this->date_creation;
    }

    public function setDateCreation(\DateTimeInterface $date_creation): static
    {
        $this->date_creation = \DateTime::createFromInterface($date_creation);

        return $this;
    }

    public function isPayee(): bool
    {
        return $this->payee;
    }

    public function setPayee(bool $payee): static
    {
        $this->payee = $payee;

        return $this;
    }
}
