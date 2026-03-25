<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Repository\CategoryRepository;
use App\Repository\ActivityLogRepository;

class AdminController extends AbstractController
{
    // Dashboard moved to MainDashboardController

    #[Route('/admin/stats-details/{type}', name: 'admin_stats_details')]
    public function statsDetails(
        string $type,
        TicketRepository $ticketRepo,
        UserRepository $userRepo
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = [];
        $template = 'admin/_stats_tickets.html.twig'; 

        switch ($type) {
            case 'total':
                $data = $ticketRepo->findBy([], ['createdAt' => 'DESC']);
                break;
            case 'open':
                $data = $ticketRepo->findBy(['status' => 'open'], ['createdAt' => 'DESC']);
                break;
            case 'closed':
                $data = $ticketRepo->findBy(['status' => 'closed'], ['createdAt' => 'DESC']);
                break;
            case 'users':
                $data = $userRepo->findBy(['isActive' => true]);
                $template = 'admin/_stats_users.html.twig';
                break;
            default:
                throw $this->createNotFoundException('Invalid stats type');
        }

        return $this->render($template, [
            'data' => $data,
            'type' => $type
        ]);
    }
}
