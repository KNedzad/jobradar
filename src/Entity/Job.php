<?php

namespace App\Entity;

use App\Enum\JobStatus;
use App\Jobsuche\JobPosting;
use App\Repository\JobRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: JobRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_JOB_REFNR', fields: ['refnr'])]
class Job
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $refnr;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(length: 255)]
    private string $company;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $city;

    #[ORM\Column(nullable: true)]
    private ?int $distanceKm;

    #[ORM\Column]
    private bool $homeOffice;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $publishedAt;

    #[ORM\Column(length: 1000)]
    private string $url;

    #[ORM\Column(nullable: true)]
    private ?int $salaryFrom;

    #[ORM\Column(nullable: true)]
    private ?int $salaryTo;

    #[ORM\Column]
    private bool $permanent;

    #[ORM\Column(length: 20, enumType: JobStatus::class)]
    private JobStatus $status = JobStatus::New;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $firstSeenAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $notifiedAt = null;

    public static function fromPosting(JobPosting $p): self
    {
        $job = new self();
        $job->refnr = $p->refnr;
        $job->title = mb_substr($p->title, 0, 255);
        $job->company = mb_substr($p->company, 0, 255);
        $job->city = $p->city;
        $job->distanceKm = $p->distanceKm;
        $job->homeOffice = $p->homeOffice;
        $job->publishedAt = $p->publishedAt;
        $job->url = mb_substr($p->url, 0, 1000);
        $job->salaryFrom = $p->salaryFrom;
        $job->salaryTo = $p->salaryTo;
        $job->permanent = $p->permanent;
        $job->firstSeenAt = new \DateTimeImmutable();

        return $job;
    }

    public function getId(): ?int { return $this->id; }
    public function getRefnr(): string { return $this->refnr; }
    public function getTitle(): string { return $this->title; }
    public function getCompany(): string { return $this->company; }
    public function getCity(): ?string { return $this->city; }
    public function getDistanceKm(): ?int { return $this->distanceKm; }
    public function isHomeOffice(): bool { return $this->homeOffice; }
    public function getPublishedAt(): ?\DateTimeImmutable { return $this->publishedAt; }
    public function getUrl(): string { return $this->url; }
    public function getSalaryFrom(): ?int { return $this->salaryFrom; }
    public function getSalaryTo(): ?int { return $this->salaryTo; }
    public function isPermanent(): bool { return $this->permanent; }
    public function getStatus(): JobStatus { return $this->status; }
    public function setStatus(JobStatus $status): void { $this->status = $status; }
    public function getFirstSeenAt(): \DateTimeImmutable { return $this->firstSeenAt; }
        public function getNotifiedAt(): ?\DateTimeImmutable { return $this->notifiedAt; }
    public function markNotified(): void { $this->notifiedAt = new \DateTimeImmutable(); }
}