<?php

namespace App\Controller;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Form\ProfilePasswordType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\Persistence\ManagerRegistry;

#[Route(path: '/api')]
class CoreController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route(path: '/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        return $this->json([
            'id' => $this->getUser()->getId(),
            'username' => $this->getUser()->getUserIdentifier(),
            'roles' => $this->getUser()->getRoles(),
            'branch' => $this->getUser()->getBranch(),
            'isUser' => $this->isGranted('ROLE_USER'),
            'isAdmin' => $this->isGranted('ROLE_ADMIN'),
        ]);
    }

    #[IsGranted('ROLE_USER')]
    #[Route(path: '/password', methods: ['PUT'])]
    public function password(Request $request, UserPasswordHasherInterface $encoder, ManagerRegistry $manager): JsonResponse
    {
        $user = $this->getUser();
        $form = $this->createForm(ProfilePasswordType::class, $user);

        $form->submit(
            json_decode(
                $request->getContent(),
                true
            )
        );
        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword(
                $encoder->hashPassword(
                    $user,
                    $user->getPassword()
                )
            );
            $manager->getManager()->flush();

            return $this->json([
                'id' => $this->getUser()->getId(),
                'username' => $this->getUser()->getUserIdentifier(),
                'roles' => $this->getUser()->getRoles(),
                'branch' => $this->getUser()->getBranch(),
                'isUser' => $this->isGranted('ROLE_USER'),
                'isAdmin' => $this->isGranted('ROLE_ADMIN'),
            ]);
        }

        return $this->json([
                'msg' => 'The password could not be changed!',
        ], 400);
    }
}
