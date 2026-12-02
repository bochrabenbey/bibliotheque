<?php

namespace App\Command;

use App\Repository\LivreRepository;
use App\Service\Controle\FicheLivreVerificateur;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:livres:controler',
    description: 'Contrôle déterministe des fiches de livres',
)]
class LivresControlerCommand extends Command
{
    public function __construct(
        private LivreRepository $livreRepository,
        private FicheLivreVerificateur $verificateur,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $livres = $this->livreRepository->findAll();
        $total = 0;

        $io->text(count($livres) . ' livre(s) examiné(s).');

        foreach ($livres as $livre) {
            foreach ($this->verificateur->verifier($livre) as $a) {
                $io->writeln(sprintf('#%d %s | %s : %s', $livre->getId(), $livre->getTitre(), $a->champ, $a->motif));
                $total++;
            }
        }

        $io->success($total . ' anomalie(s) détectée(s).');

        return Command::SUCCESS;
    }
}