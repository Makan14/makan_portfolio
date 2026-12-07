<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Changement de langue : la locale est mémorisée en session.
 */
class LangueController extends AbstractController
{
    /** Langues disponibles sur le site. */
    public const LANGUES = ['fr', 'en'];

    #[Route('/langue/{locale}', name: 'app_langue', methods: ['GET'])]
    public function changer(string $locale, Request $request): Response
    {
        if (!in_array($locale, self::LANGUES, true)) {
            $locale = 'fr';
        }

        $request->getSession()->set('_locale', $locale);

        // Retour sur la page d'origine, sans boucle de redirection.
        $retour = $request->headers->get('referer');
        if ($retour !== null && str_starts_with($retour, $request->getSchemeAndHttpHost())) {
            return $this->redirect($retour);
        }

        return $this->redirectToRoute('app_accueil');
    }
}
