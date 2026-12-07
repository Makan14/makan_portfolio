<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Controller\LangueController;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Applique la langue choisie en session à chaque requête.
 *
 * Sans ce listener, Symfony repasserait en français après chaque navigation.
 */
#[AsEventListener(event: RequestEvent::class, priority: 20)]
class LocaleListener
{
    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->hasSession()) {
            return;
        }

        $locale = $request->getSession()->get('_locale');
        if (is_string($locale) && in_array($locale, LangueController::LANGUES, true)) {
            $request->setLocale($locale);
        }
    }
}
