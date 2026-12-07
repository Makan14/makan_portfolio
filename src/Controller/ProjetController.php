<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Projet;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

/**
 * Pages publiques d'un projet.
 *
 * La fiche s'ouvre dans le même onglet : le visiteur consulte le détail,
 * puis revient au portfolio avec le bouton retour.
 */
class ProjetController extends AbstractController
{
    #[Route('/projets/{slug}', name: 'app_projet_detail', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function detail(#[MapEntity(mapping: ['slug' => 'slug'])] Projet $projet): Response
    {
        // Un projet non publié n'est visible que par le propriétaire connecté.
        if (!$projet->isPublie() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createNotFoundException('Ce projet n\'est pas disponible.');
        }

        return $this->render('projets/detail.html.twig', [
            'projet' => $projet,
        ]);
    }
}
