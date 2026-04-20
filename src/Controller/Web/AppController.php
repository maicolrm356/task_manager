<?php

namespace App\Controller\Web;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AppController extends AbstractController
{
    // Catch-all route except API endpoints
    #[Route('/{route}', name: 'app_vue_spa', requirements: ['route' => '^(?!api|build|_profiler|_wdt).*'], defaults: ['route' => ''])]
    public function index(): Response
    {
        return $this->render('base.html.twig');
    }
}
