<?php

declare(strict_types=1);

namespace App\Http\Requests\Tables;

use App\Http\Requests\Concerns\DescribesTableView;
use App\Models\TableView;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreTableViewRequest extends FormRequest
{
    use DescribesTableView;

    public function authorize(): Response
    {
        $may = Gate::inspect('create', [TableView::class, $this->table()]);

        if ($may->denied() || ! ($this->boolean('is_public') || $this->boolean('is_public_default'))) {
            return $may;
        }

        return Gate::inspect('publish', TableView::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('table_views')
                ->where('table', $this->table())
                ->where('user_id', $this->user()?->id)],
            'is_public' => ['sometimes', 'boolean'],
            'is_public_default' => ['sometimes', 'boolean'],
            'default' => ['sometimes', 'boolean'],
            ...$this->definitionRules('required'),
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('is_public_default') && ! $this->boolean('is_public')) {
                    $validator->errors()->add('is_public_default', (string) __('table_views.public_default_is_public'));
                }

                $this->checkDefinition($validator, $this->table());
            },
        ];
    }

    public function table(): string
    {
        $table = $this->route('table');

        return is_string($table) ? $table : '';
    }
}
