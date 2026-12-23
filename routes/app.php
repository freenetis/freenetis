<?php

declare(strict_types=1);

use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Addresses\AddressCoordinateController;
use App\Http\Controllers\Addresses\AddressLookupController;
use App\Http\Controllers\Addresses\StreetController;
use App\Http\Controllers\Addresses\StreetOptionController;
use App\Http\Controllers\Addresses\TownController;
use App\Http\Controllers\Addresses\TownOptionController;
use App\Http\Controllers\Affiliations\AdditionalPaymentController;
use App\Http\Controllers\Affiliations\AffiliationAccountController;
use App\Http\Controllers\Affiliations\AffiliationApprovalController;
use App\Http\Controllers\Affiliations\AffiliationRefusalController;
use App\Http\Controllers\Affiliations\AffiliationReinstatementController;
use App\Http\Controllers\Affiliations\AffiliationTerminationController;
use App\Http\Controllers\Affiliations\ApprovalController;
use App\Http\Controllers\Affiliations\RegistrationController;
use App\Http\Controllers\Affiliations\RegistrationExportController;
use App\Http\Controllers\Affiliations\SequenceNumberController;
use App\Http\Controllers\Auth\CsrfCookieController;
use App\Http\Controllers\Auth\OneTimePasswordController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\WidgetController;
use App\Http\Controllers\Members\AresSubjectController;
use App\Http\Controllers\Members\MemberActivityController;
use App\Http\Controllers\Members\MemberAffiliationController;
use App\Http\Controllers\Members\MemberApplicantController;
use App\Http\Controllers\Members\MemberContactController;
use App\Http\Controllers\Members\MemberController;
use App\Http\Controllers\Members\MemberDeletionController;
use App\Http\Controllers\Members\MemberFilterValueController;
use App\Http\Controllers\Members\MemberInterruptController;
use App\Http\Controllers\Members\MemberIpAddressController;
use App\Http\Controllers\Members\MemberOptionController;
use App\Http\Controllers\Members\MemberRestorationController;
use App\Http\Controllers\Members\MemberTicketController;
use App\Http\Controllers\Members\MemberUserController;
use App\Http\Controllers\Members\NotificationSettingsController;
use App\Http\Controllers\Members\OperatorSequenceNumberController;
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
use App\Http\Controllers\Users\AdministeredDeviceController;
use App\Http\Controllers\Users\ContactVerificationController;
use App\Http\Controllers\Users\EngineeredDeviceController;
use App\Http\Controllers\Users\UserActivityController;
use App\Http\Controllers\Users\UserApplicationPasswordController;
use App\Http\Controllers\Users\UserArchivalController;
use App\Http\Controllers\Users\UserCommentController;
use App\Http\Controllers\Users\UserContactController;
use App\Http\Controllers\Users\UserController;
use App\Http\Controllers\Users\UserDeletionController;
use App\Http\Controllers\Users\UserFilterValueController;
use App\Http\Controllers\Users\UserOptionController;
use App\Http\Controllers\Users\UserPasswordController;
use App\Http\Controllers\Users\UserPrivateContactController;
use App\Http\Controllers\Users\UserRestorationController;
use App\Http\Controllers\Users\UserSshKeyController;
use App\Http\Middleware\ThrottleLoginAttempts;
use App\Http\Tables\Tables;
use App\Models\Activity;
use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\Street;
use App\Models\TableView;
use App\Models\Town;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| /app/v1 - the surface of the frontend
|--------------------------------------------------------------------------
|
| Twice: under /app/v1/t/{tenant} for one tenant (names `app.t.*`), and
| under /app/v1 for the view "Vše", every tenant the reader has a role in
| (`ResolveTenant`).
|
| It runs in the `web` group, so it carries the session cookie and CSRF.
| Sanctum is not here: Next calls from its server without the `Origin` and
| `Referer` Sanctum decides by, so it would ignore the session.
|
*/

Route::get('csrf', CsrfCookieController::class)
    ->name('csrf')
    ->withoutAuthorization('it only hands out the session and the CSRF cookie the first POST needs');

Route::post('login', [SessionController::class, 'store'])
    ->name('login')
    ->middleware(ThrottleLoginAttempts::class)
    ->withoutAuthorization('signing in cannot ask for being signed in');

Route::post('logout', [SessionController::class, 'destroy'])
    ->name('logout')
    ->withoutAuthorization('whoever is signed in may sign out');

Route::post('password/one-time', [OneTimePasswordController::class, 'update'])
    ->name('password.one-time')
    ->withoutAuthorization('the password is changed by a user who has not signed in yet; '
        .'the session holds the leave, not a permission');

