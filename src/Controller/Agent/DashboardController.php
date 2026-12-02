<?php

namespace App\Controller\Agent;

use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use App\Repository\PropositionCorrectionRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/agent', name: 'app_agent_dashboard')]
    public function index(
        LivreRepository $livres,
        ReservationRepository $reservations,
        EmpruntRepository $emprunts,
        PropositionCorrectionRepository $propositions,
    ): Response {
        $statuts = ['EN_ATTENTE' => 0, 'VALIDEE' => 0, 'REJETEE' => 0];
        $sources = ['REGLE' => 0, 'IA' => 0];

        foreach ($propositions->compterParStatutEtSource() as $ligne) {
            $total = (int) $ligne['total'];
            $statuts[$ligne['statut']] = ($statuts[$ligne['statut']] ?? 0) + $total;
            $sources[$ligne['source']] = ($sources[$ligne['source']] ?? 0) + $total;
        }

        return $this->render('agent/dashboard/index.html.twig', [
            'nbLivres' => $livres->count([]),
            'nbReservationsActives' => $reservations->count(['statut' => 'ACTIVE']),
            'nbNonRetournes' => $emprunts->count(['dateRetourEffective' => null]),
            'statuts' => $statuts,
            'sources' => $sources,
        ]);
    }
}