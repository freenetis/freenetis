<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Http\Tables\Schema\Filter;
use App\Http\Tables\Schema\ViewCheck;
use App\Http\Tables\Tables;
use App\Models\User;
use Illuminate\Validation\Validator;

/**
 * What a saved view holds, checked against what its listing declares to the reader who saves it.
 *
 * @phpstan-import-type Definition from ViewCheck
 */
trait DescribesTableView
{
    /** How many filters, conditions or columns one view may hold, well over what any listing offers. */
    private const int MOST = 100;

    /** How many conditions one filter of a view may hold: values picked under both operations and the others. */
    private const int MOST_CONDITIONS = 2 * Filter::MOST_PICKED + self::MOST;

    /** How long one name of a filter, column or operation may be, well over any of them. */
    private const int LONGEST = 64;

    /** @var Definition|null */
    private ?array $checkedDefinition = null;

    /** @return array<string, list<mixed>> */
    protected function definitionRules(string $presence): array
    {
        $name = ['required', 'string', 'max:'.self::LONGEST, 'regex:/^[a-z0-9_]+$/'];

        return [
            'definition' => [$presence, 'array:v,sort,search,filters,columns,per_page'],
            'definition.sort' => ['nullable', 'string', 'max:'.self::LONGEST, 'regex:/^-?[a-z0-9_]+$/'],
            'definition.search' => ['nullable', 'string', 'max:255'],
            'definition.filters' => ['present_with:definition', 'array', 'list', 'max:'.self::MOST],
            'definition.filters.*' => ['array:name,conditions'],
            'definition.filters.*.name' => [...$name, 'distinct'],
            'definition.filters.*.conditions' => ['present', 'array', 'list', 'max:'.self::MOST_CONDITIONS],
            'definition.filters.*.conditions.*' => ['array:operation,value'],
            'definition.filters.*.conditions.*.operation' => $name,
            'definition.filters.*.conditions.*.value' => ['required', 'string', 'max:1000'],
            'definition.columns' => ['nullable', 'array:shown,hidden', 'required_array_keys:shown,hidden'],
            'definition.columns.shown' => ['array', 'list', 'max:'.self::MOST],
            'definition.columns.shown.*' => [...$name, 'distinct'],
            'definition.columns.hidden' => ['array', 'list', 'max:'.self::MOST],
            'definition.columns.hidden.*' => [...$name, 'distinct'],
            'definition.per_page' => ['nullable', 'integer:strict'],
        ];
    }

    /** Anything the listing does not offer the reader is refused, so a view is saved only as it will be used. */
    protected function checkDefinition(Validator $validator, string $table): void
    {
        $listing = Tables::withViewsOf($table);
        $user = $this->user();

        if ($validator->errors()->isNotEmpty() || $listing === null || ! $user instanceof User || ! $this->has('definition')) {
            return;
        }

        $asked = $this->input('definition');
        ['definition' => $definition, 'dropped' => $dropped] = $listing::for($user)->viewCheck()->prune(is_array($asked) ? $asked : []);

        if ($dropped !== []) {
            $what = array_unique(array_map(static fn (array $one): string => $one['label'] ?? match ($one['kind']) {
                'search' => (string) __('table_views.not_offered_search'),
                default => (string) __('table_views.not_offered_page_size'),
            }, $dropped));
            $validator->errors()->add('definition', (string) __('table_views.not_offered', ['what' => implode(', ', $what)]));

            return;
        }

        $this->checkedDefinition = $definition;
    }

    /** @return Definition|null the view as the listing will use it, once checked */
    public function definition(): ?array
    {
        return $this->checkedDefinition;
    }
}
