<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Members\Queries\MemberTypes;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Affiliation;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LogicException;

/** Confirms that a membership goes on, and says what a former member comes back as (legacy always a regular one). */
final class ReinstatementForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => "affiliations/{$this->affiliation()->id}/reinstatement"];
    }

    public function version(): ?string
    {
        return null;
    }

    public function describe(): array
    {
        $described = parent::describe();
        $affiliation = $this->affiliation();
        $described['groups'][0]['description'] = __('memberships.reinstatement.'.($affiliation->isCustomer() ? 'relation_' : '').($affiliation->isFormer() ? 'former' : 'planned'), [
            'date' => (string) $affiliation->leaving_date?->isoFormat('l'),
        ]);

        return $described;
    }

    public static function defaultType(): int
    {
        $default = app(Settings::class)->int('default_member_type');

        return isset(app(MemberTypes::class)->toChoose(App::getLocale())[$default]) ? $default : Affiliation::REGULAR;
    }

    protected function schema(): array
    {
        $types = app(MemberTypes::class)->toChoose(App::getLocale());

        return [
            Group::make($this->affiliation()->isCustomer() ? 'relation_reinstatement' : 'reinstatement')->fields(...Gate::allows('chooseRestoredType', $this->affiliation()) ? [
                Field::select('type')->texts('members.type')->options($types)->stored(self::defaultType())
                    ->rules(['required', Rule::in(array_keys($types))]),
            ] : []),
        ];
    }

    private function affiliation(): Affiliation
    {
        return $this->model instanceof Affiliation ? $this->model : throw new LogicException('The form restores a membership.');
    }
}
