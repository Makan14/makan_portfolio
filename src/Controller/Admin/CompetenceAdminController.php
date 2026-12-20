<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Competence;
use App\Entity\Logo;
use App\Form\CompetenceType;
use App\Repository\CompetenceRepository;
use App\Repository\LogoRepository;
use App\Service\EnvoiImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

/**
 * CRUD des blocs de compétences.
 *
 * Les URL s'appuient sur le slug du bloc, jamais sur son identifiant.
 */
#[Route('/espace-prive/competences', name: 'app_admin_competence_')]
class CompetenceAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CompetenceRepository $competenceRepository,
        private readonly LogoRepository $logoRepository,
        private readonly EnvoiImage $envoiImage,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(): Response
    {
        return $this->render('admin/competences/liste.html.twig', [
            'competences' => $this->competenceRepository->trouverOrdonnees(),
        ]);
    }

    #[Route('/nouvelle', name: 'nouvelle', methods: ['GET', 'POST'])]
    public function nouvelle(Request $request): Response
    {
        $competence = new Competence();
        $formulaire = $this->createForm(CompetenceType::class, $competence);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $competence->setPosition($this->competenceRepository->prochainePosition());
            $competence->setSlug($this->slugUnique($competence->getTitre()));

            $this->entityManager->persist($competence);
            $this->ajouterLogosEnvoyes($formulaire, $competence);
            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_bloc_de_competences_a_ete_cree');

            return $this->redirectToRoute('app_admin_competence_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/competences/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'competence' => $competence,
            'mode' => 'creation',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/modifier', name: 'modifier', methods: ['GET', 'POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function modifier(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Competence $competence): Response
    {
        $formulaire = $this->createForm(CompetenceType::class, $competence);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $competence->setSlug($this->slugUnique($competence->getTitre(), $competence->getId()));
            $this->ajouterLogosEnvoyes($formulaire, $competence);

            $this->entityManager->flush();

            $this->addFlash('succes', 'flash.le_bloc_de_competences_a_ete_modifie');

            return $this->redirectToRoute('app_admin_competence_liste', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/competences/formulaire.html.twig', [
            'formulaire' => $formulaire,
            'competence' => $competence,
            'mode' => 'modification',
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{slug}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['slug' => 'slug'])] Competence $competence): Response
    {
        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_competence_' . $competence->getSlug(), $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_competence_liste');
        }

        $this->entityManager->remove($competence);
        $this->entityManager->flush();

        $this->addFlash('succes', 'flash.le_bloc_de_competences_a_ete_supprime');

        return $this->redirectToRoute('app_admin_competence_liste', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Crée un logo par fichier envoyé depuis la ligne « Ajouter des logos »
     * et le rattache au bloc en cours.
     *
     * Le nom affiché est déduit du nom du fichier : « symfony-logo.png »
     * devient « Symfony logo », modifiable ensuite depuis le menu Logos.
     */
    private function ajouterLogosEnvoyes(\Symfony\Component\Form\FormInterface $formulaire, Competence $competence): void
    {
        $fichiers = $formulaire->get('fichiersLogos')->getData();
        if ($fichiers === null) {
            return;
        }

        $positionSuivante = $this->logoRepository->prochainePosition(\App\Enum\CategorieLogo::COMPETENCES);
        foreach ((array) $fichiers as $fichier) {
            if ($fichier === null) {
                continue;
            }

            $nom = $this->nomDepuisFichier($fichier->getClientOriginalName());

            $logo = new Logo();
            $logo->setNom($nom);
            $logo->setSlug($this->slugUniqueLogo($nom));
            // Envoi depuis une compétence : le fichier rejoint la catégorie
            // « compétences » de l'écran Logos.
            $logo->setCategorie(\App\Enum\CategorieLogo::COMPETENCES);
            $logo->setFichier($this->envoiImage->enregistrer($fichier, $logo->getCategorie()->dossier()));
            $logo->setPosition($positionSuivante++);

            $this->entityManager->persist($logo);
            $competence->ajouterLogo($logo);
        }
    }

    /** Transforme un nom de fichier en nom affiché lisible. */
    private function nomDepuisFichier(string $nomFichier): string
    {
        $nom = pathinfo($nomFichier, PATHINFO_FILENAME);
        $nom = str_replace(['-', '_'], ' ', $nom);
        $nom = trim(preg_replace('/\s+/', ' ', $nom) ?? '');

        return $nom === '' ? 'Logo' : mb_substr($nom, 0, 60);
    }

    /** Garantit l'unicité du slug du logo créé à la volée. */
    private function slugUniqueLogo(string $nom): string
    {
        $base = Logo::genererSlug($nom);
        $slug = $base;
        $suffixe = 2;

        while ($this->logoRepository->findOneBy(['slug' => $slug]) !== null) {
            $slug = $base . '-' . $suffixe;
            ++$suffixe;
        }

        return $slug;
    }

    private function slugUnique(string $titre, ?int $idIgnore = null): string
    {
        $base = Competence::genererSlug($titre);
        $slug = $base;
        $suffixe = 2;

        while (true) {
            $existant = $this->competenceRepository->findOneBy(['slug' => $slug]);
            if ($existant === null || ($idIgnore !== null && $existant->getId() === $idIgnore)) {
                return $slug;
            }

            $slug = $base . '-' . $suffixe;
            ++$suffixe;
        }
    }
}
