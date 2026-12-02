<?php

namespace App\Controller\Agent;

use App\Entity\PropositionCorrection;
use App\Repository\LivreRepository;
use App\Repository\PropositionCorrectionRepository;
use App\Service\Controle\ControleurFiches;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/agent/controle')]
final class ControleFichesController extends AbstractController
{
    #[Route('', name: 'app_agent_controle')]
    public function index(PropositionCorrectionRepository $repo): Response
    {
        return $this->render('agent/controle/index.html.twig', [
            'propositions' => $repo->findBy(['statut' => 'EN_ATTENTE'], ['livre' => 'ASC', 'id' => 'ASC']),
        ]);
    }

    #[Route('/lancer', name: 'app_agent_controle_lancer', methods: ['POST'])]
    public function lancer(Request $request, LivreRepository $livres, ControleurFiches $controleur): Response
    {
        if (!$this->isCsrfTokenValid('controle_lancer', $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_agent_controle');
        }

                $avecIa = $request->getPayload()->getBoolean('avec_ia');
        $total = 0;
        foreach ($livres->findAll() as $livre) {
            $total += $controleur->controler($livre, $avecIa);
        }

        $this->addFlash('success', $total . ' nouvelle(s) proposition(s) créée(s).');

        return $this->redirectToRoute('app_agent_controle');
    }

    #[Route('/{id}/valider', name: 'app_agent_controle_valider', methods: ['POST'])]
    public function valider(PropositionCorrection $p, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('valider' . $p->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_agent_controle');
        }

        // Applique la valeur proposée uniquement si l'agent en a saisi/validé une
        $valeur = trim($request->getPayload()->getString('valeur', (string) $p->getValeurProposee()));
        $livre = $p->getLivre();

        if ($valeur !== '') {
            match ($p->getChamp()) {
                'titre' => $livre->setTitre($valeur),
                'isbn' => $livre->setIsbn($valeur),
                'resume' => $livre->setResume($valeur),
                'langue' => $livre->setLangue($valeur),
                'anneePublication' => $livre->setAnneePublication((int) $valeur),
                'nbPages' => $livre->setNbPages((int) $valeur),
                'nbExemplaires' => $livre->setNbExemplaires((int) $valeur),
                default => null, // editeur, auteurs : à corriger via le formulaire du livre
            };
            $p->setValeurProposee($valeur);
        }

        $p->setStatut('VALIDEE');
        $em->flush();

        $this->addFlash('success', 'Proposition validée.');

        return $this->redirectToRoute('app_agent_controle');
    }

    #[Route('/{id}/rejeter', name: 'app_agent_controle_rejeter', methods: ['POST'])]
    public function rejeter(PropositionCorrection $p, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('rejeter' . $p->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_agent_controle');
        }

        $p->setStatut('REJETEE');
        $em->flush();

        $this->addFlash('success', 'Proposition rejetée.');

        return $this->redirectToRoute('app_agent_controle');
    }
}