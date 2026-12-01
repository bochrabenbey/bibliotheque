<?php

namespace App\Controller\Agent;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/agent', name: 'app_agent_dashboard')]
    public function index(): Response
    {
        return $this->render('agent/dashboard/index.html.twig');
    }
}