<?php

namespace App\Entity;

use App\Enum\StatutPret;
use App\Repository\PretRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PretRepository::class)]
class Pret
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTime $date_debut = null;

    #[ORM\Column]
    private ?\DateTime $date_fin_prevue = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $date_retour_effective = null;

    #[ORM\Column(enumType: StatutPret::class)]
    private ?StatutPret $statut = null;

    #[ORM\Column]
    private int $nb_renouvellements = 0;

    #[ORM\OneToOne(mappedBy: 'pret')]
    private ?Penalite $penalite = null;

    #[ORM\ManyToOne(inversedBy: 'prets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Adherent $adherent = null;

    #[ORM\ManyToOne(inversedBy: 'prets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Exemplaire $exemplaire = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateDebut(): ?\DateTime
    {
        return $this->date_debut;
    }

    public function setDateDebut(\DateTime $date_debut): static
    {
        $this->date_debut = $date_debut;

        return $this;
    }

    public function getDateFinPrevue(): ?\DateTime
    {
        return $this->date_fin_prevue;
    }

    public function setDateFinPrevue(\DateTime $date_fin_prevue): static
    {
        $this->date_fin_prevue = $date_fin_prevue;

        return $this;
    }

    public function getDateRetourEffective(): ?\DateTime
    {
        return $this->date_retour_effective;
    }

    public function setDateRetourEffective(?\DateTime $date_retour_effective): static
    {
        $this->date_retour_effective = $date_retour_effective;

        return $this;
    }

    public function getStatut(): ?StatutPret
    {
        return $this->statut;
    }

    public function setStatut(StatutPret $statut): static
    {
        $this->statut = $statut;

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

    public function getExemplaire(): ?Exemplaire
    {
        return $this->exemplaire;
    }

    public function setExemplaire(?Exemplaire $exemplaire): static
    {
        $this->exemplaire = $exemplaire;

        return $this;
    }

    public function getNbRenouvellements(): int
    {
        return $this->nb_renouvellements;
    }

    public function setNbRenouvellements(int $nb_renouvellements): static
    {
        $this->nb_renouvellements = $nb_renouvellements;

        return $this;
    }

    public function incrementerRenouvellements(): static
    {
        $this->nb_renouvellements++;

        return $this;
    }

    public function getPenalite(): ?Penalite
    {
        return $this->penalite;
    }

    public function setPenalite(?Penalite $penalite): static
    {
        $this->penalite = $penalite;

        return $this;
    }
}
