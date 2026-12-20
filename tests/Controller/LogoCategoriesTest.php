<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Logo;
use App\Entity\Utilisateur;
use App\Enum\CategorieLogo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Vérifie les trois catégories de l'écran Logos : filtre, dossier de
 * destination et formats acceptés propres à chaque partie du site.
 */
class LogoCategoriesTest extends WebTestCase
{
    private string $racine;

    protected function setUp(): void
    {
        parent::setUp();

        $client = static::createClient();
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Logo l WHERE l.nom LIKE :nom')
            ->setParameter('nom', 'Fichier test%')
            ->execute();

        $this->racine = $client->getContainer()->getParameter('kernel.project_dir') . '/public/uploads/';
        static::ensureKernelShutdown();
    }

    public function testLesTroisCategoriesSontProposees(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/logos');

        self::assertResponseIsSuccessful();
        foreach (['reseaux_sociaux', 'projets', 'competences'] as $categorie) {
            self::assertSelectorExists('.filtres-categories a[href="/espace-prive/logos?categorie=' . $categorie . '"]');
        }
    }

    public function testLeFiltreNeMontreQueLaCategorieChoisie(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $icone = $this->creerLogo($entityManager, 'Fichier test icone', CategorieLogo::RESEAUX_SOCIAUX);
        $logo = $this->creerLogo($entityManager, 'Fichier test logo', CategorieLogo::COMPETENCES);

        $client->request('GET', '/espace-prive/logos?categorie=reseaux_sociaux');
        self::assertSelectorTextContains('.grille-logos', 'Fichier test icone');
        self::assertSelectorTextNotContains('.grille-logos', 'Fichier test logo');

        // Nettoyage (entités rechargées : la requête a fermé le gestionnaire).
        $this->supprimer($entityManager, $icone->getId(), $logo->getId());
    }

    public function testUnFichierEstRangeDansLeDossierDeSaCategorie(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/logos/nouveau');
        $client->submitForm('Ajouter', [
            'logo[categorie]' => 'reseaux_sociaux',
            'logo[nom]' => 'Fichier test reseau',
            'logo[url]' => 'https://facebook.com/exemple',
            'logo[fichierLogo]' => $this->fichier('Fichier test reseau.png', 'image/png', $this->png()),
        ]);

        self::assertResponseRedirects('/espace-prive/logos');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $entityManager->getRepository(Logo::class)->findOneBy(['nom' => 'Fichier test reseau']);

        self::assertNotNull($logo);
        self::assertSame(CategorieLogo::RESEAUX_SOCIAUX, $logo->getCategorie());
        // Le fichier est déposé dans public/uploads/icones-reseaux.
        self::assertFileExists($this->racine . 'icones-reseaux/' . $logo->getFichier());
        self::assertStringStartsWith('uploads/icones-reseaux/', (string) $logo->getCheminPublic());

        @unlink($this->racine . 'icones-reseaux/' . $logo->getFichier());
        $this->supprimer($entityManager, $logo->getId());
    }

