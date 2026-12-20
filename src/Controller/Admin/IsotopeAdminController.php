<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Isotope;
use App\Form\IsotopeType;
use App\Repository\IsotopeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Ajout, renommage et suppression des catégories partagées par les filtres.
 *
 * Un isotope supprimé disparaît des filtres du site ; les projets et certifications
 * qui le portaient restent en ligne et perdent seulement cette étiquette.
 */
#[Route('/espace-prive/isotopes', name: 'app_admin_isotope_')]
class IsotopeAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly IsotopeRepository $isotopeRepository,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(): Response
    {
        // La gestion des isotopes est intégrée aux tableaux projets et certifications.
        return $this->redirectToRoute('app_admin_projet_liste');
    }

    #[Route('/nouvelle', name: 'nouvelle', methods: ['GET', 'POST'])]
    public function nouvelle(Request $request): Response
    {
        $retour = $this->retourAutorise($request->query->get('retour'));
        $isotope = new Isotope();

        $formulaire = $this->createForm(IsotopeType::class, $isotope);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            if ($this->isotopeRepository->nomDejaUtilise($isotope->getNom())) {
                $this->addFlash('erreur', 'flash.cet_isotope_existe_deja');

                return $this->renderFormulaire($formulaire, $isotope, $retour);
            }

            $isotope->setSlug($this->slugUnique($isotope->getNom()));
            $isotope->setPosition($this->isotopeRepository->prochainePosition());

            $this->entityManager->persist($isotope);
            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.l_isotope_a_ete_cree');

            return $this->redirigerVersListe($retour);
        }

        return $this->renderFormulaire($formulaire, $isotope, $retour);
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Isotope $isotope): Response
    {
        $retour = $this->retourAutorise($request->query->get('retour'));
        $formulaire = $this->createForm(IsotopeType::class, $isotope);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            if ($this->isotopeRepository->nomDejaUtilise($isotope->getNom(), $isotope->getId())) {
                $this->addFlash('erreur', 'flash.cet_isotope_existe_deja');

                return $this->renderFormulaire($formulaire, $isotope, $retour);
            }

            // Le slug suit le nom tant qu'aucun projet ne pointe encore dessus.
            $isotope->setSlug($this->slugUnique($isotope->getNom(), $isotope->getId()));

            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.l_isotope_a_ete_modifie');

            return $this->redirigerVersListe($retour);
        }

        return $this->renderFormulaire($formulaire, $isotope, $retour);
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Isotope $isotope): Response
    {
        $retour = $this->retourAutorise($request->query->get('retour'));
        if (!$this->isCsrfTokenValid('supprimer_isotope_' . $isotope->getSlug(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        // Les projets et certifications restent en place et perdent seulement
        // cette étiquette de filtre.
        foreach ($isotope->getProjets()->toArray() as $projet) {
            $projet->retirerIsotope($isotope);
        }
        foreach ($isotope->getCertifications()->toArray() as $certification) {
            $certification->retirerIsotope($isotope);
        }

        $this->entityManager->remove($isotope);
        $this->entityManager->flush();

        $this->addFlash('succes', 'flash.l_isotope_a_ete_supprime');

        return $this->redirigerVersListe($retour);
    }

    private function renderFormulaire(mixed $formulaire, Isotope $isotope, string $retour): Response
    {
        return $this->render('admin/isotopes/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'isotope' => $isotope,
            'mode' => $isotope->getId() === null ? 'creation' : 'modification',
            'retour_isotopes' => $retour,
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }


    private function retourAutorise(mixed $retour): string
    {
        return in_array($retour, ['projets', 'certifications'], true) ? $retour : 'projets';
    }

    private function redirigerVersListe(string $retour): Response
    {
        $route = $retour === 'certifications' ? 'app_admin_certification_liste' : 'app_admin_projet_liste';

        return $this->redirectToRoute($route, ['_fragment' => 'gestion-isotopes'], Response::HTTP_SEE_OTHER);
    }

    /**
     * Slug libre : « data-visualisation », puis « data-visualisation-2 »…
     */
    private function slugUnique(string $nom, ?int $idIgnore = null): string
    {
        $base = Isotope::genererSlug($nom);
        $slug = $base;
        $suffixe = 2;

        while ($this->isotopeRepository->slugDejaUtilise($slug, $idIgnore)) {
            $slug = substr($base, 0, 74) . '-' . $suffixe;
            ++$suffixe;
        }

        return $slug;
    }
}
