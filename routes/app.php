<?php

declare(strict_types=1);

use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Auth\CsrfCookieController;
use App\Http\Controllers\Auth\OneTimePasswordController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\WidgetController;
use App\Http\Controllers\Members\MemberAccountController;
use App\Http\Controllers\Members\MemberApplicantController;
use App\Http\Controllers\Members\MemberContactController;
use App\Http\Controllers\Members\MemberController;
use App\Http\Controllers\Members\MemberInterruptController;
use App\Http\Controllers\Members\MemberIpAddressController;
use App\Http\Controllers\Members\MemberTicketController;
use App\Http\Controllers\Members\MemberUserController;
use App\Http\Controllers\Navigation\NavigationCountController;
use App\Http\Controllers\Network\VlanActivityController;
use App\Http\Controllers\Network\VlanArchivalController;
use App\Http\Controllers\Network\VlanController;
use App\Http\Controllers\Network\VlanDeletionController;
use App\Http\Controllers\Network\VlanDeviceController;
use App\Http\Controllers\Network\VlanFilterValueController;
use App\Http\Controllers\Network\VlanRestorationController;
use App\Http\Controllers\Tables\TableColumnChoiceController;
use App\Http\Controllers\Tables\TableViewController;
use App\Http\Controllers\Tables\TableViewDefaultController;
use App\Http\Controllers\Users\UserController;
use App\Http\Middleware\ThrottleLoginAttempts;
use App\Http\Tables\Tables;
use App\Models\Activity;
use App\Models\Member;
use App\Models\TableView;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| /app/v1 - the surface of the frontend
|--------------------------------------------------------------------------
|
| It runs in the `web` group, so it carries the session cookie and CSRF.
| Sanctum is not here: Next calls from its server without the `Origin` and
| `Referer` Sanctum decides by, so it would ignore the session.
|
*/

Route::get('csrf', CsrfCookieController::class)
    ->name('app.csrf')
    ->withoutAuthorization('it only hands out the session and the CSRF cookie the first POST needs');

Route::post('login', [SessionController::class, 'store'])
    ->name('app.login')
    ->middleware(ThrottleLoginAttempts::class)
    ->withoutAuthorization('signing in cannot ask for being signed in');

Route::post('logout', [SessionController::class, 'destroy'])
    ->name('app.logout')
    ->withoutAuthorization('whoever is signed in may sign out');

Route::post('password/one-time', [OneTimePasswordController::class, 'update'])
    ->name('app.password.one-time')
    ->withoutAuthorization('the password is changed by a user who has not signed in yet; '
        .'the session holds the leave, not a permission');

