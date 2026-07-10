<?php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

class HelloController extends AbstractController
{
    #[Route('/hello-world', name: 'hello_world', methods:['GET'])]
    public function helloWorld(): Response
    {
        return $this->render('hello.html.twig', [
            'name' => 'Mr Mxyztplk',
        ]);
    }
}
