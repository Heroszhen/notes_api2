<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractMainController;
use App\Entity\User;
use App\Form\UserPasswordType;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
final class UserController extends AbstractMainController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    #[Route('', name: 'app_admin_users', methods: ['GET', 'POST'])]
    public function index(): Response
    {
        $users = $this->userRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/edit/{id}', name: 'app_admin_edit_user', defaults: ['id' => null], requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    public function editUser(Request $request, ?string $id): Response
    {
        $isCreated = true;
        if (null === $id) {
            $user = new User();
        } else {
            $user = $this->userRepository->find($id);

            if (!$user instanceof User) {
                return $this->redirectToRoute('app_admin_users');
            }

            $isCreated = false;
        }

        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            if ($isCreated) {
                $user->setPassword(uniqid());
            }

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $this->addFlash('success', 'Enregistré avec succès');

            if (true === $isCreated) {
                return $this->getRedirectionUrl($request, 'app_admin_users');
            }
        }

        return $this->render('admin/user/edit.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/edit/{id}/password', name: 'app_admin_edit_user_password', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    public function editUserPassword(Request $request, string $id): Response
    {
        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_admin_users');
        }

        $form = $this->createForm(UserPasswordType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $hashedPassword = $this->passwordHasher->hashPassword(
                $user,
                $form->get('plainPassword')->getData()
            );
            $user->setPassword($hashedPassword);

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $this->addFlash('success', 'Enregistré avec succès');
        }

        return $this->render('admin/user/password.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/delete/{id}', name: 'app_admin_delete_user', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function deleteUser(Request $request, string $id): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$id, $request->query->getString('_token'))) {
            return $this->json(null, Response::HTTP_FORBIDDEN);
        }

        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            return $this->json(null, Response::HTTP_NOT_FOUND);
        }

        if ($user === $this->getUser()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('app_admin_users');
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return $this->getRedirectionUrl($request, 'app_admin_users');
    }
}
