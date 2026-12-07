<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Projet;
use App\Enum\CategorieProjet;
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

    protected function setUp(): void
    {
        self::bootKernel();
        $conteneur = self::getContainer();

        $this->entityManager = $conteneur->get(EntityManagerInterface::class);
        $this->projetRepository = $conteneur->get(ProjetRepository::class);

        // Table vide avant chaque test : résultats déterministes.
        $this->entityManager->createQuery('DELETE FROM App\Entity\Projet p')->execute();
    }

    public function testSeulsLesProjetsPubliesSontRetournes(): void
    {
        $this->creerProjet('Projet publié', CategorieProjet::FRONT_END, true);
        $this->creerProjet('Projet brouillon', CategorieProjet::FRONT_END, false);
        $this->entityManager->flush();

        $publies = $this->projetRepository->trouverPublies();

        self::assertCount(1, $publies);
        self::assertSame('Projet publié', $publies[0]->getNom());
    }

    public function testLeFiltreParCategorieEstApplique(): void
    {
        $this->creerProjet('Un front', CategorieProjet::FRONT_END, true);
        $this->creerProjet('Un back', CategorieProjet::BACK_END, true);
        $this->entityManager->flush();

        $resultat = $this->projetRepository->trouverPublies(CategorieProjet::BACK_END);

        self::assertCount(1, $resultat);
        self::assertSame(CategorieProjet::BACK_END, $resultat[0]->getCategorie());
    }

    public function testLesCompteursParCategorieSontExacts(): void
    {
        $this->creerProjet('Un front', CategorieProjet::FRONT_END, true);
        $this->creerProjet('Deux fronts', CategorieProjet::FRONT_END, true);
        $this->creerProjet('Un back masqué', CategorieProjet::BACK_END, false);
        $this->entityManager->flush();

        $compteurs = $this->projetRepository->compterParCategorie();

        self::assertSame(2, $compteurs[CategorieProjet::FRONT_END->value]);
        self::assertSame(0, $compteurs[CategorieProjet::BACK_END->value]);
    }

    private function creerProjet(string $nom, CategorieProjet $categorie, bool $publie): void
    {
        $projet = new Projet();
        $projet->setNom($nom);
        $projet->setSlug(Projet::genererSlug($nom));
        $projet->setDescription('Description de test.');
        $projet->setCategorie($categorie);
        $projet->setPublie($publie);

        $this->entityManager->persist($projet);
    }
}
