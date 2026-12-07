<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Isotope;
use App\Entity\Projet;
use App\Repository\IsotopeRepository;
use App\Repository\ProjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Vérifie les requêtes du dépôt des projets sur une base de test.
 */
class ProjetRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private ProjetRepository $projetRepository;
    private IsotopeRepository $isotopeRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $conteneur = self::getContainer();

        $this->entityManager = $conteneur->get(EntityManagerInterface::class);
        $this->projetRepository = $conteneur->get(ProjetRepository::class);
        $this->isotopeRepository = $conteneur->get(IsotopeRepository::class);

        // Tables vides avant chaque test : résultats déterministes.
        $this->entityManager->createQuery('DELETE FROM App\Entity\Projet p')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Isotope c')->execute();
    }

    public function testSeulsLesProjetsPubliesSontRetournes(): void
    {
        $front = $this->creerCategorie('Front end');
        $this->creerProjet('Projet publié', $front, true);
        $this->creerProjet('Projet brouillon', $front, false);
        $this->entityManager->flush();

        $publies = $this->projetRepository->trouverPublies();

        self::assertCount(1, $publies);
        self::assertSame('Projet publié', $publies[0]->getNom());
    }

    public function testLeFiltreParCategorieEstApplique(): void
    {
        $front = $this->creerCategorie('Front end');
        $back = $this->creerCategorie('Back end');
        $this->creerProjet('Un front', $front, true);
        $this->creerProjet('Un back', $back, true);
        $this->entityManager->flush();

        $resultat = $this->projetRepository->trouverPublies($back);

        self::assertCount(1, $resultat);
        self::assertSame('Un back', $resultat[0]->getNom());
        self::assertTrue($resultat[0]->getIsotopes()->contains($back));
    }

    public function testUnProjetPeutAppartenirADeuxCategories(): void
    {
        $front = $this->creerCategorie('Front end');
        $full = $this->creerCategorie('Full Stack');

        $projet = new Projet();
        $projet->setNom('Projet hybride');
        $projet->setSlug('projet-hybride');
        $projet->setDescription('Description de test.');
        $projet->setPublie(true);
        $projet->ajouterIsotope($front);
        $projet->ajouterIsotope($full);
        $this->entityManager->persist($projet);
        $this->entityManager->flush();

        self::assertCount(1, $this->projetRepository->trouverPublies($front));
        self::assertCount(1, $this->projetRepository->trouverPublies($full));
    }

    public function testLesCompteursParCategorieSontExacts(): void
    {
        $front = $this->creerCategorie('Front end');
        $back = $this->creerCategorie('Back end');
        $this->creerProjet('Un front', $front, true);
        $this->creerProjet('Deux fronts', $front, true);
        $this->creerProjet('Un back masqué', $back, false);
        $this->entityManager->flush();

        $compteurs = $this->isotopeRepository->compterProjetsPublies();

        self::assertSame(2, $compteurs[$front->getId()]);
        self::assertSame(0, $compteurs[$back->getId()]);
        self::assertSame(2, $this->projetRepository->compterPublies());
    }

    private function creerCategorie(string $nom): Isotope
    {
        $categorie = new Isotope();
        $categorie->setNom($nom);
        $categorie->setSlug(Isotope::genererSlug($nom));
        $this->entityManager->persist($categorie);

        return $categorie;
    }

    private function creerProjet(string $nom, Isotope $categorie, bool $publie): void
    {
        $projet = new Projet();
        $projet->setNom($nom);
        $projet->setSlug(Projet::genererSlug($nom));
        $projet->setDescription('Description de test.');
        $projet->setPublie($publie);
        $projet->ajouterIsotope($categorie);

        $this->entityManager->persist($projet);
    }
}
