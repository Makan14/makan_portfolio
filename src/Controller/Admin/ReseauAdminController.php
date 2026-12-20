<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ReseauSocial;
use App\Form\ReseauSocialType;
use App\Repository\ReseauSocialRepository;
use App\Service\EnvoiImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CRUD des icônes affichées en haut à gauche de l'en-tête.
 *
 * Chaque icône possède son image et son lien : le propriétaire ajoute,
 * modifie et supprime les réseaux qu'il souhaite.
 */
#[Route('/espace-prive/reseaux', name: 'app_admin_reseau_')]
class ReseauAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ReseauSocialRepository $reseauRepository,
        private readonly EnvoiImage $envoiImage,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(): Response
    {
        return $this->render('admin/reseaux/liste.html.twig', [
            'reseaux' => $this->reseauRepository->trouverTous(),
        ]);
    }

    #[Route('/nouveau', name: 'nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $reseau = new ReseauSocial();
        $formulaire = $this->createForm(ReseauSocialType::class, $reseau, ['mode' => 'creation']);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $reseau->setFichier($this->enregistrerIcone($reseau));
            $reseau->setPosition($this->reseauRepository->prochainePosition());
            $reseau->setSlug($this->slugUnique($reseau->getNom()));

            $this->entityManager->persist($reseau);
            $this->entityManager->flush();

            $this->addFlash('succes', 'L\'icône a été ajoutée.');

            return $this->redirectToRoute('app_admin_reseau_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/reseaux/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'reseau' => $reseau,
            'mode' => 'creation',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] ReseauSocial $reseau): Response
    {
        $formulaire = $this->createForm(ReseauSocialType::class, $reseau, ['mode' => 'modification']);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $nouveauFichier = $this->enregistrerIcone($reseau);
            if ($nouveauFichier !== null) {
                $this->envoiImage->supprimer($reseau->getFichier(), (string) $this->getParameter('app.dossier_images_reseaux'));
                $reseau->setFichier($nouveauFichier);
            }
            $reseau->setFichierIcone(null);
            $reseau->setSlug($this->slugUnique($reseau->getNom(), $reseau->getId()));

            $this->entityManager->flush();

            $this->addFlash('succes', 'L\'icône a été modifiée.');

            return $this->redirectToRoute('app_admin_reseau_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/reseaux/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'reseau' => $reseau,
            'mode' => 'modification',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] ReseauSocial $reseau): Response
    {
        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_reseau_' . $reseau->getSlug(), $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_reseau_liste');
        }

        $this->envoiImage->supprimer($reseau->getFichier(), (string) $this->getParameter('app.dossier_images_reseaux'));
        $this->entityManager->remove($reseau);
        $this->entityManager->flush();

        $this->addFlash('succes', 'L\'icône a été supprimée.');

        return $this->redirectToRoute('app_admin_reseau_liste', [], Response::HTTP_SEE_OTHER);
    }

    /** Garantit l'unicité du slug, utilisé dans les URL du back-office. */
    private function slugUnique(string $nom, ?int $idIgnore = null): string
    {
        $base = ReseauSocial::genererSlug($nom);
        $slug = $base;
        $suffixe = 2;

        while (true) {
            $existant = $this->reseauRepository->findOneBy(['slug' => $slug]);
            if ($existant === null || ($idIgnore !== null && $existant->getId() === $idIgnore)) {
                return $slug;
            }

            $slug = $base . '-' . $suffixe;
            ++$suffixe;
        }
    }

    private function enregistrerIcone(ReseauSocial $reseau): ?string
    {
        $fichier = $reseau->getFichierIcone();
        if ($fichier === null) {
            return null;
        }

        return $this->envoiImage->enregistrer($fichier, (string) $this->getParameter('app.dossier_images_reseaux'));
    }
}
