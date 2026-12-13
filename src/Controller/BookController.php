<?php

namespace App\Controller;

use App\Entity\Book;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\Persistence\ManagerRegistry;

#[Route(path: '/api/book')]
class BookController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/find', methods: ['GET'])]
    public function find(Request $request, ManagerRegistry $manager): JsonResponse
    {
        return $this->json(
            $manager
                ->getRepository(Book::class)
                ->findDemanded(
                    json_decode(
                        $request->query->get('options'),
                        true
                    )
                )
        );
    }
}
