<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Gère l'enregistrement et la suppression des images envoyées depuis le back-office.
 *
 * Les fichiers sont stockés dans public/uploads, donc servis directement par le
 * serveur web sans passer par Symfony.
 */
class EnvoiImage
{
    public function __construct(
        private readonly string $dossierPublic,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * Enregistre l'image et renvoie son nom de fichier.
     *
     * Un nom aléatoire est utilisé : aucun risque d'écrasement ni de collision
     * entre deux envois portant le même nom d'origine.
     */
    public function enregistrer(File $fichier, string $sousDossier): string
    {
        $repertoire = $this->dossierPublic . '/uploads/' . trim($sousDossier, '/');
        $this->filesystem->mkdir($repertoire, 0775);

        // L'extension d'origine est conservée en priorité : un PDF envoyé
        // reste un PDF, sans quoi il serait renommé en « jpg ».
        $extension = $fichier->getClientOriginalExtension() ?: '';
        if ($extension === '') {
            $extension = $fichier instanceof UploadedFile
                ? ($fichier->guessExtension() ?? 'jpg')
                : ($fichier->getExtension() ?: 'jpg');
        }
        $extension = mb_strtolower($extension);

        $nom = bin2hex(random_bytes(8)) . '-' . time() . '.' . $extension;
        $fichier->move($repertoire, $nom);

        return $nom;
    }

    /**
     * Supprime une image si elle existe encore.
     */
    public function supprimer(?string $nomFichier, string $sousDossier): void
    {
        if ($nomFichier === null || $nomFichier === '') {
            return;
        }

        $chemin = $this->dossierPublic . '/uploads/' . trim($sousDossier, '/') . '/' . $nomFichier;
        if (is_file($chemin)) {
            $this->filesystem->remove($chemin);
        }
    }

    /**
     * Indique si un fichier envoyé est une image affichable par le navigateur.
     *
     * Un PDF ne peut pas être montré dans une balise img : le gabarit affiche
     * alors une vignette avec le nom du fichier.
     */
    public function estImage(?string $nomFichier): bool
    {
        if ($nomFichier === null || $nomFichier === '') {
            return false;
        }

        $extension = mb_strtolower(pathinfo($nomFichier, PATHINFO_EXTENSION));

        return in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'avif'], true);
    }

    /**
     * Construit le chemin public utilisable dans un template.
     */
    public static function cheminPublic(?string $nomFichier, string $sousDossier): ?string
    {
        if ($nomFichier === null || $nomFichier === '') {
            return null;
        }

        return 'uploads/' . trim($sousDossier, '/') . '/' . $nomFichier;
    }
}
