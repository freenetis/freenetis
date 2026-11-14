<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * K čemu kategorie souborů patří (`File_category_Model`). Stará verze
 * má pro hodnotu 1 dvě jména — `T_EMAIL_ATTACHMENT` a `FILE` —
 * a druhým se ptá, jestli jde soubor otevřít (`controllers/files.php:125`).
 */
enum FileCategoryKind: int
{
    case EmailAttachment = 1;
    case DevicePhotos = 2;
    case ContractScans = 3;
    case Contract = 4;
    case ImageThumbnails = 5;
    case TicketAttachments = 6;
}
