<?php

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\Pret;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPret;
use Doctrine\ORM\EntityManagerInterface;

class EmpruntService
{
    public function __construct(
        private readonly ?EntityManagerInterface $entityManager = null,
    ) {
    }

    public function peutEmprunter(Adherent $adherent): bool
    {
        $formule = $adherent->getFormule();
        if ($formule === null) {
            return false;
        }

        $pretsEnCours = 0;
        foreach ($adherent->getPrets() as $pret) {
            if ($pret->getStatut() === StatutPret::EN_COURS) {
                $pretsEnCours++;
            }
        }

        return $pretsEnCours < $formule->getQuotaPrets();
    }

    public function creerPret(Adherent $adherent, Exemplaire $exemplaire, \DateTimeInterface $dateDebut): Pret
    {
        if (in_array($exemplaire->getEtat(), [EtatExemplaire::PERDU, EtatExemplaire::ABIME], true)) {
            throw new \DomainException("L'exemplaire n'est pas empruntable (état : {$exemplaire->getEtat()->value}).");
        }

        foreach ($exemplaire->getPrets() as $pretExistant) {
            if ($pretExistant->getStatut() === StatutPret::EN_COURS) {
                throw new \DomainException("L'exemplaire fait déjà l'objet d'un prêt en cours.");
            }
        }

        if (!$this->peutEmprunter($adherent)) {
            throw new \DomainException("L'adhérent a atteint son quota de prêts.");
        }

        $dureePretJours = $adherent->getFormule()?->getDureePretJours();
        if ($dureePretJours === null) {
            throw new \DomainException("L'adhérent ne dispose d'aucune formule valide.");
        }

        $debut = \DateTime::createFromInterface($dateDebut);
        $finPrevue = (clone $debut)->modify(sprintf('+%d days', $dureePretJours));

        $pret = (new Pret())
            ->setAdherent($adherent)
            ->setExemplaire($exemplaire)
            ->setDateDebut($debut)
            ->setDateFinPrevue($finPrevue)
            ->setStatut(StatutPret::EN_COURS);

        $adherent->addPret($pret);
        $exemplaire->addPret($pret);
        $exemplaire->setStatut(StatutExemplaire::EMPRUNTE);

        if ($this->entityManager !== null) {
            $this->entityManager->persist($pret);
            $this->entityManager->flush();
        }

        return $pret;
    }

    public function retournerPret(Pret $pret, \DateTimeInterface $dateRetour): Pret
    {
        $pret->setStatut(StatutPret::RENDU);
        $pret->setDateRetourEffective(\DateTime::createFromInterface($dateRetour));
        $pret->getExemplaire()?->setStatut(StatutExemplaire::DISPONIBLE);

        $this->entityManager?->flush();

        return $pret;
    }
}
