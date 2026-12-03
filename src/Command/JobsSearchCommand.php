<?php

namespace App\Command;

use App\Jobsuche\JobsucheClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:jobs:search', description: 'Sucht Stellen über die Jobsuche der Arbeitsagentur')]
final class JobsSearchCommand extends Command
{
    public function __construct(private readonly JobsucheClient $client)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('was', null, InputOption::VALUE_REQUIRED, 'Suchbegriff', 'PHP Entwickler')
            ->addOption('wo', null, InputOption::VALUE_REQUIRED, 'Ort', 'Gelsenkirchen')
            ->addOption('umkreis', null, InputOption::VALUE_REQUIRED, 'Umkreis in km', '50')
            ->addOption('tage', null, InputOption::VALUE_REQUIRED, 'Veröffentlicht in den letzten Tagen', '14')
            ->addOption('size', null, InputOption::VALUE_REQUIRED, 'Maximale Anzahl', '25');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $jobs = $this->client->search(
                (string) $input->getOption('was'),
                (string) $input->getOption('wo'),
                (int) $input->getOption('umkreis'),
                (int) $input->getOption('tage'),
                (int) $input->getOption('size'),
            );
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $rows = [];
        foreach ($jobs as $job) {
            $rows[] = [
                $job->publishedAt?->format('d.m.'),
                mb_strimwidth($job->title, 0, 45, '…'),
                mb_strimwidth($job->company, 0, 28, '…'),
                $job->city,
                $job->distanceKm !== null ? $job->distanceKm.' km' : '',
                $job->homeOffice ? 'ja' : '',
                $job->salaryFrom ? sprintf('%d–%s', $job->salaryFrom, $job->salaryTo ?? '?') : '',
            ];
        }

        $io->table(['Seit', 'Titel', 'Firma', 'Ort', 'Entf.', 'HO', 'Gehalt'], $rows);
        $io->writeln(sprintf('%d Stellen gefunden.', count($jobs)));

        if ($output->isVerbose()) {
            foreach ($jobs as $i => $job) {
                $io->writeln(sprintf('%d. %s', $i + 1, $job->url));
            }
        }

        return Command::SUCCESS;
    }
}