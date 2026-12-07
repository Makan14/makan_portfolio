<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\MessageContact;
use App\Form\MessageContactType;
use App\Repository\CompetenceRepository;
use App\Repository\ParametreSiteRepository;
use App\Repository\ProjetRepository;
use App\Service\EnvoiEmailContact;
use App\Enum\CategorieProjet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page publique unique du portfolio : accueil, projets, compétences et contact.
 *
 * Le formulaire de contact est affiché sur la même page : en cas d'erreur de
 * validation, la page est renvoyée avec les messages d'erreur en français.
 */
class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ProjetRepository $projetRepository,
        CompetenceRepository $competenceRepository,
        EntityManagerInterface $entityManager,
        EnvoiEmailContact $envoiEmailContact,
        ParametreSiteRepository $parametreSiteRepository,
    ): Response {
        $categorieFiltre = $request->query->get('categorie');
        $categorie = null;
        if (is_string($categorieFiltre) && in_array($categorieFiltre, CategorieProjet::valeurs(), true)) {
            $categorie = CategorieProjet::from($categorieFiltre);
        }

        $projets = $projetRepository->trouverPublies($categorie);

        $message = new MessageContact();
        $formulaire = $this->createForm(MessageContactType::class, $message);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $entityManager->persist($message);
            $entityManager->flush();

            // L'email est envoyé après l'enregistrement : si l'envoi échoue,
            // le message reste consultable dans le back-office.
            $envoye = $envoiEmailContact->envoyer($message);
            $message->setEmailEnvoye($envoye);
            $entityManager->flush();

            $this->addFlash('succes', 'flash.votre_message_a_bien_ete_envoye_une_reponse_vous');

            return $this->redirectToRoute('app_accueil', ['_fragment' => 'contact'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('accueil/index.html.twig', [
            // Contenus modifiables depuis l'espace privé.
            'textes' => $parametreSiteRepository->obtenir(),
            'projets' => $projets,
            'competences' => $competenceRepository->trouverOrdonnees(),
            'categories' => CategorieProjet::cases(),
            'compteurs' => $projetRepository->compterParCategorie(),
            'categorie_active' => $categorie?->value ?? 'tous',
            'formulaire_contact' => $formulaire,
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
