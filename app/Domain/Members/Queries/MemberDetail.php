<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\MembershipTransfer;
use App\Models\User;
use App\Support\Scalars;
use Illuminate\Support\Facades\DB;

/**
 * Co o členovi říká jeho detail — `Members_Controller::show` staré verze,
 * bez vnořených výpisů.
 *
 * Výpisy mají každý svůj dotaz a svůj endpoint, protože jich je pět a na
 * jedné stránce se jinak načítají všechny, i když se uživatel dívá na
 * jednu záložku.
 */
final readonly class MemberDetail
{
    /** Hlavní uživatel člena; stará verze bere prvního, který se najde. */
    public function mainUser(Member $member): ?User
    {
        return User::query()
            ->where('member_id', $member->id)
            ->where('type', UserKind::MainUser)
            ->orderBy('id')
            ->first();
    }

    /** Uživatel, který člena zavedl — `members.user_id`. */
    public function addedBy(Member $member): ?User
    {
        return User::query()->whereKey($member->user_id)->first();
    }

    /** Adresa bydliště člena, když se liší od přípojného místa. */
    public function domicile(Member $member): ?MembersDomicile
    {
        return MembersDomicile::query()->where('member_id', $member->id)->first();
    }

    /**
     * Jméno typu člena z katalogu, přeložené, když překlad je.
     *
     * Totéž, co dělá spojením výpis členů — tady je to jedna hodnota, ne
     * sloupec, takže se ptá rovnou.
     */
    public function typeName(Member $member, string $locale): string
    {
        $value = Scalars::stringOrNull(
            DB::table('enum_types')->where('id', $member->type)->value('value')
        );

        if ($value === null) {
            return (string) $member->type;
        }

        $translated = DB::table('translations')
            ->where('original_term', $value)
            ->where('lang', $locale)
            ->value('translated_term');

        return Scalars::stringOrNull($translated) ?? $value;
    }

    /**
     * Přerušení členství, které zrovna platí, a jestli po něm má členství
     * skončit — dvě hvězdičky u nadpisu (`I` a `E`).
     *
     * @return array{interrupted: bool, ending: bool}
     */
    public function interrupts(Member $member): array
    {
        $running = DB::table('membership_interrupts')
            ->join('members_fees', 'members_fees.id', '=', 'membership_interrupts.members_fee_id')
            ->where('membership_interrupts.member_id', $member->id)
            ->whereRaw('CURRENT_DATE BETWEEN members_fees.activation_date AND members_fees.deactivation_date');

        return [
            'interrupted' => $running->clone()->exists(),
            'ending' => $running->where('membership_interrupts.end_after_interrupt_end', 1)->exists(),
        ];
    }

    /**
     * Převod členství, kterým člen odešel — a člen na druhé straně.
     *
     * Co frontend čte jako `member_id` a `member_name`, je vždy **ten
     * druhý** člen: u převodu pryč ten, komu členství přešlo, u převodu
     * sem ten, od koho přišlo (`Membership_transfer_Model:103`).
     *
     * @return array{id: int, member_id: int, member_name: string}|null
     */
    public function transferFrom(Member $member): ?array
    {
        return $this->other(
            MembershipTransfer::query()->where('from_member_id', $member->id)->first(),
            'toMember',
        );
    }

    /** @return array{id: int, member_id: int, member_name: string}|null */
    public function transferTo(Member $member): ?array
    {
        return $this->other(
            MembershipTransfer::query()->where('to_member_id', $member->id)->first(),
            'fromMember',
        );
    }

    /** @return array{id: int, member_id: int, member_name: string}|null */
    private function other(?MembershipTransfer $transfer, string $relation): ?array
    {
        if (! $transfer instanceof MembershipTransfer) {
            return null;
        }

        $other = $relation === 'toMember' ? $transfer->toMember : $transfer->fromMember;

        if (! $other instanceof Member) {
            return null;
        }

        return [
            'id' => Scalars::int($transfer->id),
            'member_id' => Scalars::int($other->id),
            'member_name' => Scalars::string($other->name),
        ];
    }
}
