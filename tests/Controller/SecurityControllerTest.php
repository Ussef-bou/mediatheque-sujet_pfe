<?php

namespace App\Tests\Controller;

use App\Entity\Adherent;
use App\Entity\Formule;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityControllerTest extends WebTestCase
{
    public function testLoginPageReturns200(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
    }

    public function testAdminRedirectsToLoginWhenUnauthenticated(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
        self::assertResponseStatusCodeSame(302);
    }

    public function testProtectedRoutesRedirectToLoginWhenUnauthenticated(): void
    {
        $client = static::createClient();

        $routes = [
            '/dashboard',
            '/pret',
            '/reservation',
            '/retard',
            '/espace',
            '/admin/openlibrary/recherche',
            '/bibliothecaire/adherents',
            '/bibliothecaire/incidents',
            '/bibliothecaire/transferts',
        ];

        foreach ($routes as $route) {
            $client->request('GET', $route);
            self::assertResponseRedirects('/login');
            self::assertResponseStatusCodeSame(302);
        }
    }

    public function testPublicRoutesAndCatalogueSearchReturn200(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/catalogue');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/catalogue?q=Hugo&page=1');
        self::assertResponseIsSuccessful();
    }

    public function testRoleAdherentNePeutPasAccederAuxRoutesBibliothecaire(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);

        [$adherent, $formule] = $this->createPersistedAdherent($em, ['ROLE_ADHERENT']);
        try {
            $client->loginUser($adherent);

            $client->request('GET', '/espace');
            self::assertResponseIsSuccessful();

            $client->request('GET', '/dashboard');
            self::assertResponseStatusCodeSame(403);

            $client->request('GET', '/bibliothecaire/transferts');
            self::assertResponseStatusCodeSame(403);
        } finally {
            $this->removePersistedAdherent($em, $adherent, $formule);
        }
    }

    public function testRoleBibliothecaireAccedeAuxInterfacesMetierEtDashboard(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);

        [$bibliothecaire, $formule] = $this->createPersistedAdherent($em, ['ROLE_BIBLIOTHECAIRE']);
        try {
            $client->loginUser($bibliothecaire);

            foreach (['/dashboard', '/bibliothecaire/adherents', '/bibliothecaire/incidents', '/bibliothecaire/transferts'] as $route) {
                $client->request('GET', $route);
                self::assertResponseIsSuccessful();
            }
        } finally {
            $this->removePersistedAdherent($em, $bibliothecaire, $formule);
        }
    }

    /**
     * @param list<string> $roles
     * @return array{0: Adherent, 1: Formule}
     */
    private function createPersistedAdherent(EntityManagerInterface $em, array $roles): array
    {
        $suffix = bin2hex(random_bytes(5));
        $formule = (new Formule())
            ->setNom('Test-' . $suffix)
            ->setQuotaPrets(3)
            ->setDureePretJours(14);
        $em->persist($formule);

        $adherent = (new Adherent())
            ->setNumeroAdherent('TEST-' . $suffix)
            ->setEmail("user-{$suffix}@test.fr")
            ->setNom('Test')
            ->setPrenom('Utilisateur')
            ->setDateInscription(new \DateTime())
            ->setRoles($roles)
            ->setFormule($formule);
        $em->persist($adherent);
        $em->flush();

        return [$adherent, $formule];
    }

    private function removePersistedAdherent(EntityManagerInterface $em, Adherent $adherent, Formule $formule): void
    {
        $managedAdherent = $em->find(Adherent::class, $adherent->getId());
        if ($managedAdherent !== null) {
            $em->remove($managedAdherent);
        }
        $managedFormule = $em->find(Formule::class, $formule->getId());
        if ($managedFormule !== null) {
            $em->remove($managedFormule);
        }
        $em->flush();
    }
}
