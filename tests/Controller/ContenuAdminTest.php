<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\LienNavigation;
use App\Entity\ParametreSite;
use App\Entity\ReseauSocial;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Vérifie le contenu éditable depuis l'espace privé : textes de l'accueil,
 * icônes de réseaux sociaux et liens de la barre de navigation.
 */
class ContenuAdminTest extends WebTestCase
{
    private string $dossierReseaux;

    protected function setUp(): void
    {
        parent::setUp();

        // Base de test réutilisée d'une exécution à l'autre : on repart propre.
        $client = static::createClient();
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $entityManager->createQuery('DELETE FROM App\Entity\ReseauSocial r WHERE r.slug LIKE :slug')
            ->setParameter('slug', 'reseau-test%')
            ->execute();
        $entityManager->createQuery('DELETE FROM App\Entity\LienNavigation l WHERE l.slug LIKE :slug')
            ->setParameter('slug', 'lien-test%')
            ->execute();

        $this->dossierReseaux = $client->getContainer()->getParameter('kernel.project_dir') . '/public/uploads/reseaux';
        static::ensureKernelShutdown();
    }

    public function testLesTroisEcransSontProteges(): void
    {
        $client = static::createClient();

        foreach (['/espace-prive/textes-accueil', '/espace-prive/reseaux', '/espace-prive/navigation'] as $adresse) {
            $client->request('GET', $adresse);
            self::assertResponseRedirects('/connexion', null, sprintf('Adresse protégée : %s', $adresse));
        }
    }

    public function testLesTextesDeLAccueilPeuventEtreModifies(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/textes-accueil');
        self::assertResponseIsSuccessful();

        $client->submitForm('Modifier', [
            'parametre_site[nomAffiche]' => 'Nom modifié',
            'parametre_site[titrePrincipal]' => 'Titre modifié',
            'parametre_site[couleurTitre]' => 'orange',
            'parametre_site[couleurAccent]' => 'creme',
            'parametre_site[titreAccent]' => 'Partie orange',
            'parametre_site[sousTitre]' => 'Sous-titre saisi depuis le back-office.',
            'parametre_site[libelleBouton]' => 'Bouton modifié',
            'parametre_site[titreProjets]' => 'Mes réalisations',
            'parametre_site[titreCompetences]' => 'Mes outils',
            'parametre_site[introCompetences]' => 'Introduction modifiée.',
            'parametre_site[titreContact]' => 'Me contacter',
        ]);

        self::assertResponseRedirects('/espace-prive/textes-accueil');

        // Les nouvelles valeurs apparaissent sur la page d'accueil publique.
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.accueil__nom', 'Nom modifié');
        self::assertSelectorTextContains('.accueil__titre', 'Titre modifié');
        self::assertSelectorTextContains('.accueil__titre .accent', 'Partie orange');
        self::assertSelectorTextContains('.accueil__sous-titre', 'Sous-titre saisi depuis le back-office.');
        self::assertSelectorTextContains('.accueil__actions', 'Bouton modifié');
        // Les couleurs choisies deviennent des classes CSS.
        self::assertSelectorExists('.accueil__titre .couleur-orange');
        self::assertSelectorExists('.accueil__titre .accent.couleur-creme');
        self::assertSelectorTextContains('#projets .section__titre', 'Mes réalisations');
        self::assertSelectorTextContains('#competences .section__titre', 'Mes outils');
        self::assertSelectorTextContains('#contact .section__titre', 'Me contacter');

        // Valeurs d'origine rétablies : la base de test reste utilisable telle quelle.
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $textes = $entityManager->getRepository(ParametreSite::class)->findOneBy([]);
        $textes->setNomAffiche('Makan MACALOU');
        $textes->setTitrePrincipal('Développeur');
        $textes->setTitreAccent('Full Stack');
        $textes->setCouleurTitre('defaut');
        $textes->setCouleurAccent('defaut');
        $textes->setLibelleBouton('Explore mon portfolio');
        $textes->setTitreProjets('Projets');
        $textes->setTitreCompetences('Compétences');
        $textes->setTitreContact('Contact');
        $entityManager->flush();
    }

