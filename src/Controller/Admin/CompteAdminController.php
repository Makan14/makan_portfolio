<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Gestion du compte administrateur.
 *
 * Aucune route ne reçoit d'identifiant : la cible est toujours l'utilisateur
 * connecté, donc impossible de supprimer un autre compte en modifiant l'URL.
 */
#[Route('/espace-prive/compte', name: 'app_admin_compte_')]
class CompteAdminController extends AbstractController
{
    #[Route('', name: 'detail', methods: ['GET'])]
    public function detail(): Response
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        return $this->render('admin/compte.html.twig', [
            'utilisateur' => $utilisateur,
        ]);
    }

    #[Route('/supprimer', name: 'supprimer', methods: ['POST'])]
    public function supprimer(
        Request $request,
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage,
    ): Response {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_compte', $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_compte_detail');
        }

        // Déconnexion puis suppression : la place redevient libre pour une
        // nouvelle inscription.
        $tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        $entityManager->remove($utilisateur);
        $entityManager->flush();

        return $this->redirectToRoute('app_inscription', [], Response::HTTP_SEE_OTHER);
    }
}
