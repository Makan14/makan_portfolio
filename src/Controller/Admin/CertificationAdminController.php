<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Certification;
use App\Form\CertificationType;
use App\Repository\CertificationRepository;
use App\Repository\IsotopeRepository;
use App\Service\EnvoiImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Gestion des diplômes et certifications du portfolio. */
#[Route('/espace-prive/diplomes', name: 'app_admin_certification_')]
class CertificationAdminController extends AbstractController
{
    private const DOSSIER_IMAGES = 'diplomes';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CertificationRepository $certificationRepository,
        private readonly IsotopeRepository $isotopeRepository,
        private readonly EnvoiImage $envoiImage,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(): Response
    {
        return $this->render('admin/certifications/liste.html.twig', [
            'certifications' => $this->certificationRepository->trouverTous(),
            'isotopes' => $this->isotopeRepository->trouverOrdonnees(),
            'compteurs_projets' => $this->isotopeRepository->compterProjetsPublies(),
            'compteurs_certifications' => $this->isotopeRepository->compterCertifications(),
        ]);
    }

    #[Route('/nouveau', name: 'nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $certification = new Certification();
        $formulaire = $this->createForm(CertificationType::class, $certification, ['mode' => 'creation']);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $fichier = $certification->getFichierImage();
            if ($fichier === null) {
                throw $this->createNotFoundException();
            }
            $certification->setImage($this->envoiImage->enregistrer($fichier, self::DOSSIER_IMAGES));
            $certification->setFichierImage(null);
            $certification->setPosition($this->certificationRepository->prochainePosition());
            $certification->setPublie(true);
            $certification->setSlug($this->slugUnique($certification->getTitre()));

            $this->entityManager->persist($certification);
            $this->entityManager->flush();
            $this->addFlash('succes', 'flash.le_diplome_a_ete_ajoute');
            return $this->redirectToRoute('app_admin_certification_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->afficherFormulaire($formulaire, $certification, 'creation');
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Certification $certification): Response
    {
        $formulaire = $this->createForm(CertificationType::class, $certification, ['mode' => 'modification']);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $nouveauFichier = $certification->getFichierImage();
            if ($nouveauFichier !== null) {
                $ancienFichier = $certification->getImage();
                $certification->setImage($this->envoiImage->enregistrer($nouveauFichier, self::DOSSIER_IMAGES));
                $this->envoiImage->supprimer($ancienFichier, self::DOSSIER_IMAGES);
            }
            $certification->setFichierImage(null);
            $certification->setPublie(true);
            $certification->setSlug($this->slugUnique($certification->getTitre(), $certification->getId()));
            $this->entityManager->flush();
            $this->addFlash('succes', 'flash.le_diplome_a_ete_modifie');
            return $this->redirectToRoute('app_admin_certification_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->afficherFormulaire($formulaire, $certification, 'modification');
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Certification $certification): Response
    {
        if (!$this->isCsrfTokenValid('supprimer_certification_' . $certification->getSlug(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');
            return $this->redirectToRoute('app_admin_certification_liste');
        }

        $this->envoiImage->supprimer($certification->getImage(), self::DOSSIER_IMAGES);
        foreach ($certification->getIsotopes()->toArray() as $isotope) {
            $certification->retirerIsotope($isotope);
        }
        $this->entityManager->remove($certification);
        $this->entityManager->flush();
        $this->addFlash('succes', 'flash.le_diplome_a_ete_supprime');
        return $this->redirectToRoute('app_admin_certification_liste', [], Response::HTTP_SEE_OTHER);
    }

    private function afficherFormulaire(mixed $formulaire, Certification $certification, string $mode): Response
    {
        return $this->render('admin/certifications/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'certification' => $certification,
            'mode' => $mode,
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    private function slugUnique(string $titre, ?int $idIgnore = null): string
    {
        $base = Certification::genererSlug($titre);
        $slug = $base;
        $suffixe = 2;
        while ($this->certificationRepository->slugDejaUtilise($slug, $idIgnore)) {
            $slug = $base . '-' . $suffixe++;
        }
        return $slug;
    }
}
