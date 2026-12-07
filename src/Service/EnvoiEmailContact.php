<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\MessageContact;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Envoie par email les messages du formulaire de contact.
 *
 * En cas d'échec du SMTP, l'erreur est journalisée et le message reste
 * enregistré en base : aucune demande n'est perdue.
 */
class EnvoiEmailContact
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        private readonly string $emailDestinataire,
        private readonly string $emailExpediteur,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function envoyer(MessageContact $message): bool
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->emailExpediteur, 'Portfolio Makan Macalou'))
            ->replyTo(new Address($message->getEmail(), $message->getEntreprise() ?: $message->getEmail()))
            ->to($this->emailDestinataire)
            // Objet et libellés dans la langue de la session du propriétaire.
            ->subject(
                $this->translator->trans('email.objet_du_message', ['%objet%' => $message->getObjet()])
            )
            ->htmlTemplate('emails/contact.html.twig')
            ->context([
                'message' => $message,
                // TranslatableMessage : le gabarit traduit au moment du rendu.
                'titre' => new TranslatableMessage('email.titre'),
                'libelles' => [
                    'entreprise' => new TranslatableMessage('email.entreprise'),
                    'email' => new TranslatableMessage('email.email'),
                    'telephone' => new TranslatableMessage('email.telephone'),
                    'objet' => new TranslatableMessage('email.objet'),
                    'reference' => new TranslatableMessage('email.reference'),
                ],
            ]);

        try {
            $this->mailer->send($email);

            return true;
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Envoi email de contact impossible : {erreur}', [
                'erreur' => $e->getMessage(),
                'message_id' => $message->getId(),
            ]);

            return false;
        }
    }
}
