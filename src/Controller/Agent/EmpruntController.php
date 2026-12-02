<?php

namespace App\Controller\Agent;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/agent')]
final class EmpruntController extends AbstractController
{
    #[Route('/reservations', name: 'app_agent_reservations')]
    public function reservations(ReservationRepository $repo): Response
    {
        return $this->render('agent/emprunt/reservations.html.twig', [
            'reservations' => $repo->findBy(['statut' => 'ACTIVE'], ['dateReservation' => 'ASC']),
        ]);
    }

    #[Route('/reservations/{id}/emprunter', name: 'app_agent_emprunter', methods: ['POST'])]
    public function emprunter(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('emprunter' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_agent_reservations');
        }

        // Règle métier : seule une réservation ACTIVE peut devenir un emprunt
        if ($reservation->getStatut() !== 'ACTIVE') {
            $this->addFlash('danger', 'Ce livre n\'est pas réservé : emprunt impossible.');
            return $this->redirectToRoute('app_agent_reservations');
        }

        $now = new \DateTimeImmutable();
        $emprunt = new Emprunt();
        $emprunt->setReservation($reservation);
        $emprunt->setDateEmprunt($now);
        $emprunt->setDateRetourPrevue($now->modify('+14 days'));

        $reservation->setStatut('EMPRUNTEE');

        $em->persist($emprunt);
        $em->flush();

        $this->addFlash('success', 'Emprunt enregistré. Retour prévu le ' . $emprunt->getDateRetourPrevue()->format('d/m/Y') . '.');

        return $this->redirectToRoute('app_agent_emprunts');
    }

    #[Route('/emprunts', name: 'app_agent_emprunts')]
    public function emprunts(EmpruntRepository $repo): Response
    {
        return $this->render('agent/emprunt/emprunts.html.twig', [
            'emprunts' => $repo->findBy([], ['dateEmprunt' => 'DESC']),
        ]);
    }

    #[Route('/emprunts/non-retournes', name: 'app_agent_non_retournes')]
    public function nonRetournes(EmpruntRepository $repo): Response
    {
        return $this->render('agent/emprunt/non_retournes.html.twig', [
            'emprunts' => $repo->findBy(['dateRetourEffective' => null], ['dateRetourPrevue' => 'ASC']),
            'now' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/emprunts/{id}/retour', name: 'app_agent_retour', methods: ['POST'])]
    public function retour(Emprunt $emprunt, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('retour' . $emprunt->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_agent_non_retournes');
        }

        if ($emprunt->getDateRetourEffective() !== null) {
            $this->addFlash('warning', 'Ce livre a déjà été retourné.');
            return $this->redirectToRoute('app_agent_emprunts');
        }

        $emprunt->setDateRetourEffective(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Retour enregistré.');

        return $this->redirectToRoute('app_agent_emprunts');
    }

    #[Route('/utilisateurs', name: 'app_agent_utilisateurs')]
    public function utilisateurs(UtilisateurRepository $repo): Response
    {
        return $this->render('agent/emprunt/utilisateurs.html.twig', [
            'utilisateurs' => $repo->findBy([], ['nom' => 'ASC']),
        ]);
    }
}
