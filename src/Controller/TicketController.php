<?php

namespace App\Controller;

use App\Entity\Ticket;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class TicketController extends AbstractController
{
    // =======================
    // MY TICKETS (USER)
    // =======================
    #[Route('/tickets', name: 'ticket_index')]
    public function index(
        Request $request,
        TicketRepository $ticketRepository
    ): Response {

        $q      = $request->query->get('q');
        $status = $request->query->get('status');
        $date   = $request->query->get('date');

        $qb = $ticketRepository->createQueryBuilder('t')
            ->where('t.owner = :user')
            ->setParameter('user', $this->getUser())
            ->orderBy('t.createdAt', 'DESC');

        // 🔍 Recherche par ID ou Title
        if (!empty($q)) {
            if (is_numeric($q)) {
                $qb->andWhere('t.id = :id')
                   ->setParameter('id', (int) $q);
            } else {
                $qb->andWhere('t.title LIKE :title')
                   ->setParameter('title', '%' . $q . '%');
            }
        }

        // 🏷️ Filtrage par status
        if (!empty($status)) {
            $qb->andWhere('t.status = :status')
               ->setParameter('status', $status);
        }

        // 📅 Filtrage par date
        if (!empty($date)) {
            $start = $this->getDateStart($date);

            if ($start) {
                $qb->andWhere('t.createdAt >= :start')
                   ->setParameter('start', $start);
            }
        }

        $tickets = $qb->getQuery()->getResult();

        $response = $this->render('ticket/index.html.twig', [
            'tickets' => $tickets,
            'q'       => $q,
            'status'  => $status,
            'date'    => $date,
        ]);

        // 🍪 Cookie (server-side)
        if (!$request->cookies->has('visited_helpdesk')) {
            $cookie = new Cookie('visited_helpdesk', 'true', strtotime('+7 days'));
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    // =======================
    // USERS TICKETS (ADMIN)
    // =======================
    #[Route('/admin/tickets', name: 'admin_users_tickets')]
    public function adminUsersTickets(
        Request $request,
        TicketRepository $ticketRepository
    ): Response {

        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $q      = $request->query->get('q');
        $status = $request->query->get('status');
        $date   = $request->query->get('date');

        $qb = $ticketRepository->createQueryBuilder('t')
            ->where('t.owner != :admin')
            ->setParameter('admin', $this->getUser())
            ->orderBy('t.createdAt', 'DESC');

        // 🔍 Recherche par ID ou Title
        if (!empty($q)) {
            if (is_numeric($q)) {
                $qb->andWhere('t.id = :id')
                   ->setParameter('id', (int) $q);
            } else {
                $qb->andWhere('t.title LIKE :title')
                   ->setParameter('title', '%' . $q . '%');
            }
        }

        // 🏷️ Filtrage par status
        if (!empty($status)) {
            $qb->andWhere('t.status = :status')
               ->setParameter('status', $status);
        }

        // 📅 Filtrage par date
        if (!empty($date)) {
            $start = $this->getDateStart($date);

            if ($start) {
                $qb->andWhere('t.createdAt >= :start')
                   ->setParameter('start', $start);
            }
        }

        $tickets = $qb->getQuery()->getResult();

        return $this->render('ticket/admin_users.html.twig', [
            'tickets' => $tickets,
            'q'       => $q,
            'status'  => $status,
            'date'    => $date,
        ]);
    }

    // =======================
    // CREATE TICKET
    // =======================
    #[Route('/tickets/new', name: 'ticket_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        MailerInterface $mailer
    ): Response {
        $ticket = new Ticket();
        $form = $this->createForm(\App\Form\TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            // Set default values not in form
            $ticket->setStatus('OPEN');
            $ticket->setCreatedAt(new \DateTime());
            $ticket->setOwner($this->getUser());

            /** @var UploadedFile $file */
            $file = $form->get('attachment')->getData();

            if ($file) {
                $newFilename = uniqid() . '.' . $file->guessExtension();

                try {
                    $file->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/tickets',
                        $newFilename
                    );
                } catch (FileException $e) {
                    // Handle exception if needed
                }

                $ticket->setFilename($newFilename);
            }

            $em->persist($ticket);
            $em->flush();

            // 📩 Email confirmation
            $email = (new Email())
                ->from('helpdesk@local.test')
                ->to($this->getUser()->getEmail())
                ->subject('Ticket created')
                ->text("Your ticket '{$ticket->getTitle()}' has been created.");

            $mailer->send($email);

            $this->addFlash('success', 'Your ticket has been created successfully!');

            return $this->redirectToRoute('app_dashboard');
        }

        return $this->render('ticket/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // =======================
    // CHANGE STATUS (ADMIN)
    // =======================
    #[Route('/tickets/{id}/status/{status}', name: 'ticket_change_status')]
    public function changeStatus(
        Ticket $ticket,
        string $status,
        EntityManagerInterface $em
    ): Response {

        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (!in_array($status, ['OPEN', 'IN_PROGRESS', 'CLOSED'])) {
            throw $this->createNotFoundException();
        }

        $ticket->setStatus($status);
        $em->flush();

        return $this->redirectToRoute('admin_users_tickets');
    }

    // =======================
    // EDIT
    // =======================
    #[Route('/tickets/{id}/edit', name: 'ticket_edit')]
    public function edit(
        Ticket $ticket,
        Request $request,
        EntityManagerInterface $em
    ): Response {

        if (
            !$this->isGranted('ROLE_ADMIN') &&
            $ticket->getOwner() !== $this->getUser()
        ) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(\App\Form\TicketType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle file upload if changed
            /** @var UploadedFile $file */
            $file = $form->get('attachment')->getData();

            if ($file) {
                $newFilename = uniqid() . '.' . $file->guessExtension();

                try {
                    $file->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/tickets',
                        $newFilename
                    );
                    $ticket->setFilename($newFilename);
                } catch (FileException $e) {
                    // Handle exception if needed
                }
            }

            $em->flush();

            $this->addFlash('success', 'Ticket updated successfully!');

            return $this->redirectToRoute('ticket_index');
        }

        return $this->render('ticket/edit.html.twig', [
            'ticket' => $ticket,
            'form' => $form->createView(),
        ]);
    }

    // =======================
    // DELETE
    // =======================
    #[Route('/tickets/{id}/delete', name: 'ticket_delete')]
    public function delete(
        Ticket $ticket,
        EntityManagerInterface $em
    ): Response {

        if (
            !$this->isGranted('ROLE_ADMIN') &&
            $ticket->getOwner() !== $this->getUser()
        ) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($ticket);
        $em->flush();

        return $this->redirectToRoute('ticket_index');
    }

    // =======================
    // SHOW
    // =======================
    #[Route('/tickets/{id}', name: 'ticket_show')]
    public function show(Ticket $ticket, Request $request, EntityManagerInterface $em): Response
    {
        if (
            !$this->isGranted('ROLE_ADMIN') &&
            $ticket->getOwner() !== $this->getUser()
        ) {
            throw $this->createAccessDeniedException();
        }

        // Handle Comment Form directly here for easier error handling
        $comment = new \App\Entity\Comment();
        $form = $this->createForm(\App\Form\CommentType::class, $comment);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setTicket($ticket);
            $comment->setAuthor($this->getUser());
            
            $em->persist($comment);
            $em->flush();

            $this->addFlash('success', 'Comment added successfully!');

            return $this->redirectToRoute('ticket_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
            'commentForm' => $form->createView(),
        ]);
    }

    // =======================
    // HELPER: DATE FILTER
    // =======================
    private function getDateStart(string $date): ?\DateTime
    {
        $now = new \DateTime();

        return match ($date) {
            'today' => (clone $now)->setTime(0, 0, 0),
            'week'  => (clone $now)->modify('monday this week')->setTime(0, 0, 0),
            'month' => (clone $now)->modify('first day of this month')->setTime(0, 0, 0),
            'year'  => (clone $now)->modify('first day of january')->setTime(0, 0, 0),
            default => null,
        };
    }
}
