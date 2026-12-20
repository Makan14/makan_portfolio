<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Certification;
use App\Entity\Isotope;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** CRUD, remplacement d’image et isotopes des diplômes et certifications. */
class CertificationAdminTest extends WebTestCase
{
    private string $dossierImages;

    protected function setUp(): void
    {
        parent::setUp();
        $client = static::createClient();
        $this->dossierImages = $client->getContainer()->getParameter('kernel.project_dir') . '/public/uploads/diplomes';
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\\Entity\\Certification c WHERE c.slug LIKE :slug')
            ->setParameter('slug', 'diplome-test-%')->execute();
        static::ensureKernelShutdown();
    }

    public function testUnDiplomePeutEtreCreeModifieEtSupprimeAvecSonImage(): void
    {
        $client = static::createClient();
        $this->connecterAdmin($client);
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);

        $isotope = new Isotope();
        $isotope->setNom('Certification test');
        $isotope->setSlug('certification-test-' . uniqid());
        $isotope->setPosition(100);
        $entityManager->persist($isotope);
        $entityManager->flush();

        $client->request('GET', '/espace-prive/diplomes/nouveau');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('input[name="certification[position]"]');
        self::assertSelectorNotExists('input[name="certification[publie]"]');
        self::assertSelectorExists('input[name="certification[estCertification]"][type="radio"]');
        self::assertSelectorExists('input[type="checkbox"][name^="certification[isotopes]"]');
        self::assertSelectorNotExists('#gestion-isotopes');
        $client->submitForm('Ajouter', [
            'certification[titre]' => 'Diplôme test intégration',
            'certification[annee]' => '2024',
            'certification[description]' => 'Description détaillée du diplôme de test.',
            'certification[lien]' => 'https://exemple.fr/diplome',
            'certification[fichierImage]' => $this->image('diplome-test.png'),
            'certification[isotopes]' => [(string) $isotope->getId()],
        ]);

        self::assertResponseRedirects('/espace-prive/diplomes');
        $certification = $entityManager->getRepository(Certification::class)->findOneBy(['slug' => 'diplome-test-integration']);
        self::assertNotNull($certification);
        self::assertGreaterThan(0, $certification->getPosition());
        self::assertSame(2024, $certification->getAnnee());
        self::assertCount(1, $certification->getIsotopes());
        $ancienneImage = $certification->getImage();
        self::assertFileExists($this->dossierImages . '/' . $ancienneImage);
        // L’ancien statut brouillon n’empêche plus l’affichage : les certifications sont toujours publiques.
        $certification->setPublie(false);
        $entityManager->flush();

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#diplomes-certificats', 'Diplôme test intégration');
        self::assertSelectorExists('#filtres-diplomes [data-filtre="' . $isotope->getSlug() . '"]');
        self::assertSelectorExists('.carte-certification a[target="_blank"][href="/uploads/diplomes/' . $ancienneImage . '"]');
        self::assertSelectorExists('.carte-certification a.bouton-projet[target="_blank"][href="https://exemple.fr/diplome"]');
        self::assertSelectorTextContains('.carte-certification .bouton-projet', 'Voir le diplôme');
        self::assertSelectorExists('.carte-certification img[src="/uploads/diplomes/' . $ancienneImage . '"]');

        $client->request('GET', '/espace-prive/diplomes/' . $certification->getSlug() . '/modifier');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.logo-actuel');
        $client->submitForm('Modifier', [
            'certification[titre]' => 'Diplôme test modifié',
            'certification[annee]' => '2025',
            'certification[description]' => 'Description mise à jour du diplôme de test.',
            'certification[lien]' => 'https://exemple.fr/diplome-modifie',
            'certification[estCertification]' => '1',
            'certification[isotopes]' => [(string) $isotope->getId()],
            'certification[fichierImage]' => $this->image('diplome-test-remplace.png'),
        ]);
        self::assertResponseRedirects('/espace-prive/diplomes');

        $entityManager->clear();
        $certification = $entityManager->getRepository(Certification::class)->findOneBy(['slug' => 'diplome-test-modifie']);
        self::assertNotNull($certification);
        self::assertSame(2025, $certification->getAnnee());
        self::assertTrue($certification->isEstCertification());
        self::assertNotSame($ancienneImage, $certification->getImage());
        self::assertFileDoesNotExist($this->dossierImages . '/' . $ancienneImage);
        $nouvelleImage = $certification->getImage();
        self::assertFileExists($this->dossierImages . '/' . $nouvelleImage);
        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.carte-certification .bouton-projet', 'Voir la certification');

        $crawler = $client->request('GET', '/espace-prive/diplomes');
        $formulaireSuppression = $crawler->filter('form[action="/espace-prive/diplomes/' . $certification->getSlug() . '/supprimer"]')->form();
        $client->submit($formulaireSuppression);
        self::assertResponseRedirects('/espace-prive/diplomes');
        $entityManager->clear();
        self::assertNull($entityManager->getRepository(Certification::class)->findOneBy(['slug' => 'diplome-test-modifie']));
        self::assertFileDoesNotExist($this->dossierImages . '/' . $nouvelleImage);
        $isotope = $entityManager->getRepository(Isotope::class)->find($isotope->getId());
        if ($isotope !== null) {
            $entityManager->remove($isotope);
            $entityManager->flush();
        }
    }

    public function testLeBackOfficeDiplomesEstReserveAuCompteConnecte(): void
    {
        $client = static::createClient();
        $client->request('GET', '/espace-prive/diplomes');
        self::assertResponseRedirects('/connexion');
    }

    private function connecterAdmin(KernelBrowser $client): void
    {
        $conteneur = $client->getContainer();
        $entityManager = $conteneur->get(EntityManagerInterface::class);
        $entityManager->createQuery('DELETE FROM App\\Entity\\Utilisateur u')->execute();
        $utilisateur = new Utilisateur();
        $utilisateur->setEmail('admin-certification@portfolio.local');
        $utilisateur->setRoles(['ROLE_ADMIN']);
        $utilisateur->setPassword($conteneur->get(UserPasswordHasherInterface::class)->hashPassword($utilisateur, 'MotDePasseTest1'));
        $entityManager->persist($utilisateur);
        $entityManager->flush();
        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', ['_username' => 'admin-certification@portfolio.local', '_password' => 'MotDePasseTest1']);
        $client->followRedirect();
    }

    private function image(string $nom): UploadedFile
    {
        $chemin = sys_get_temp_dir() . '/' . md5($nom) . '.png';
        file_put_contents($chemin, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        return new UploadedFile($chemin, $nom, 'image/png', null, true);
    }
}
