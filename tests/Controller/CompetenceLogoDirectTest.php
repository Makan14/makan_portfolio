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
 * Vérifie l'envoi direct de logos depuis la fiche d'un bloc de compétences :
 * plusieurs fichiers d'un coup, y compris un PDF.
 */
class CompetenceLogoDirectTest extends WebTestCase
{
    private string $dossierLogos;

    protected function setUp(): void
    {
        parent::setUp();

        $client = static::createClient();
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $entityManager->createQuery('DELETE FROM App\Entity\Competence c WHERE c.slug LIKE :slug')
            ->setParameter('slug', 'bloc-envoi-%')
            ->execute();
        $entityManager->createQuery('DELETE FROM App\Entity\Competence c WHERE c.slug = :slug')
            ->setParameter('slug', 'bloc-ordre-automatique')
            ->execute();
        $entityManager->createQuery('DELETE FROM App\Entity\Logo l WHERE l.nom LIKE :nom')
            ->setParameter('nom', 'Logo envoyé%')
            ->execute();

        // Envoi depuis une compétence : les fichiers vont dans la catégorie
        // « compétences » de l'écran Logos.
        $this->dossierLogos = $client->getContainer()->getParameter('kernel.project_dir') . '/public/uploads/icones-competences';
        static::ensureKernelShutdown();
    }

    public function testPlusieursLogosPeuventEtreEnvoyesDepuisLeFormulaire(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        // Bloc de test, sans logo au départ.
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $bloc = new Competence();
        $bloc->setTitre('Bloc envoi direct');
        $bloc->setSlug('bloc-envoi-' . uniqid());
        $bloc->setDescription('Bloc utilisé pour vérifier l\'envoi direct des logos.');
        $entityManager->persist($bloc);
        $entityManager->flush();
        $identifiantBloc = $bloc->getId();

        $logoExistant = $entityManager->getRepository(Logo::class)->findOneBy([]);
        if ($logoExistant === null) {
            $logoExistant = new Logo();
            $logoExistant->setNom('Logo envoyé existant');
            $logoExistant->setSlug('logo-existant-' . uniqid());
            $entityManager->persist($logoExistant);
            $entityManager->flush();
        }
        $identifiantLogoExistant = $logoExistant->getId();

        // DomCrawler ne sait pas remplir un champ « file[] » avec plusieurs
        // fichiers : la requête est donc construite directement, jeton CSRF
        // du formulaire compris.
        $crawler = $client->request('GET', '/espace-prive/competences/' . $bloc->getSlug() . '/modifier');
        $jeton = $crawler->filter('input[name="competence[_token]"]')->attr('value');

        $client->request(
            'POST',
            '/espace-prive/competences/' . $bloc->getSlug() . '/modifier',
            [
                'competence' => [
                    'titre' => 'Bloc envoi direct',
                    'description' => 'Bloc utilisé pour vérifier l\'envoi direct des logos.',
                    // Un logo existant reste coché : c'est le cas normal du
                    // formulaire, le champ multiple doit être renseigné.
                    'logos' => [$logoExistant->getId()],
                    '_token' => $jeton,
                ],
            ],
            [
                'competence' => [
                    'fichiersLogos' => [
                        $this->fichierPng('Logo envoyé png.png'),
                        $this->fichierPdf('logo-envoye-pdf.pdf'),
                    ],
                ],
            ]
        );

        self::assertResponseRedirects('/espace-prive/competences');

        $entityManager->clear();
        $bloc = $entityManager->getRepository(Competence::class)->find($identifiantBloc);
        self::assertNotNull($bloc, 'Le bloc doit toujours exister après l\'envoi.');
        $logos = $bloc->getLogos()->toArray();

        // Le logo déjà coché reste en place, et un logo est créé par fichier envoyé.
        self::assertCount(3, $logos);

        // Seuls les fichiers créés par cet envoi sont examinés.
        $nouveaux = array_values(array_filter(
            $logos,
            fn (Logo $logo) => $logo->getId() !== $identifiantLogoExistant
        ));
        self::assertCount(2, $nouveaux);
        $positions = array_map(static fn (Logo $logo): int => $logo->getPosition(), $nouveaux);
        self::assertCount(count(array_unique($positions)), $positions, 'Chaque nouveau logo reçoit une position automatique distincte.');

        $fichiers = array_values(array_filter(array_map(
            fn (Logo $logo) => $logo->getFichier(),
            $nouveaux
        )));
        foreach ($fichiers as $fichier) {
            self::assertFileExists($this->dossierLogos . '/' . $fichier);
        }

        // Le PDF conserve bien son extension : il n'est pas renommé en image.
        $pdf = array_values(array_filter($fichiers, fn (string $f) => str_ends_with($f, '.pdf')));
        self::assertCount(1, $pdf, 'Le fichier PDF doit être enregistré avec son extension.');
        $png = array_values(array_filter($fichiers, fn (string $f) => str_ends_with($f, '.png')));
        self::assertCount(1, $png);

        // Le nom affiché est déduit du nom du fichier.
        $noms = array_map(fn (Logo $logo) => $logo->getNom(), $logos);
        self::assertContains('logo envoye pdf', $noms);

        // Sur l'accueil, le PDF s'affiche sous forme de repère, pas d'image cassée.
        $client->request('GET', '/');
        self::assertSelectorExists('.carte-competence__logos .logo-techno__fichier');

        // Nettoyage : fichiers et enregistrements de test.
        foreach ($fichiers as $fichier) {
            @unlink($this->dossierLogos . '/' . $fichier);
        }
        $entityManager->remove($bloc);
        foreach ($logos as $logo) {
            $entityManager->remove($logo);
        }
        $entityManager->flush();
    }

