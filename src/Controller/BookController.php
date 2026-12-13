<?php

namespace App\Controller;

use App\Entity\Book;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\Persistence\ManagerRegistry;

#[Route(path: '/api/book')]
class BookController extends AbstractController
{
    /**
     * @Security("is_granted('ROLE_USER')")
     */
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

    /**
     * @Security("is_granted('ROLE_USER') and user.getBranch() === book.getBranch()")
     */
    #[Route(path: '/sell/{id}', methods: ['PUT'])]
    public function sell(Book $book, ManagerRegistry $manager): JsonResponse
    {
        $book->setSold(!$book->getSold());
        $book->setSoldOn(null === $book->getSoldOn() ? new \DateTime() : null);

        $book->setReserved(false);
        $book->setReservedAt(null);
        $book->setReservation(null);

        $manager->getManager()->flush();

        return $this->json($book);
    }

    /**
     * @Security("is_granted('ROLE_USER') and user.getBranch() === book.getBranch()")
     */
    #[Route(path: '/remove/{id}', methods: ['PUT'])]
    public function remove(Book $book, ManagerRegistry $manager): JsonResponse
    {
        $book->setRemoved(!$book->getRemoved());
        $book->setRemovedOn(
            null === $book->getRemovedOn() ? new \DateTime() : null
        );

        $book->setReserved(false);
        $book->setReservedAt(null);

        $manager->getManager()->flush();

        return $this->json($book);
    }

    /**
     * @Security("is_granted('ROLE_USER') and user.getBranch() === book.getBranch()")
     */
    #[Route(path: '/reserve/{id}', methods: ['PUT'])]
    public function reserve(Book $book, ManagerRegistry $manager): JsonResponse
    {
        if ($book->getReserved() && $book->getReservation()) {
            throw new \Error('Can not reserve an already reserved book!', 500);
        }

        $book->setReserved(!$book->getReserved());
        $book->setReservedAt(
            null === $book->getReservedAt() ? new \DateTime() : null
        );
        $manager->getManager()->flush();

        return $this->json($book);
    }

    /**
     * @Security("is_granted('ROLE_ADMIN') and user.getBranch() === book.getBranch()")
     */
    #[Route(path: '/{id}', methods: ['DELETE'])]
    public function delete(Book $book, ManagerRegistry $manager): JsonResponse
    {
        $em = $manager->getManager();
        $em->remove($book);
        $em->flush();

        return $this->json([
            'msg' => 'The book was successfully deleted.',
        ]);
    }
}
