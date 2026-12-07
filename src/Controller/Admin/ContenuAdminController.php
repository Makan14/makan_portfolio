<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Form\ParametreSiteType;
use App\Repository\ParametreSiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Modification des textes de la page d'accueil.
 *
 * Une seule fiche de réglages existe : aucun identifiant n'est nécessaire
 * dans l'URL.
 */
#[Route('/espace-prive/textes-accueil', name: 'app_admin_contenu_')]
class ContenuAdminController extends AbstractController
{
    #[Route('', name: 'modifier', methods: ['GET', 'POST'])]
    public function modifier(
        Request $request,
        ParametreSiteRepository $parametreSiteRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $parametre = $parametreSiteRepository->obtenir();
        $formulaire = $this->createForm(ParametreSiteType::class, $parametre);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $entityManager->flush();

            $this->addFlash('succes', 'Les textes de la page d\'accueil ont été enregistrés.');

            return $this->redirectToRoute('app_admin_contenu_modifier', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/contenu/modifier.html.twig', [
            'formulaire' => $formulaire,
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
