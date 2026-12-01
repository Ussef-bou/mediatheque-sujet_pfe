<?php

namespace App\DataFixtures;

use App\Entity\Adherent;
use App\Entity\Auteur;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Enum\EtatExemplaire;
use App\Enum\Site;
use App\Enum\StatutExemplaire;
use App\Enum\StatutPret;
use App\Enum\StatutReservation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. 3 Formules
        $formulesData = [
            ['Étudiant', 5, 21],
            ['Standard', 3, 14],
            ['Premium', 8, 30],
        ];

        $formules = [];
        foreach ($formulesData as [$nom, $quota, $duree]) {
            $formule = (new Formule())
                ->setNom($nom)
                ->setQuotaPrets($quota)
                ->setDureePretJours($duree);
            $manager->persist($formule);
            $formules[] = $formule;
        }

        // 2. 10 Auteurs
        $auteursData = [
            ['Hugo', 'Victor'],
            ['Camus', 'Albert'],
            ['Zola', 'Émile'],
            ['Verne', 'Jules'],
            ['Sand', 'George'],
            ['Proust', 'Marcel'],
            ['Beauvoir', 'Simone de'],
            ['Saint-Exupéry', 'Antoine de'],
            ['Balzac', 'Honoré de'],
            ['Flaubert', 'Gustave'],
        ];

        $auteurs = [];
        foreach ($auteursData as [$nom, $prenom]) {
            $auteur = (new Auteur())
                ->setNom($nom)
                ->setPrenom($prenom);
            $manager->persist($auteur);
            $auteurs[] = $auteur;
        }

        // 3. 20 Œuvres associées aux auteurs (ManyToMany)
        $oeuvresData = [
            ['Les Misérables', 1862, [0]],
            ['Notre-Dame de Paris', 1831, [0]],
            ['L\'Étranger', 1942, [1]],
            ['La Peste', 1947, [1]],
            ['Germinal', 1885, [2]],
            ['Au Bonheur des Dames', 1883, [2]],
            ['Vingt mille lieues sous les mers', 1870, [3]],
            ['Le Tour du monde en quatre-vingts jours', 1872, [3]],
            ['La Mare au Diable', 1846, [4]],
            ['Indiana', 1832, [4]],
            ['Du côté de chez Swann', 1913, [5]],
            ['Le Temps retrouvé', 1927, [5]],
            ['Le Deuxième Sexe', 1949, [6]],
            ['Mémoires d\'une jeune fille rangée', 1958, [6]],
            ['Le Petit Prince', 1943, [7]],
            ['Vol de nuit', 1931, [7]],
            ['Le Père Goriot', 1835, [8]],
            ['Illusions perdues', 1837, [8]],
            ['Madame Bovary', 1857, [9]],
            ['Anthologie des lettres françaises', 1960, [0, 1, 6]],
        ];

        $oeuvres = [];
        foreach ($oeuvresData as [$titre, $annee, $auteurIndices]) {
            $oeuvre = (new Oeuvre())
                ->setTitre($titre)
                ->setAnneeParution($annee);
            foreach ($auteurIndices as $idx) {
                $oeuvre->addAuteur($auteurs[$idx]);
            }
            $manager->persist($oeuvre);
            $oeuvres[] = $oeuvre;
        }

        // 4. 20 Éditions associées aux œuvres
        $editeurs = [
            'Gallimard',
            'Flammarion',
            'Le Livre de Poche',
            'Folio',
            'Actes Sud',
        ];

        $editions = [];
        foreach ($oeuvres as $i => $oeuvre) {
            $isbn = '9782070409' . str_pad((string) ($i + 100), 3, '0', STR_PAD_LEFT);
            $edition = (new Edition())
                ->setIsbn($isbn)
                ->setEditeur($editeurs[$i % count($editeurs)])
                ->setOeuvre($oeuvre);
            $manager->persist($edition);
            $editions[] = $edition;
        }

        // 5. 40 Exemplaires (code_barre uniques, etat = BON, site = SITE_A ou SITE_B)
        $exemplaires = [];
        for ($i = 0; $i < 40; $i++) {
            $codeBarre = 'EX-' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT);
            $site = ($i % 2 === 0) ? Site::SITE_A : Site::SITE_B;
            $edition = $editions[$i % count($editions)];

            $exemplaire = (new Exemplaire())
                ->setCodeBarre($codeBarre)
                ->setEtat(EtatExemplaire::BON)
                ->setSite($site)
                ->setEdition($edition);
            $manager->persist($exemplaire);
            $exemplaires[] = $exemplaire;
        }

        // 6. 20 Adhérents associés aux formules
        $adherentsData = [
            ['Benali', 'Youssef'],
            ['Martin', 'Claire'],
            ['Dupont', 'Lucas'],
            ['El Amrani', 'Salma'],
            ['Bernard', 'Camille'],
            ['Petit', 'Thomas'],
            ['Robert', 'Léa'],
            ['Richard', 'Hugo'],
            ['Durand', 'Chloé'],
            ['Moreau', 'Nathan'],
            ['Simon', 'Manon'],
            ['Laurent', 'Enzo'],
            ['Lefebvre', 'Inès'],
            ['Michel', 'Gabriel'],
            ['Garcia', 'Sarah'],
            ['David', 'Arthur'],
            ['Bertrand', 'Jade'],
            ['Roux', 'Louis'],
            ['Vincent', 'Zoé'],
            ['Fournier', 'Adam'],
        ];

        $adherents = [];
        foreach ($adherentsData as $i => [$nom, $prenom]) {
            $num = 'ADH-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            $email = sprintf('adherent%02d@mediatheque.fr', $i + 1);
            $dateInscription = (new \DateTime('2026-01-15'))->modify(sprintf('+%d days', $i * 7));

            $adherent = (new Adherent())
                ->setNumeroAdherent($num)
                ->setEmail($email)
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setDateInscription($dateInscription)
                ->setFormule($formules[$i % count($formules)])
                ->setRoles(match ($i) {
                    0 => ['ROLE_BIBLIOTHECAIRE'],
                    1 => ['ROLE_ADMIN'],
                    default => ['ROLE_ADHERENT'],
                });
            $adherent->setPassword($this->passwordHasher->hashPassword($adherent, 'password'));
            $manager->persist($adherent);
            $adherents[] = $adherent;
        }

        // 7. 10 Prêts en cours (un exemplaire ne peut avoir qu'un seul prêt actif)
        for ($i = 0; $i < 10; $i++) {
            $adherent = $adherents[$i];
            $exemplaire = $exemplaires[$i];
            $dureeJours = $adherent->getFormule()->getDureePretJours();

            $dateDebut = (new \DateTime())->modify(sprintf('-%d days', ($i + 1) * 3));
            $dateFinPrevue = (clone $dateDebut)->modify(sprintf('+%d days', $dureeJours));

            $pret = (new Pret())
                ->setDateDebut($dateDebut)
                ->setDateFinPrevue($dateFinPrevue)
                ->setStatut(StatutPret::EN_COURS)
                ->setAdherent($adherent)
                ->setExemplaire($exemplaire);
            $exemplaire->setStatut(StatutExemplaire::EMPRUNTE);
            $manager->persist($pret);
        }

        // 8. 5 Réservations (statut = EN_ATTENTE)
        $reservationsData = [
            [10, 0, 1],
            [11, 0, 2],
            [12, 1, 1],
            [13, 2, 1],
            [14, 3, 1],
        ];

        foreach ($reservationsData as $i => [$adherentIdx, $oeuvreIdx, $position]) {
            $dateReservation = (new \DateTime())->modify(sprintf('-%d days', 5 - $i));

            $reservation = (new Reservation())
                ->setDateReservation($dateReservation)
                ->setPosition($position)
                ->setStatut(StatutReservation::EN_ATTENTE)
                ->setAdherent($adherents[$adherentIdx])
                ->setOeuvre($oeuvres[$oeuvreIdx]);
            $manager->persist($reservation);
        }

        $manager->flush();
    }
}
