<?php

namespace App\Jobsuche;

use App\Entity\Job;
use App\Repository\JobRepository;
use Doctrine\ORM\EntityManagerInterface;

final class JobImporter
{
    public function __construct(
        private readonly JobRepository $jobs,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @param JobPosting[] $postings
     * @return Job[] the jobs that were new and are now stored
     */
    public function import(array $postings): array
    {
        $unique = [];
        foreach ($postings as $posting) {
            if ($posting->refnr !== '') {
                $unique[$posting->refnr] = $posting;
            }
        }

        $existing = array_flip(array_map('strval', $this->jobs->findExistingRefnrs(array_map('strval', array_keys($unique)))));

        $new = [];
        foreach ($unique as $refnr => $posting) {
            if (isset($existing[(string) $refnr])) {
                continue;
            }
            $job = Job::fromPosting($posting);
            $this->em->persist($job);
            $new[] = $job;
        }

        $this->em->flush();

        return $new;
    }
}