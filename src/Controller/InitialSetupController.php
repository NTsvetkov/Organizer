<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\UserPasswordManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InitialSetupController extends AbstractController
{
    #[Route('/setup', name: 'initial_setup', methods: ['GET', 'POST'])]
    public function setup(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordManager $passwordManager,
    ): Response {
        if ($userRepository->count([]) > 0) {
            throw $this->createNotFoundException();
        }

        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Check again immediately before writing: setup is strictly a one-time action.
            if ($userRepository->count([]) > 0) {
                throw $this->createNotFoundException();
            }

            $passwordManager->setPlainPassword($user, $form->get('plainPassword')->getData());
            $user->setIsVerified(true);
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Първият потребител е създаден. Влез с новите данни.');

            return $this->redirectToRoute('login', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('setup/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
