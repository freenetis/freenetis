<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Operators;

use App\Domain\Operators\Actions\CreateOperator;
use App\Domain\Operators\Queries\OperatorsRead;
use App\Models\Account;
use App\Models\Fee;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Tests\Support\MakesMembers;
use Tests\TestCase;

class CreateOperatorTest extends TestCase
{
    use MakesMembers, RefreshDatabase;

    public function test_an_operator_starts_with_its_own_accounts_and_the_fees_nobody_edits(): void
    {
        $first = $this->create('Sdružení');
        $second = $this->create('Firma');

        foreach ([$first, $second] as $operator) {
            $this->assertSame(
                [211000, 221101, 221102, 311000, 321000, 684000],
                $operator->accounts()->orderBy('account_attribute_id')->pluck('account_attribute_id')->all(),
            );
            $this->assertSame([1, 2, 3, 4], $operator->fees()->orderBy('special_type_id')->pluck('special_type_id')->all());
            $this->assertTrue($operator->fees()->get()->every(static fn (Fee $fee): bool => $fee->readonly));
            $this->assertTrue($operator->accounts()->get()->every(
                static fn (Account $account): bool => $account->member_id === $operator->member_id && $account->affiliation_id === null,
            ));
        }
    }

    public function test_the_command_makes_a_subject_an_operator_once(): void
    {
        $member = Member::factory()->createOne(['name' => 'Firma']);

        $this->command('freenetis:operator:create', ['member' => (string) $member->id, '--founded' => 'loni'])->assertFailed();
        $this->command('freenetis:operator:create', ['member' => (string) $member->id, '--founded' => '2026-02-31'])->assertFailed();
        $this->command('freenetis:operator:create', ['member' => (string) $member->id, '--founded' => ''])->assertFailed();
        $this->command('freenetis:operator:create', ['member' => (string) $member->id, '--founded' => '2010-05-01'])->assertSuccessful();
        $this->command('freenetis:operator:create', ['member' => (string) $member->id])->assertFailed();
        $this->command('freenetis:operator:create', ['member' => '987654'])->assertFailed();

        $this->assertSame('2010-05-01', $member->operator()->sole()->founded_on?->toDateString());
        $this->command('freenetis:operator:list')->expectsOutputToContain('Firma')->assertSuccessful();
    }

    public function test_the_operator_belongs_to_the_tenant_of_its_subject(): void
    {
        $other = Tenant::factory()->createOne();
        $member = app(Tenancy::class)->within($other, static fn (): Member => Member::factory()->createOne());

        $this->command('freenetis:operator:create', ['member' => (string) $member->id])->assertSuccessful();

        $operator = app(Tenancy::class)->everywhere(static fn (): Operator => Operator::query()->where('member_id', $member->id)->sole());
        $this->assertSame($other->id, $operator->tenant_id);
        $this->assertSame([$other->id], app(Tenancy::class)->everywhere(
            static fn (): array => $operator->accounts()->distinct()->pluck('tenant_id')->all(),
        ));
    }

    /** One operator each in two tenants leaves nothing to tell apart; two in one tenant do. */
    public function test_operators_are_told_apart_only_where_a_tenant_has_several(): void
    {
        $this->create('Sdružení');
        $other = Tenant::factory()->createOne();
        app(Tenancy::class)->within($other, fn (): Operator => $this->create('Jinde'));
        $several = static fn (): bool => app(Tenancy::class)->everywhere(static fn (): bool => app(OperatorsRead::class)->severalInATenant());

        $this->assertFalse($several());

        $this->create('Firma');

        $this->assertTrue($several());
        $this->assertFalse(app(Tenancy::class)->everywhere(static fn (): bool => app(OperatorsRead::class)->severalInATenant($other->id)));
        $this->assertSame(['Sdružení', 'Firma'], array_values(app(OperatorsRead::class)->names()));
    }

    private function create(string $name): Operator
    {
        return app(CreateOperator::class)->handle(Member::factory()->createOne(['name' => $name]));
    }

    /** @param  array<string, string>  $arguments */
    private function command(string $name, array $arguments = []): PendingCommand
    {
        $command = $this->artisan($name, $arguments);
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }
}
