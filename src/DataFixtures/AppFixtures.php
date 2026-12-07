<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Competence;
use App\Entity\Logo;
use App\Entity\LienNavigation;
use App\Entity\MessageContact;
use App\Entity\ParametreSite;
use App\Entity\Isotope;
use App\Entity\Projet;
use App\Entity\ReseauSocial;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Données de démonstration du portfolio.
 *
 * Aucun compte administrateur n'est créé ici : le propriétaire crée le sien
 * une seule fois sur /inscription, avec le mot de passe de son choix.
 * Les quatre projets correspondent aux adresses réelles du portfolio.
 * Les messages de contact sont fictifs et servent à visualiser l'espace privé.
 */
class AppFixtures extends Fixture
{
    /** @var array<string, Isotope> isotopes créés avant les projets */
    private array $isotopes = [];

    public function load(ObjectManager $manager): void
    {
        $this->chargerTextes($manager);
        $this->chargerReseaux($manager);
        $this->chargerNavigation($manager);
        $this->chargerIsotopes($manager);
        $this->chargerProjets($manager);
        $logos = $this->chargerLogos($manager);
        $this->chargerCompetences($manager, $logos);
        $this->chargerMessages($manager);

        $manager->flush();
    }

    /**
     * Textes de la page d'accueil, modifiables depuis « Textes accueil ».
     */
    private function chargerTextes(ObjectManager $manager): void
    {
        $textes = new ParametreSite();
        $textes->setNomAffiche('Makan MACALOU');
        $textes->setTitrePrincipal('Développeur');
        $textes->setTitreAccent('Full Stack');
        $textes->setSousTitre("Je conçois et développe des applications web complètes, de l'interface aux bases de données, avec Symfony, PHP et JavaScript.");
        $textes->setLibelleBouton('Explore mon portfolio');
        $textes->setTitreProjets('Projets');
        $textes->setTitreCompetences('Compétences');
        $textes->setIntroCompetences("Les technologies que j'utilise au quotidien, du prototype à la mise en production.");
        $textes->setTitreContact('Contact');

        $manager->persist($textes);
    }

    /**
     * Icônes affichées en haut à gauche : image et lien modifiables.
     */
    private function chargerReseaux(ObjectManager $manager): void
    {
        $reseaux = [
            [
                'nom' => 'GitHub',
                'url' => 'https://github.com/Makan14',
                'fichier' => 'github.svg',
                'position' => 1,
            ],
            [
                'nom' => 'LinkedIn',
                'url' => 'https://www.linkedin.com/in/makan-macalou-developpeur-web/',
                'fichier' => 'linkedin.svg',
                'position' => 2,
            ],
        ];

        foreach ($reseaux as $donnees) {
            $reseau = new ReseauSocial();
            $reseau->setNom($donnees['nom']);
            $reseau->setSlug(ReseauSocial::genererSlug($donnees['nom']));
            $reseau->setUrl($donnees['url']);
            $reseau->setFichier($donnees['fichier']);
            $reseau->setPosition($donnees['position']);

            $manager->persist($reseau);
        }
    }

    /**
     * Liens de la barre de navigation.
     */
    private function chargerNavigation(ObjectManager $manager): void
    {
        $liens = [
            ['libelle' => 'Accueil', 'cible' => '#accueil', 'position' => 1],
            ['libelle' => 'Projets', 'cible' => '#projets', 'position' => 2],
            ['libelle' => 'Compétences', 'cible' => '#competences', 'position' => 3],
            ['libelle' => 'Contact', 'cible' => '#contact', 'position' => 4],
        ];

        foreach ($liens as $donnees) {
            $lien = new LienNavigation();
            $lien->setLibelle($donnees['libelle']);
            $lien->setSlug(LienNavigation::genererSlug($donnees['libelle']));
            $lien->setCible($donnees['cible']);
            $lien->setPosition($donnees['position']);

            $manager->persist($lien);
        }
    }

    /** Isotopes des filtres de projets, créés depuis la section Projets. */
    private function chargerIsotopes(ObjectManager $manager): void
    {
        foreach (['Front end', 'Back end', 'Full Stack', 'Application mobile'] as $ordre => $nom) {
            $isotope = new Isotope();
            $isotope->setNom($nom);
            $isotope->setSlug(Isotope::genererSlug($nom));
            $isotope->setPosition($ordre + 1);
            $manager->persist($isotope);
            $this->isotopes[$nom] = $isotope;
        }
    }

