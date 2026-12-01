<?php

namespace App\Controller\Etudiant;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use App\Repository\LivreRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
final class LivreController extends AbstractController
{
    #[Route('/livres', name: 'app_etudiant_livres')]
    public function index(
        Request $request,
        LivreRepository $livreRepository,
        CategorieRepository $categorieRepository,
        AuteurRepository $auteurRepository,
        EditeurRepository $editeurRepository,
        PaginatorInterface $paginator,
    ): Response {
        $qb = $livreRepository->searchQueryBuilder(
            $request->query->get('q'),
            $request->query->getInt('categorie') ?: null,
            $request->query->getInt('auteur') ?: null,
            $request->query->getInt('editeur') ?: null,
        );

        $livres = $paginator->paginate($qb, $request->query->getInt('page', 1), 10);

        return $this->render('etudiant/livre/index.html.twig', [
            'livres' => $livres,
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'auteurs' => $auteurRepository->findBy([], ['nom' => 'ASC']),
            'editeurs' => $editeurRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/livres/{id}/reserver', name: 'app_etudiant_reserver', methods: ['POST'])]
    public function reserver(
        Livre $livre,
        Request $request,
        EntityManagerInterface $em,
        ReservationRepository $reservationRepository,
    ): Response {
        if (!$this->isCsrfTokenValid('reserver'.$livre->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_etudiant_livres');
        }

        $user = $this->getUser();

        $dejaReserve = $reservationRepository->findOneBy([
            'utilisateur' => $user,
            'livre' => $livre,
            'statut' => 'ACTIVE',
        ]);
        if ($dejaReserve) {
            $this->addFlash('warning', 'Vous avez déjà réservé ce livre.');
            return $this->redirectToRoute('app_etudiant_livres');
        }

        $reservation = new Reservation();
        $reservation->setUtilisateur($user);
        $reservation->setLivre($livre);
        $reservation->setDateReservation(new \DateTimeImmutable());
        $reservation->setStatut('ACTIVE');

        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'Livre réservé. Présentez-vous à la bibliothèque dans les 24 h.');

        return $this->redirectToRoute('app_etudiant_livres');
    }

    #[Route('/reservations', name: 'app_etudiant_reservations')]
    public function mesReservations(ReservationRepository $reservationRepository): Response
    {
        return $this->render('etudiant/livre/reservations.html.twig', [
            'reservations' => $reservationRepository->findBy(
                ['utilisateur' => $this->getUser()],
                ['dateReservation' => 'DESC'],
            ),
        ]);
    }
}
