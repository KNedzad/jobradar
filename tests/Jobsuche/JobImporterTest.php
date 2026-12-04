<?php

namespace App\Tests\Jobsuche;

use App\Entity\Job;
use App\Jobsuche\JobImporter;
use App\Jobsuche\JobPosting;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class JobImporterTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private JobImporter $importer;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->importer = static::getContainer()->get(JobImporter::class);
        $this->em->createQuery('DELETE FROM '.Job::class)->execute();
    }

    public function testStoresOnlyNewJobsAndIgnoresDuplicates(): void
    {
        $a = $this->posting('REF-1', 'Job A');
        $b = $this->posting('REF-2', 'Job B');

        $first = $this->importer->import([$a, $b, $a]);
        $this->assertCount(2, $first, 'Derselbe Job zweimal im Ergebnis zählt nur einmal.');

        $second = $this->importer->import([$a, $b, $this->posting('REF-3', 'Job C')]);
        $this->assertCount(1, $second);
        $this->assertSame('REF-3', $second[0]->getRefnr());

        $this->assertSame(3, $this->countJobs());
    }

    public function testEmptyListAndEmptyReferenceAreIgnored(): void
    {
        $this->assertSame([], $this->importer->import([]));
        $this->assertSame([], $this->importer->import([$this->posting('', 'Ohne Nummer')]));
        $this->assertSame(0, $this->countJobs());
    }

    private function countJobs(): int
    {
        return (int) $this->em->createQuery('SELECT COUNT(j.id) FROM '.Job::class.' j')->getSingleScalarResult();
    }

    private function posting(string $refnr, string $title): JobPosting
    {
        return new JobPosting(
            refnr: $refnr,
            title: $title,
            company: 'Test GmbH',
            city: 'Essen',
            distanceKm: 10,
            homeOffice: true,
            publishedAt: new \DateTimeImmutable('2026-12-01'),
            url: 'https://example.test/'.$refnr,
            salaryFrom: null,
            salaryTo: null,
            permanent: false,
        );
    }
}