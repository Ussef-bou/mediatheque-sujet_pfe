<?php

namespace App\Entity;

use App\Enum\Site;
use App\Enum\StatutTransfert;
use App\Repository\TransfertRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TransfertRepository::class)]
class Transfert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'transferts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Exemplaire $exemplaire = null;

    #[ORM\Column(enumType: Site::class)]
    private ?Site $site_origine = null;

    #[ORM\Column(enumType: Site::class)]
    private ?Site $site_destination = null;

    #[ORM\Column]
    private ?\DateTime $date_demande = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $date_expedition = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $date_reception = null;

    #[ORM\Column(enumType: StatutTransfert::class)]
    private ?StatutTransfert $statut = null;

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

    public function getSiteOrigine(): ?Site
    {
        return $this->site_origine;
    }

    public function setSiteOrigine(Site $site_origine): static
    {
        $this->site_origine = $site_origine;

        return $this;
    }

    public function getSiteDestination(): ?Site
    {
        return $this->site_destination;
    }

    public function setSiteDestination(Site $site_destination): static
    {
        $this->site_destination = $site_destination;

        return $this;
    }

    public function getDateDemande(): ?\DateTime
    {
        return $this->date_demande;
    }

    public function setDateDemande(\DateTimeInterface $date_demande): static
    {
        $this->date_demande = \DateTime::createFromInterface($date_demande);

        return $this;
    }

    public function getDateExpedition(): ?\DateTime
    {
        return $this->date_expedition;
    }

    public function setDateExpedition(?\DateTimeInterface $date_expedition): static
    {
        $this->date_expedition = $date_expedition !== null ? \DateTime::createFromInterface($date_expedition) : null;

        return $this;
    }

    public function getDateReception(): ?\DateTime
    {
        return $this->date_reception;
    }

    public function setDateReception(?\DateTimeInterface $date_reception): static
    {
        $this->date_reception = $date_reception !== null ? \DateTime::createFromInterface($date_reception) : null;

        return $this;
    }

    public function getStatut(): ?StatutTransfert
    {
        return $this->statut;
    }

    public function setStatut(StatutTransfert $statut): static
    {
        $this->statut = $statut;

        return $this;
    }
}