Route::middleware('auth')->group(function (): void {
    Route::get('session', [SessionController::class, 'show'])
        ->name('session')
        ->withoutAuthorization('a signed-in user may ask about themselves');

    Route::get('navigation/counts', [NavigationCountController::class, 'index'])
        ->name('navigation.counts')
        ->withoutAuthorization('each count answers for itself: its Policy decides whether the reader gets it');

    Route::get('dashboard', [DashboardController::class, 'show'])
        ->name('dashboard')
        ->withoutAuthorization('everybody signed in has a dashboard; the catalogue decides which widgets they may see on it');

    Route::put('dashboard', [DashboardController::class, 'update'])
        ->name('dashboard.update')
        ->withoutAuthorization('a user arranges only their own dashboard');

    Route::put('table-columns/{table}', [TableColumnChoiceController::class, 'update'])
        ->name('table-columns.update')
        ->where('table', Tables::pattern())
        ->withoutAuthorization('a user keeps only their own choice of columns; a listing leaves out what it does not declare to the reader');

    // A saved view is found only under the listing it belongs to.
    Route::bind('tableView', static fn (string $id, Illuminate\Routing\Route $route): TableView => TableView::query()
        ->where('table', $route->parameter('table'))
        ->findOrFail($id));

    Route::get('table-views/{table}', [TableViewController::class, 'index'])
        ->name('table-views.index')
        ->where('table', Tables::viewsPattern())
        ->can('viewAny', [TableView::class, 'table']);

    Route::post('table-views/{table}', [TableViewController::class, 'store'])
        ->name('table-views.store')
        ->where('table', Tables::viewsPattern());

    Route::put('table-views/{table}/default', [TableViewDefaultController::class, 'update'])
        ->name('table-views.default')
        ->where('table', Tables::viewsPattern());

    Route::put('table-views/{table}/{tableView}', [TableViewController::class, 'update'])
        ->name('table-views.update')
        ->where('table', Tables::viewsPattern());

    Route::delete('table-views/{table}/{tableView}', [TableViewController::class, 'destroy'])
        ->name('table-views.destroy')
        ->where('table', Tables::viewsPattern())
        ->can('delete', 'tableView');

    Route::get('dashboard/widgets/{widget}', WidgetController::class)
        ->name('dashboard.widget')
        ->withoutAuthorization('a widget outside the reader\'s catalogue answers 404; the catalogue decides by modules and permissions');

    /** What an address is filled from; the lookups that ask services of others are limited. */
    Route::get('address-lookup', [AddressLookupController::class, 'index'])
        ->name('address-lookup.index')
        ->middleware('throttle:60,1,address-lookup')
        ->can('viewOptions', AddressPoint::class);

    Route::get('address-coordinates', [AddressCoordinateController::class, 'show'])
        ->name('address-coordinates.show')
        ->middleware('throttle:60,1,address-coordinates')
        ->can('viewOptions', AddressPoint::class);

    Route::get('towns/create', [TownController::class, 'create'])
        ->name('towns.create')
        ->can('create', Town::class);

    Route::post('towns', [TownController::class, 'store'])
        ->name('towns.store');

    Route::get('towns/options', [TownOptionController::class, 'index'])
        ->name('towns.options.index')
        ->can('viewOptions', Town::class);

    Route::get('streets/create', [StreetController::class, 'create'])
        ->name('streets.create')
        ->can('create', Street::class);

    Route::post('streets', [StreetController::class, 'store'])
        ->name('streets.store');

    Route::get('streets/options', [StreetOptionController::class, 'index'])
        ->name('streets.options.index')
        ->can('viewOptions', Street::class);

    Route::get('users/options', [UserOptionController::class, 'index'])
        ->name('users.options.index')
        ->can('viewOptions', User::class);

    Route::get('members/options', [MemberOptionController::class, 'index'])
        ->name('members.options.index')
        ->can('viewOptions', Member::class);

    Route::get('members/applicants', [MemberApplicantController::class, 'index'])
        ->name('members.applicants')
        ->can('viewAny', Member::class);

    Route::get('members/filters/{filter}/values', [MemberFilterValueController::class, 'index'])
        ->name('members.filters.values.index')
        ->where('filter', '[a-z0-9_]+')
        ->can('viewAny', Member::class);

    Route::get('members', [MemberController::class, 'index'])
        ->name('members.index')
        ->can('viewAny', Member::class);

    Route::get('members/create', [MemberController::class, 'create'])
        ->name('members.create')
        ->can('create', Member::class);

    Route::post('members', [MemberController::class, 'store'])
        ->name('members.store')
        ->can('create', Member::class);

    Route::get('ares-subjects', [AresSubjectController::class, 'show'])
        ->name('ares-subjects.show')
        ->middleware('throttle:30,1,ares-subjects')
        ->can('lookUpSubject', Member::class);

    Route::get('operators/{operator}/sequence-number', [OperatorSequenceNumberController::class, 'show'])
        ->name('operators.sequence-number.show')
        ->can('create', Member::class);

    /*
     * The member's page. Its base and every other part of it has an address
     * of its own, so a part that fails or is refused leaves the rest alone.
     * Users and contacts are read with the right to the member; the parts
     * below them ask the Policy for more.
     */
    Route::get('members/{member}', [MemberController::class, 'show'])
        ->name('members.show')
        ->withTrashed()
        ->can('view', 'member');

    Route::get('members/{member}/edit', [MemberController::class, 'edit'])
        ->name('members.edit')
        ->can('view', 'member')
        ->can('update', 'member');

    Route::put('members/{member}', [MemberController::class, 'update'])
        ->name('members.update');

    Route::get('members/{member}/activities', [MemberActivityController::class, 'index'])
        ->name('members.activities.index')
        ->withTrashed()
        ->can('viewHistory', 'member');

    Route::get('members/{member}/notification-settings/edit', [NotificationSettingsController::class, 'edit'])
        ->name('members.notification-settings.edit')
        ->can('editNotificationSettings', 'member');

    Route::put('members/{member}/notification-settings', [NotificationSettingsController::class, 'update'])
        ->name('members.notification-settings.update');

    Route::get('members/{member}/affiliations/create', [MemberAffiliationController::class, 'create'])
        ->name('members.affiliations.create')
        ->can('createAffiliation', 'member');

    Route::post('members/{member}/affiliations', [MemberAffiliationController::class, 'store'])
        ->name('members.affiliations.store');

    Route::put('members/{member}/restoration', [MemberRestorationController::class, 'update'])
        ->name('members.restoration.update')
        ->withTrashed()
        ->can('restore', 'member');

    Route::delete('members/{member}/permanently', [MemberDeletionController::class, 'destroy'])
        ->name('members.permanently.destroy')
        ->withTrashed()
        ->can('forceDelete', 'member');

    /** An application, its approval or refusal, and the end of a membership and its return. */
    Route::get('affiliations/{affiliation}/approval/create', [AffiliationApprovalController::class, 'create'])
        ->name('affiliations.approval.create')
        ->can('approveApplicant', 'affiliation');

    Route::post('affiliations/{affiliation}/approval', [AffiliationApprovalController::class, 'store'])
        ->name('affiliations.approval.store');

    Route::get('affiliations/{affiliation}/additional-payment', [AdditionalPaymentController::class, 'show'])
        ->name('affiliations.additional-payment.show')
        ->can('chargeAdditionalPayment', 'affiliation');

    Route::get('affiliations/{affiliation}/refusal/create', [AffiliationRefusalController::class, 'create'])
        ->name('affiliations.refusal.create')
        ->can('refuseApplicant', 'affiliation');

    Route::post('affiliations/{affiliation}/refusal', [AffiliationRefusalController::class, 'store'])
        ->name('affiliations.refusal.store');

    Route::get('affiliations/{affiliation}/termination/create', [AffiliationTerminationController::class, 'create'])
        ->name('affiliations.termination.create')
        ->can('endMembership', 'affiliation');

    Route::post('affiliations/{affiliation}/termination', [AffiliationTerminationController::class, 'store'])
        ->name('affiliations.termination.store');

    Route::get('affiliations/{affiliation}/reinstatement/create', [AffiliationReinstatementController::class, 'create'])
        ->name('affiliations.reinstatement.create')
        ->can('restoreMembership', 'affiliation');

    Route::post('affiliations/{affiliation}/reinstatement', [AffiliationReinstatementController::class, 'store'])
        ->name('affiliations.reinstatement.store');

    /** Over the rows picked in a listing, `?affiliations=1,2`. */
    Route::get('approvals/create', [ApprovalController::class, 'create'])
        ->name('approvals.create');

    Route::post('approvals', [ApprovalController::class, 'store'])
        ->name('approvals.store');

    Route::get('registrations/edit', [RegistrationController::class, 'edit'])
        ->name('registrations.edit');

    Route::put('registrations', [RegistrationController::class, 'update'])
        ->name('registrations.update');

    /** The money of a member lies on what they are to one operator. */
    Route::get('affiliations/{affiliation}/account', [AffiliationAccountController::class, 'show'])
        ->name('affiliations.account.show')
        ->can('viewAccount', 'affiliation');

    /** The document itself, not JSON: `?format=pdf` or `html`. */
    Route::get('affiliations/{affiliation}/registration-export', [RegistrationExportController::class, 'show'])
        ->name('affiliations.registration-export.show')
        ->can('viewRegistrationExport', 'affiliation');

    Route::get('affiliations/{affiliation}/sequence-number', [SequenceNumberController::class, 'show'])
        ->name('affiliations.sequence-number.show')
        ->can('readNextSequenceNumber', 'affiliation');

    Route::get('members/{member}/users', [MemberUserController::class, 'index'])
        ->name('members.users.index')
        ->withTrashed()
        ->can('view', 'member');

    Route::get('members/{member}/users/create', [MemberUserController::class, 'create'])
        ->name('members.users.create')
        ->can('createUsers', 'member');

    Route::post('members/{member}/users', [MemberUserController::class, 'store'])
        ->name('members.users.store');

    Route::get('members/{member}/contacts', [MemberContactController::class, 'index'])
        ->name('members.contacts.index')
        ->withTrashed()
        ->can('view', 'member');

    Route::get('members/{member}/tickets', [MemberTicketController::class, 'index'])
        ->name('members.tickets.index')
        ->can('viewTickets', 'member');

    Route::get('members/{member}/membership-interrupts', [MemberInterruptController::class, 'index'])
        ->name('members.interrupts.index')
        ->can('viewMembershipInterrupts', 'member');

    Route::get('members/{member}/ip-addresses', [MemberIpAddressController::class, 'index'])
        ->name('members.ip_addresses.index')
        ->can('viewIpAddresses', 'member');

    Route::get('activities', [ActivityController::class, 'index'])
        ->name('activities.index')
        ->can('viewAny', Activity::class);

    Route::get('users/filters/{filter}/values', [UserFilterValueController::class, 'index'])
        ->name('users.filters.values.index')
        ->where('filter', '[a-z0-9_]+')
        ->can('viewAny', User::class);

    Route::get('users', [UserController::class, 'index'])
        ->name('users.index')
        ->can('viewAny', User::class);

    /** The page of a user, its base and each other part at an address of its own (docs/api/users.md). */
    Route::get('users/{user}', [UserController::class, 'show'])
        ->name('users.show')
        ->withTrashed()
        ->can('view', 'user');

    Route::get('users/{user}/edit', [UserController::class, 'edit'])
        ->name('users.edit')
        ->can('update', 'user');

    Route::put('users/{user}', [UserController::class, 'update'])
        ->name('users.update');

    Route::get('users/{user}/archival/create', [UserArchivalController::class, 'create'])
        ->name('users.archival.create')
        ->can('delete', 'user');

    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->name('users.destroy');

    Route::put('users/{user}/restoration', [UserRestorationController::class, 'update'])
        ->name('users.restoration.update')
        ->withTrashed()
        ->can('restore', 'user');

    Route::delete('users/{user}/permanently', [UserDeletionController::class, 'destroy'])
        ->name('users.permanently.destroy')
        ->withTrashed()
        ->can('forceDelete', 'user');

    Route::get('users/{user}/password/edit', [UserPasswordController::class, 'edit'])
        ->name('users.password.edit')
        ->can('editPassword', 'user');

    Route::put('users/{user}/password', [UserPasswordController::class, 'update'])
        ->name('users.password.update');

    Route::get('users/{user}/application-password', [UserApplicationPasswordController::class, 'show'])
        ->name('users.application-password.show')
        ->can('viewApplicationPassword', 'user');

    Route::get('users/{user}/application-password/edit', [UserApplicationPasswordController::class, 'edit'])
        ->name('users.application-password.edit')
        ->can('editApplicationPassword', 'user');

    Route::put('users/{user}/application-password', [UserApplicationPasswordController::class, 'update'])
        ->name('users.application-password.update');

    Route::get('users/{user}/contacts', [UserContactController::class, 'index'])
        ->name('users.contacts.index')
        ->can('viewContacts', 'user');

    Route::get('users/{user}/contacts/create', [UserContactController::class, 'create'])
        ->name('users.contacts.create')
        ->can('createContact', 'user');

    Route::post('users/{user}/contacts', [UserContactController::class, 'store'])
        ->name('users.contacts.store');

    Route::get('users/{user}/contacts/{contact}/edit', [UserContactController::class, 'edit'])
        ->name('users.contacts.edit')
        ->scopeBindings()
        ->can('update', 'contact,user');

    Route::put('users/{user}/contacts/{contact}', [UserContactController::class, 'update'])
        ->name('users.contacts.update')
        ->scopeBindings();

    Route::delete('users/{user}/contacts/{contact}', [UserContactController::class, 'destroy'])
        ->name('users.contacts.destroy')
        ->scopeBindings()
        ->can('delete', 'contact,user');

    Route::put('users/{user}/contacts/{contact}/verification', [ContactVerificationController::class, 'update'])
        ->name('users.contacts.verification.update')
        ->scopeBindings()
        ->can('verify', 'contact,user');

    Route::get('users/{user}/private-contacts', [UserPrivateContactController::class, 'index'])
        ->name('users.private-contacts.index')
        ->can('viewPrivateContacts', 'user');

    Route::get('users/{user}/ssh-keys', [UserSshKeyController::class, 'index'])
        ->name('users.ssh-keys.index')
        ->can('viewKeys', 'user');

    Route::get('users/{user}/ssh-keys/create', [UserSshKeyController::class, 'create'])
        ->name('users.ssh-keys.create')
        ->can('createKey', 'user');

    Route::post('users/{user}/ssh-keys', [UserSshKeyController::class, 'store'])
        ->name('users.ssh-keys.store');

    Route::get('users/{user}/ssh-keys/{sshKey}/edit', [UserSshKeyController::class, 'edit'])
        ->name('users.ssh-keys.edit')
        ->scopeBindings()
        ->can('update', 'sshKey,user');

    Route::put('users/{user}/ssh-keys/{sshKey}', [UserSshKeyController::class, 'update'])
        ->name('users.ssh-keys.update')
        ->scopeBindings();

    Route::delete('users/{user}/ssh-keys/{sshKey}', [UserSshKeyController::class, 'destroy'])
        ->name('users.ssh-keys.destroy')
        ->scopeBindings()
        ->can('delete', 'sshKey,user');

    Route::get('users/{user}/comments', [UserCommentController::class, 'index'])
        ->name('users.comments.index')
        ->can('viewParts', 'user');

    Route::get('users/{user}/administered-devices', [AdministeredDeviceController::class, 'index'])
        ->name('users.administered-devices.index')
        ->can('viewDevices', 'user');

    Route::get('users/{user}/engineered-devices', [EngineeredDeviceController::class, 'index'])
        ->name('users.engineered-devices.index')
        ->can('viewDevices', 'user');

    Route::get('users/{user}/activities', [UserActivityController::class, 'index'])
        ->name('users.activities.index')
        ->withTrashed()
        ->can('viewHistory', 'user');

    Route::get('vlans', [VlanController::class, 'index'])
        ->name('vlans.index')
        ->can('viewAny', Vlan::class);

    Route::get('vlans/filters/{filter}/values', [VlanFilterValueController::class, 'index'])
        ->name('vlans.filters.values.index')
        ->where('filter', '[a-z0-9_]+')
        ->can('viewAny', Vlan::class);

    Route::get('vlans/create', [VlanController::class, 'create'])
        ->name('vlans.create')
        ->can('create', Vlan::class);

    Route::post('vlans', [VlanController::class, 'store'])
        ->name('vlans.store')
        ->can('create', Vlan::class);

    Route::get('vlans/{vlan}', [VlanController::class, 'show'])
        ->name('vlans.show')
        ->withTrashed()
        ->can('view', 'vlan');

    Route::get('vlans/{vlan}/devices', [VlanDeviceController::class, 'index'])
        ->name('vlans.devices.index')
        ->withTrashed()
        ->can('view', 'vlan');

    Route::get('vlans/{vlan}/activities', [VlanActivityController::class, 'index'])
        ->name('vlans.activities.index')
        ->withTrashed()
        ->can('viewHistory', 'vlan');

    Route::get('vlans/{vlan}/edit', [VlanController::class, 'edit'])
        ->name('vlans.edit')
        ->can('update', 'vlan');

    Route::put('vlans/{vlan}', [VlanController::class, 'update'])
        ->name('vlans.update');

    Route::get('vlans/{vlan}/archival/create', [VlanArchivalController::class, 'create'])
        ->name('vlans.archival.create')
        ->can('delete', 'vlan');

    Route::delete('vlans/{vlan}', [VlanController::class, 'destroy'])
        ->name('vlans.destroy');

    Route::put('vlans/{vlan}/restoration', [VlanRestorationController::class, 'update'])
        ->name('vlans.restoration.update')
        ->withTrashed()
        ->can('restore', 'vlan');

    Route::delete('vlans/{vlan}/permanently', [VlanDeletionController::class, 'destroy'])
        ->name('vlans.permanently.destroy')
        ->withTrashed()
        ->can('forceDelete', 'vlan');
});
