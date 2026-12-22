<?php

declare(strict_types=1);

namespace App\Console\Commands\Operators;

use App\Domain\Operators\Actions\CreateOperator;
use App\Models\Member;
use App\Models\Operator;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

final class OperatorCreateCommand extends Command
{
    protected $signature = 'freenetis:operator:create
        {member : id subjektu, který se stane provozovatelem}
        {--founded= : datum založení, RRRR-MM-DD}';

    protected $description = 'Udělá ze subjektu provozovatele: založí mu základní účty a neměnné tarify.';

    protected $help = <<<'TEXT'
    Subjekt (třeba firmu) nejdřív založte jako běžný záznam. Provozovatel patří
    do organizace svého subjektu a jeho členové a zákazníci se k němu přidávají
    zvlášť. Provozovatele vypíše freenetis:operator:list.
    TEXT;

    public function handle(CreateOperator $create, Tenancy $tenancy): int
    {
        $id = $this->argument('member');
        $member = $tenancy->everywhere(static fn (): ?Member => is_string($id) && ctype_digit($id)
            ? Member::query()->with('operator')->find((int) $id)
            : null);

        if (! $member instanceof Member || $member->operator !== null) {
            $this->error($member instanceof Member ? "Subjekt {$member->name} už provozovatelem je." : 'Takový subjekt neexistuje, nebo je archivovaný.');

            return self::FAILURE;
        }

        $founded = $this->option('founded');

        if (is_string($founded) && Validator::make(['founded' => $founded], ['founded' => 'required|date_format:Y-m-d'])->fails()) {
            $this->error('Datum založení zadejte jako RRRR-MM-DD.');

            return self::FAILURE;
        }

        $tenancy->within(
            Tenant::withTrashed()->findOrFail($member->tenant_id),
            static fn (): Operator => $create->handle($member, is_string($founded) ? CarbonImmutable::parse($founded) : null),
        );
        $this->info("{$member->name} je provozovatel se základními účty a tarify.");

        return self::SUCCESS;
    }
}
