# Mettre le portfolio en ligne gratuitement

Le site utilise PHP 8.4, MySQL/MariaDB, Composer et des fichiers envoyés depuis le
back-office. Il lui faut donc un hébergement PHP — pas un hébergeur de sites statiques.

## Ce qu'il faut exiger de l'hébergeur

| Besoin | Pourquoi |
| --- | --- |
| PHP 8.2 ou plus | `composer.json` demande `>=8.2` |
| MySQL ou MariaDB | contenus, messages, comptes |
| Accès SSH avec Composer | `composer install` et `bin/console` sur le serveur |
| HTTPS | sinon les recruteurs voient « non sécurisé » |
| Dossier `public/uploads` écrivable | envoi des logos et images |
| Pas de mise en veille | un site qui s'endort met 20 s à répondre |

## Recommandation : alwaysdata, offre Free

Hébergement français (Paris), 0 € à vie, sans carte bancaire : 1 Go SSD, 256 Mo de RAM,
¼ de CPU, PHP 8.4, MySQL, SSH, certificat HTTPS, adresse `identifiant.alwaysdata.net`,
sauvegardes sur 3 jours.

Deux limites à connaître : l'offre gratuite est réservée à un usage **personnel** (un portfolio
y entre) et les sites sont limités à l'adresse `alwaysdata.net` — pas de nom de domaine
personnel sans passer au plan Plus (5 € HT/mois).

### 1. Créer le compte

1. `https://www.alwaysdata.com/fr/` → **Inscription** → offre **Free**.
2. Choisir un identifiant court et professionnel : il apparaîtra dans l'URL
   (`prenom-nom.alwaysdata.net`).

### 2. Base de données

1. Interface d'administration → **Bases de données** → **MySQL** → **Ajouter**.
2. Noter les valeurs générées : nom de la base, utilisateur, mot de passe, hôte
   (`mysql.alwaysdata.com`).

### 3. Site

1. **Sites** → **Ajouter un site**.
2. Type : **Apache** (PHP), version PHP : **8.4**.
3. Adresse : `prenom-nom.alwaysdata.net`.
4. Racine : `/home/IDENTIFIANT/portfolio/public` — le dossier `public` du projet, jamais la
   racine : sinon `.env` et `var/` seraient téléchargeables.

### 4. Envoyer le code

En SSH depuis votre PC :

```bash
ssh IDENTIFIANT@ssh.alwaysdata.com
cd ~
git clone https://github.com/Makan14/makan_portfolio.git portfolio
cd portfolio
composer install --no-dev --optimize-autoloader
```

Sans Git sur le serveur : `scp Makan_Portfolio.zip IDENTIFIANT@ssh.alwaysdata.com:~` puis
`unzip Makan_Portfolio.zip -d portfolio`.

### 5. Fichier `.env.local` sur le serveur

À créer dans `~/portfolio/.env.local` :

```
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=une_longue_chaine_aleatoire
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@mysql.alwaysdata.com:3306/NOM_BASE?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
CONTACT_TO_EMAIL=makan.contact14@gmail.com
MAILER_DSN=smtp://makan.contact14@gmail.com:MOT_DE_PASSE_APPLICATION@smtp.gmail.com:587
MAILER_FROM=makan.contact14@gmail.com
DEFAULT_URI=https://prenom-nom.alwaysdata.net
```

`APP_SECRET` : une chaîne longue et aléatoire, par exemple la sortie de
`php -r "echo bin2hex(random_bytes(32));"`.

### 6. Base et cache

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear
chmod -R 775 var public/uploads
```

### 7. Compte administrateur

Ouvrir `https://prenom-nom.alwaysdata.net/inscription` : le premier compte inscrit devient
administrateur. Choisissez un mot de passe long, il est public sur Internet.

### 8. Vérifications

- le site s'affiche en **HTTPS** ;
- `/connexion` fonctionne ;
- un logo envoyé depuis l'espace privé s'affiche (signe que `public/uploads` est écrivable) ;
- `https://prenom-nom.alwaysdata.net/.env` renvoie une erreur 404.

## Mises à jour

```bash
ssh IDENTIFIANT@ssh.alwaysdata.com
cd ~/portfolio
git pull
composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear
```

## Les autres options, sans détour

| Offre | Verdict pour ce projet |
| --- | --- |
| **GitHub Pages**, Netlify, Vercel | ✗ Sites statiques uniquement : aucun PHP, pas de base de données |
| **InfinityFree**, Byet, TinkerHost | ~ PHP et MySQL gratuits, mais FTP seul, sans SSH ni Composer : il faut envoyer `vendor/` (9 Mo) et jouer les migrations à la main. Dépannage, pas un portfolio durable |
| **Render / Railway / Koyeb** | ~ Nécessite un `Dockerfile`, base de données gratuite souvent limitée dans le temps, services mis en veille |
| **Oracle Cloud Always Free** | ~ Vrai serveur gratuit, mais carte bancaire pour vérifier l'identité et administration Linux complète (Apache, PHP, MySQL) |
| **alwaysdata Free** | ✓ Meilleur rapport simplicité/prix : SSH, Composer, MySQL, HTTPS, sans carte |
| **alwaysdata Plus ou mutualisé OVH** | ✓ 5 €/mois (ou 3 à 6 €) pour un vrai nom de domaine, `makan-macalou.fr`, plus crédible sur un CV |

## Conseil pour les recruteurs

L'adresse et la première impression comptent plus que la puissance du serveur :

1. un **nom de domaine** (`prenom-nom.fr`, 8 à 12 € par an) donne un lien propre pour le CV et
   LinkedIn — l'offre gratuite d'alwaysdata ne l'autorise pas ;
2. un **temps de réponse sous 1 s** : `APP_DEBUG=0` et `cache:warmup` en production ;
3. le lien en **HTTPS**, jamais en `http://` ;
4. **des contenus réels** : projets, captures, compétences, et un formulaire de contact qui
   répond vraiment — testez-le avant d'envoyer le lien ;
5. le **dépôt GitHub public** en second lien : un recruteur regarde autant le code que le site.
