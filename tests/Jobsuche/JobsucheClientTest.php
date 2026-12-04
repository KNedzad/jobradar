<?php

namespace App\Tests\Jobsuche;

use App\Jobsuche\JobsucheClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class JobsucheClientTest extends TestCase
{
        private function fixture(): string
    {
        $path = __DIR__.'/../Fixtures/jobsuche_response.json';
        $content = file_get_contents($path);

        if ($content === false) {
            $this->fail('Fixture nicht gefunden: '.$path);
        }

        return $content;
    }

    public function testParsesJobsAndOptionalFields(): void
    {
        $client = new JobsucheClient(new MockHttpClient(new MockResponse($this->fixture())));

        $jobs = $client->search('PHP Entwickler', 'Gelsenkirchen');

        $this->assertCount(2, $jobs);

        $first = $jobs[0];
        $this->assertSame('12117-YF-54762-YF-S', $first->refnr);
        $this->assertSame('Bochum', $first->city);
        $this->assertSame(14, $first->distanceKm);
        $this->assertTrue($first->homeOffice);
        $this->assertNull($first->salaryFrom);
        $this->assertFalse($first->permanent);
        $this->assertSame('https://www.beispiel-web.example/job/123', $first->url);

        $second = $jobs[1];
        $this->assertSame(48000, $second->salaryFrom);
        $this->assertSame(60000, $second->salaryTo);
        $this->assertTrue($second->permanent);
        $this->assertSame(
            'https://www.arbeitsagentur.de/jobsuche/jobdetail/10001-1004048536-S',
            $second->url,
        );
    }

    public function testSendsApiKeyAndSearchParameters(): void
    {
        $seenUrl = '';
        $seenHeaders = '';

        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$seenUrl, &$seenHeaders) {
            $seenUrl = $url;
            $seenHeaders = implode("\n", $options['headers'] ?? []);

            return new MockResponse('{"maxErgebnisse": 0}');
        });

        (new JobsucheClient($http))->search('Shopware', 'Essen', 60, 30);

        parse_str((string) parse_url($seenUrl, PHP_URL_QUERY), $query);

        $this->assertStringContainsString('pc/v6/jobs', $seenUrl);
        $this->assertSame('Shopware', $query['was']);
        $this->assertSame('Essen', $query['wo']);
        $this->assertSame('60', $query['umkreis']);
        $this->assertSame('30', $query['veroeffentlichtseit']);
        $this->assertStringContainsStringIgnoringCase('x-api-key: jobboerse-jobsuche', $seenHeaders);
    }

    public function testEmptyResultReturnsEmptyList(): void
    {
        $client = new JobsucheClient(new MockHttpClient(new MockResponse('{"maxErgebnisse": 0, "page": 1}')));

        $this->assertSame([], $client->search('Nix', 'Nirgendwo'));
    }

    public function testServerErrorBecomesRuntimeException(): void
    {
        $client = new JobsucheClient(new MockHttpClient(new MockResponse('', ['http_code' => 500])));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Jobsuche-API');

        $client->search('PHP', 'Essen');
    }
}