    public function testLaPositionDuBlocEstAttribueeAutomatiquement(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $client->request('GET', '/espace-prive/competences/nouvelle');

        self::assertSelectorNotExists('input[name="competence[position]"]');
        $client->submitForm('Ajouter', [
            'competence[titre]' => 'Bloc ordre automatique',
            'competence[description]' => 'Bloc créé pour vérifier son ordre automatique.',
        ]);

        self::assertResponseRedirects('/espace-prive/competences');
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $bloc = $entityManager->getRepository(Competence::class)->findOneBy(['slug' => 'bloc-ordre-automatique']);
        self::assertNotNull($bloc);
        self::assertGreaterThan(0, $bloc->getPosition());
        $entityManager->remove($bloc);
        $entityManager->flush();
    }

    public function testLaLigneDEnvoiEstPresenteDansLeFormulaire(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);

        $client->request('GET', '/espace-prive/competences/nouvelle');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[type="file"][name="competence[fichiersLogos][]"]');
        self::assertSelectorTextContains('.champ--envoi-logos', 'Ajouter des logos depuis mon ordinateur');
    }

    private function connecterAdmin(KernelBrowser $client): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\Entity\Utilisateur u')->execute();

        $utilisateur = new Utilisateur();
        $utilisateur->setEmail('admin-competence@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword(
            $conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1')
        );

        $entityManager->persist($utilisateur);
        $entityManager->flush();

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'admin-competence@portfolio.local',
            '_password' => 'MotDePasseTest1',
        ]);
        $client->followRedirect();
    }

    /** Image PNG de 1 x 1 pixel. */
    private function fichierPng(string $nom): UploadedFile
    {
        $chemin = sys_get_temp_dir() . '/' . md5($nom) . '.png';
        file_put_contents($chemin, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($chemin, $nom, 'image/png', null, true);
    }

    /** Petit fichier PDF valide. */
    private function fichierPdf(string $nom): UploadedFile
    {
        $chemin = sys_get_temp_dir() . '/' . md5($nom) . '.pdf';
        file_put_contents($chemin, "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");

        return new UploadedFile($chemin, $nom, 'application/pdf', null, true);
    }
}
