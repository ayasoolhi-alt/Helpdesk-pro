<?php

namespace App\Controller;

use App\Entity\SystemSetting;
use App\Entity\Category; // Added
use App\Entity\ActivityLog; // Added
use App\Form\SystemSettingType;
use App\Form\CategoryType; // Added
use App\Repository\CategoryRepository;
use App\Repository\SystemSettingRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/settings')]
#[IsGranted('ROLE_ADMIN')]
class AdminSettingsController extends AbstractController
{
    #[Route('/categories', name: 'admin_settings_categories')]
    public function categories(Request $request, EntityManagerInterface $em): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            
            // Activity Log
            $log = new ActivityLog();
            $log->setUser($this->getUser());
            $log->setAction('Admin added category: ' . $category->getName());
            $log->setCreatedAt(new \DateTimeImmutable());
            $em->persist($log);
            
            $em->flush();
            
            $this->addFlash('success', 'Catégorie créée avec succès !');
            
            return $this->redirectToRoute('admin_settings_categories');
        }

        $categories = $em->getRepository(Category::class)->findAll();

        return $this->render('admin/settings/categories.html.twig', [
            'categories' => $categories,
            'categoryForm' => $form->createView(),
        ]);
    }

    #[Route('/categories/edit/{id}', name: 'admin_settings_categories_edit', methods: ['POST'])]
    public function editCategory(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $newName = $request->request->get('name');

        if ($newName) {
            $category->setName($newName);
            $entityManager->flush();

            // Log activity
            $log = new ActivityLog();
            $log->setUser($this->getUser());
            $log->setAction("Admin updated category '{$category->getName()}' to '{$newName}'");
            $log->setCreatedAt(new \DateTimeImmutable());
            $entityManager->persist($log);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie modifiée avec succès !');
        } else {
            $this->addFlash('error', 'Le nom de la catégorie ne peut pas être vide.');
        }

        return $this->redirectToRoute('admin_settings_categories');
    }

    #[Route('/categories/delete/{id}', name: 'admin_settings_categories_delete')]
    public function deleteCategory(Category $category, EntityManagerInterface $entityManager): Response
    {
        // Check if category has tickets
        if (count($category->getTickets()) > 0) {
            $this->addFlash('danger', 'Impossible de supprimer cette catégorie car elle contient des tickets.');
            return $this->redirectToRoute('admin_settings_categories');
        }

        $categoryName = $category->getName();
        $entityManager->remove($category);
        
        $log = new ActivityLog();
        $log->setUser($this->getUser());
        $log->setAction("Admin deleted category '{$categoryName}'");
        $log->setCreatedAt(new \DateTimeImmutable());
        $entityManager->persist($log);
        $entityManager->flush();

        $this->addFlash('success', 'Catégorie supprimée avec succès !');

        return $this->redirectToRoute('admin_settings_categories');
    }

    #[Route('/users', name: 'admin_settings_users')]
    public function users(UserRepository $userRepository): Response
    {
        return $this->render('admin/settings/users.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/users/edit-role/{id}', name: 'admin_settings_users_edit_role', methods: ['POST'])]
    public function editUserRole(Request $request, \App\Entity\User $user, EntityManagerInterface $em): Response
    {
        $role = $request->request->get('role');
        
        // Basic validation: ensure role is one of the expected values
        $validRoles = ['ROLE_USER', 'ROLE_ADMIN']; 
        
        if (in_array($role, $validRoles)) {
            // We set the roles array. Note: setRoles wraps it in array_unique but we should set it as an array.
            // If you want to keep existing roles and just add/remove, logic would be different.
            // Based on "dropdown containing ROLE_USER and ROLE_ADMIN", I assume we are SETTING the primary role.
            $user->setRoles([$role]);
            
            // Log activity
            $log = new ActivityLog();
            $log->setUser($this->getUser());
            $log->setAction("Admin updated roles for user '{$user->getEmail()}' to '{$role}'");
            $log->setCreatedAt(new \DateTimeImmutable());
            $em->persist($log);
            
            $em->flush();
            $this->addFlash('success', 'Rôle utilisateur mis à jour avec succès !');
        } else {
            $this->addFlash('error', 'Rôle invalide sélectionné.');
        }

        return $this->redirectToRoute('admin_settings_users');
    }

    #[Route('/users/toggle-status/{id}', name: 'admin_settings_users_toggle_status', methods: ['POST'])]
    public function toggleUserStatus(\App\Entity\User $user, EntityManagerInterface $em): Response
    {
        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Vous ne pouvez pas modifier le statut de votre propre compte.');
            return $this->redirectToRoute('admin_settings_users');
        }

        $newStatus = !$user->isActive();
        $user->setIsActive($newStatus);
        
        $action = $newStatus ? 'reactivated' : 'deactivated';
        $logAction = $newStatus ? 'Admin reactivated user' : 'Admin deactivated user';

        // Log activity
        $log = new ActivityLog();
        $log->setUser($this->getUser());
        $log->setAction("{$logAction} '{$user->getEmail()}'");
        $log->setCreatedAt(new \DateTimeImmutable());
        $em->persist($log);
        
        $em->flush();

        $message = $newStatus ? 'Utilisateur réactivé avec succès !' : 'Utilisateur désactivé avec succès !';
        $this->addFlash('success', $message);

        return $this->redirectToRoute('admin_settings_users');
    }

    #[Route('/logs', name: 'admin_settings_logs')]
    public function logs(EntityManagerInterface $em): Response
    {
        $logs = $em->getRepository(ActivityLog::class)->findBy([], ['createdAt' => 'DESC']);
        
        return $this->render('admin/settings/logs.html.twig', [
            'logs' => $logs,
        ]);
    }
    
    #[Route('/general', name: 'admin_settings_general')]
    public function general(Request $request, SystemSettingRepository $settingsRepo, EntityManagerInterface $em): Response
    {
        // Ensure there is at least one setting row
        $setting = $settingsRepo->findOneBy([]) ?? new SystemSetting();
        
        $form = $this->createForm(SystemSettingType::class, $setting);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $settingsRepo->save($setting, true);
            
            // Log activity
            $log = new ActivityLog();
            $log->setUser($this->getUser());
            $log->setAction('Admin updated general settings');
            $log->setCreatedAt(new \DateTimeImmutable());
            $em->persist($log);
            $em->flush();

            $this->addFlash('success', 'Paramètres mis à jour avec succès !');
            return $this->redirectToRoute('admin_settings_general');
        }

        return $this->render('admin/settings/general.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