    private function chargerProjets(ObjectManager $manager): void
    {
        $projets = [
            [
                'nom' => 'Webblog',
                'description' => "Blog complet développé avec Symfony : articles, catégories, commentaires et espace d'administration protégé. Les données sont stockées dans une base MySQL et le site est hébergé sur Alwaysdata.",
                'isotopes' => ['Back end'],
                'lien' => 'https://webblog-makan.alwaysdata.net/',
                'image' => 'webblog.png',
                'position' => 1,
            ],
            [
                'nom' => 'Dispense',
                'description' => "Application de gestion de dépenses : ajout des achats, suivi du budget par catégorie et graphiques de synthèse. Interface responsive et données conservées dans le navigateur.",
                'lien' => 'https://expense-management-makan5.vercel.app/',
                'image' => 'dispense.png',
                'position' => 2,
            ],
            [
                'nom' => 'Foodiste',
                'description' => "Site de présentation culinaire : mise en page moderne, cartes de plats, navigation fluide et adaptation complète aux écrans mobiles.",
                'lien' => 'https://foodiste.netlify.app/',
                'image' => 'foodiste.png',
                'position' => 3,
            ],
            [
                'nom' => 'Focusly',
                'description' => "Liste de tâches pensée pour la concentration : ajout, filtrage et suppression des tâches, avec une sauvegarde locale et un thème épuré.",
                'lien' => 'https://makan14.github.io/focusly-todo-list/',
                'image' => 'focusly.png',
                'position' => 4,
            ],
        ];

        foreach ($projets as $donnees) {
            $projet = new Projet();
            $projet->setNom($donnees['nom']);
            $projet->setSlug(Projet::genererSlug($donnees['nom']));
            $projet->setDescription($donnees['description']);
            foreach ($donnees['isotopes'] as $nomIsotope) {
                $projet->ajouterIsotope($this->isotopes[$nomIsotope]);
            }
            $projet->setLien($donnees['lien']);
            $projet->setImage($donnees['image']);
            $projet->setPosition($donnees['position']);
            $projet->setPublie(true);

            $manager->persist($projet);
        }
    }

    /**
     * Logos des compétences : les quatre fichiers fournis par le propriétaire.
     *
     * Chaque logo reste modifiable depuis l'espace privé (menu Logos) :
     * les fixtures ne servent qu'à démarrer avec un contenu cohérent.
     *
     * @return array<string, Logo> les logos, indexés par nom
     */
    private function chargerLogos(ObjectManager $manager): array
    {
        $logos = [
            ['nom' => 'Gemini', 'fichier' => 'gemini.png', 'position' => 1],
            ['nom' => 'Cloud Shell', 'fichier' => 'cloud-shell.png', 'position' => 2],
            ['nom' => 'Raycast', 'fichier' => 'raycast.png', 'position' => 3],
            ['nom' => 'Colonne', 'fichier' => 'colonne.png', 'position' => 4],
        ];

        $crees = [];
        foreach ($logos as $donnees) {
            $logo = new Logo();
            $logo->setNom($donnees['nom']);
            $logo->setSlug(Logo::genererSlug($donnees['nom']));
            $logo->setFichier($donnees['fichier']);
            $logo->setPosition($donnees['position']);

            $manager->persist($logo);
            $crees[$donnees['nom']] = $logo;
        }

        return $crees;
    }

    /**
     * Blocs de compétences affichés sur la page d'accueil.
     *
     * @param array<string, Logo> $logos logos créés juste avant
     */
    private function chargerCompetences(ObjectManager $manager, array $logos): void
    {
        $competences = [
            [
                'titre' => 'Full-Stack',
                'description' => "Conception d'applications web complètes : modélisation des données, logique métier côté serveur et interfaces soignées côté navigateur.",
                'logos' => ['Cloud Shell', 'Colonne'],
                'position' => 1,
            ],
            [
                'titre' => 'Front-end',
                'description' => "Intégration fidèle des maquettes, composants réutilisables et interfaces responsives accessibles sur tous les écrans.",
                'logos' => ['Raycast'],
                'position' => 2,
            ],
            [
                'titre' => 'IA et outils',
                'description' => "Expérimentation d'outils d'intelligence artificielle pour assister le développement, et travail quotidien avec des outils de productivité.",
                'logos' => ['Gemini', 'Raycast', 'Cloud Shell'],
                'position' => 3,
            ],
        ];

        foreach ($competences as $donnees) {
            $competence = new Competence();
            $competence->setTitre($donnees['titre']);
            $competence->setSlug(Competence::genererSlug($donnees['titre']));
            $competence->setDescription($donnees['description']);
            $competence->setPosition($donnees['position']);

            foreach ($donnees['logos'] as $nomLogo) {
                $competence->ajouterLogo($logos[$nomLogo]);
            }

            $manager->persist($competence);
        }
    }

