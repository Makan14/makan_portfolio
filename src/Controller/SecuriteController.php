<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Connexion, inscription initiale et déconnexion du propriétaire.
 *
 * L'inscription est ouverte uniquement tant qu'aucun compte n'existe.
 * Elle se referme automatiquement après la création du compte, et se
 * réouvre si le compte est supprimé depuis le back-office.
 */
class SecuriteController extends AbstractController
{
    #[Route('/connexion', name: 'app_connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $authenticationUtils, UtilisateurRepository $utilisateurRepository): Response
    {
        // Un utilisateur déjà connecté n'a rien à faire ici.
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('app_tableau_de_bord');
        }

        // Aucun compte : on redirige vers l'inscription initiale.
        if (!$utilisateurRepository->unCompteExiste()) {
            return $this->redirectToRoute('app_inscription');
        }

        return $this->render('securite/connexion.html.twig', [
            'dernier_email' => $authenticationUtils->getLastUsername(),
            'erreur' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function inscription(
        Request $request,
        UtilisateurRepository $utilisateurRepository,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $entityManager,
    ): Response {
        // Un seul compte possible : dès qu'il existe, l'inscription est fermée.
        if ($utilisateurRepository->unCompteExiste()) {
            if ($this->getUser() !== null) {
                return $this->redirectToRoute('app_tableau_de_bord');
            }

            $this->addFlash('erreur', 'flash.un_compte_existe_deja_connectez_vous_pour_accede');

            return $this->redirectToRoute('app_connexion');
        }

        $utilisateur = new Utilisateur();
        $formulaire = $this->createForm(InscriptionType::class, $utilisateur);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $motDePasse = (string) $formulaire->get('motDePasseEnClair')->getData();
            $utilisateur->setPassword($hasher->hashPassword($utilisateur, $motDePasse));
            $utilisateur->setRoles(['ROLE_ADMIN']);

            $entityManager->persist($utilisateur);
            $entityManager->flush();

            $this->addFlash('succes', 'flash.compte_cree_vous_pouvez_maintenant_vous_connecte');

            return $this->redirectToRoute('app_connexion', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('securite/inscription.html.twig', [
            'formulaire' => $formulaire,
        ], new Response(null, $formulaire->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/deconnexion', name: 'app_deconnexion', methods: ['GET'])]
    public function deconnexion(): never
    {
        // Intercepté par le pare-feu de sécurité : jamais exécuté.
        throw new \LogicException('Cette route est gérée par le pare-feu de sécurité.');
    }
}
