<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Uživatelé se jménem svého člena a s kontakty — `User_Model::get_all_users`.
 *
 * Výpis stojí na **odvozené tabulce pojmenované `users`**. Grid filtruje
 * a řadí podle deklarovaných jmen sloupců a kvalifikuje si je tabulkou
 * modelu; `member_name` ani `email` ale na `users` nejsou, takže by
 * `WHERE users.member_name` byla chyba, ne výsledek. Uvnitř se spojuje,
 * venku se filtruje — stejně jako to dělá stará verze se svým `q`.
 *
 * Kontakty ve sloupci vidět nejsou, jen se podle nich filtruje. Prázdné
 * jsou prázdným řetězcem, ne `NULL`, protože stará verze je vybírá přes
 * `IFNULL(email.value,'')` (`models/user.php:184`) a na `NULL` by
 * `not_contains` neodpověděl: uživatele bez e-mailu by z výpisu vyhodil
 * místo toho, aby ho nechal. Slité jsou po typu: uživatel má e-mailů kolik chce a stará verze z nich
 * přes `GROUP BY u.id` vybrala jeden náhodný, takže filtr druhý e-mail
 * neviděl. Slitý řetězec vidí všechny.
 */
final class UsersOverview
{
    /** @var array<string, int> Sloupec výpisu a typ kontaktu, který ho plní. */
    private const array CONTACT_TYPES = [
        'email' => Contact::EMAIL,
        'phone' => Contact::PHONE,
        'jabber' => Contact::JABBER,
        'icq' => Contact::ICQ,
    ];

    /** @return Builder<User> */
    public function query(): Builder
    {
        return User::query()->fromSub($this->flattened(), 'users');
    }

    private function flattened(): QueryBuilder
    {
        return DB::table('users')
            ->leftJoin('members', 'members.id', '=', 'users.member_id')
            ->leftJoinSub($this->contactsOfUser(), 'reached', 'reached.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.member_id',
                'users.name',
                'users.surname',
                'users.login',
                'users.type',
                'users.birthday',
                'users.deleted_at',
            ])
            ->selectRaw('members.name AS member_name')
            ->selectRaw(
                // Prázdno je prázdný řetězec, ne `NULL` — a doplňuje se až
                // tady, protože uživatel bez jediného kontaktu v seskupené
                // podotázce řádek nemá a `COALESCE` uvnitř by ho minul.
                "COALESCE(reached.email, '') AS email, COALESCE(reached.phone, '') AS phone,"
                ." COALESCE(reached.jabber, '') AS jabber, COALESCE(reached.icq, '') AS icq"
            );
    }

    /**
     * Kontakty jednoho uživatele v jednom řádku.
     *
     * Jedno seskupení nad `users_contacts` místo čtyř spojení na
     * `contacts` — stará verze se každým z nich připojila zvlášť a řádky
     * si tím znásobila. `FILTER` je postgresová podoba `GROUP_CONCAT`
     * s podmínkou; `citext` se musí přetypovat, protože `string_agg` ho
     * neumí, a řadí se podle hodnoty, aby pořadí nezáviselo na plánu.
     */
    private function contactsOfUser(): QueryBuilder
    {
        $aggregates = [];

        foreach (self::CONTACT_TYPES as $column => $type) {
            $aggregates[] = sprintf(
                "string_agg(DISTINCT contacts.value::text, ', ' ORDER BY contacts.value::text) "
                .'FILTER (WHERE contacts.type = %d) AS %s',
                $type,
                $column,
            );
        }

        return DB::table('users_contacts')
            ->join('contacts', 'contacts.id', '=', 'users_contacts.contact_id')
            ->select('users_contacts.user_id')
            ->selectRaw(implode(', ', $aggregates))
            ->groupBy('users_contacts.user_id');
    }
}
