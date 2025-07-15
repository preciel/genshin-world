<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DefaultController extends AbstractController {
    #[Route('/dashboard', name: 'bo_dashboard', methods: ['GET'])]
    public function dashboard(): Response {
        return $this->render('_dashboard/base.html.twig');
    }

    // #[Route('/sandbox', name: 'sandbox', methods: 'GET')]
    // public function sandbox(): Response {
    //     return $this->render('sandbox/sandbox.html.twig');
    // }
}