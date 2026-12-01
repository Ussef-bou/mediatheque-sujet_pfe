<?php

namespace App\Entity;

use App\Repository\FormuleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormuleRepository::class)]
class Formule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column]
    private ?int $quota_prets = null;

    #[ORM\Column]
    private ?int $duree_pret_jours = null;

    #[ORM\Column]
    private int $max_renouvellements = 2;

    /**
     * @var Collection<int, Adherent>
     */
    #[ORM\OneToMany(targetEntity: Adherent::class, mappedBy: 'formule')]
    private Collection $adherents;

    public function __construct()
    {
        $this->adherents = new ArrayCollection();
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
        $this->nom = $nom;

        return $this;
    }

    public function getQuotaPrets(): ?int
    {
        return $this->quota_prets;
    }

    public function setQuotaPrets(int $quota_prets): static
    {
        $this->quota_prets = $quota_prets;

        return $this;
    }

    public function getDureePretJours(): ?int
    {
        return $this->duree_pret_jours;
    }

    public function setDureePretJours(int $duree_pret_jours): static
    {
        $this->duree_pret_jours = $duree_pret_jours;

        return $this;
    }

    /**
     * @return Collection<int, Adherent>
     */
    public function getAdherents(): Collection
    {
        return $this->adherents;
    }

    public function addAdherent(Adherent $adherent): static
    {
        if (!$this->adherents->contains($adherent)) {
            $this->adherents->add($adherent);
            $adherent->setFormule($this);
        }

        return $this;
    }

    public function removeAdherent(Adherent $adherent): static
    {
        if ($this->adherents->removeElement($adherent)) {
            // set the owning side to null (unless already changed)
            if ($adherent->getFormule() === $this) {
                $adherent->setFormule(null);
            }
        }

        return $this;
    }

    public function getMaxRenouvellements(): int
    {
        return $this->max_renouvellements;
    }

    public function setMaxRenouvellements(int $max_renouvellements): static
    {
        $this->max_renouvellements = $max_renouvellements;

        return $this;
    }
}
