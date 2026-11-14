<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Přijatá, nebo odeslaná SMS (`Sms_message_Model`). Sloupec `state`
 * výčet nedostal: u přijaté znamená přečteno, u odeslané výsledek
 * odeslání, takže jeho význam závisí na tomhle sloupci.
 */
enum SmsDirection: int
{
    case Received = 0;
    case Sent = 1;
}
