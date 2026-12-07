<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Competence;
use App\Entity\Logo;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Vérifie le CRUD des logos : envoi d'un fichier, modification, suppression
 * et rattachement à un bloc de compétences.
 */
class LogoAdminTest extends WebTestCase
{
    private string $dossierLogos;

    protected function setUp(): void
    {
        parent::setUp();

        // La base de test est réutilisée d'une exécution à l'autre : les
        // enregistrements créés par les tests précédents sont supprimés.
        $client = static::createClient();
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logoTest = $entityManager->getRepository(Logo::class)
            ->createQueryBuilder('l')
            ->select('l.id')
            ->where('l.nom LIKE :debut OR l.nom IN (:noms)')
            ->setParameter('debut', 'Logo de test%')
            ->setParameter('noms', ['Logo à modifier', 'Logo renommé', 'Logo à supprimer', 'Logo suppr 2'])
            ->getQuery()
            ->getArrayResult();

        if ($logoTest !== []) {
            $entityManager->createQuery('DELETE FROM App\Entity\Logo l WHERE l.id IN (:ids)')
                ->setParameter('ids', array_column($logoTest, 'id'))
                ->execute();
        }

        $entityManager->createQuery('DELETE FROM App\Entity\Competence c WHERE c.slug LIKE :slug')
            ->setParameter('slug', 'bloc-lie-%')
            ->execute();

        // Dossier des logos lu depuis la configuration du projet.
        // Les fichiers sont rangés dans le sous-dossier de leur catégorie.
        $this->dossierLogos = $client->getContainer()->getParameter('kernel.project_dir') . '/public/uploads/icones-competences';
        static::ensureKernelShutdown();
    }

    public function testLaPageDesLogosEstProtegee(): void
    {
        $client = static::createClient();
        $client->request('GET', '/espace-prive/logos');

        self::assertResponseRedirects('/connexion');
    }

    public function testUnLogoPeutEtreAjouteAvecSonFichier(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/logos/nouveau');
        $client->submitForm('Ajouter', [
            'logo[categorie]' => 'competences',
            'logo[nom]' => 'Logo de test',
            'logo[fichierLogo]' => $this->fichierTest('logo-test.png'),
            'logo[position]' => '5',
        ]);

        self::assertResponseRedirects('/espace-prive/logos');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $entityManager->getRepository(Logo::class)->findOneBy(['nom' => 'Logo de test']);

        self::assertNotNull($logo);
        self::assertNotNull($logo->getFichier());
        // Le fichier est bien déposé dans public/uploads/logos.
        self::assertFileExists($this->dossierLogos . '/' . $logo->getFichier());

        // Nettoyage : fichier envoyé et enregistrement de test.
        @unlink($this->dossierLogos . '/' . $logo->getFichier());
        $entityManager->remove($logo);
        $entityManager->flush();
    }

    public function testUnLogoPeutEtreModifieSansChangerSonFichier(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $this->creerLogo($entityManager, 'Logo à modifier', 'fichier-existant.png');

        $client->request('GET', '/espace-prive/logos/' . $logo->getSlug() . '/modifier');
        $client->submitForm('Ajouter', [
            'logo[nom]' => 'Logo renommé',
            'logo[position]' => '2',
        ]);

        self::assertResponseRedirects('/espace-prive/logos');

        $entityManager->clear();
        $modifie = $entityManager->getRepository(Logo::class)->find($logo->getId());

        self::assertSame('Logo renommé', $modifie->getNom());
        // Le fichier d'origine est conservé quand aucun nouveau n'est envoyé.
        self::assertSame('fichier-existant.png', $modifie->getFichier());
    }

    public function testLaSuppressionRetireAussiLeLogoDesBlocs(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $this->creerLogo($entityManager, 'Logo à supprimer', 'a-supprimer.png');

        $competence = new Competence();
        $competence->setTitre('Bloc lié');
        $competence->setSlug('bloc-lie-' . uniqid());
        $competence->setDescription('Description du bloc de test.');
        $competence->ajouterLogo($logo);
        $entityManager->persist($competence);
        $entityManager->flush();

        $crawler = $client->request('GET', '/espace-prive/logos');
        $formulaire = $crawler->filter('form[action="/espace-prive/logos/' . $logo->getSlug() . '/supprimer"]')->form();
        $client->submit($formulaire);

        self::assertResponseRedirects('/espace-prive/logos');

        $entityManager->clear();
        self::assertNull($entityManager->getRepository(Logo::class)->find($logo->getId()));

        $bloc = $entityManager->getRepository(Competence::class)->find($competence->getId());
        self::assertCount(0, $bloc->getLogos());
    }

    public function testLesLogosSAffichentSurLaPageDAccueil(): void
    {
        $client = static::createClient();

        // Un logo et un bloc créés pour ce test : aucun dépendance aux fixtures.
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $logo = $this->creerLogo($entityManager, 'Logo affiché', 'logo-affiche.png');

        $competence = new Competence();
        $competence->setTitre('Bloc affiché');
        $competence->setSlug('bloc-affiche-' . uniqid());
        $competence->setDescription('Description du bloc affiché sur la page d\'accueil.');
        $competence->ajouterLogo($logo);
        $entityManager->persist($competence);
        $entityManager->flush();

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('img[src="/uploads/icones-competences/logo-affiche.png"]');
        // Le logo est bien rattaché au bloc affiché sur l'accueil.
        self::assertSelectorExists('.carte-competence__logos img[src="/uploads/icones-competences/logo-affiche.png"]');

        // Nettoyage.
        $entityManager->remove($competence);
        $entityManager->remove($logo);
        $entityManager->flush();
    }

    /**
     * Connecte un administrateur de test.
     */
    private function connecterAdmin(KernelBrowser $client): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();

        $utilisateur = new Utilisateur();
        $utilisateur->setEmail('admin-logos@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1')
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'admin-logos@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);
        $client->followRedirect();
    }

    /**
     * Crée un logo directement en base, sans passer par le formulaire.
     */
    private function creerLogo(EntityManagerInterface $entityManager, string $nom, string $fichier): Logo
    {
        $logo = new Logo();
        // Le suffixe évite toute collision de slug entre deux tests.
        $logo->setNom($nom);
        $logo->setSlug(Logo::genererSlug($nom) . '-' . substr(uniqid(), -4));
        $logo->setFichier($fichier);
        $entityManager->persist($logo);
        $entityManager->flush();

        return $logo;
    }

    /**
     * Prépare un fichier image temporaire pour l'envoi.
     */
    private function fichierTest(string $nom): UploadedFile
    {
        $source = sys_get_temp_dir() . '/' . $nom;
        // Petite image PNG de 1 x 1 pixel.
        file_put_contents($source, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($source, $nom, 'image/png', null, true);
    }
}
