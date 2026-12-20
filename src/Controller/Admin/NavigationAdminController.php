<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\LienNavigation;
use App\Form\LienNavigationType;
use App\Repository\LienNavigationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CRUD des liens de la barre de navigation.
 */
#[Route('/espace-prive/navigation', name: 'app_admin_navigation_')]
class NavigationAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LienNavigationRepository $lienRepository,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(): Response
    {
        return $this->render('admin/navigation/liste.html.twig', [
            'liens' => $this->lienRepository->trouverTous(),
        ]);
    }

    #[Route('/nouveau', name: 'nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $lien = new LienNavigation();
        $formulaire = $this->createForm(LienNavigationType::class, $lien);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $lien->setSlug($this->slugUnique($lien->getLibelle()));
            $lien->setPosition($this->lienRepository->prochainePosition());

            $this->entityManager->persist($lien);
            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_lien_de_navigation_a_ete_ajoute');

            return $this->redirectToRoute('app_admin_navigation_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/navigation/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'lien' => $lien,
            'mode' => 'creation',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] LienNavigation $lien): Response
    {
        $formulaire = $this->createForm(LienNavigationType::class, $lien);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $lien->setSlug($this->slugUnique($lien->getLibelle(), $lien->getId()));

            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_lien_de_navigation_a_ete_modifie');

            return $this->redirectToRoute('app_admin_navigation_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/navigation/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'lien' => $lien,
            'mode' => 'modification',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] LienNavigation $lien): Response
    {
        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_lien_' . $lien->getSlug(), $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_navigation_liste');
        }

        $this->entityManager->remove($lien);
        $this->entityManager->flush();

        $this->addFlash('succes', 'flash.le_lien_de_navigation_a_ete_supprime');

        return $this->redirectToRoute('app_admin_navigation_liste', [], Response::HTTP_SEE_OTHER);
    }

    /** Garantit l'unicité du slug, utilisé dans les URL du back-office. */
    private function slugUnique(string $libelle, ?int $idIgnore = null): string
    {
        $base = LienNavigation::genererSlug($libelle);
        $slug = $base;
        $suffixe = 2;

        while (true) {
            $existant = $this->lienRepository->findOneBy(['slug' => $slug]);
            if ($existant === null || ($idIgnore !== null && $existant->getId() === $idIgnore)) {
                return $slug;
            }

            $slug = $base . '-' . $suffixe;
            ++$suffixe;
        }
    }
}
