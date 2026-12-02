<?php

namespace App\Command;

use App\Repository\LivreRepository;
use App\Service\Controle\AnalyseurSemantique;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:ia:tester', description: 'Teste l\'analyse sémantique sur un livre')]
class IaTesterCommand extends Command
{
    public function __construct(
        private LivreRepository $livres,
        private AnalyseurSemantique $analyseur,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('id', InputArgument::REQUIRED, 'Identifiant du livre');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $livre = $this->livres->find((int) $input->getArgument('id'));
        if (!$livre) {
            $io->error('Livre introuvable.');
            return Command::FAILURE;
        }

        try {
            $anomalies = $this->analyseur->analyser($livre);
        } catch (\Throwable $e) {
            $io->error(get_class($e) . ' : ' . $e->getMessage());
            return Command::FAILURE;
        }

        foreach ($anomalies as $a) {
            $io->writeln(sprintf('%s : %s -> %s', $a->champ, $a->motif, $a->valeurProposee ?? '-'));
        }
        $io->success(count($anomalies) . ' anomalie(s) sémantique(s).');

        return Command::SUCCESS;
    }
}
