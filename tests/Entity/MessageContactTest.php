<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\MessageContact;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie la référence aléatoire des messages de contact.
 */
class MessageContactTest extends TestCase
{
    public function testLaReferenceEstAleatoireEtHexadecimale(): void
    {
        $premier = new MessageContact();
        $second = new MessageContact();

        self::assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $premier->getReference());
        self::assertNotSame($premier->getReference(), $second->getReference());
    }

    public function testUnMessageEstNonLuParDefaut(): void
    {
        $message = new MessageContact();

        self::assertFalse($message->isLu());
        self::assertFalse($message->isEmailEnvoye());
    }
}
