<?php

namespace App\Tests\Controller;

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

        foreach (['/dashboard', '/pret', '/reservation', '/retard', '/espace', '/admin/openlibrary/recherche'] as $route) {
            $client->request('GET', $route);
            self::assertResponseRedirects('/login');
            self::assertResponseStatusCodeSame(302);
        }
    }

    public function testPublicRoutesReturn200(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/catalogue');
        self::assertResponseIsSuccessful();
    }
}
