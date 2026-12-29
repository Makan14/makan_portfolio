<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Isotope;
use App\Entity\Projet;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Ajout, renommage et suppression d'un isotope de filtres depuis l'espace
 * privé, et présence du nouveau filtre sur la page d'accueil.
 */
class IsotopeAdminTest extends WebTestCase
{
    public function testLesIsotopesSontGeresSousLaListeDesProjets(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/projets');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.panneau-isotopes');
        self::assertSelectorExists('.panneau-isotopes .bouton-principal');
        self::assertSelectorExists('.entete-section__action');

        $client->request('GET', '/espace-prive/isotopes/nouvelle?retour=certifications');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a.espace-prive__lien.est-actif[href="/espace-prive/diplomes"]');
        self::assertSelectorNotExists('a.espace-prive__lien.est-actif[href="/espace-prive/competences"]');
        self::assertSelectorTextContains('label[for="isotope_nom"]', 'Nom de la catégorie');

        $client->request('GET', '/espace-prive/competences');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.panneau-isotopes');
        self::assertSelectorNotExists('input[name*="isotopes"]');

        $client->request('GET', '/espace-prive/competences/nouvelle');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('input[name*="isotopes"]');

        $client->request('GET', '/');
        self::assertSelectorNotExists('#filtres-competences');
    }

    /**
     * Les tests tournent sur la même base : les isotopes créées par un test
     * interrompu ne doivent pas faire échouer le suivant.
     */
    public function testUnIsotopeCreeApparaitDansLesFiltresDuSite(): void
    {
        $client = static::createClient();
        $this->nettoyer($client);
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/isotopes/nouvelle');
        self::assertSelectorNotExists('input[name="isotope[position]"]');
        $client->submitForm('Ajouter', [
            'isotope[nom]' => 'Data visualisation',
        ]);

        self::assertResponseRedirects('/espace-prive/projets');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $isotope = $entityManager->getRepository(Isotope::class)
            ->findOneBy(['slug' => 'data-visualisation']);

        self::assertNotNull($isotope);
        self::assertSame('Data visualisation', $isotope->getNom());
        self::assertGreaterThan(0, $isotope->getPosition(), 'La position du nouvel isotope doit être attribuée automatiquement.');

        // Le bouton de filtre et le compteur apparaissent sur l'accueil.
        $client->request('GET', '/');
        self::assertSelectorExists('[data-filtre="data-visualisation"]');
        self::assertSelectorTextContains('#projets', 'Data visualisation');

        $this->supprimerIsotope($entityManager, $isotope->getSlug());
    }

    public function testUnProjetPeutEtreFiltreParUnIsotopeAjoute(): void
    {
        $client = static::createClient();
        $this->nettoyer($client);
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $isotope = new Isotope();
        $isotope->setNom('Data visualisation');
        $isotope->setSlug('data-visualisation');
        $isotope->setPosition(9);
        $entityManager->persist($isotope);

        $projet = new Projet();
        $projet->setNom('Tableau de bord');
        $projet->setSlug('tableau-de-bord');
        $projet->setDescription('Projet de test rattaché à un isotope ajouté.');
        $projet->setPublie(true);
        $projet->ajouterIsotope($isotope);
        $entityManager->persist($projet);
        $entityManager->flush();

        $client->request('GET', '/');
        self::assertSelectorExists('[data-isotope~="data-visualisation"]');

        // Le filtre côté serveur ne montre que les projets de l'isotope.
        $client->request('GET', '/?isotope=data-visualisation');
        self::assertSelectorTextContains('.carte-projet__nom', 'Tableau de bord');
        self::assertSelectorCount(1, '.carte-projet');

        // Nettoyage par identifiant : la requête HTTP a fermé le gestionnaire.
        $this->nettoyer($client);
    }

    public function testSupprimerUnIsotopeNeSupprimePasLesProjets(): void
    {
        $client = static::createClient();
        $this->nettoyer($client);
        $this->connecterAdmin($client);
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $isotope = new Isotope();
        $isotope->setNom('Temporaire');
        $isotope->setSlug('temporaire');
        $entityManager->persist($isotope);

        $projet = new Projet();
        $projet->setNom('Projet conservé');
        $projet->setSlug('projet-conserve');
        $projet->setDescription('Ce projet doit survivre à la suppression de sa isotope.');
        $projet->setPublie(true);
        $projet->ajouterIsotope($isotope);
        $entityManager->persist($projet);
        $entityManager->flush();

        $crawler = $client->request('GET', '/espace-prive/projets');
        $formulaire = $crawler->filter('form[action^="/espace-prive/isotopes/temporaire/supprimer"]')->form();
        $client->submit($formulaire);

        self::assertResponseRedirects('/espace-prive/projets');

        $entityManager->clear();
        self::assertNull($entityManager->getRepository(Isotope::class)->findOneBy(['slug' => 'temporaire']));
        self::assertNotNull($entityManager->getRepository(Projet::class)->findOneBy(['slug' => 'projet-conserve']));

        $entityManager->remove($entityManager->getRepository(Projet::class)->findOneBy(['slug' => 'projet-conserve']));
        $entityManager->flush();
    }

    public function testDeuxIsotopesNePeuventPasAvoirLeMemeNom(): void
    {
        $client = static::createClient();
        $this->nettoyer($client);
        $this->connecterAdmin($client);
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $isotope = new Isotope();
        $isotope->setNom('Doublon');
        $isotope->setSlug('doublon');
        $entityManager->persist($isotope);
        $entityManager->flush();

        $client->request('GET', '/espace-prive/isotopes/nouvelle');
        $client->submitForm('Ajouter', ['isotope[nom]' => 'Doublon']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.alete', 'porte déjà ce nom');

        $this->supprimerIsotope($entityManager, 'doublon');
    }

    /**
     * Retire les isotopes créées par un test précédent interrompu, la base de
     * test étant partagée entre les exécutions.
     */
    private function nettoyer(KernelBrowser $client): void
    {
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        // Projets puis isotopes : la table de liaison est supprimée en cascade.
        foreach (['tableau-de-bord', 'projet-conserve'] as $slug) {
            $projet = $entityManager->getRepository(Projet::class)->findOneBy(['slug' => $slug]);
            if ($projet !== null) {
                $entityManager->remove($projet);
            }
        }
        $entityManager->flush();

        foreach (['data-visualisation', 'temporaire', 'doublon'] as $slug) {
            $isotope = $entityManager->getRepository(Isotope::class)->findOneBy(['slug' => $slug]);
            if ($isotope !== null) {
                $entityManager->remove($isotope);
            }
        }
        $entityManager->flush();
    }

    private function supprimerIsotope(EntityManagerInterface $entityManager, string $slug): void
    {
        $isotope = $entityManager->getRepository(Isotope::class)->findOneBy(['slug' => $slug]);
        if ($isotope !== null) {
            $entityManager->remove($isotope);
            $entityManager->flush();
        }
    }

    private function connecterAdmin(KernelBrowser $client): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();

        $utilisateur = new Utilisateur();
        $utilisateur->setEmail('admin-projets@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1')
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'admin-projets@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);
        $client->followRedirect();
    }
}
