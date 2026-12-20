<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\MessageContact;
use App\Form\MessageContactType;
use App\Repository\CertificationRepository;
use App\Repository\IsotopeRepository;
use App\Repository\CompetenceRepository;
use App\Repository\ParametreSiteRepository;
use App\Repository\ProjetRepository;
use App\Service\EnvoiEmailContact;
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
        IsotopeRepository $isotopeRepository,
        CertificationRepository $certificationRepository,
    ): Response {
        // Filtres par isotope : la valeur de l'URL est le slug de l'isotope.
        // Un isotope inconnu affiche tout, sans erreur.
        $slugProjets = $request->query->get('isotope');
        $isotopeProjets = is_string($slugProjets) && $slugProjets !== ''
            ? $isotopeRepository->findOneBy(['slug' => $slugProjets])
            : null;

        $projets = $projetRepository->trouverPublies($isotopeProjets);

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

            $this->addFlash('contact_succes', 'flash.message_a_bien_ete_envoye');

            return $this->redirectToRoute('app_accueil', ['_fragment' => 'contact'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('accueil/index.html.twig', [
            // Contenus modifiables depuis l'espace privé.
            'textes' => $parametreSiteRepository->obtenir(),
            'projets' => $projets,
            'competences' => $competenceRepository->trouverOrdonnees(),
            'certifications' => $certificationRepository->trouverAffichees(),
            'compteurs_certifications' => $certificationRepository->compterParIsotope(),
            'total_certifications' => $certificationRepository->compterAffichees(),
            'isotopes' => $isotopeRepository->trouverOrdonnees(),
            'compteurs' => $isotopeRepository->compterProjetsPublies(),
            'total_projets' => $projetRepository->compterPublies(),
            'isotope_actif' => $isotopeProjets?->getSlug() ?? 'tous',
            'formulaire_contact' => $formulaire,
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
