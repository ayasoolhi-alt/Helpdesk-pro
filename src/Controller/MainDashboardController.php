<?php

namespace App\Controller;

use App\Repository\ActivityLogRepository;
use App\Repository\CategoryRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
class MainDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(
        TicketRepository $ticketRepo,
        UserRepository $userRepo,
        CategoryRepository $categoryRepo,
        ActivityLogRepository $logRepo
    ): Response {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // ==========================================
        // 1. ADMIN DASHBOARD
        // ==========================================
        if ($this->isGranted('ROLE_ADMIN')) {
            // Global Stats
            $totalTickets = $ticketRepo->count([]);
            $openTickets = $ticketRepo->count(['status' => 'open']);
            $closedTickets = $ticketRepo->count(['status' => 'closed']);
            $activeUsers = $userRepo->count(['isActive' => true]);

            // Fetch all tickets for charts and calendar
            $tickets = $ticketRepo->findAll();

            // Calendar Events
            $calendarEvents = [];
            foreach ($tickets as $ticket) {
                $color = '#0dcaf0'; // Info/Default
                if ($ticket->getStatus() === 'open') $color = '#ffc107'; // Warning
                if ($ticket->getStatus() === 'closed') $color = '#198754'; // Success

                $calendarEvents[] = [
                    'title' => '#' . $ticket->getId(),
                    'start' => $ticket->getCreatedAt()->format('Y-m-d'),
                    'url' => $this->generateUrl('ticket_show', ['id' => $ticket->getId()]),
                    'backgroundColor' => $color,
                    'borderColor' => $color
                ];
            }

            // Tickets by Category (Bar Chart)
            $ticketsByCategory = [];
            foreach ($tickets as $ticket) {
                $catName = $ticket->getTicketCategory() ? $ticket->getTicketCategory()->getName() : 'Uncategorized';
                if (!isset($ticketsByCategory[$catName])) {
                    $ticketsByCategory[$catName] = 0;
                }
                $ticketsByCategory[$catName]++;
            }

            // Ticket Trend (Last 7 Days)
            $trendData = [];
            $today = new \DateTime();
            for ($i = 6; $i >= 0; $i--) {
                $date = (clone $today)->modify("-$i days")->format('Y-m-d');
                $trendData[$date] = 0;
            }

            foreach ($tickets as $ticket) {
                $date = $ticket->getCreatedAt()->format('Y-m-d');
                if (isset($trendData[$date])) {
                    $trendData[$date]++;
                }
            }

            // Recent Logs & Global Recent Tickets
            $recentLogs = $logRepo->findBy([], ['createdAt' => 'DESC'], 10);
            $recentTickets = $ticketRepo->findBy([], ['createdAt' => 'DESC'], 5);

            return $this->render('admin/home.html.twig', [
                'totalTickets' => $totalTickets,
                'openTickets' => $openTickets,
                'closedTickets' => $closedTickets,
                'activeUsers' => $activeUsers,
                'chartLabels' => array_keys($ticketsByCategory),
                'chartData' => array_values($ticketsByCategory),
                'trendLabels' => array_keys($trendData),
                'trendData' => array_values($trendData),
                'calendarEvents' => json_encode($calendarEvents),
                'recentLogs' => $recentLogs,
                'recentTickets' => $recentTickets
            ]);
        }

        // ==========================================
        // 2. USER DASHBOARD
        // ==========================================
        // Specific User Stats
        $totalTickets = $ticketRepo->count(['owner' => $user]);
        $pendingTickets = $ticketRepo->count(['owner' => $user, 'status' => 'open']);
        $resolvedTickets = $ticketRepo->count(['owner' => $user, 'status' => 'closed']);

        // User's Recent Activity
        $recentTickets = $ticketRepo->findBy(
            ['owner' => $user],
            ['createdAt' => 'DESC'],
            3
        );

        return $this->render('user/dashboard.html.twig', [
            'totalTickets' => $totalTickets,
            'pendingTickets' => $pendingTickets,
            'resolvedTickets' => $resolvedTickets,
            'recentTickets' => $recentTickets
        ]);
    }
}
