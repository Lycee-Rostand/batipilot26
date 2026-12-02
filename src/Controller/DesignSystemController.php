<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/design-system')]
final class DesignSystemController extends AbstractController
{
    #[Route(name: 'app_design_system_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('design_system/index.html.twig');
    }
}
