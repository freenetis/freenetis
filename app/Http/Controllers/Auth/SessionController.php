<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Auth\Actions\AttemptLogin;
use App\Domain\Auth\LoginOutcome;
use App\Domain\Auth\Queries\FirstMemberAccount;
use App\Domain\Auth\Queries\LandingPage;
use App\Domain\Dashboard\Queries\FavouritePages;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenant;
use App\Http\Requests\LoginRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use App\Support\Uploads\UploadLimit;
use App\Ui\Envelope\UiView;
use App\Ui\Session\SessionPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The session is a cookie in the `web` group, so CSRF applies here too.
 */
class SessionController extends Controller
{
    /** The frontend builds the menu, the header and the favourites from this. */
    public function show(Request $request, Settings $settings, FavouritePages $favourites, FirstMemberAccount $account, LandingPage $landing, UploadLimit $uploads, Tenancy $tenancy): UiView
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        [$tenants, $chosen, $home] = $this->tenants($request, $user, $tenancy);

        return UiView::make('session', new SessionPayload(
            userId: $user->id,
            username: is_string($user->login) ? $user->login : '',
            fullName: $user->fullName(),
            userType: $user->type->value,
            memberId: $user->member_id,
            memberAccountId: $tenancy->everywhere(static fn (): ?int => $account->of($user->member_id)),
            currency: $settings->string('currency'),
            mapyczToken: $settings->string('mapycz_token'),
            favourites: array_values($favourites->of($user)->map(
                static fn (UserFavouritePage $page): array => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'page' => $page->page,
                    'tenant' => $page->tenant?->slug,
                    'default_page' => $page->default_page === true,
                ],
            )->all()),
            ipAddress: $request->ip(),
            landing: $landing->for($user),
            maxUploadSize: $uploads->bytes(),
            tenants: $tenants,
            tenant: $chosen,
            homeTenant: $home,
        )->toUiArray());
    }

    /** @return array{list<array{slug: string, name: string}>, string|null, string|null} the tenants to choose from, the chosen one, the home one */
    private function tenants(Request $request, User $user, Tenancy $tenancy): array
    {
        $readable = $request->attributes->get(ResolveTenant::READABLE);
        $chosen = $request->attributes->get(ResolveTenant::CHOSEN);
        $homeId = $tenancy->everywhere(static fn (): mixed => $user->member()->value('tenant_id'));

        $tenants = [];
        $home = null;
        foreach (is_iterable($readable) ? $readable : [] as $tenant) {
            if ($tenant instanceof Tenant) {
                $tenants[] = ['slug' => $tenant->slug, 'name' => $tenant->name];
                $home = $tenant->id === $homeId ? $tenant->slug : $home;
            }
        }

        return [$tenants, $chosen instanceof Tenant ? $chosen->slug : null, $home];
    }

    public function store(LoginRequest $request, AttemptLogin $attempt, LandingPage $landing): JsonResponse|UiView
    {
        $result = $attempt->handle(
            $request->string('username')->toString(),
            $request->string('password')->toString(),
            $request->ip(),
        );

        if ($result->outcome === LoginOutcome::PasswordChangeRequired) {
            $request->session()->put('one_time_password_user', $result->user?->id);
            $request->session()->put('one_time_password_at', now()->getTimestamp());
            $request->session()->regenerate();

            return response()->json(['password_change_required' => true]);
        }

        if ($result->outcome !== LoginOutcome::Ok || ! $result->user instanceof User) {
            return UiView::refused($this->refusal($result->outcome), 422);
        }

        Auth::login($result->user);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'redirect' => $landing->for($result->user),
            'user' => ['id' => $result->user->id],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => __('auth.logged_out')]);
    }

    private function refusal(LoginOutcome $outcome): string
    {
        return $outcome === LoginOutcome::MemberLocked
            ? __('auth.locked')
            : __('auth.failed');
    }
}
