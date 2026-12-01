<?php

namespace App\Tests\Service;

use App\Service\OpenLibraryService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class OpenLibraryServiceTest extends TestCase
{
    public function testRechercherParIsbnRetourneTitreEtAuteurs(): void
    {
        $mockClient = new MockHttpClient([
            new MockResponse(json_encode([
                'title' => 'L\'Étranger',
                'authors' => [['key' => '/authors/OL123A']],
                'publish_date' => '1942',
                'publishers' => ['Gallimard'],
            ], JSON_THROW_ON_ERROR), ['http_code' => 200]),
            new MockResponse(json_encode([
                'name' => 'Albert Camus',
            ], JSON_THROW_ON_ERROR), ['http_code' => 200]),
        ]);

        $service = new OpenLibraryService($mockClient);
        $result = $service->rechercherParIsbn('978-2-07-036002-4');

        self::assertNotNull($result);
        self::assertSame('L\'Étranger', $result['titre']);
        self::assertSame(['Albert Camus'], $result['auteurs']);
        self::assertSame('9782070360024', $result['isbn']);
    }

    public function testRechercherParIsbnRetourneNullSiNonTrouve(): void
    {
        $mockClient = new MockHttpClient([
            new MockResponse('', ['http_code' => 404]),
        ]);

        $service = new OpenLibraryService($mockClient);

        self::assertNull($service->rechercherParIsbn('0000000000'));
    }
}
