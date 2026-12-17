<?php

declare(strict_types=1);

namespace App\Domain\Network\Actions;

use App\Models\Vlan;

final class CreateVlan
{
    public function handle(string $name, int $tag, ?string $comment): Vlan
    {
        return Vlan::query()->create([
            'name' => $name,
            'tag_802_1q' => $tag,
            'comment' => $comment,
        ]);
    }
}
