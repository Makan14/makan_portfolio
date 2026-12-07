<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\MessageContact;
use App\Repository\MessageContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

/**
 * Consultation et suppression des messages du formulaire de contact.
 *
 * Chaque message possède une référence aléatoire utilisée dans l'URL :
 * aucune énumération possible d'un message à l'autre.
 */
#[Route('/espace-prive/messages', name: 'app_admin_message_')]
class MessageAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageContactRepository $messageContactRepository,
    ) {
    }

    #[Route('', name: 'liste', methods: ['GET'])]
    public function liste(): Response
    {
        return $this->render('admin/messages/liste.html.twig', [
            'messages' => $this->messageContactRepository->trouverRecents(100),
            'messages_non_lus' => $this->messageContactRepository->compterNonLus(),
        ]);
    }

    #[Route('/{reference}', name: 'detail', methods: ['GET'], requirements: ['reference' => '[a-f0-9]{16}'])]
    public function detail(#[MapEntity(mapping: ['reference' => 'reference'])] MessageContact $message): Response
    {
        if (!$message->isLu()) {
            $message->setLu(true);
            $this->entityManager->flush();
        }

        return $this->render('admin/messages/detail.html.twig', [
            'message' => $message,
        ]);
    }

    #[Route('/{reference}/supprimer', name: 'supprimer', methods: ['POST'], requirements: ['reference' => '[a-f0-9]{16}'])]
    public function supprimer(Request $request, #[MapEntity(mapping: ['reference' => 'reference'])] MessageContact $message): Response
    {
        $jeton = (string) $request->request->get('_token', '');
        if (!$this->isCsrfTokenValid('supprimer_message_' . $message->getReference(), $jeton)) {
            $this->addFlash('erreur', 'flash.jeton_de_securite_invalide_suppression_annulee');

            return $this->redirectToRoute('app_admin_message_liste');
        }

        $this->entityManager->remove($message);
        $this->entityManager->flush();

        $this->addFlash('succes', 'flash.le_message_a_ete_supprime');

        return $this->redirectToRoute('app_admin_message_liste', [], Response::HTTP_SEE_OTHER);
    }
}
