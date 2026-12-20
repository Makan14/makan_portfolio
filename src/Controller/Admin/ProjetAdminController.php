<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Projet;
use App\Form\ProjetType;
use App\Repository\ProjetRepository;
use App\Repository\IsotopeRepository;
use App\Service\EnvoiImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

/**
 * CRUD des projets dans l'espace privé.
 *
 * Les URL utilisent le slug du projet : aucun identifiant numérique visible,
 * et le slug ne permet pas de viser un enregistrement inexistant.
 */
#[Route('/espace-prive/projets', name: 'app_admin_projet_')]
class ProjetAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProjetRepository $projetRepository,
        private readonly IsotopeRepository $isotopeRepository,
        private readonly EnvoiImage $envoiImage,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(Request $request): Response
    {
        $page = max(1, (int) $request->query->get('page', '1'));
        $resultat = $this->projetRepository->paginer($page, (int) $this->getParameter('app.projets_par_page'));

        return $this->render('admin/projets/liste.html.twig', $resultat + [
            'isotopes' => $this->isotopeRepository->trouverOrdonnees(),
            'compteurs_projets' => $this->isotopeRepository->compterProjetsPublies(),
            'compteurs_certifications' => $this->isotopeRepository->compterCertifications(),
        ]);
    }

    #[Route('/nouveau', name: 'nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        // Les isotopes doivent être cochés avant l'enregistrement : le
        // formulaire les transmet sous forme d'identifiants.
        $projet = new Projet();
        $formulaire = $this->createForm(ProjetType::class, $projet);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $this->enregistrerImage($projet);
            $projet->setPosition($this->projetRepository->prochainePosition());
            $projet->setSlug($this->slugUnique($projet->getNom()));

            $this->entityManager->persist($projet);
            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_projet_a_ete_cree');

            return $this->redirectToRoute('app_admin_projet_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/projets/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'projet' => $projet,
            'mode' => 'creation',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Projet $projet): Response
    {
        $formulaire = $this->createForm(ProjetType::class, $projet);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $this->enregistrerImage($projet);
            $projet->setSlug($this->slugUnique($projet->getNom(), $projet->getId()));

            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_projet_a_ete_modifie');

            return $this->redirectToRoute('app_admin_projet_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/projets/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'projet' => $projet,
            'mode' => 'modification',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Projet $projet): Response
    {
        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_projet_' . $projet->getSlug(), $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_projet_liste');
        }

        $this->envoiImage->supprimer($projet->getImage(), (string) $this->getParameter('app.dossier_images_projets'));
        $this->entityManager->remove($projet);
        $this->entityManager->flush();

        $this->addFlash('succes', 'flash.le_projet_a_ete_supprime');

        return $this->redirectToRoute('app_admin_projet_liste', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Enregistre la nouvelle image et remplace l'ancienne si nécessaire.
     */
    private function enregistrerImage(Projet $projet): void
    {
        $fichier = $projet->getFichierImage();
        if ($fichier === null) {
            if ($projet->getLogo() !== null && $projet->getImage() !== null) {
                $this->envoiImage->supprimer($projet->getImage(), (string) $this->getParameter('app.dossier_images_projets'));
                $projet->setImage(null);
            }
            return;
        }

        // Un fichier envoyé directement remplace le logo choisi dans la bibliothèque.
        $projet->setLogo(null);

        $sousDossier = (string) $this->getParameter('app.dossier_images_projets');
        $ancienne = $projet->getImage();
        $nom = $this->envoiImage->enregistrer($fichier, $sousDossier);

        $projet->setImage($nom);
        $projet->setFichierImage(null);

        if ($ancienne !== null) {
            $this->envoiImage->supprimer($ancienne, $sousDossier);
        }
    }

    /**
     * Garantit l'unicité du slug : un suffixe numérique est ajouté si besoin.
     */
    private function slugUnique(string $nom, ?int $idIgnore = null): string
    {
        $base = Projet::genererSlug($nom);
        $slug = $base;
        $suffixe = 2;

        while ($this->projetRepository->slugDejaUtilise($slug, $idIgnore)) {
            $slug = $base . '-' . $suffixe;
            ++$suffixe;
        }

        return $slug;
    }
}