    public function testUneIconeReseauPeutEtreAjouteePuisSupprimee(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/reseaux/nouveau');
        self::assertSelectorNotExists('input[name="reseau_social[position]"]');
        $client->submitForm('Ajouter', [
            'reseau_social[nom]' => 'Réseau test',
            'reseau_social[url]' => 'https://exemple.fr/profil',
            'reseau_social[fichierIcone]' => $this->fichierIcone(),
            'reseau_social[actif]' => '1',
        ]);

        self::assertResponseRedirects('/espace-prive/reseaux');
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $premier = $entityManager->getRepository(ReseauSocial::class)->findOneBy(['nom' => 'Réseau test']);
        self::assertNotNull($premier);
        self::assertGreaterThan(0, $premier->getPosition(), 'La position du premier réseau est attribuée automatiquement.');
        $premierePosition = $premier->getPosition();
        $premierSlug = $premier->getSlug();
        $premierFichier = $premier->getFichier();
        self::assertNotNull($premierFichier);

        // Un second ajout reçoit bien la position suivante sans saisie manuelle.
        $client->request('GET', '/espace-prive/reseaux/nouveau');
        self::assertSelectorNotExists('input[name="reseau_social[position]"]');
        $client->submitForm('Ajouter', [
            'reseau_social[nom]' => 'Réseau test suivant',
            'reseau_social[url]' => 'https://exemple.fr/profil-suivant',
            'reseau_social[fichierIcone]' => $this->fichierIcone(),
        ]);
        self::assertResponseRedirects('/espace-prive/reseaux');
        $suivant = $entityManager->getRepository(ReseauSocial::class)->findOneBy(['nom' => 'Réseau test suivant']);
        self::assertNotNull($suivant);
        self::assertGreaterThan($premierePosition, $suivant->getPosition());
        $suivantSlug = $suivant->getSlug();
        $suivantFichier = $suivant->getFichier();
        self::assertNotNull($suivantFichier);

        // Les icônes et leurs liens apparaissent dans l'en-tête du site.
        $client->request('GET', '/');
        self::assertSelectorExists('img[src="/uploads/reseaux/' . $premierFichier . '"]');
        self::assertSelectorExists('.entete__reseaux a[href="https://exemple.fr/profil"]');
        self::assertSelectorExists('.entete__reseaux a[href="https://exemple.fr/profil-suivant"]');

        // Suppression des deux icônes depuis leur liste, avec les jetons CSRF.
        foreach ([$premierSlug, $suivantSlug] as $slug) {
            $crawler = $client->request('GET', '/espace-prive/reseaux');
            $formulaire = $crawler->filter('form[action="/espace-prive/reseaux/' . $slug . '/supprimer"]')->form();
            $client->submit($formulaire);
            self::assertResponseRedirects('/espace-prive/reseaux');
        }

        $entityManager->clear();
        self::assertNull($entityManager->getRepository(ReseauSocial::class)->findOneBy(['nom' => 'Réseau test']));
        self::assertNull($entityManager->getRepository(ReseauSocial::class)->findOneBy(['nom' => 'Réseau test suivant']));
        self::assertFileDoesNotExist($this->dossierReseaux . '/' . $premierFichier);
        self::assertFileDoesNotExist($this->dossierReseaux . '/' . $suivantFichier);
    }

    public function testUnLienDeNavigationPeutEtreAjoutePuisModifie(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/navigation/nouveau');
        self::assertSelectorNotExists('input[name="lien_navigation[position]"]');
        $client->submitForm('Ajouter', [
            'lien_navigation[libelle]' => 'Lien test',
            'lien_navigation[cible]' => '#projets',
            'lien_navigation[actif]' => '1',
        ]);

        self::assertResponseRedirects('/espace-prive/navigation');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $lien = $entityManager->getRepository(LienNavigation::class)->findOneBy(['libelle' => 'Lien test']);
        self::assertNotNull($lien);
        self::assertGreaterThan(0, $lien->getPosition(), 'La position du nouveau lien doit être attribuée automatiquement.');

        // Une ancre reste sur le site : elle est préfixée par l'adresse d'accueil.
        $client->request('GET', '/');
        self::assertSelectorExists('.entete__navigation a[href="/#projets"]');

        // Modification du texte vers une adresse externe.
        $client->request('GET', '/espace-prive/navigation/' . $lien->getSlug() . '/modifier');
        $client->submitForm('Modifier', [
            'lien_navigation[libelle]' => 'Lien test renommé',
            'lien_navigation[cible]' => 'https://symfony.com',
        ]);

        self::assertResponseRedirects('/espace-prive/navigation');

        $entityManager->clear();
        $modifie = $entityManager->getRepository(LienNavigation::class)->find($lien->getId());
        self::assertSame('Lien test renommé', $modifie->getLibelle());
        self::assertFalse($modifie->isAncre());
    }