    public function testLePdfEstRefusePourUneIconeDeReseauMaisAcceptePourUnProjet(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/logos/nouveau');
        $client->submitForm('Ajouter', [
            'logo[categorie]' => 'reseaux_sociaux',
            'logo[nom]' => 'Fichier test pdf reseau',
            'logo[fichierLogo]' => $this->fichier('icone.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n"),
        ]);

        // Refusé : le formulaire reste affiché avec son message d'erreur.
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.bloc-erreurs li');

        $client->request('GET', '/espace-prive/logos/nouveau');
        $client->submitForm('Ajouter', [
            'logo[categorie]' => 'projets',
            'logo[nom]' => 'Fichier test pdf projet',
            'logo[fichierLogo]' => $this->fichier('apercu.pdf', 'application/pdf', "%PDF-1.4\n%%EOF\n"),
        ]);

        self::assertResponseRedirects('/espace-prive/logos');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $entityManager->getRepository(Logo::class)->findOneBy(['nom' => 'Fichier test pdf projet']);

        self::assertNotNull($logo);
        self::assertFileExists($this->racine . 'icones-projets/' . $logo->getFichier());

        // Un PDF n'est pas affiché en image : la liste montre un repère.
        $client->request('GET', '/espace-prive/logos?categorie=projets');
        self::assertSelectorExists('.carte-logo__fichier');

        @unlink($this->racine . 'icones-projets/' . $logo->getFichier());
        $this->supprimer($entityManager, $logo->getId());
    }

    public function testChangerDeCategorieDeplaceLeFichier(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        // Fichier déposé à la main dans le dossier « compétences ».
        $fichier = 'fichier-test-deplace-' . uniqid() . '.png';
        if (!is_dir($this->racine . 'icones-competences')) {
            mkdir($this->racine . 'icones-competences', 0775, true);
        }
        file_put_contents($this->racine . 'icones-competences/' . $fichier, $this->png());

        $logo = new Logo();
        $logo->setNom('Fichier test deplace');
        $logo->setSlug('fichier-test-deplace-' . uniqid());
        $logo->setFichier($fichier);
        $logo->setCategorie(CategorieLogo::COMPETENCES);
        $entityManager->persist($logo);
        $entityManager->flush();

        $client->request('GET', '/espace-prive/logos/' . $logo->getSlug() . '/modifier');
        $client->submitForm('Modifier', [
            'logo[categorie]' => 'projets',
            'logo[nom]' => 'Fichier test deplace',
        ]);

        self::assertResponseRedirects('/espace-prive/logos');

        // Même fichier, nouveau dossier.
        self::assertFileExists($this->racine . 'icones-projets/' . $fichier);
        self::assertFileDoesNotExist($this->racine . 'icones-competences/' . $fichier);

        $entityManager->clear();
        $modifie = $entityManager->getRepository(Logo::class)->find($logo->getId());
        self::assertSame(CategorieLogo::PROJETS, $modifie->getCategorie());

        @unlink($this->racine . 'icones-projets/' . $fichier);
        $this->supprimer($entityManager, $modifie->getId());
    }

    public function testUnLogoSocialAjouteDepuisLogosEstPublieDansEntete(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $client->request('GET', '/espace-prive/logos/nouveau');
        self::assertSelectorNotExists('input[name="logo[position]"]');
        $client->submitForm('Ajouter', [
            'logo[categorie]' => 'reseaux_sociaux',
            'logo[nom]' => 'Fichier test Facebook',
            'logo[url]' => 'https://facebook.com/makan-test',
            'logo[fichierLogo]' => $this->fichier('facebook-test.png', 'image/png', $this->png()),
        ]);

        self::assertResponseRedirects('/espace-prive/logos');
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $entityManager->getRepository(Logo::class)->findOneBy(['nom' => 'Fichier test Facebook']);
        self::assertNotNull($logo);
        self::assertNotNull($logo->getReseauSocial());
        self::assertSame('https://facebook.com/makan-test', $logo->getReseauSocial()->getUrl());
        self::assertGreaterThanOrEqual(1, $logo->getPosition());

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.entete__reseaux a[href="https://facebook.com/makan-test"] img');

        $logoId = $logo->getId();
        $entityManager->clear();
        $logo = $entityManager->getRepository(Logo::class)->find($logoId);
        $fichier = $logo?->getFichier();
        if ($logo !== null) {
            if ($logo->getReseauSocial() !== null) {
                $entityManager->remove($logo->getReseauSocial());
            }
            $entityManager->remove($logo);
            $entityManager->flush();
        }
        if ($fichier !== null) {
            @unlink($this->racine . 'icones-reseaux/' . $fichier);
        }
    }

    /** Supprime des fichiers de test par identifiant. */
    private function supprimer(EntityManagerInterface $entityManager, int ...$identifiants): void
    {
        $entityManager->clear();
        foreach ($identifiants as $identifiant) {
            $logo = $entityManager->getRepository(Logo::class)->find($identifiant);
            if ($logo !== null) {
                $entityManager->remove($logo);
            }
        }
        $entityManager->flush();
    }

    private function creerLogo(EntityManagerInterface $entityManager, string $nom, CategorieLogo $categorie): Logo
    {
        $logo = new Logo();
        $logo->setNom($nom);
        $logo->setSlug('fichier-test-' . uniqid());
        $logo->setCategorie($categorie);
        $entityManager->persist($logo);
        $entityManager->flush();

        return $logo;
    }

    private function connecterAdmin(KernelBrowser $client): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();

        $utilisateur = new Utilisateur();
        $utilisateur->setEmail('admin-categories@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1')
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'admin-categories@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);
        $client->followRedirect();
    }

    private function fichier(string $nom, string $type, string $contenu): UploadedFile
    {
        $chemin = sys_get_temp_dir() . '/' . md5($nom) . '-' . substr($nom, -4);
        file_put_contents($chemin, $contenu);

        return new UploadedFile($chemin, $nom, $type, null, true);
    }

    private function png(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
    }
}
