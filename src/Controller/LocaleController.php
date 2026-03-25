<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class LocaleController extends AbstractController
{
    #[Route('/change-locale/{locale}', name: 'change_locale')]
    public function changeLocale(string $locale, Request $request): Response
    {
        // 1. Store the locale in the session
        // Symfony's default LocaleSubscriber will read this attribute automatically
        $request->getSession()->set('_locale', $locale);

        // 2. Redirect back to the previous page
        return $this->redirect($request->headers->get('referer', $this->generateUrl('ticket_index')));
    }
}
