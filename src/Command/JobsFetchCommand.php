<?php

namespace App\Command;

use App\Jobsuche\JobImporter;
use App\Jobsuche\JobsucheClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:jobs:fetch', description: 'Holt neue Stellen und speichert nur die noch unbekannten')]
final class JobsFetchCommand extends Command
{
    private const DEFAULT_QUERIES = ['PHP Entwickler', 'Shopware', 'Symfony', 'Webentwickler', 'E-Commerce Entwickler'];

    public function __construct(
        private readonly JobsucheClient $client,
        private readonly JobImporter $importer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('wo', null, InputOption::VALUE_REQUIRED, 'Ort', 'Gelsenkirchen')
            ->addOption('umkreis', null, InputOption::VALUE_REQUIRED, 'Umkreis in km', '50')
            ->addOption('tage', null, InputOption::VALUE_REQUIRED, 'Veröffentlicht in den letzten Tagen', '14')
            ->addOption('suche', 's', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Suchbegriff (mehrfach möglich)', self::DEFAULT_QUERIES);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $all = [];
        $failed = 0;

        foreach ((array) $input->getOption('suche') as $query) {
            try {
                $found = $this->client->search(
                    (string) $query,
                    (string) $input->getOption('wo'),
                    (int) $input->getOption('umkreis'),
                    (int) $input->getOption('tage'),
                );
                $io->writeln(sprintf('„%s“: %d Treffer', $query, count($found)));
                array_push($all, ...$found);
            } catch (\RuntimeException $e) {
                ++$failed;
                $io->warning(sprintf('„%s“ fehlgeschlagen: %s', $query, $e->getMessage()));
            }

            usleep(500_000); // höflich zur API: höchstens 2 Anfragen pro Sekunde
        }

        $new = $this->importer->import($all);

        if ($new !== []) {
            $rows = array_map(static fn ($job) => [
                $job->getPublishedAt()?->format('d.m.'),
                mb_strimwidth($job->getTitle(), 0, 45, '…'),
                mb_strimwidth($job->getCompany(), 0, 28, '…'),
                $job->getCity(),
                $job->getDistanceKm() !== null ? $job->getDistanceKm().' km' : '',
                $job->isHomeOffice() ? 'ja' : '',
            ], $new);
            $io->table(['Seit', 'Titel', 'Firma', 'Ort', 'Entf.', 'HO'], $rows);
        }

        $io->success(sprintf('%d neue Stellen gespeichert (insgesamt %d Treffer in dieser Runde).', count($new), count($all)));

        return $failed === count((array) $input->getOption('suche')) ? Command::FAILURE : Command::SUCCESS;
    }
}