<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenLibraryService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    public function rechercherParIsbn(string $isbn): ?array
    {
        $cleanIsbn = preg_replace('/[^0-9Xx]/', '', trim($isbn)) ?? '';
        if ($cleanIsbn === '') {
            return null;
        }

        try {
            $response = $this->httpClient->request(
                'GET',
                sprintf('https://openlibrary.org/isbn/%s.json', $cleanIsbn)
            );

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            $data = $response->toArray(false);
        } catch (\Throwable) {
            return null;
        }

        $auteurs = [];
        if (!empty($data['authors']) && is_array($data['authors'])) {
            foreach ($data['authors'] as $authorRef) {
                if (isset($authorRef['name']) && is_string($authorRef['name'])) {
                    $auteurs[] = $authorRef['name'];
                    continue;
                }

                $authorKey = $authorRef['key'] ?? null;
                if (is_string($authorKey) && $authorKey !== '') {
                    $authorName = $this->fetchAuthorName($authorKey);
                    if ($authorName !== null) {
                        $auteurs[] = $authorName;
                    }
                }
            }
        }

        if ($auteurs === [] && !empty($data['by_statement']) && is_string($data['by_statement'])) {
            $auteurs[] = $data['by_statement'];
        }

        return [
            'isbn' => $cleanIsbn,
            'titre' => $data['title'] ?? 'Titre inconnu',
            'auteurs' => $auteurs,
            'date_publication' => $data['publish_date'] ?? null,
            'editeurs' => $data['publishers'] ?? [],
        ];
    }

    private function fetchAuthorName(string $authorKey): ?string
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                sprintf('https://openlibrary.org%s.json', $authorKey)
            );

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            $data = $response->toArray(false);

            return isset($data['name']) && is_string($data['name']) ? $data['name'] : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
