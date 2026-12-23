<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Users\Queries\UserTenants;
use App\Models\Concerns\Archives;
use App\Models\Contracts\Archivable;
use App\Models\Enums\UserKind;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\App;
use Spatie\Permission\Traits\HasRoles;

/**
 * Does not extend `App\Models\Model` because signing in needs
 * `Authenticatable`; it turns `$timestamps` off itself.
 *
 * `spatie/laravel-permission` is only the store under the policies: own versus
 * foreign record is decided by the policy, which has the record at hand.
 *
 * Soft-deleted: a delete would cascade into twenty tables, `jobs`,
 * `job_reports`, `sms_messages` and `mail_messages` among them. The unique
 * index on `login` is not partial, so a deleted user keeps the login.
 *
 * The password has no `hashed` cast: legacy has its own hash format.
 *
 * `application_password` (services behind RADIUS) is stored in plain text and
 * leaves only by its own address, `users/{user}/application-password`.
 */
class User extends Authenticatable implements Archivable
{
    /** @use HasFactory<UserFactory> */
    use Archives, HasFactory, HasRoles;

    public $timestamps = false;

    protected $table = 'users';

    /**
     * With the offset: Postgres reads a naive string in the session time zone, so
     * a zoned `Carbon` would shift the instant on write.
     */
    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'name',
        'middle_name',
        'surname',
        'pre_title',
        'post_title',
        'birthday',
        'login',
        'password',
        'password_request',
        'password_is_onetime',
        'type',
        'comment',
        'application_password',
        'settings',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'password_request',
        'application_password',
    ];

    /** How the user is called where one is chosen from many: `Novák Jan (novak)`. */
    public function choiceLabel(): string
    {
        $login = $this->getAttribute('login');

        return trim("{$this->surname} {$this->name}").(is_string($login) && $login !== '' ? " ({$login})" : '');
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function addedConnectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class, 'added_user_id');
    }

    /** @return HasMany<JobReportMaterial, $this> */
    public function addedJobReportMaterials(): HasMany
    {
        return $this->hasMany(JobReportMaterial::class, 'added_by_id');
    }

    /** @return HasMany<JobReport, $this> */
    public function addedJobReports(): HasMany
    {
        return $this->hasMany(JobReport::class, 'added_by_id');
    }

    /** @return HasMany<Job, $this> */
    public function addedJobs(): HasMany
    {
        return $this->hasMany(Job::class, 'added_by_id');
    }

    /** @return HasMany<ApiAccountLog, $this> */
    public function apiAccountLogs(): HasMany
    {
        return $this->hasMany(ApiAccountLog::class, 'responsible_user_id');
    }

    /** @return HasMany<ApiAccount, $this> */
    public function apiAccounts(): HasMany
    {
        return $this->hasMany(ApiAccount::class);
    }

    /** @return HasMany<BankStatement, $this> */
    public function bankStatements(): HasMany
    {
        return $this->hasMany(BankStatement::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function decidedConnectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class, 'decided_user_id');
    }

    /** @return HasMany<DeviceAdmin, $this> */
    public function deviceAdmins(): HasMany
    {
        return $this->hasMany(DeviceAdmin::class);
    }

    /** @return HasMany<DeviceEngineer, $this> */
    public function deviceEngineers(): HasMany
    {
        return $this->hasMany(DeviceEngineer::class);
    }

    /** @return HasMany<Device, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** @return HasMany<JobReportMaterial, $this> */
    public function editedJobReportMaterials(): HasMany
    {
        return $this->hasMany(JobReportMaterial::class, 'last_edit_by_id');
    }

    /** @return HasMany<FileCategory, $this> */
    public function fileCategories(): HasMany
    {
        return $this->hasMany(FileCategory::class, 'creator_id');
    }

    /** @return HasMany<File, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(File::class, 'creator_id');
    }

    /** @return HasMany<JobReport, $this> */
    public function jobReports(): HasMany
    {
        return $this->hasMany(JobReport::class);
    }

    /** @return HasMany<Job, $this> */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /** @return HasMany<KeyBorrowing, $this> */
    public function keyBorrowings(): HasMany
    {
        return $this->hasMany(KeyBorrowing::class);
    }

    /** @return HasMany<Key, $this> */
    public function keys(): HasMany
    {
        return $this->hasMany(Key::class);
    }

    /** @return HasMany<LogQueue, $this> */
    public function logQueues(): HasMany
    {
        return $this->hasMany(LogQueue::class, 'closed_by_user_id');
    }

    /** @return HasMany<LoginLog, $this> */
    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    /** @return HasMany<Member, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /** @return HasMany<MembersWhitelist, $this> */
    public function membersWhitelists(): HasMany
    {
        return $this->hasMany(MembersWhitelist::class);
    }

    /**
     * The numbers of the user's private phone book.
     *
     * @return BelongsToMany<Contact, $this>
     */
    public function privateContacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'private_users_contacts')->withPivot('description');
    }

    /** @return HasMany<PrivateUsersContact, $this> */
    public function privateUsersContacts(): HasMany
    {
        return $this->hasMany(PrivateUsersContact::class);
    }

    /** @return HasMany<MailMessage, $this> */
    public function receivedMailMessages(): HasMany
    {
        return $this->hasMany(MailMessage::class, 'to_id');
    }

    /** @return HasMany<Request, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(Request::class);
    }

    /** @return HasMany<MailMessage, $this> */
    public function sentMailMessages(): HasMany
    {
        return $this->hasMany(MailMessage::class, 'from_id');
    }

    /** @return HasMany<SmsMessage, $this> */
    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<TicketsChange, $this> */
    public function ticketsChanges(): HasMany
    {
        return $this->hasMany(TicketsChange::class);
    }

    /** @return HasMany<TicketsComment, $this> */
    public function ticketsComments(): HasMany
    {
        return $this->hasMany(TicketsComment::class);
    }

    /** @return HasMany<TicketsReminder, $this> */
    public function ticketsReminders(): HasMany
    {
        return $this->hasMany(TicketsReminder::class);
    }

    /** @return HasMany<Transfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    /** @return HasMany<UserFavouritePage, $this> */
    public function userFavouritePages(): HasMany
    {
        return $this->hasMany(UserFavouritePage::class);
    }

    /** @return HasMany<UsersKey, $this> */
    public function usersKeys(): HasMany
    {
        return $this->hasMany(UsersKey::class);
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /** @return BelongsToMany<Ticket, $this> */
    public function assignedTickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'tickets_users');
    }

    /**
     * `user_dashboards.user_id` is unique, so there is at most one layout.
     *
     * @return HasOne<UserDashboard, $this>
     */
    public function dashboard(): HasOne
    {
        return $this->hasOne(UserDashboard::class);
    }

    /** @return HasMany<TableColumnChoice, $this> */
    public function tableColumnChoices(): HasMany
    {
        return $this->hasMany(TableColumnChoice::class);
    }

    /** @return HasMany<TableView, $this> */
    public function tableViews(): HasMany
    {
        return $this->hasMany(TableView::class);
    }

    /** @return HasMany<TableViewDefault, $this> */
    public function tableViewDefaults(): HasMany
    {
        return $this->hasMany(TableViewDefault::class);
    }

    /** @return BelongsToMany<Cloud, $this> */
    public function clouds(): BelongsToMany
    {
        return $this->belongsToMany(Cloud::class, 'clouds_users');
    }

    /** @return BelongsToMany<Contact, $this> */
    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'users_contacts')
            ->withPivot('mail_redirection', 'comment');
    }

    /**
     * Signing in refuses the user of a locked member.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Full name with degrees, composed as in `User_Model::get_full_name`. */
    public function fullName(): string
    {
        $name = trim(implode(' ', array_filter([
            $this->pre_title,
            $this->name,
            $this->middle_name,
            $this->surname,
        ], static fn (mixed $part): bool => is_string($part) && $part !== '')));

        return is_string($this->post_title) && $this->post_title !== ''
            ? $name.', '.$this->post_title
            : $name;
    }

    /**
     * A user has no tenant of their own, so a route finds only one the tenants read know.
     *
     * @param  Builder<User>|Relation<User, Model, mixed>|User  $query
     * @return Builder<User>|Relation<User, Model, mixed>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        /** @var Builder<User> $found */
        $found = parent::resolveRouteBindingQuery($query, $value, $field);
        App::make(UserTenants::class)->known($found);

        return $found;
    }

    protected function childRouteBindingRelationshipName($childType)
    {
        return $childType === 'sshKey' ? 'usersKeys' : parent::childRouteBindingRelationshipName($childType);
    }

    /** The legacy table has no `remember_token` column. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'birthday' => 'date:Y-m-d',
            'password_is_onetime' => 'boolean',
            'type' => UserKind::class,
            'settings' => 'array',
        ];
    }
}
