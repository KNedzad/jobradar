<?php

namespace App\Tests\Jobsuche;

use App\Entity\Job;
use App\Jobsuche\DigestMailFactory;
use App\Jobsuche\JobPosting;
use PHPUnit\Framework\TestCase;

final class DigestMailFactoryTest extends TestCase
{
    private function job(string $ref, string $title, string $company, ?string $city = 'Essen', ?int $salaryFrom = null): Job
    {
        return Job::fromPosting(new JobPosting(
            refnr: $ref,
            title: $title,
            company: $company,
            city: $city,
            distanceKm: $city !== null ? 12 : null,
            homeOffice: true,
            publishedAt: new \DateTimeImmutable('2026-12-01'),
            url: 'https://example.test/'.$ref,
            salaryFrom: $salaryFrom,
            salaryTo: $salaryFrom !== null ? $salaryFrom + 10000 : null,
            permanent: true,
        ));
    }

    public function testSubjectCountsJobsAndBodiesContainLinks(): void
    {
        $factory = new DigestMailFactory('from@example.test', 'to@example.test');
        $email = $factory->create(
            [$this->job('A-1', 'PHP Entwickler', 'Muster GmbH'), $this->job('A-2', 'Shopware Dev', 'Test AG')],
            new \DateTimeImmutable('2026-12-04'),
        );

        $this->assertSame('JobRadar: 2 neue Stellen (04.12.2026)', $email->getSubject());
        $this->assertStringContainsString('https://example.test/A-1', (string) $email->getTextBody());
        $this->assertStringContainsString('href="https://example.test/A-2"', (string) $email->getHtmlBody());
        $this->assertSame('to@example.test', $email->getTo()[0]->getAddress());
    }

    public function testSingularSubject(): void
    {
        $factory = new DigestMailFactory('from@example.test', 'to@example.test');
        $email = $factory->create([$this->job('A-1', 'PHP', 'X')], new \DateTimeImmutable('2026-12-04'));

        $this->assertSame('JobRadar: 1 neue Stelle (04.12.2026)', $email->getSubject());
    }

    public function testHtmlEscapesForeignText(): void
    {
        $factory = new DigestMailFactory('from@example.test', 'to@example.test');
        $email = $factory->create([$this->job('A-3', 'Dev <b>fett</b>', 'Test & Co')]);
        $html = (string) $email->getHtmlBody();

        $this->assertStringContainsString('&lt;b&gt;fett&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>fett</b>', $html);
        $this->assertStringContainsString('Test &amp; Co', $html);
    }

    public function testOptionalDetailsAreOmittedOrShown(): void
    {
        $factory = new DigestMailFactory('from@example.test', 'to@example.test');
        $withSalary = $factory->create([$this->job('A-4', 'Mit Gehalt', 'X', 'Bochum', 48000)]);
        $withoutCity = $factory->create([$this->job('A-5', 'Ohne Ort', 'X', null)]);

        $this->assertStringContainsString('Bochum (12 km)', (string) $withSalary->getTextBody());
        $this->assertStringContainsString('48000–58000 €', (string) $withSalary->getTextBody());
        $this->assertStringNotContainsString('(12 km)', (string) $withoutCity->getTextBody());
    }
}
