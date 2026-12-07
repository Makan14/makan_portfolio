<?php

/**
 * Routeur du serveur de développement PHP (php -S).
 *
 * Il sert directement les fichiers présents dans public/ (CSS, JavaScript,
 * images, polices) avec le bon type MIME, puis transmet tout le reste à
 * Symfony. Utile pour tester le site sous Windows avec XAMPP, sans Apache.
 */

declare(strict_types=1);

$chemin = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (PHP_SAPI === 'cli-server' && is_file($chemin) && $chemin !== __FILE__) {
    return false;
}

require __DIR__ . '/index.php';
