<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Competence;
use App\Entity\Logo;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le slug et la liste de technologies d'un bloc de compétences.
 */
class CompetenceTest extends TestCase
{
    public function testLeSlugSuitLeTitre(): void
    {
        $competence = new Competence();
        $competence->setTitre('IA et outils');

        self::assertSame('ia-et-outils', $competence->getSlug());
    }

    public function testLesLogosPeuventEtreAjoutesEtRetires(): void
    {
        $competence = new Competence();
        $logo = new Logo();
        $logo->setNom('Symfony');

        $competence->ajouterLogo($logo);
        self::assertCount(1, $competence->getLogos());

        $competence->retirerLogo($logo);
        self::assertCount(0, $competence->getLogos());
    }

    public function testLeSlugDuLogoSuitSonNom(): void
    {
        $logo = new Logo();
        $logo->setNom('Cloud Shell');

        self::assertSame('cloud-shell', $logo->getSlug());
        self::assertNull($logo->getCheminPublic());
    }
}