Route::middleware('auth')->group(function (): void {
    Route::get('session', [SessionController::class, 'show'])
        ->name('app.session')
        ->withoutAuthorization('a signed-in user may ask about themselves');

    Route::get('navigation/counts', [NavigationCountController::class, 'index'])
        ->name('app.navigation.counts')
        ->withoutAuthorization('each count answers for itself: its Policy decides whether the reader gets it');

    Route::get('dashboard', [DashboardController::class, 'show'])
        ->name('app.dashboard')
        ->withoutAuthorization('everybody signed in has a dashboard; the catalogue decides which widgets they may see on it');

    Route::put('dashboard', [DashboardController::class, 'update'])
        ->name('app.dashboard.update')
        ->withoutAuthorization('a user arranges only their own dashboard');

    Route::put('table-columns/{table}', [TableColumnChoiceController::class, 'update'])
        ->name('app.table-columns.update')
        ->where('table', Tables::pattern())
        ->withoutAuthorization('a user keeps only their own choice of columns; a listing leaves out what it does not declare to the reader');

    // A saved view is found only under the listing it belongs to.
    Route::bind('tableView', static fn (string $id, Illuminate\Routing\Route $route): TableView => TableView::query()
        ->where('table', $route->parameter('table'))
        ->findOrFail($id));

    Route::get('table-views/{table}', [TableViewController::class, 'index'])
        ->name('app.table-views.index')
        ->where('table', Tables::viewsPattern())
        ->can('viewAny', [TableView::class, 'table']);

    Route::post('table-views/{table}', [TableViewController::class, 'store'])
        ->name('app.table-views.store')
        ->where('table', Tables::viewsPattern());

    Route::put('table-views/{table}/default', [TableViewDefaultController::class, 'update'])
        ->name('app.table-views.default')
        ->where('table', Tables::viewsPattern());

    Route::put('table-views/{table}/{tableView}', [TableViewController::class, 'update'])
        ->name('app.table-views.update')
        ->where('table', Tables::viewsPattern());

    Route::delete('table-views/{table}/{tableView}', [TableViewController::class, 'destroy'])
        ->name('app.table-views.destroy')
        ->where('table', Tables::viewsPattern())
        ->can('delete', 'tableView');

    Route::get('dashboard/widgets/{widget}', WidgetController::class)
        ->name('app.dashboard.widget')
        ->withoutAuthorization('a widget outside the reader\'s catalogue answers 404; the catalogue decides by modules and permissions');

    Route::get('members/applicants', [MemberApplicantController::class, 'index'])
        ->name('app.members.applicants')
        ->can('viewAny', Member::class);

    Route::get('members', [MemberController::class, 'index'])
        ->name('app.members.index')
        ->can('viewAny', Member::class);

    /*
     * The member's page. Its base and every other part of it has an address
     * of its own, so a part that fails or is refused leaves the rest alone.
     * Users and contacts are read with the right to the member; the parts
     * below them ask the Policy for more.
     */
    Route::get('members/{member}', [MemberController::class, 'show'])
        ->name('app.members.show')
        ->can('view', 'member');

    Route::get('members/{member}/account', [MemberAccountController::class, 'show'])
        ->name('app.members.account.show')
        ->can('viewAccount', 'member');

    Route::get('members/{member}/users', [MemberUserController::class, 'index'])
        ->name('app.members.users.index')
        ->can('view', 'member');

    Route::get('members/{member}/contacts', [MemberContactController::class, 'index'])
        ->name('app.members.contacts.index')
        ->can('view', 'member');

    Route::get('members/{member}/tickets', [MemberTicketController::class, 'index'])
        ->name('app.members.tickets.index')
        ->can('viewTickets', 'member');

    Route::get('members/{member}/membership-interrupts', [MemberInterruptController::class, 'index'])
        ->name('app.members.interrupts.index')
        ->can('viewMembershipInterrupts', 'member');

    Route::get('members/{member}/ip-addresses', [MemberIpAddressController::class, 'index'])
        ->name('app.members.ip_addresses.index')
        ->can('viewIpAddresses', 'member');

    Route::get('activities', [ActivityController::class, 'index'])
        ->name('app.activities.index')
        ->can('viewAny', Activity::class);

    Route::get('users', [UserController::class, 'index'])
        ->name('app.users.index')
        ->can('viewAny', User::class);

    Route::get('vlans', [VlanController::class, 'index'])
        ->name('app.vlans.index')
        ->can('viewAny', Vlan::class);

    Route::get('vlans/filters/{filter}/values', [VlanFilterValueController::class, 'index'])
        ->name('app.vlans.filters.values.index')
        ->where('filter', '[a-z0-9_]+')
        ->can('viewAny', Vlan::class);

    Route::get('vlans/create', [VlanController::class, 'create'])
        ->name('app.vlans.create')
        ->can('create', Vlan::class);

    Route::post('vlans', [VlanController::class, 'store'])
        ->name('app.vlans.store');

    Route::get('vlans/{vlan}', [VlanController::class, 'show'])
        ->name('app.vlans.show')
        ->withTrashed()
        ->can('view', 'vlan');

    Route::get('vlans/{vlan}/devices', [VlanDeviceController::class, 'index'])
        ->name('app.vlans.devices.index')
        ->withTrashed()
        ->can('view', 'vlan');

    Route::get('vlans/{vlan}/activities', [VlanActivityController::class, 'index'])
        ->name('app.vlans.activities.index')
        ->withTrashed()
        ->can('viewHistory', 'vlan');

    Route::get('vlans/{vlan}/edit', [VlanController::class, 'edit'])
        ->name('app.vlans.edit')
        ->can('update', 'vlan');

    Route::put('vlans/{vlan}', [VlanController::class, 'update'])
        ->name('app.vlans.update');

    Route::get('vlans/{vlan}/archival/create', [VlanArchivalController::class, 'create'])
        ->name('app.vlans.archival.create')
        ->can('delete', 'vlan');

    Route::delete('vlans/{vlan}', [VlanController::class, 'destroy'])
        ->name('app.vlans.destroy');

    Route::put('vlans/{vlan}/restoration', [VlanRestorationController::class, 'update'])
        ->name('app.vlans.restoration.update')
        ->withTrashed()
        ->can('restore', 'vlan');

    Route::delete('vlans/{vlan}/permanently', [VlanDeletionController::class, 'destroy'])
        ->name('app.vlans.permanently.destroy')
        ->withTrashed()
        ->can('forceDelete', 'vlan');
});
