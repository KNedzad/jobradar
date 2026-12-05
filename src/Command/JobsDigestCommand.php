<?php

namespace App\Command;

use App\Jobsuche\DigestMailFactory;
use App\Repository\JobRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;

#[AsCommand(name: 'app:jobs:digest', description: 'Schickt eine E-Mail mit allen noch nicht gemeldeten Stellen')]
final class JobsDigestCommand extends Command
{
    public function __construct(
        private readonly JobRepository $jobs,
        private readonly DigestMailFactory $factory,
        private readonly MailerInterface $mailer,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Nur anzeigen, nichts senden und nichts markieren');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $jobs = $this->jobs->findUnnotified();

        if ($jobs === []) {
            $io->success('Nichts Neues.');

            return Command::SUCCESS;
        }

        $email = $this->factory->create($jobs);

        if ($input->getOption('dry-run')) {
            $io->title((string) $email->getSubject());
            $io->writeln((string) $email->getTextBody());

            return Command::SUCCESS;
        }

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $io->error('Mail konnte nicht gesendet werden: '.$e->getMessage());

            return Command::FAILURE;
        }

        foreach ($jobs as $job) {
            $job->markNotified();
        }
        $this->em->flush();

        $io->success(sprintf('%d Stellen per Mail gemeldet.', count($jobs)));

        return Command::SUCCESS;
    }
}