<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\UserKind;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Traits\HasRoles;

/**
 * Přihlášený uživatel nad převedenou tabulkou `users`.
 *
 * Nestojí na `App\Models\Model`, protože přihlášení potřebuje
 * `Authenticatable`; `$timestamps` proto vypíná sám.
 *
 * Oprávnění drží `spatie/laravel-permission` jako úložiště pod Policies
 * (5.5): `$user->can('members.edit')` se ptá na katalog, rozhodnutí
 * „vlastní vs. cizí záznam“ dělá Policy, která má záznam po ruce.
 *
 * Maže se měkce: smazání uživatele kaskáduje do dvaceti tabulek včetně
 * `jobs`, `job_reports`, `sms_messages` a `mail_messages`. Unikátní index na
 * `login` zůstává plný, takže smazaný uživatel si přihlašovací jméno drží
 * a nikdo ho nedostane znovu.
 *
 * Heslo se zatím nepřetypovává na `hashed` — stará verze má vlastní tvar
 * hashe a jak se bude ověřovat a přehashovávat, rozhoduje F2.3.
 *
 * `application_password` je heslo ke službám za RADIUSem a leží v databázi
 * v otevřené podobě (nález F1.2), takže nesmí odejít v odpovědi.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, SoftDeletes;

    public $timestamps = false;

    protected $table = 'users';

    /**
     * Čas jde do databáze i s posunem.
     *
     * Bez něj Eloquent zformátuje `Y-m-d H:i:s` v tom pásmu, které ta
     * hodnota zrovna nese, a Postgres naivní řetězec přečte v pásmu
     * sezení: správně ozónovaný `Carbon` by při zápisu o svůj posun
     * přišel a okamžik by se tím posunul. S posunem v řetězci je zápis
     * i čtení týž okamžik, ať hodnota přijde odkudkoli.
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

    /** @return HasMany<Log, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(Log::class);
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
     * `user_dashboards.user_id` je unikátní, takže rozložení je nejvýš jedno.
     *
     * @return HasOne<UserDashboard, $this>
     */
    public function dashboard(): HasOne
    {
        return $this->hasOne(UserDashboard::class);
    }

    /** @return HasMany<GridView, $this> */
    public function gridViews(): HasMany
    {
        return $this->hasMany(GridView::class);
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
     * Člen, pod kterého uživatel patří.
     *
     * Vztahy se jinak dodělávají ve fázi 3; tenhle je tu dřív, protože
     * přihlášení odmítá uživatele zamčeného člena (5.4).
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Celé jméno s tituly, jak ho skládá stará verze (`User_Model::get_full_name`). */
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

    /** Stará tabulka sloupec `remember_token` nemá. */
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

    /**
     * Čas tak, jak ho posílala stará verze — `Y-m-d H:i:s`.
     *
     * Eloquent serializuje do ISO-8601 s mikrosekundami a `Z`
     * (`2026-03-01T08:30:00.000000Z`); stará verze posílala, co stálo
     * v MySQL, a frontend to tak čte dodnes: buňka bez callbacku hodnotu
     * vypíše, jak přišla, takže ISO tvar je v tabulce vidět i s těmi
     * mikrosekundami. Sloupce, které jsou jen datum, mají formát
     * u přetypování (`date:Y-m-d`).
     *
     * Tvar sám nestačí — čte se i **které** hodiny. Ukládá se v UTC,
     * ale stará verze psala i zobrazovala pražský čas a převod z MySQL
     * naivní hodnoty jako pražské vykládá (N3), takže bez převodu zpátky
     * by každý importovaný údaj byl o hodinu nebo dvě dřív, než co stojí
     * ve staré verzi. Pásmo je `app.timezone` a dostává ho i sezení
     * Postgresu; převádí se tu znovu a výslovně, aby na hodnotě
     * nezáleželo, jak se Carbon k té hodnotě dostal.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)
            ->setTimezone(Config::string('app.timezone'))
            ->format('Y-m-d H:i:s');
    }
}
