<?php


namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomepageController extends AbstractController {

    #[Route('/{leftNumber}/{operator}/{rightNumber}', name: 'homepage')]
    public function index(Request $request, $leftNumber, $operator, $rightNumber): Response {
        // $leftNumber = $request->query->get('leftNumber');
        // $rightNumber = $request->query->get('rightNumber');
        // $operator = $request->query->get('operator');

        if($leftNumber === null || $rightNumber === null || $operator === null) {
            return new Response('Missing params');
        }

        if(ctype_digit($leftNumber) === false || ctype_digit($rightNumber) === false) {
            return new Response('Invalid numbers');
        }

        if($operator === 'add') {
            $result = $leftNumber + $rightNumber;
            return new Response($result);
        }

        if($operator === 'sub') {
            $result = $leftNumber - $rightNumber;
            return new Response($result);
        }

        if($operator === 'mult') {
            $result = $leftNumber * $rightNumber;
            return new Response($result);
        }

        if($operator === 'div') {
            if($rightNumber == 0){
                return new Response('Invalid right number for division');
            }

            $result = $leftNumber / $rightNumber;
            return new Response($result);
        }

        return new Response('Wrong operator');
    }
}

?>
