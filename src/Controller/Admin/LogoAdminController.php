<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Logo;
use App\Entity\Competence;
use App\Enum\CategorieLogo;
use App\Form\LogoType;
use App\Repository\LogoRepository;
use App\Repository\ReseauSocialRepository;
use App\Entity\ReseauSocial;
use App\Service\EnvoiImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * CRUD des fichiers images du site.
 *
 * Trois catégories : réseaux sociaux, projets et compétences. Chaque fichier
 * est rangé dans le sous-dossier de sa catégorie et les formats acceptés
 * dépendent de celle-ci. Un fichier de la catégorie « compétences » peut être
 * rattaché à un ou plusieurs blocs. Aucune icône n'est codée en dur.
 */
#[Route('/espace-prive/logos', name: 'app_admin_logo_')]
class LogoAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LogoRepository $logoRepository,
        private readonly ReseauSocialRepository $reseauRepository,
        private readonly EnvoiImage $envoiImage,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(Request $request): Response
    {
        // Filtre par catégorie : « reseaux-sociaux » dans l'URL, valeur de
        // l'énumération en base.
        $categorie = CategorieLogo::tryFrom((string) $request->query->get('categorie', ''));

        return $this->render('admin/logos/liste.html.twig', [
            'logos' => $this->logoRepository->trouverParCategorie($categorie),
            'categories' => CategorieLogo::cases(),
            'categorie_active' => $categorie,
            'compteurs' => $this->logoRepository->compterParCategorie(),
        ]);
    }

    #[Route('/nouveau', name: 'nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $logo = new Logo();

        // Catégorie pré-sélectionnée quand on arrive depuis un filtre.
        $categorie = CategorieLogo::tryFrom((string) $request->query->get('categorie', ''));
        if ($categorie !== null) {
            $logo->setCategorie($categorie);
        }

        $formulaire = $this->createForm(LogoType::class, $logo, ['mode' => 'creation']);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            if ($logo->getCategorie() === CategorieLogo::RESEAUX_SOCIAUX && trim((string) $logo->getUrl()) === '') {
                $formulaire->get('url')->addError(new \Symfony\Component\Form\FormError($this->trans('logo_validation.lien_reseau_obligatoire')));

                return $this->render('admin/logos/formulaire.html.twig', [
                    'formulaire' => $formulaire,
                    'logo' => $logo,
                    'mode' => 'creation',
                ], new Response(null, Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            $logo->setFichier($this->enregistrerFichier($logo));
            $logo->setPosition($this->logoRepository->prochainePosition($logo->getCategorie()));
            $logo->setSlug($this->slugUnique($logo->getNom()));

            $this->entityManager->persist($logo);
            $this->synchroniserCompetences($formulaire, $logo);
            $this->synchroniserReseauSocial($logo);
            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_logo_a_ete_ajoute');

            return $this->redirectToRoute('app_admin_logo_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/logos/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'logo' => $logo,
            'mode' => 'creation',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Logo $logo): Response
    {
        $ancienneCategorie = $logo->getCategorie();
        $formulaire = $this->createForm(LogoType::class, $logo, [
            'mode' => 'modification',
            'competences_selectionnees' => $logo->getCompetences()->toArray(),
        ]);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            if ($logo->getCategorie() === CategorieLogo::RESEAUX_SOCIAUX && !$this->urlValide($logo->getUrl())) {
                $formulaire->get('url')->addError(new \Symfony\Component\Form\FormError($this->trans('logo_validation.lien_reseau_invalide')));

                return $this->render('admin/logos/formulaire.html.twig', [
                    'formulaire' => $formulaire,
                    'logo' => $logo,
                    'mode' => 'modification',
                ], new Response(null, Response::HTTP_UNPROCESSABLE_ENTITY));
            }

            // L'ancien fichier peut être dans un autre dossier si la
            // catégorie a changé : on le supprime à son emplacement d'origine.
            $ancienDossier = (string) $request->request->get('ancien_dossier', $logo->getCategorie()->dossier());
            $ancienFichier = $logo->getFichier();

            $nouveauFichier = $this->enregistrerFichier($logo);
            if ($nouveauFichier !== null) {
                // L'ancien fichier est supprimé une fois le nouveau en place.
                $this->envoiImage->supprimer($ancienFichier, $ancienDossier);
                $logo->setFichier($nouveauFichier);
            } elseif ($ancienDossier !== $logo->getCategorie()->dossier()) {
                // Même fichier, nouvelle catégorie : on le déplace.
                $this->deplacerFichier($logo, $ancienFichier, $ancienDossier);
            }

            $logo->setFichierLogo(null);
            if ($ancienneCategorie !== $logo->getCategorie()) {
                $logo->setPosition($this->logoRepository->prochainePosition($logo->getCategorie()));
            }
            $logo->setSlug($this->slugUnique($logo->getNom(), $logo->getId()));
            $this->synchroniserCompetences($formulaire, $logo);
            $this->synchroniserReseauSocial($logo);

            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_logo_a_ete_modifie');

            return $this->redirectToRoute('app_admin_logo_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/logos/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'logo' => $logo,
            'mode' => 'modification',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Logo $logo): Response
    {
        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_logo_' . $logo->getSlug(), $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_logo_liste');
        }

        // Le logo est d'abord retiré des blocs de compétences qui l'utilisent.
        foreach ($logo->getCompetences() as $competence) {
            $competence->retirerLogo($logo);
        }

        if ($logo->getReseauSocial() !== null) {
            $this->entityManager->remove($logo->getReseauSocial());
        }

        $this->envoiImage->supprimer($logo->getFichier(), $logo->getCategorie()->dossier());
        $this->entityManager->remove($logo);
        $this->entityManager->flush();

        $this->addFlash('succes', 'flash.le_logo_a_ete_supprime');

        return $this->redirectToRoute('app_admin_logo_liste', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Garantit l'unicité du slug : un suffixe numérique est ajouté si besoin.
     */
    private function slugUnique(string $nom, ?int $idIgnore = null): string
    {
        $base = Logo::genererSlug($nom);
        $slug = $base;
        $suffixe = 2;

        while (true) {
            $existant = $this->logoRepository->findOneBy(['slug' => $slug]);
            if ($existant === null || ($idIgnore !== null && $existant->getId() === $idIgnore)) {
                return $slug;
            }

            $slug = $base . '-' . $suffixe;
            ++$suffixe;
        }
    }

    /**
     * Déplace le fichier d'un logo vers le dossier de sa nouvelle catégorie,
     * sans renvoyer d'image.
     */
    private function deplacerFichier(Logo $logo, ?string $fichier, string $ancienDossier): void
    {
        if ($fichier === null || $fichier === '') {
            return;
        }

        $racine = (string) $this->getParameter('kernel.project_dir') . '/public/uploads/';
        $source = $racine . $ancienDossier . '/' . $fichier;
        $cible = $racine . $logo->getCategorie()->dossier() . '/' . $fichier;

        if (!is_file($source) || is_file($cible)) {
            return;
        }

        if (!is_dir(dirname($cible))) {
            mkdir(dirname($cible), 0775, true);
        }

        rename($source, $cible);
    }

    private function urlValide(?string $url): bool
    {
        return $url !== null && filter_var(trim($url), FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    private function synchroniserCompetences(\Symfony\Component\Form\FormInterface $formulaire, Logo $logo): void
    {
        $selection = array_values(array_filter((array) $formulaire->get('competences')->getData(), static fn ($element): bool => $element instanceof Competence));
        foreach ($logo->getCompetences()->toArray() as $competence) {
            if (!in_array($competence, $selection, true)) {
                $competence->retirerLogo($logo);
            }
        }
        foreach ($selection as $competence) {
            $competence->ajouterLogo($logo);
        }
    }

    /** Une icône chargée dans Logos est aussi publiée dans la navigation sociale. */
    private function synchroniserReseauSocial(Logo $logo): void
    {
        $reseau = $logo->getReseauSocial();
        if ($logo->getCategorie() !== CategorieLogo::RESEAUX_SOCIAUX) {
            if ($reseau !== null) {
                $reseau->setLogo(null);
                $logo->setReseauSocial(null);
                $this->entityManager->remove($reseau);
            }
            return;
        }

        if ($reseau === null) {
            $reseau = new ReseauSocial();
            $reseau->setPosition($this->reseauRepository->prochainePosition());
            $reseau->setActif(true);
            $this->entityManager->persist($reseau);
        }

        $reseau->setNom($logo->getNom());
        $reseau->setUrl($logo->getUrl());
        $reseau->setLogo($logo);
        $reseau->setSlug($this->slugUniqueReseau($logo->getNom(), $reseau->getId()));
    }

    private function slugUniqueReseau(string $nom, ?int $idIgnore = null): string
    {
        $base = ReseauSocial::genererSlug($nom);
        $slug = $base;
        $suffixe = 2;
        while (true) {
            $existant = $this->reseauRepository->findOneBy(['slug' => $slug]);
            if ($existant === null || ($idIgnore !== null && $existant->getId() === $idIgnore)) {
                return $slug;
            }
            $slug = $base . '-' . $suffixe++;
        }
    }

    /**
     * Enregistre le fichier envoyé et renvoie son nom, ou null si aucun
     * fichier n'a été transmis.
     */
    private function enregistrerFichier(Logo $logo): ?string
    {
        $fichier = $logo->getFichierLogo();
        if ($fichier === null) {
            return null;
        }

        return $this->envoiImage->enregistrer($fichier, $logo->getCategorie()->dossier());
    }
}
