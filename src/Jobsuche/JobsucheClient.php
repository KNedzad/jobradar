<?php

namespace App\Jobsuche;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class JobsucheClient
{
    private const BASE_URI = 'https://rest.arbeitsagentur.de/jobboerse/jobsuche-service/';

    private readonly HttpClientInterface $http;

    public function __construct(HttpClientInterface $http)
    {
        $this->http = $http->withOptions([
            'base_uri' => self::BASE_URI,
            'headers' => ['X-API-Key' => 'jobboerse-jobsuche', 'Accept' => 'application/json'],
            'timeout' => 20,
        ]);
    }

    /** @return JobPosting[] */
    public function search(string $was, string $wo, int $umkreis = 50, int $days = 14, int $size = 50, int $page = 1): array
    {
        try {
            $data = $this->http->request('GET', 'pc/v6/jobs', [
                'query' => [
                    'was' => $was,
                    'wo' => $wo,
                    'umkreis' => $umkreis,
                    'veroeffentlichtseit' => $days,
                    'angebotsart' => 1,
                    'size' => $size,
                    'page' => $page,
                ],
            ])->toArray();
        } catch (ExceptionInterface $e) {
            throw new \RuntimeException('Jobsuche-API nicht erreichbar oder fehlerhaft: '.$e->getMessage(), 0, $e);
        }

        return array_map(JobPosting::fromApi(...), $data['ergebnisliste'] ?? []);
    }
}