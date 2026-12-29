# Portfolio Makan Macalou

Portfolio personnel développé avec **Symfony 7.4**, **PHP 8.2 ou plus**, **MySQL/MariaDB** et **Twig**.
Le site présente les projets, les compétences, les diplômes et certifications ainsi qu’un formulaire
de contact. Un espace privé permet de gérer le contenu sans toucher au code.

## Sommaire

1. [Fonctionnalités](#fonctionnalités)
2. [Compétences démontrées](#compétences-démontrées)
3. [Installation sous Windows avec XAMPP](#installation-sous-windows-avec-xampp)
4. [Configuration du compte administrateur](#configuration-du-compte-administrateur)
5. [Envoi des emails avec Gmail](#envoi-des-emails-avec-gmail)
6. [Structure du projet](#structure-du-projet)
7. [Modifier les textes, les icônes et la navigation](#modifier-les-textes-les-icônes-et-la-navigation)
8. [Tests](#tests)
9. [Isotopes : catégories partagées](#isotopes--catégories-partagées)
10. [Publier le projet sur GitHub](#publier-le-projet-sur-github)
11. [Cinq passes de vérification avant production](#cinq-passes-de-vérification-avant-production)

## Fonctionnalités

- **Page d'accueil** en un seul défilement : présentation, projets, compétences, diplômes et certifications, contact.
- **Bouton « Explore mon portfolio »** avec défilement animé vers la section des projets.
- **Filtres dynamiques** pour les projets et les diplômes/certifications : catégories partagées gérées depuis le back-office, avec compteurs.
- **Cartes projets crème** : image, nom, description, catégorie et bouton « Voir le projet ».
  L'image comme le bouton ouvrent le projet dans le même onglet.
- **Compétences** organisées en blocs (Full-Stack, Front-end, IA et outils).
- **Diplômes et certifications** affichés après les compétences, filtrables avec les mêmes isotopes que les projets ; titre, année, description, image et lien de consultation facultatif. Le bouton indique le type choisi et ouvre le lien fourni ou l’image du document.
- **Bibliothèque Logos centralisée** : ajout d’images pour les réseaux sociaux, les projets et les
  compétences ; l’ordre est attribué automatiquement. Les icônes sociales et les images de projet
  sont associées à leur section, et les logos de compétence à un ou plusieurs blocs.
- **Envoi direct des logos depuis la fiche d'une compétence** : un ou plusieurs fichiers
  choisis dans l'explorateur créent aussitôt les logos et les rattachent au bloc.
- **Textes de l'accueil modifiables** depuis l'espace privé : nom, titre (partie blanche et partie
  orange), sous-titre, libellé du bouton, titres des sections Projets, Compétences et Contact.
- **Icônes de réseaux sociaux modifiables** : image envoyée, lien libre et visibilité ; leur ordre
  d'affichage est attribué automatiquement. Elles s'affichent en haut à gauche sur toutes les pages.
- **Barre de navigation modifiable** : ajout, modification, suppression des liens ; leur ordre est
  attribué automatiquement, avec ancres de la page d'accueil ou adresses complètes.
- **Ordre automatique dans le back-office** : projets, blocs de compétences, isotopes et diplômes/certifications sont ajoutés à la fin de leur liste ; aucun numéro de position n'est demandé.
- **Formulaire de contact** : nom de l'entreprise, email, téléphone, objet et message.
  Chaque message est enregistré en base puis envoyé par email.
- **Multilingue** français / anglais, mémorisé en session : interface publique, espace privé,
  libellés de formulaires, messages de validation, confirmations et emails sont traduits.
- **Thème sombre et thème clair**, mémorisé dans le navigateur.
- **Espace privé** complet : textes de l'accueil, réseaux sociaux, navigation, projets, compétences, diplômes/certifications, isotopes partagés, logos, messages et compte.
- **Responsive** : ordinateur, tablette et téléphone.

### Règles respectées sur les URL

- Aucune adresse ne contient `/admin` : le back-office est servi depuis `/espace-prive`.
- Aucun identifiant numérique n'apparaît dans une URL : les projets et les compétences
  utilisent un **slug**, les messages une **référence aléatoire de 16 caractères hexadécimaux**.
- La suppression du compte cible toujours l'utilisateur connecté : aucun paramètre d'URL
  ne permet de viser un autre compte.

## Compétences démontrées

| Domaine | Mise en œuvre dans ce projet |
| --- | --- |
| Architecture MVC | Contrôleurs, entités Doctrine, repositories, formulaires Symfony, templates Twig |
| Modélisation | Entités Doctrine et relations plusieurs-à-plusieurs versionnées par migrations |
| Sécurité | Hachage des mots de passe, pare-feu Symfony, jetons CSRF sur chaque formulaire |
| Validation | Contraintes sur les entités, messages d'erreur en français |
| Upload de fichiers | Service `EnvoiImage` : nom aléatoire, remplacement et suppression (projets et logos) |
| Emails | `TemplatedEmail` avec Gmail SMTP, message conservé en base si l'envoi échoue |
| Multilingue | Fichiers `translations/messages.fr.yaml` et `.en.yaml`, sélecteur de langue |
| Accessibilité | Lien d'évitement, attributs ARIA, contrastes, respect de `prefers-reduced-motion` |
| Responsive | Grilles fluides, menu mobile, tableaux transformés en fiches |
| Qualité | Tests PHPUnit couvrant les entités, repositories, contrôleurs, CRUD, filtres et ordres automatiques |

## Installation sous Windows avec XAMPP

### 1. Préparer les outils

- XAMPP avec **PHP 8.2 ou plus** (Apache et MySQL démarrés depuis le panneau XAMPP).
- **Composer** installé et disponible dans le terminal.
- Le dossier du projet placé dans `C:\xampp\htdocs\portfolio`.

### 2. Créer la base de données

Ouvrir `http://localhost/phpmyadmin`, puis l'onglet **SQL** et exécuter :

```sql
CREATE DATABASE portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Installer les dépendances

```powershell
cd C:\xampp\htdocs\portfolio
composer install
```

### 4. Renseigner le fichier `.env.local`

Créer un fichier `.env.local` à la racine du projet :

```dotenv
APP_ENV=dev
APP_SECRET=remplacer-par-une-chaine-aleatoire
DATABASE_URL="mysql://root:@127.0.0.1:3306/portfolio?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
MAILER_DSN=smtp://makan.contact14@gmail.com:MOT_DE_PASSE_APPLICATION@smtp.gmail.com:587
CONTACT_TO_EMAIL=makan.contact14@gmail.com
MAILER_FROM=makan.contact14@gmail.com
DEFAULT_URI=http://localhost:8000
```

### 5. Créer les tables et les données de démonstration

```powershell
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
```

### 6. Lancer le site

Avec le serveur intégré de PHP (le plus simple) :

```powershell
php -S localhost:8000 -t public public/routeur-dev.php
```

Le fichier `public/routeur-dev.php` sert correctement les fichiers CSS, JavaScript,
images et polices, puis transmet le reste à Symfony. Le site est visible sur
`http://localhost:8000`.

Avec Apache et XAMPP, la racine du site doit pointer vers le dossier `public`.
Le plus fiable reste un virtual host :

```apache
<VirtualHost *:80>
    ServerName portfolio.local
    DocumentRoot "C:/xampp/htdocs/portfolio/public"

    <Directory "C:/xampp/htdocs/portfolio/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Puis ajouter dans `C:\Windows\System32\drivers\etc\hosts` :

```text
127.0.0.1 portfolio.local
```

## Configuration du compte administrateur

L'inscription est ouverte **une seule fois**, tant qu'aucun compte n'existe. Le bouton d'accès privé n'est pas affiché dans l'en-tête : ouvre directement `/connexion` pour rejoindre le back-office. Crée ton compte avant de communiquer l'adresse du site, sinon le premier visiteur pourrait s'inscrire à ta place.

1. Ouvrir `http://localhost:8000/inscription`.
2. Saisir un email et un mot de passe de **10 caractères minimum**.
3. Se connecter sur `http://localhost:8000/connexion`.

Comportements attendus :

- Dès que le compte existe, `/inscription` renvoie vers `/connexion`.
- La suppression du compte, depuis `/espace-prive/compte`, ferme la session et
  **réouvre l'inscription** : un nouveau compte peut être créé.
- Aucun identifiant n'est transmis dans l'URL pour viser un compte.

### Aucun compte de démonstration

Les fixtures ne créent **aucun compte administrateur** : elles ne contiennent que
les projets, les compétences et les messages fictifs. Le compte est donc créé par
toi, une seule fois.

Procédure complète, de la base vide au premier accès :

```powershell
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
php -S localhost:8000 -t public public/routeur-dev.php
```

1. Ouvrir `http://localhost:8000/inscription` : le formulaire s'affiche, car aucun
   compte n'existe encore.
2. Choisir ton email et un mot de passe de **10 caractères minimum**.
3. Le site redirige vers `/connexion` avec le message « Compte créé ».
4. Se connecter : l'accès à `/espace-prive` est ouvert.

L'inscription se referme ensuite définitivement. Si tu oublies ton mot de passe,
la seule solution est de supprimer le compte depuis `/espace-prive/compte`
(ou de vider la table `utilisateur` dans phpMyAdmin) : l'inscription se réouvre
et tu peux créer un nouveau compte.

En production, `doctrine:fixtures:load` **n'est pas exécuté** : la base reste
vide, le site affiche les sections Projets et Compétences sans contenu, et
`/inscription` est la première page à ouvrir.

## Envoi des emails avec Gmail

1. Ouvrir le compte Google `makan.contact14@gmail.com`.
2. Aller dans **Compte Google > Sécurité**.
3. Activer la **validation en deux étapes**.
4. Créer un **mot de passe des applications** (16 caractères).
5. Copier ce mot de passe dans `MAILER_DSN`, à la place de `MOT_DE_PASSE_APPLICATION`.

Le mot de passe Google habituel ne fonctionne pas : seul le mot de passe
d'application est accepté par Gmail.

En cas d'échec SMTP, le message reste enregistré en base et apparaît dans
`/espace-prive/messages` : aucune demande n'est perdue.

## Structure du projet

```text
portfolio/
├─ config/                 Configuration Symfony (sécurité, doctrine, services)
├─ migrations/             Migration SQL versionnée
├─ public/
│  ├─ assets/css/          style.css (variables :root), espace-prive.css, fonte.css
│  ├─ assets/js/app.js     Thème, filtres, défilement, menu mobile
│  ├─ assets/fonte/        Polices Poppins locales (woff2)
│  ├─ uploads/icones-reseaux/       Icônes ajoutées dans Logos → Réseaux sociaux
│  ├─ uploads/icones-projets/       Images ajoutées dans Logos → Projets
│  ├─ uploads/icones-competences/   Logos ajoutés dans Logos → Compétences
│  ├─ uploads/diplomes/             Images des diplômes et certifications
│  ├─ uploads/reseaux/              Icônes historiques des réseaux sociaux
│  ├─ uploads/projets/              Images historiques des projets
│  ├─ index.php            Point d'entrée en production
│  └─ routeur-dev.php      Point d'entrée du serveur PHP de développement
├─ src/
│  ├─ Controller/          Pages publiques, sécurité, espace privé
│  ├─ DataFixtures/        Données de démonstration
│  ├─ Entity/              Utilisateur, Projet, Competence, Logo, MessageContact,
│  │                       ParametreSite, ReseauSocial, LienNavigation
│  ├─ Enum/                CategorieProjet
│  ├─ Form/                Formulaires Symfony
│  ├─ Repository/          Requêtes Doctrine
│  ├─ Service/             EnvoiImage, EnvoiEmailContact
│  └─ Twig/                SiteExtension (icônes et navigation de l'en-tête)
├─ templates/              Twig : accueil, projets, sécurité, admin, emails
├─ tests/                  PHPUnit : entités, repositories, contrôleurs
└─ translations/           messages.fr.yaml, messages.en.yaml
```

## Isotopes : catégories partagées

Les isotopes sont des catégories communes aux projets et aux diplômes/certifications. Ils alimentent
les filtres des deux sections publiques ; chaque entrée peut être associée à une ou plusieurs catégories.

La gestion CRUD des isotopes est accessible depuis **Espace privé → Projets** et
**Espace privé → Diplômes et certifications**. Dans chaque écran, le panneau **Isotopes** permet
d’ajouter, modifier ou supprimer une catégorie. Son ordre est attribué automatiquement.

Dans le formulaire d’un projet ou d’un diplôme/certification, cochez une ou plusieurs catégories.
Les cases sont alimentées par les isotopes existants. La migration `Version20261211010000` ajoute
les catégories de départ **Front end**, **Back end** et **IA** si elles n’existent pas déjà.

Supprimer un isotope ne supprime aucun projet ni diplôme/certification : les éléments associés
perdent seulement cette étiquette. Les compteurs du panneau d’administration indiquent son utilisation.

Notes techniques :

- entité `App\Entity\Isotope` (table `isotope`) ;
- relations plusieurs-à-plusieurs `projet_isotope` et `certification_isotope` ;
- migrations `Version20261207031133` et `Version20261207040000` pour la transition des catégories historiques de projets ;
- migration `Version20261209010000` pour les tables des diplômes/certifications et leur relation aux isotopes ;
- migration `Version20261210010000` pour le type diplôme/certification ;
- migration `Version20261211010000` pour les catégories par défaut.

## Gérer les fichiers images (écran Logos)

L'écran **Logos** centralise toutes les images du site, rangées en trois catégories :

| Catégorie | Usage | Formats | Taille | Dossier |
| --- | --- | --- | --- | --- |
| Réseaux sociaux | Icônes en haut à gauche | PNG, JPG, WebP, SVG | 2 Mo | `public/uploads/icones-reseaux` |
| Projets | Images des cartes projets | PNG, JPG, WebP, SVG, PDF | 8 Mo | `public/uploads/icones-projets` |
| Compétences | Logos sous les blocs | PNG, JPG, WebP, SVG, PDF | 8 Mo | `public/uploads/icones-competences` |

Un fichier PDF n'est jamais affiché dans une balise `img` : l'accueil et le back-office montrent
alors un repère « PDF ». Le filtre **Toutes / Réseaux sociaux / Projets / Compétences** en haut de
la liste affiche les compteurs et limite la grille à la catégorie choisie. Pour les projets, choisir
une image de la bibliothèque dans le formulaire du projet ; elle remplace alors son image historique.

Changer la catégorie d'un fichier le déplace automatiquement dans le bon dossier, sans le
renvoyer : ouvrir **Modifier**, choisir une autre catégorie, enregistrer.

## Gérer les logos des compétences

Les logos ne sont plus écrits dans le code : ils sont envoyés depuis le back-office.

1. Se connecter, puis ouvrir **Logos** dans le menu de gauche (`/espace-prive/logos`).
2. Cliquer sur **Nouveau logo**.
3. Choisir la catégorie, saisir le nom et envoyer le fichier. La position d’affichage est calculée
   automatiquement : aucun numéro d’ordre n’est demandé.
4. Pour **Compétences**, sélectionner dans le formulaire un ou plusieurs blocs où afficher le logo.
   Pour **Réseaux sociaux**, saisir aussi l’adresse à ouvrir au clic : l’icône rejoint l’en-tête.
5. Enregistrer. Le logo apparaît dans la liste avec son aperçu.

### Envoyer des logos directement depuis une compétence

Ouvrir **Compétences**, puis un bloc (ou **Nouveau bloc**). Sous la liste des logos, la ligne
**Ajouter des logos depuis mon ordinateur** ouvre l'explorateur de fichiers : plusieurs
fichiers peuvent être sélectionnés d'un coup. À l'enregistrement :

- un logo est créé pour chaque fichier, avec pour nom le nom du fichier (« symfony-logo.png »
  devient « Symfony logo », modifiable ensuite dans **Logos » Modifier**) ;
- chaque logo est rattaché au bloc en cours et placé à la fin de la liste ;
- les fichiers PDF sont acceptés : sur l'accueil, un repère « PDF » remplace l'image, car un
  PDF ne peut pas s'afficher dans une balise `img`.

La ligne d'envoi est placée juste sous la liste **Logos affichés**. L’ordre des logos est attribué automatiquement.
Le bouton orange affiche **Ajouter** lors d'une création et **Modifier** lors d'une modification, dans tous les formulaires de l'espace privé.

### Logos déjà présents mais invisibles

Une base installée sans les données de démonstration peut contenir les logos sans qu'aucun
bloc ne les affiche : les cadres indiquent alors « Les logos de ce bloc arrivent bientôt ».
La migration `Version20261207010000` rétablit les rattachements d'origine (Cloud Shell et
Colonne pour Full-Stack, Raycast pour Front-end, Gemini, Cloud Shell et Raycast pour IA et
outils). Elle ne touche pas aux blocs qui ont déjà au moins un logo. Pour rattacher d'autres
logos, il suffit de cocher dans la liste puis d'enregistrer.

Points à connaître :

- Supprimer un logo le retire automatiquement de tous les blocs qui l'utilisaient.
- Modifier un logo sans envoyer de nouvelle image conserve le fichier existant.
- Remplacer l'image d'un logo supprime proprement l'ancien fichier du dossier correspondant à sa catégorie sous `public/uploads/icones-*`.
- Les URL utilisent le slug du logo (`/espace-prive/logos/symfony/modifier`) : aucun identifiant numérique.

## Diplômes et certifications

La section **Diplômes et certifications** se trouve entre Compétences et Contact. Elle affiche toujours les entrées sous forme de cartes, filtrables par les isotopes partagés avec les projets. Le panneau de gestion des isotopes est disponible dans les espaces privés Projets et Diplômes et certifications.

Depuis **Espace privé → Diplômes et certifications**, l’administrateur peut créer, modifier et supprimer
une entrée. Le formulaire présente deux choix exclusifs côte à côte (« Diplôme » et « Certification »), puis le titre, l’année, la description, les isotopes sous forme de cases à cocher, un lien de consultation facultatif et l’image. Les catégories disponibles sont partagées avec les projets et s’ajoutent depuis le panneau Isotopes de cet espace privé.

Toutes les entrées enregistrées sont affichées sur le site. Le bouton public indique le type choisi : « Voir le diplôme » ou « Voir la certification ». Il ouvre le lien de consultation renseigné ou, à défaut, l’image du document ; cliquer sur l’image l’ouvre aussi dans un nouvel onglet. Les images PNG, JPG et WebP sont acceptées jusqu’à 6 Mo. En modification, envoyer une nouvelle image remplace et supprime l’ancienne ; laisser le champ vide conserve l’image existante. L’ordre d’affichage est attribué automatiquement.

## Modifier les textes, les icônes et la navigation

Trois écrans de l'espace privé permettent de changer le contenu de l'accueil sans toucher au code.

### 1. Textes accueil (`/espace-prive/textes-accueil`)

Un seul formulaire regroupe : le nom affiché en haut du site, le titre principal et sa partie
orange (« Développeur » / « Full Stack »), le texte sous le titre, le libellé du bouton de
défilement et les titres des sections Projets, Compétences et Contact.

La ligne de réglages est unique : elle est créée automatiquement avec des valeurs par défaut
si elle n'existe pas encore, le site reste donc affichable sur une base vide.

Sur la même page, deux jeux de pastilles règlent la couleur du titre : une teinte pour le
titre principal, une pour la partie accentuée (`defaut`, `orange`, `creme`, `gris`, `blanc`).
La valeur `defaut` suit le thème : blanc en sombre, noir en clair.

### 2. Réseaux sociaux (`/espace-prive/reseaux`)

Chaque icône possède trois informations :

- **Nom** : sert de texte alternatif et de libellé pour les lecteurs d'écran ;
- **Icône** : PNG, JPG, WebP ou SVG, 1 Mo maximum, format carré conseillé ;
- **Lien** : adresse libre ouverte au clic (`https://…`), validée par le formulaire.

L'ordre d'affichage est attribué automatiquement : chaque nouvelle icône arrive à la fin de la liste.
Une icône décochée « Afficher sur le site » reste enregistrée mais n'apparaît pas.
Les images sont rangées dans `public/uploads/reseaux`, et l'ancien fichier est supprimé
lorsqu'une icône est remplacée ou supprimée.

### 3. Barre de navigation (`/espace-prive/navigation`)

Chaque lien possède un **texte** et une **destination**, qui peut être :

- une ancre de la page d'accueil : `#projets`, `#competences`, `#contact` ;
- une adresse complète : `https://exemple.fr` ;
- un chemin du site : `/projets/webblog`.

Toute autre valeur (`javascript:…` par exemple) est refusée par la validation. Les ancres sont
préfixées par l'adresse d'accueil, les adresses externes s'ouvrent dans un nouvel onglet.

### Contenu posé à l'installation

La migration `Version20261206230000` inscrit le contenu d'origine : les quatre liens
Accueil, Projets, Compétences et Contact, les icônes GitHub et LinkedIn avec leurs liens,
et les textes par défaut de l'accueil. Rien ne disparaît donc de l'en-tête sur une base
existante, et rien n'est écrasé :

- si la table des liens est vide, les quatre liens sont ajoutés un par un ;
- les icônes ne sont ajoutées que si vous n'en avez encore créé aucune ;
- la fiche de textes n'est créée que si elle n'existe pas.

`doctrine:fixtures:load` n'est pas nécessaire : il viderait vos projets, vos messages et
votre compte. Le contenu de départ arrive avec `doctrine:migrations:migrate`.

### Points à connaître

- Les icônes de réseaux et les liens de navigation sont lus une fois par requête par
  `App\Twig\SiteExtension`, puis réutilisés : l'en-tête reste identique sur toutes les pages.
- Les URL utilisent le slug (`/espace-prive/reseaux/github/modifier`) : aucun identifiant numérique.
- Chaque suppression est protégée par un jeton CSRF propre à l'élément supprimé.
- Les trois écrans sont réservés à l'administrateur connecté ; les adresses renvoient vers
  `/connexion` pour un visiteur.

## Traductions

Tout le site existe en français et en anglais. Quatre fichiers couvrent l'ensemble :

| Fichier | Contenu |
| --- | --- |
| `translations/messages.{fr,en}.yaml` | Interface publique, espace privé, noms des couleurs, confirmations (`flash.…`) |
| `translations/validators.{fr,en}.yaml` | Messages de validation des formulaires (`validation.…`) |
| `translations/contenu.en.yaml` | Textes libres saisis dans l'espace privé : la clé est le texte français |

Changer la langue des textes de l'accueil ou d'un lien de navigation :

1. saisir le texte **en français** dans l'espace privé (langue de référence) ;
2. ouvrir `translations/contenu.en.yaml` et ajouter la ligne
   `"Texte français": "English text"` ;
3. rien d'autre à faire : un texte sans traduction reste affiché tel quel.

Les libellés, aides et exemples des formulaires utilisent des clés (`champ.…`) : ils suivent
donc la langue choisie, y compris à l'intérieur du back-office.

## Publier le projet sur GitHub

Le dépôt ne doit contenir que le code : `vendor/`, `var/`, `.env.local` et les fichiers envoyés
depuis le back-office sont déjà exclus par `.gitignore`.

### 1. Créer le dépôt

Sur GitHub : **New repository**, nom `makan-portfolio`, visibilité au choix
(public ou privé), **sans** cocher « Add a README » ni « .gitignore ».

### 2. Envoyer le code

Dans le dossier du projet, avec Git installé (Git for Windows) :

```bash
git init
git add .
git commit -m "Portfolio Symfony : accueil, projets, compétences et espace privé"
git branch -M main
git remote add origin https://github.com/VOTRE_COMPTE/makan-portfolio.git
git push -u origin main
```

### 3. Vérifier avant de publier

```bash
git status --short
```

Aucune ligne ne doit mentionner `vendor/`, `var/`, `.env.local` ou vos images envoyées. Le
fichier `.env` est publié : il ne contient que des valeurs neutres (`root` sans mot de passe),
les vraies valeurs restant dans `.env.local`.

### 4. Récupérer le projet ailleurs

```bash
git clone https://github.com/VOTRE_COMPTE/makan-portfolio.git
cd makan-portfolio
composer install
cp .env.local.example .env.local     # puis renseigner les valeurs
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load  # facultatif : données de démonstration
php -S localhost:8000 -t public public/routeur-dev.php
```

### 5. Vérification automatique

`.github/workflows/tests.yml` lance à chaque envoi la suite PHPUnit, `lint:twig` et `lint:yaml`
sur une base MySQL vierge : l'onglet **Actions** du dépôt affiche un ✅ vert, ou le détail de
l'échec.

### 6. Mettre à jour le dépôt

```bash
git add .
git commit -m "Description du changement"
git push
```

> Un mot de passe d'application Gmail ou une vraie clé ne doit jamais être enregistré dans un
> fichier suivi par Git. Si cela arrive, changer la clé immédiatement : l'historique conserve
> tout ce qui a été envoyé.

## Tests

La base de test est séparée (`portfolio_test`). Elle se crée une seule fois :

```powershell
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test
```

Puis lancer la suite :

```powershell
php bin/phpunit
```

La sortie doit se terminer par `OK`. Le nombre de tests et d’assertions dépend de la version du projet.

## Cinq passes de vérification avant production

1. **Fonctionnelle** — Parcourir l'accueil, filtrer les projets, ouvrir une fiche,
   envoyer un message, se connecter, créer puis supprimer un projet, un bloc de
   compétences et un message.
2. **Sécurité** — Vérifier qu'aucune URL ne contient `/admin` ni `{id}`, que
   `/espace-prive` redirige un visiteur anonyme, et que les formulaires refusent
   un jeton CSRF invalide.
3. **Données** — Lancer `php bin/console doctrine:schema:validate` et vérifier que
   le schéma correspond au mapping.
4. **Tests** — Lancer `php bin/phpunit` et obtenir `OK`.
5. **Affichage** — Tester sur ordinateur, tablette (768 px) et téléphone (390 px),
   en thème sombre et en thème clair, en français et en anglais, et vérifier que
   la page reste utilisable sans JavaScript.

## Mise en production

1. `APP_ENV=prod` et `APP_DEBUG=0` dans `.env.local`.
2. `composer install --no-dev --optimize-autoloader`.
3. `php bin/console cache:clear` puis `php bin/console cache:warmup`.
4. Le document root du serveur pointe vers `public/`.
5. Les dossiers `public/uploads/` et `var/` doivent être accessibles en écriture.
6. Le fichier `.env.local` ne doit jamais être publié dans un dépôt Git.
