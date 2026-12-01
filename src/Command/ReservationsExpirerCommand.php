<?php

namespace App\Command;

use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:reservations:expirer',
    description: 'Expire les réservations non empruntées après 24 h',
)]
class ReservationsExpirerCommand extends Command
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limite = new \DateTimeImmutable('-24 hours');

        $reservations = $this->reservationRepository->createQueryBuilder('r')
            ->where('r.statut = :statut')
            ->andWhere('r.dateReservation < :limite')
            ->setParameter('statut', 'ACTIVE')
            ->setParameter('limite', $limite)
            ->getQuery()
            ->getResult();

        foreach ($reservations as $reservation) {
            $reservation->setStatut('EXPIREE');
        }
        $this->em->flush();

        $io->success(count($reservations) . ' réservation(s) expirée(s).');

        return Command::SUCCESS;
    }
}
