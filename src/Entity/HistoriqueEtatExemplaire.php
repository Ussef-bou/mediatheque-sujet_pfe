<?php

namespace App\Entity;

use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Repository\HistoriqueEtatExemplaireRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HistoriqueEtatExemplaireRepository::class)]
class HistoriqueEtatExemplaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'historiquesEtat')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Exemplaire $exemplaire = null;

    #[ORM\Column(enumType: EtatExemplaire::class)]
    private ?EtatExemplaire $ancien_etat = null;

    #[ORM\Column(enumType: EtatExemplaire::class)]
    private ?EtatExemplaire $nouvel_etat = null;

    #[ORM\Column(enumType: StatutExemplaire::class)]
    private ?StatutExemplaire $ancien_statut = null;

    #[ORM\Column(enumType: StatutExemplaire::class)]
    private ?StatutExemplaire $nouveau_statut = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $motif = null;

    #[ORM\Column]
    private ?\DateTime $date_evenement = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getExemplaire(): ?Exemplaire
    {
        return $this->exemplaire;
    }

    public function setExemplaire(?Exemplaire $exemplaire): static
    {
        $this->exemplaire = $exemplaire;

        return $this;
    }

    public function getAncienEtat(): ?EtatExemplaire
    {
        return $this->ancien_etat;
    }

    public function setAncienEtat(EtatExemplaire $ancien_etat): static
    {
        $this->ancien_etat = $ancien_etat;

        return $this;
    }

    public function getNouvelEtat(): ?EtatExemplaire
    {
        return $this->nouvel_etat;
    }

    public function setNouvelEtat(EtatExemplaire $nouvel_etat): static
    {
        $this->nouvel_etat = $nouvel_etat;

        return $this;
    }

    public function getAncienStatut(): ?StatutExemplaire
    {
        return $this->ancien_statut;
    }

    public function setAncienStatut(StatutExemplaire $ancien_statut): static
    {
        $this->ancien_statut = $ancien_statut;

        return $this;
    }

    public function getNouveauStatut(): ?StatutExemplaire
    {
        return $this->nouveau_statut;
    }

    public function setNouveauStatut(StatutExemplaire $nouveau_statut): static
    {
        $this->nouveau_statut = $nouveau_statut;

        return $this;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function setMotif(?string $motif): static
    {
        $this->motif = $motif;

        return $this;
    }

    public function getDateEvenement(): ?\DateTime
    {
        return $this->date_evenement;
    }

    public function setDateEvenement(\DateTimeInterface $date_evenement): static
    {
        $this->date_evenement = \DateTime::createFromInterface($date_evenement);

        return $this;
    }
}
