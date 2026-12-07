<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Projet;
use App\Enum\CategorieProjet;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie les comportements automatiques de l'entité Projet.
 */
class ProjetTest extends TestCase
{
    public function testLeSlugEstGenereSansAccentNiMajuscule(): void
    {
        $projet = new Projet();
        $projet->setNom('Application Élégante de Gestion');

        self::assertSame('application-elegante-de-gestion', $projet->getSlug());
    }

    public function testLeSlugNeContientPasDeSeparateursMultiples(): void
    {
        $projet = new Projet();
        $projet->setNom('Portfolio   ///   Makan');

        self::assertSame('portfolio-makan', $projet->getSlug());
    }

    public function testLeProjetEstPublieParDefaut(): void
    {
        $projet = new Projet();

        self::assertTrue($projet->isPublie());
        self::assertSame(CategorieProjet::FULL_STACK, $projet->getCategorie());
    }

    public function testLaDateDeModificationEstRafraichie(): void
    {
        $projet = new Projet();
        $avant = $projet->getDateModification();

        $projet->rafraichirDateModification();

        self::assertGreaterThanOrEqual($avant, $projet->getDateModification());
    }
}
