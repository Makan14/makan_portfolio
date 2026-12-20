<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Vérifie les règles du compte administrateur unique.
 */
class SecuriteControllerTest extends WebTestCase
{
    public function testLInscriptionCreeLeComptePuisPermetDeSeConnecter(): void
    {
        $client = static::createClient();
        $this->viderLesComptes($client);

        // Aucun compte : la page d'inscription est accessible.
        $client->request('GET', '/inscription');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.carte-formulaire__titre', 'Créer le compte administrateur');

        $client->submitForm('Créer le compte', [
            'inscription[email]' => 'makan@portfolio.local',
            'inscription[motDePasseEnClair][first]' => 'MonMotDePasse2026',
            'inscription[motDePasseEnClair][second]' => 'MonMotDePasse2026',
        ]);

        self::assertResponseRedirects('/connexion');

        // Le compte existe en base et l'inscription se referme.
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        self::assertNotNull($entityManager->getRepository(Utilisateur::class)->findOneBy(['email' => 'makan@portfolio.local']));

        $client->request('GET', '/inscription');
        self::assertResponseRedirects('/connexion');

        // Le compte créé permet d'accéder à l'espace privé.
        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'makan@portfolio.local',
            '_password' => 'MonMotDePasse2026',
        ]);

        self::assertResponseRedirects('/espace-prive');
    }

    public function testUnMotDePasseTropCourtEstRefuse(): void
    {
        $client = static::createClient();
        $this->viderLesComptes($client);

        $client->request('GET', '/inscription');
        $client->submitForm('Créer le compte', [
            'inscription[email]' => 'court@portfolio.local',
            'inscription[motDePasseEnClair][first]' => 'court',
            'inscription[motDePasseEnClair][second]' => 'court',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString(
            'Le mot de passe doit contenir au moins 10 caractères.',
            (string) $client->getResponse()->getContent()
        );

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        self::assertNull($entityManager->getRepository(Utilisateur::class)->findOneBy(['email' => 'court@portfolio.local']));
    }

    /**
     * Supprime tous les comptes : chaque test part d'une base sans compte.
     */
    private function viderLesComptes(KernelBrowser $client): void
    {
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();
    }

    public function testLEspacePriveRedirigeUnVisiteurAnonyme(): void
    {
        $client = static::createClient();
        $client->request('GET', '/espace-prive');

        self::assertResponseRedirects('/connexion');
    }

    public function testLInscriptionEstFermeeDesQuUnCompteExiste(): void
    {
        $client = static::createClient();
        $this->creerCompte($client);

        $client->request('GET', '/inscription');

        self::assertResponseRedirects('/connexion');
    }

    public function testUnComptePeutSeConnecterEtSeDeconnecter(): void
    {
        $client = static::createClient();
        $this->creerCompte($client, 'proprietaire@portfolio.local', 'MotDePasseTest1');

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'proprietaire@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);

        self::assertResponseRedirects('/espace-prive');
        $client->followRedirect();
        self::assertSelectorNotExists('.entete__lien-prive');

        // L'accès reste possible par l'adresse directe, sans bouton public.
        $client->request('GET', '/connexion');
        self::assertResponseRedirects('/espace-prive');

        $client->request('GET', '/deconnexion');
        $client->followRedirect();
        self::assertSelectorNotExists('.entete__lien-prive');
    }

    public function testUnMotDePasseIncorrectEstRefuse(): void
    {
        $client = static::createClient();
        $this->creerCompte($client, 'proprietaire@portfolio.local', 'MotDePasseTest1');

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'proprietaire@portfolio.local',
            '_password' => 'MauvaisMotDePasse',
        ]);

        $client->followRedirect();
        self::assertSelectorTextContains('.alete--erreur', 'Adresse email ou mot de passe incorrect');
    }

    public function testLaSuppressionDuCompteReouvreLInscription(): void
    {
        $client = static::createClient();
        $this->creerCompte($client, 'proprietaire@portfolio.local', 'MotDePasseTest1');
        $this->connecter($client, 'proprietaire@portfolio.local', 'MotDePasseTest1');

        $crawler = $client->request('GET', '/espace-prive/compte');
        $client->submit($crawler->filter('form button.bouton-danger')->form());

        self::assertResponseRedirects('/inscription');

        $client->request('GET', '/inscription');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.carte-formulaire__titre', 'Créer le compte administrateur');
    }

    /**
     * Crée un compte en base, sans passer par le formulaire.
     */
    private function creerCompte(KernelBrowser $client, string $email = 'admin@portfolio.local', string $motDePasse = 'Demo1234!'): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();

        $utilisateur = new Utilisateur();
        $utilisateur->setEmail($email);
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, $motDePasse)
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();
    }

    private function connecter(KernelBrowser $client, string $email, string $motDePasse): void
    {
        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => $email,
            '_password' => $motDePasse,
        ]);
        $client->followRedirect();
    }
}
