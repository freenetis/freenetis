<?php

declare(strict_types=1);

use App\Http\Controllers\Api\MemberContactController;
use App\Http\Controllers\Api\MemberController as ApiMemberController;
use App\Http\Controllers\Api\MemberInterruptController;
use App\Http\Controllers\Api\MemberIpAddressController;
use App\Http\Controllers\Api\MemberTicketController;
use App\Http\Controllers\Api\MemberUserController;
use App\Http\Controllers\Auth\CsrfCookieController;
use App\Http\Controllers\Auth\OneTimePasswordController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\WidgetController;
use App\Http\Controllers\Members\MemberAddressController;
use App\Http\Controllers\Members\MemberApplicantController;
use App\Http\Controllers\Members\MemberController;
use App\Http\Controllers\Members\MemberSectionController;
use App\Http\Controllers\Network\VlanController;
use App\Http\Controllers\Users\UserController;
use App\Http\Middleware\ThrottleLoginAttempts;
use App\Models\Member;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| /app/v1 — surface frontendu
|--------------------------------------------------------------------------
|
| Běží ve skupině `web`, takže nese session v cookie i CSRF. Sanctum tu
| není: frontend sahá na backend ze serveru Nextu a jeho fetch neposílá
| `Origin` ani `Referer`, podle kterých Sanctum rozhoduje, jestli je
| požadavek „od frontendu“ — session by ignoroval. Tokeny pro stroje
| přijdou s fází 7.
|
*/

Route::get('csrf', CsrfCookieController::class)
    ->name('app.csrf')
    ->withoutAuthorization('jen vydá session a CSRF cookie, aby šel odeslat první POST');

Route::post('login', [SessionController::class, 'store'])
    ->name('app.login')
    ->middleware(ThrottleLoginAttempts::class)
    ->withoutAuthorization('přihlášení nemůže vyžadovat přihlášení');

Route::post('logout', [SessionController::class, 'destroy'])
    ->name('app.logout')
    ->withoutAuthorization('odhlásit se smí každý, kdo je přihlášený');

Route::post('password/one-time', [OneTimePasswordController::class, 'update'])
    ->name('app.password.one-time')
    ->withoutAuthorization('mění heslo uživatel, který se ještě nepřihlásil — '
        .'povolení drží session, ne oprávnění');

Route::middleware('auth')->group(function (): void {
    Route::get('session', [SessionController::class, 'show'])
        ->name('app.session')
        ->withoutAuthorization('přihlášený se smí ptát sám na sebe');

    Route::get('dashboard', [DashboardController::class, 'show'])
        ->name('app.dashboard')
        ->withoutAuthorization('úvodní stránku má každý přihlášený; které widgety na ní smí vidět, rozhoduje katalog');

    Route::put('dashboard', [DashboardController::class, 'update'])
        ->name('app.dashboard.update')
        ->withoutAuthorization('uživatel si uspořádává jen vlastní úvodní stránku');

    Route::get('dashboard/widgets/{widget}', WidgetController::class)
        ->name('app.dashboard.widget')
        ->withoutAuthorization('widget mimo katalog uživatele odpoví 404 — rozhoduje katalog podle modulů a oprávnění');

    Route::get('members/applicants', [MemberApplicantController::class, 'index'])
        ->name('app.members.applicants')
        ->can('viewAny', Member::class);

    Route::get('members/show_all', [MemberController::class, 'showAll'])
        ->name('app.members.show_all')
        ->can('viewAny', Member::class);

    Route::get('members/show_address_summary/{member}', [MemberAddressController::class, 'show'])
        ->name('app.members.address_summary')
        ->whereNumber('member')
        ->can('view', 'member');

    /*
     * The old shape of the detail, still here so the two can be compared on
     * the same member. It goes, with the classes behind it, once the new one
     * is approved.
     */
    Route::get('members/show/{member}', [MemberController::class, 'show'])
        ->name('app.members.show_legacy')
        ->whereNumber('member')
        ->can('view', 'member');

    /*
     * The member detail in the shape the rewrite settles on: a REST URI, a
     * form request that authorizes, and a resource for the answer. The
     * listings that belong to a member get endpoints of their own; none of
     * them travels inside this one.
     */
    Route::apiResource('members', ApiMemberController::class)
        ->only(['show'])
        ->names(['show' => 'app.members.show'])
        ->whereNumber('member');

    /*
     * A listing that belongs to a member is a resource of its own, so it
     * gets its own controller and its own address. The right is the
     * member's: these users are a part of that page.
     */
    Route::get('members/{member}/users', [MemberUserController::class, 'index'])
        ->name('app.members.users.index')
        ->whereNumber('member');

    Route::get('members/{member}/contacts', [MemberContactController::class, 'index'])
        ->name('app.members.contacts.index')
        ->whereNumber('member');

    Route::get('members/{member}/tickets', [MemberTicketController::class, 'index'])
        ->name('app.members.tickets.index')
        ->whereNumber('member');

    Route::get('members/{member}/membership-interrupts', [MemberInterruptController::class, 'index'])
        ->name('app.members.interrupts.index')
        ->whereNumber('member');

    Route::get('members/{member}/ip-addresses', [MemberIpAddressController::class, 'index'])
        ->name('app.members.ip_addresses.index')
        ->whereNumber('member');

    /*
     * Pět výpisů detailu člena, každý sám. Právo je stejné jako na detail:
     * jsou to jeho části, ne cizí agenda — co v nich čtenář uvidí, rozhoduje
     * deklarace sloupců a akcí (`MemberSections`).
     */
    foreach ([
        'tickets' => 'tickets',
        'users' => 'users',
        'contacts' => 'contacts',
        'membership_interrupts' => 'interrupts',
        'redirections' => 'redirections',
    ] as $segment => $action) {
        Route::get('members/show/{member}/'.$segment, [MemberSectionController::class, $action])
            ->name('app.members.show.'.$segment)
            ->whereNumber('member')
            ->can('view', 'member');
    }

    Route::get('users/show_all', [UserController::class, 'showAll'])
        ->name('app.users.show_all')
        ->can('viewAny', User::class);

    Route::get('vlans/show_all', [VlanController::class, 'showAll'])
        ->name('app.vlans.show_all')
        ->can('viewAny', Vlan::class);

    Route::get('vlans/show/{vlan}', [VlanController::class, 'show'])
        ->name('app.vlans.show')
        ->whereNumber('vlan')
        ->can('viewAny', Vlan::class);

    Route::get('vlans/add', [VlanController::class, 'add'])
        ->name('app.vlans.add')
        ->can('create', Vlan::class);

    Route::post('vlans/add', [VlanController::class, 'store'])
        ->name('app.vlans.store')
        ->can('create', Vlan::class);
});