    public function testUneDestinationInvalideEstRefusee(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/navigation/nouveau');
        $client->submitForm('Ajouter', [
            'lien_navigation[libelle]' => 'Lien test invalide',
            'lien_navigation[cible]' => 'javascript:alert(1)',
        ]);

        // Le formulaire est réaffiché avec son message d'erreur.
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.bloc-erreurs li');

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        self::assertNull($entityManager->getRepository(LienNavigation::class)->findOneBy(['libelle' => 'Lien test invalide']));
    }

    public function testUneAdresseDeReseauInvalideEstRefusee(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/reseaux/nouveau');
        $client->submitForm('Ajouter', [
            'reseau_social[nom]' => 'Réseau test invalide',
            'reseau_social[url]' => 'pas-une-adresse',
            'reseau_social[fichierIcone]' => $this->fichierIcone(),
        ]);

        self::assertResponseStatusCodeSame(422);

        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        self::assertNull($entityManager->getRepository(ReseauSocial::class)->findOneBy(['nom' => 'Réseau test invalide']));
    }

    /**
     * Le site reste affichable quand aucun réglage n'a encore été saisi :
     * une fiche de textes est créée à la volée avec ses valeurs par défaut.
     */
    public function testLAccueilSAfficheSansReglagesEnBase(): void
    {
        $client = static::createClient();
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $entityManager->createQuery('DELETE FROM App\Entity\ParametreSite p')->execute();

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.accueil__titre');

        // La fiche par défaut a bien été enregistrée pour la suite.
        self::assertNotNull($entityManager->getRepository(ParametreSite::class)->findOneBy([]));
    }

    public function testLaPageReseauxPlaceLeBoutonEtContientLeLienLong(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $client->request('GET', '/espace-prive/reseaux');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('header .entete-section__action');
        self::assertSelectorExists('.grille-logos--reseaux .carte-logo__meta .lien-action[href="https://www.linkedin.com/in/makan-macalou-developpeur-web/"]');
    }

    public function testLeBoutonEspacePriveNestPasAfficheMemeApresConnexion(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.entete__lien-prive');
    }

    /**
     * Les liens et les icônes d'origine ne doivent jamais disparaître de
     * l'en-tête : ils sont posés par la migration de contenu de départ, puis
     * restent modifiables depuis l'espace privé.
     */
    public function testLaNavigationEtLesReseauxParDefautSontPresents(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();

        // Les quatre mots de la barre de navigation.
        self::assertSelectorExists('.entete__navigation a[href="/#accueil"]');
        self::assertSelectorExists('.entete__navigation a[href="/#projets"]');
        self::assertSelectorExists('.entete__navigation a[href="/#competences"]');
        self::assertSelectorExists('.entete__navigation a[href="/#contact"]');

        // Les deux icônes avec leur lien.
        self::assertSelectorExists('.entete__reseaux a[href="https://github.com/Makan14"]');
        self::assertSelectorExists('.entete__reseaux a[href="https://www.linkedin.com/in/makan-macalou-developpeur-web/"]');
    }

    /** Connecte un administrateur de test. */
    private function connecterAdmin(KernelBrowser $client): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();

        $utilisateur = new Utilisateur();
        $utilisateur->setEmail('admin-contenu@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1')
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'admin-contenu@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);
        $client->followRedirect();
    }

    /** Petite image PNG servant de fichier envoyé (extension GD absente ici). */
    private function fichierIcone(): UploadedFile
    {
        $chemin = sys_get_temp_dir() . '/icone-test.png';
        // PNG de 1 x 1 pixel, suffisant pour la validation @Assert\Image.
        file_put_contents($chemin, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($chemin, 'icone-test.png', 'image/png', null, true);
    }
}
