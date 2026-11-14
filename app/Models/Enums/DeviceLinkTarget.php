<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Na co míří `device_active_links_map.device_id` (`Device_active_link_Model`):
 * na zařízení, nebo na šablonu zařízení. Sloupec `type` je rozlišovač,
 * ne údaj, a stará verze podle něj mění join
 * (`models/device_active_link.php:203`).
 */
enum DeviceLinkTarget: int
{
    case Device = 1;
    case Template = 2;
}
