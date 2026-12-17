<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Received or sent SMS (`Sms_message_Model`). `state` got no enum: it means
 * read for a received message and the send result for a sent one.
 */
enum SmsDirection: int
{
    case Received = 0;
    case Sent = 1;
}
