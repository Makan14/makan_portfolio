<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Projet;
use App\Entity\Utilisateur;
use App\Entity\Isotope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Vérifie les URL du back-office : pas de « /admin », pas d'identifiant
 * numérique, et accès réservé au compte connecté.
 */
class AdminTest extends WebTestCase
{
    /**
     * La base de test est réutilisée d'une exécution à l'autre :
     * les projets sont supprimés avant chaque test pour des résultats stables.
     */
    protected function setUp(): void
    {
        $client = static::createClient();
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Projet p')->execute();
        static::ensureKernelShutdown();
    }

    public function testAucuneRouteNeContientAdminNiIdentifiantNumerique(): void
    {
        $client = static::createClient();
        $routeur = $client->getContainer()->get('router');

        foreach ($routeur->getRouteCollection() as $nom => $route) {
            self::assertStringNotContainsString('/admin', $route->getPath(), sprintf('Route %s', $nom));
            self::assertStringNotContainsString('{id}', $route->getPath(), sprintf('Route %s', $nom));
        }
    }

    public function testLesProjetsSOuvrentDansLeMemeOnglet(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $projet = new Projet();
        $projet->setNom('Projet même onglet');
        $projet->setSlug('projet-meme-onglet');
        $projet->setDescription('Description.');
        $projet->setLien('https://exemple.fr/meme-onglet');
        $projet->setPublie(true);
        $entityManager->persist($projet);
        $entityManager->flush();

        $crawler = $client->request('GET', '/');

        // Ni la carte, ni le bouton « Voir le projet » ne déclarent target.
        self::assertCount(0, $crawler->filter('.carte-projet a[target]'));

        // L'image et le bouton mènent à la même adresse : le site du projet.
        self::assertCount(1, $crawler->filter('.carte-projet .bouton-projet[href="https://exemple.fr/meme-onglet"]'));
        // Le projet de test n'a pas d'image : on vérifie le lien, pas la balise img.
        self::assertCount(1, $crawler->filter('.carte-projet__image[href="https://exemple.fr/meme-onglet"]'));
        self::assertCount(1, $crawler->filter('.carte-projet__image-vide'));

        // Le CSS doit neutraliser display: flex pour que les filtres masquent les cartes.
        $css = (string) file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/style.css');
        self::assertStringContainsString('[hidden]', $css);
        self::assertMatchesRegularExpression('/\[hidden\]\s*\{\s*display:\s*none\s*!important;/', $css);
    }

    public function testLesPagesDuBackOfficeRepondentAuCompteConnecte(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        foreach ([
            '/espace-prive',
            '/espace-prive/projets',
            '/espace-prive/projets/nouveau',
            '/espace-prive/competences',
            '/espace-prive/competences/nouvelle',
            '/espace-prive/messages',
            '/espace-prive/compte',
        ] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful(sprintf('URL %s', $url));
        }
    }

    public function testUnProjetPeutEtreCreePuisSupprime(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/projets/nouveau');
        self::assertSelectorNotExists('input[name="projet[position]"]');
        $client->submitForm('Ajouter', [
            'projet[nom]' => 'Projet de test',
            'projet[description]' => 'Description du projet de test.',
            'projet[lien]' => 'https://exemple.fr/projet-de-test',
        ]);

        self::assertResponseRedirects('/espace-prive/projets');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $projet = $entityManager->getRepository(Projet::class)->findOneBy(['slug' => 'projet-de-test']);
        self::assertNotNull($projet);
        self::assertSame('Projet de test', $projet->getNom());
        self::assertGreaterThan(0, $projet->getPosition(), 'La position du nouveau projet doit être attribuée automatiquement.');

        // Le jeton est lu dans le formulaire de suppression de ce projet.
        $crawler = $client->request('GET', '/espace-prive/projets');
        $formulaire = $crawler->filter('form[action="/espace-prive/projets/' . $projet->getSlug() . '/supprimer"]')->form();

        $client->submit($formulaire);

        self::assertResponseRedirects('/espace-prive/projets');
        $entityManager->clear();
        self::assertNull($entityManager->getRepository(Projet::class)->findOneBy(['slug' => 'projet-de-test']));
    }

    public function testUneSuppressionSansJetonEstRefusee(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $projet = new Projet();
        $projet->setNom('Projet protégé');
        $projet->setSlug('projet-protege');
        $projet->setDescription('Description.');
        $entityManager->persist($projet);
        $entityManager->flush();

        $client->request('POST', '/espace-prive/projets/projet-protege/supprimer', ['_token' => 'invalide']);

        self::assertResponseRedirects('/espace-prive/projets');
        $entityManager->clear();
        self::assertNotNull($entityManager->getRepository(Projet::class)->findOneBy(['slug' => 'projet-protege']));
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
        $utilisateur->setEmail('admin-test@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1')
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'admin-test@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);
        $client->followRedirect();
    }
}
