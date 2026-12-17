<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * What `device_active_links_map.device_id` points at (`Device_active_link_Model`):
 * a device or a device template. `type` is a discriminator, not data; legacy
 * switches the join by it.
 */
enum DeviceLinkTarget: int
{
    case Device = 1;
    case Template = 2;
}
