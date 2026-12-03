<?php

namespace App\Jobsuche;

final class JobPosting
{
    public function __construct(
        public readonly string $refnr,
        public readonly string $title,
        public readonly string $company,
        public readonly ?string $city,
        public readonly ?int $distanceKm,
        public readonly bool $homeOffice,
        public readonly ?\DateTimeImmutable $publishedAt,
        public readonly string $url,
        public readonly ?int $salaryFrom,
        public readonly ?int $salaryTo,
        public readonly bool $permanent,
    ) {
    }

    /** @param array<string, mixed> $item */
    public static function fromApi(array $item): self
    {
        $refnr = (string) ($item['referenznummer'] ?? $item['refnr'] ?? '');
        $published = $item['datumErsteVeroeffentlichung'] ?? null;

        return new self(
            refnr: $refnr,
            title: (string) ($item['stellenangebotsTitel'] ?? $item['titel'] ?? '(ohne Titel)'),
            company: (string) ($item['firma'] ?? 'unbekannt'),
            city: $item['stellenlokationen'][0]['adresse']['ort'] ?? null,
            distanceKm: isset($item['entfernung']) ? (int) $item['entfernung'] : null,
            homeOffice: (bool) ($item['homeofficemoeglich'] ?? false),
            publishedAt: $published ? new \DateTimeImmutable($published) : null,
            url: $item['externeURL'] ?? 'https://www.arbeitsagentur.de/jobsuche/jobdetail/'.$refnr,
            salaryFrom: isset($item['gehaltsspanneVon']) ? (int) $item['gehaltsspanneVon'] : null,
            salaryTo: isset($item['gehaltsspanneBis']) ? (int) $item['gehaltsspanneBis'] : null,
            permanent: ($item['vertragsdauer'] ?? '') === 'UNBEFRISTET',
        );
    }
}