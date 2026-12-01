<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->isGranted('ROLE_AGENT')) {
            return $this->redirectToRoute('app_agent_dashboard');
        }
        if ($this->isGranted('ROLE_ETUDIANT')) {
            return $this->redirectToRoute('app_etudiant_livres');
        }
        return $this->redirectToRoute('app_login');
    }
}
