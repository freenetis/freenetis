<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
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
            'birthday' => 'date',
            'password_is_onetime' => 'boolean',
            'type' => 'integer',
            'settings' => 'array',
        ];
    }
}
