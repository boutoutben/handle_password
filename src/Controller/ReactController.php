<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ReactController extends AbstractController
{
    #[Route('/{path}', name: 'react_app', requirements: ['path' => '^(?!api(?:/|$)).+'], methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('base.html.twig');
    }
}