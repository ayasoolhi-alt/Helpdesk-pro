<?php

namespace App\Controller;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class MailTestController extends AbstractController
{
    #[Route('/test-mail', name: 'test_mail')]
    public function testMail(MailerInterface $mailer): Response
    {
        $email = (new Email())
            ->from('test@helpdesk.local')
            ->to('aya@test.com')
            ->subject('Test MailHog')
            ->text('Email test depuis Symfony');

        $mailer->send($email);

        return new Response('Email envoyé ✔️');
    }
}