    /**
     * Messages de contact fictifs pour visualiser l'espace privé.
     */
    private function chargerMessages(ObjectManager $manager): void
    {
        $messages = [
            ['Studio Lumen', 'camille.renard@studio-lumen.fr', '01 45 22 18 07', 'Refonte du site vitrine', "Bonjour Makan,\n\nNous cherchons un développeur pour reprendre notre site vitrine et le rendre responsive. Seriez-vous disponible pour un échange la semaine prochaine ?\n\nCamille Renard", true],
            ['Agence Mistral', 'contact@agence-mistral.fr', '04 91 08 55 12', 'Mission Symfony de trois mois', "Bonjour,\n\nNous avons besoin d'un renfort sur une application Symfony pour une durée de trois mois, à distance. Le périmètre comprend la reprise d'un back-office existant.\n\nBien cordialement,\nL'équipe Mistral", false],
            ['Nord Conception', 'julien.perret@nordconception.com', '03 20 47 61 90', 'Devis application de gestion', "Bonjour Makan,\n\nNous souhaitons une application de suivi de chantiers avec comptes utilisateurs et export PDF. Pouvez-vous nous transmettre une estimation ?\n\nJulien Perret", false],
            ['Cabinet Orsay', 'secretariat@cabinet-orsay.fr', '05 56 14 92 33', 'Question sur votre disponibilité', "Bonjour,\n\nVotre portfolio nous a été recommandé par un confrère. Travaillez-vous en freelance sur des projets ponctuels ?\n\nCordialement,\nLe secrétariat", true],
            ['Atelier Basalte', 'lea.fontaine@atelier-basalte.fr', '', 'Création de portfolio', "Bonjour Makan,\n\nJ'accompagne une photographe qui souhaite un portfolio élégant mettant en valeur ses images. Auriez-vous un exemple de réalisation à me montrer ?\n\nLéa Fontaine", false],
            ['Start-up Zelva', 'recrutement@zelva.io', '06 72 45 03 18', 'Candidature spontanée', "Bonjour,\n\nNous recrutons un développeur full stack et votre parcours nous intéresse. Seriez-vous ouvert à une discussion informelle ?\n\nBien à vous,\nZelva", true],
            ['École Nova', 'direction@ecole-nova.fr', '02 40 76 21 44', 'Intervention auprès des étudiants', "Bonjour,\n\nNous organisons une journée découverte des métiers du web pour nos étudiants en deuxième année. Accepteriez-vous de présenter votre parcours ?\n\nLa direction", true],
            ['Ferme des Deux Rives', 'contact@deuxrives.fr', '', 'Site vitrine et réservation', "Bonjour,\n\nNous aimerions un site simple avec présentation des produits et formulaire de réservation. Quel serait le budget approximatif ?\n\nMerci d'avance", false],
            ['Studio Cobalt', 'marc.dubois@studiocobalt.fr', '01 88 42 07 65', 'Maintenance d\'une application Symfony', "Bonjour Makan,\n\nNous reprenons une application Symfony laissée sans suivi. Pouvez-vous réaliser un audit technique et proposer un plan de reprise ?\n\nMarc Dubois", false],
            ['Claire Vasseur', 'claire.vasseur@exemple.fr', '07 12 34 56 78', 'Remerciements', "Bonjour Makan,\n\nUn grand merci pour le travail réalisé sur notre site : le rendu est exactement ce que nous attendions.\n\nClaire Vasseur", true],
        ];

        foreach ($messages as $index => [$entreprise, $email, $telephone, $objet, $contenu, $lu]) {
            $message = new MessageContact();
            $message->setEntreprise($entreprise);
            $message->setEmail($email);
            $message->setTelephone($telephone !== '' ? $telephone : null);
            $message->setObjet($objet);
            $message->setMessage($contenu);
            $message->setLu($lu);
            $message->setEmailEnvoye(true);
            // Dates étalées sur les trois derniers mois.
            $message->setDateEnvoi(new \DateTimeImmutable(sprintf('-%d days', 3 + $index * 6)));

            $manager->persist($message);
        }
    }
}
