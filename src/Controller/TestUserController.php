<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class TestUserController extends AbstractController
{
    #[Route('/create-test-user', name: 'create_test_user')]
    public function createTestUser(
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = new User();
        $user->setEmail('user4@test.com');
        $user->setRoles(['ROLE_ADMIN']);

        $hashedPassword = $passwordHasher->hashPassword(
            $user,
            'admin123'
        );
        $user->setPassword($hashedPassword);

        $em->persist($user);
        $em->flush();

        return new Response('User created successfully');
    }
}