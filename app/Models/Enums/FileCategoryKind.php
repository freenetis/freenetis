<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * What a file category belongs to (`File_category_Model`). Legacy names value 1
 * twice, `T_EMAIL_ATTACHMENT` and `FILE`, and asks the latter whether a file
 * can be opened.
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
