<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

class LanguageController extends AbstractController
{
    #[Route('/language/{_locale}', name: 'change_locale')]
    public function changeLocale(Request $request, string $_locale): RedirectResponse
    {
        $request->getSession()->set('_locale', $_locale);
        return $this->redirect($request->headers->get('referer'));
    }
}