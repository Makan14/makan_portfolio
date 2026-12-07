<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Projet;
use App\Enum\CategorieProjet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Vérifie la page publique et l'enregistrement du formulaire de contact.
 */
class AccueilControllerTest extends WebTestCase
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

    public function testLaPageDAccueilPresenteLesSectionsAttendues(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.accueil__nom', 'Makan MACALOU');
        self::assertSelectorTextContains('.bouton-principal', 'Explore mon portfolio');
        self::assertSelectorExists('#projets');
        self::assertSelectorExists('#competences');
        self::assertSelectorExists('#contact');
        self::assertSelectorTextContains('.pied', 'Makan copyright 2026');
    }

    public function testLesLiensExternelsObligatoiresSontPresents(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = (string) $client->getResponse()->getContent();

        self::assertStringContainsString('https://github.com/Makan14', $html);
        self::assertStringContainsString('https://www.linkedin.com/in/makan-macalou-developpeur-web/', $html);
    }

    public function testUnProjetPublieEstAfficheAvecSonLien(): void
    {
        $client = static::createClient();
        $this->creerProjet($client->getContainer(), 'Projet visible', CategorieProjet::FULL_STACK, true);

        $client->request('GET', '/');

        self::assertSelectorTextContains('.carte-projet__nom', 'Projet visible');
        self::assertSelectorExists('a[href="https://exemple.fr/projet-visible"]');
    }

    public function testUnProjetNonPublieNEstPasAffiche(): void
    {
        $client = static::createClient();
        $this->creerProjet($client->getContainer(), 'Projet masqué', CategorieProjet::FRONT_END, false);

        $client->request('GET', '/');

        self::assertSelectorTextNotContains('#projets', 'Projet masqué');
    }

    public function testLeFormulaireDeContactEnregistreLeMessage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $client->submitForm('Envoyer le message', [
            'message_contact[entreprise]' => 'Entreprise Test',
            'message_contact[email]' => 'contact@entreprise-test.fr',
            'message_contact[telephone]' => '0102030405',
            'message_contact[objet]' => 'Demande de devis',
            'message_contact[message]' => 'Bonjour, je souhaite un devis pour un site vitrine.',
        ]);

        self::assertResponseRedirects('/#contact');

        $client->followRedirect();
        self::assertSelectorTextContains('.alete--succes', 'Votre message a bien été envoyé');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $message = $entityManager->getRepository(\App\Entity\MessageContact::class)
            ->findOneBy(['email' => 'contact@entreprise-test.fr']);

        self::assertNotNull($message);
        self::assertSame('Demande de devis', $message->getObjet());
        self::assertFalse($message->isLu());
    }

    public function testUnFormulaireIncompletEstRefuse(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $client->submitForm('Envoyer le message', [
            'message_contact[entreprise]' => '',
            'message_contact[email]' => 'adresse-invalide',
            'message_contact[telephone]' => '',
            'message_contact[objet]' => '',
            'message_contact[message]' => '',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.bloc-erreurs ul');
    }

    /**
     * Crée un projet de test avec les champs obligatoires.
     */
    private function creerProjet(\Psr\Container\ContainerInterface $conteneur, string $nom, CategorieProjet $categorie, bool $publie): void
    {
        $entityManager = $conteneur->get(EntityManagerInterface::class);

        $projet = new Projet();
        $projet->setNom($nom);
        $projet->setSlug(Projet::genererSlug($nom));
        $projet->setDescription('Description du projet de test.');
        $projet->setCategorie($categorie);
        $projet->setLien('https://exemple.fr/projet-visible');
        $projet->setPublie($publie);

        $entityManager->persist($projet);
        $entityManager->flush();
    }
}
