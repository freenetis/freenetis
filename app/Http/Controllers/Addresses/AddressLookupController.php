<?php

declare(strict_types=1);

namespace App\Http\Controllers\Addresses;

use App\Domain\Addresses\FoundAddress;
use App\Domain\Addresses\Queries\AddressLookup;
use App\Http\Controllers\Controller;
use App\Models\AddressPoint;
use App\Models\User;
use App\Services\ServiceUnavailable;
use App\Support\Settings\Settings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Our addresses first, then those of the Czech register; the register being out of order leaves ours. */
final class AddressLookupController extends Controller
{
    private const int SHORTEST = 3;

    public function index(Request $request, AddressLookup $lookup, Settings $settings, #[CurrentUser] User $user): JsonResponse
    {
        $search = $request->string('search')->trim()->limit(150, '')->toString();
        $found = [];
        $notice = null;

        if (mb_strlen($search) >= self::SHORTEST) {
            $found = $user->can('viewAny', AddressPoint::class) ? $lookup->ours($search) : [];

            try {
                $found = [...$found, ...$settings->bool('cuzk_whisper_enabled') ? $lookup->register($search) : []];
            } catch (ServiceUnavailable $exception) {
                report($exception);
                $notice = __('addresses.register_unavailable');
            }
        }

        return new JsonResponse([
            'data' => array_map(static fn (FoundAddress $address): array => [
                'label' => $address->label,
                'source' => $address->source,
                'source_label' => __("addresses.sources.{$address->source}"),
                'values' => $address->values,
            ], $found),
            'meta' => ['notice' => $notice],
        ]);
    }
}
