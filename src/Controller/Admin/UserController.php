<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\UserPasswordManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/users')]
final class UserController extends AbstractController
{
    #[Route('/', name: 'admin_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->findBy([], ['Fullname' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordManager $passwordManager,
    ): Response {
        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $passwordManager->setPlainPassword($user, $form->get('plainPassword')->getData());
            $user->setIsVerified(true);
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Потребителят е добавен.');

            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/user/form.html.twig', [
            'form' => $form->createView(),
            'page_title' => 'Нов потребител',
            'button_label' => 'Добави',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] User $user,
        EntityManagerInterface $entityManager,
        UserPasswordManager $passwordManager,
    ): Response {
        $form = $this->createForm(UserType::class, $user, ['require_password' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            if (is_string($plainPassword) && '' !== $plainPassword) {
                $passwordManager->setPlainPassword($user, $plainPassword);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Потребителят е запазен.');

            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/user/form.html.twig', [
            'form' => $form->createView(),
            'page_title' => 'Редакция на потребител',
            'button_label' => 'Запази',
        ]);
    }

    #[Route('/{id}', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] User $user,
        EntityManagerInterface $entityManager,
    ): Response {
        $currentUser = $this->getUser();
        if ($currentUser instanceof User && $currentUser->getId() === $user->getId()) {
            $this->addFlash('error', 'Не можеш да изтриеш собствения си акаунт.');
        } elseif ($this->isCsrfTokenValid('delete-user' . $user->getId(), $request->request->get('_token'))) {
            if ($currentUser instanceof User) {
                // Organizers are shared by the family, so they outlive the account that created them.
                foreach ($user->getOrganizers()->toArray() as $organizer) {
                    $organizer->setUser($currentUser);
                }
            }

            $entityManager->remove($user);
            $entityManager->flush();
            $this->addFlash('success', 'Потребителят е изтрит.');
        }

        return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
    }
}
