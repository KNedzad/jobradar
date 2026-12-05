<?php

namespace App\Jobsuche;

use App\Entity\Job;
use Symfony\Component\Mime\Email;

final class DigestMailFactory
{
    public function __construct(
        private readonly string $from,
        private readonly string $to,
    ) {
    }

    /** @param Job[] $jobs */
    public function create(array $jobs, ?\DateTimeImmutable $now = null): Email
    {
        $now ??= new \DateTimeImmutable();
        $count = count($jobs);
        $subject = sprintf(
            'JobRadar: %d %s (%s)',
            $count,
            $count === 1 ? 'neue Stelle' : 'neue Stellen',
            $now->format('d.m.Y'),
        );

        $text = [];
        $html = ['<h2>'.htmlspecialchars($subject).'</h2><ul>'];

        foreach ($jobs as $job) {
            $details = $this->details($job);

            $text[] = trim(sprintf("%s – %s\n%s\n%s", $job->getTitle(), $job->getCompany(), $details, $job->getUrl()))."\n";
            $html[] = sprintf(
                '<li><a href="%s"><strong>%s</strong></a><br>%s<br><small>%s</small></li>',
                htmlspecialchars($job->getUrl(), ENT_QUOTES),
                htmlspecialchars($job->getTitle()),
                htmlspecialchars($job->getCompany()),
                htmlspecialchars($details),
            );
        }
        $html[] = '</ul>';

        return (new Email())
            ->from($this->from)
            ->to($this->to)
            ->subject($subject)
            ->text(implode("\n", $text))
            ->html(implode('', $html));
    }

    private function details(Job $job): string
    {
        $parts = [];

        if ($job->getCity() !== null) {
            $parts[] = $job->getCity().($job->getDistanceKm() !== null ? ' ('.$job->getDistanceKm().' km)' : '');
        }
        if ($job->isHomeOffice()) {
            $parts[] = 'Homeoffice möglich';
        }
        if ($job->getSalaryFrom() !== null) {
            $parts[] = sprintf('%d–%s €', $job->getSalaryFrom(), $job->getSalaryTo() ?? '?');
        }
        if ($job->isPermanent()) {
            $parts[] = 'unbefristet';
        }

        return implode(' · ', $parts);
    }
}
