<?php

namespace App\Entity;

use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Repository\ExemplaireRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ExemplaireRepository::class)]
class Exemplaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $code_barre = null;

    #[ORM\Column(enumType: EtatExemplaire::class)]
    private ?EtatExemplaire $etat = null;

    #[ORM\Column(enumType: StatutExemplaire::class)]
    private StatutExemplaire $statut = StatutExemplaire::DISPONIBLE;

    #[ORM\Column(enumType: Site::class)]
    private ?Site $site = null;

    #[ORM\ManyToOne(inversedBy: 'exemplaires')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    /**
     * @var Collection<int, Pret>
     */
    #[ORM\OneToMany(targetEntity: Pret::class, mappedBy: 'exemplaire')]
    private Collection $prets;

    /**
     * @var Collection<int, HistoriqueEtatExemplaire>
     */
    #[ORM\OneToMany(targetEntity: HistoriqueEtatExemplaire::class, mappedBy: 'exemplaire')]
    private Collection $historiquesEtat;

    /**
     * @var Collection<int, Transfert>
     */
    #[ORM\OneToMany(targetEntity: Transfert::class, mappedBy: 'exemplaire')]
    private Collection $transferts;

    public function __construct()
    {
        $this->prets = new ArrayCollection();
        $this->historiquesEtat = new ArrayCollection();
        $this->transferts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodeBarre(): ?string
    {
        return $this->code_barre;
    }

    public function setCodeBarre(string $code_barre): static
    {
        $this->code_barre = $code_barre;

        return $this;
    }

    public function getEtat(): ?EtatExemplaire
    {
        return $this->etat;
    }

    public function setEtat(EtatExemplaire $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(Site $site): static
    {
        $this->site = $site;

        return $this;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }

    /**
     * @return Collection<int, Pret>
     */
    public function getPrets(): Collection
    {
        return $this->prets;
    }

    public function addPret(Pret $pret): static
    {
        if (!$this->prets->contains($pret)) {
            $this->prets->add($pret);
            $pret->setExemplaire($this);
        }

        return $this;
    }

    public function removePret(Pret $pret): static
    {
        if ($this->prets->removeElement($pret)) {
            // set the owning side to null (unless already changed)
            if ($pret->getExemplaire() === $this) {
                $pret->setExemplaire(null);
            }
        }

        return $this;
    }

    public function getStatut(): StatutExemplaire
    {
        return $this->statut;
    }

    public function setStatut(StatutExemplaire $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    /**
     * @return Collection<int, HistoriqueEtatExemplaire>
     */
    public function getHistoriquesEtat(): Collection
    {
        return $this->historiquesEtat;
    }

    public function addHistoriqueEtat(HistoriqueEtatExemplaire $historique): static
    {
        if (!$this->historiquesEtat->contains($historique)) {
            $this->historiquesEtat->add($historique);
            $historique->setExemplaire($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Transfert>
     */
    public function getTransferts(): Collection
    {
        return $this->transferts;
    }

    public function addTransfert(Transfert $transfert): static
    {
        if (!$this->transferts->contains($transfert)) {
            $this->transferts->add($transfert);
            $transfert->setExemplaire($this);
        }

        return $this;
    }
}
