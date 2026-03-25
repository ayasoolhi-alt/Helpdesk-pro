<?php

namespace App\Controller;

use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class SettingsController extends AbstractController
{
    #[Route('/settings', name: 'user_settings')]
    public function index(Request $request, UserPasswordHasherInterface $passwordHasher, SluggerInterface $slugger, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        
        // 1. Profile Form
        $profileForm = $this->createForm(ProfileType::class, $user, [
            'current_locale' => $request->getLocale(),
        ]);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            // Handle Language Change
            $newLocale = $profileForm->get('language')->getData();
            if ($newLocale !== $request->getLocale()) {
                $request->getSession()->set('_locale', $newLocale);
            }

            /** @var UploadedFile $avatarFile */
            $avatarFile = $profileForm->get('avatar')->getData();

            if ($avatarFile) {
                $originalFilename = pathinfo($avatarFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$avatarFile->guessExtension();

                try {
                    $avatarFile->move(
                        $this->getParameter('avatars_directory'),
                        $newFilename
                    );
                    $user->setAvatar($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'settings.avatar_error');
                }
            }

            $entityManager->flush();
            $this->addFlash('success', 'settings.profile_updated');
            return $this->redirectToRoute('user_settings');
        }

        // 2. Password Form
        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $currentPassword = $passwordForm->get('currentPassword')->getData();
            $newPassword = $passwordForm->get('newPassword')->getData();

            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                // Add error to form manually if needed or rely on constraints
                 $this->addFlash('error', 'settings.current_password_invalid');
            } else {
                $user->setPassword(
                    $passwordHasher->hashPassword($user, $newPassword)
                );
                $entityManager->flush();
                $this->addFlash('success', 'settings.password_updated');
                return $this->redirectToRoute('user_settings');
            }
        }

        // 3. Theme Detection Logic (for passing to view)
        $themePref = $user->getTheme();
        $isDarkMode = false;
        if ($themePref === 'auto') {
            $hour = (int) date('H');
            $isDarkMode = ($hour >= 18 || $hour < 6);
        } else {
            $isDarkMode = ($themePref === 'dark');
        }

        return $this->render('settings/index.html.twig', [
            'profileForm' => $profileForm->createView(),
            'passwordForm' => $passwordForm->createView(),
            'is_dark_mode' => $isDarkMode, // Although we handle this in base template now
        ]);
    }
}
