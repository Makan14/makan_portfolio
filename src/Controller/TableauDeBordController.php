<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CompetenceRepository;
use App\Repository\MessageContactRepository;
use App\Repository\ProjetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace d'administration du propriétaire.
 *
 * Le chemin est neutre : aucun « /admin » dans les URL.
 */
#[Route('/espace-prive', name: 'app_tableau_de_bord')]
class TableauDeBordController extends AbstractController
{
    #[Route('', name: '', methods: ['GET'])]
    public function index(
        ProjetRepository $projetRepository,
        CompetenceRepository $competenceRepository,
        MessageContactRepository $messageContactRepository,
    ): Response {
        $projets = $projetRepository->findBy([], ['position' => 'ASC', 'dateCreation' => 'DESC']);

        return $this->render('admin/tableau_de_bord.html.twig', [
            'projets' => $projets,
            'competences' => $competenceRepository->trouverOrdonnees(),
            'messages' => $messageContactRepository->trouverRecents(10),
            'messages_non_lus' => $messageContactRepository->compterNonLus(),
        ]);
    }
}
