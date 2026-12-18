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
use LogicException;

/** Whatever is left out stays as it is. */
final class UpdateTableViewRequest extends FormRequest
{
    use DescribesTableView;

    public function authorize(): Response
    {
        $view = $this->view();
        $may = Gate::inspect('update', $view);

        $publishes = (! $view->is_public && $this->boolean('is_public'))
            || (! $view->is_public_default && $this->boolean('is_public_default'));

        return $may->denied() || ! $publishes ? $may : Gate::inspect('publish', TableView::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $view = $this->view();

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('table_views')
                ->ignore($view->getKey())
                ->where('table', $view->table)
                ->where('user_id', $view->user_id)],
            'is_public' => ['sometimes', 'boolean'],
            'is_public_default' => ['sometimes', 'boolean'],
            ...$this->definitionRules('sometimes'),
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $view = $this->view();
                $public = $this->has('is_public') ? $this->boolean('is_public') : $view->is_public;

                if ($this->boolean('is_public_default') && ! $public) {
                    $validator->errors()->add('is_public_default', (string) __('table_views.public_default_is_public'));
                }

                if (! $public && $view->user_id === null) {
                    $validator->errors()->add('is_public', (string) __('table_views.stays_public'));
                }

                $this->checkDefinition($validator, $view->table);
            },
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        $changes = [];

        foreach (['name', 'is_public', 'is_public_default'] as $key) {
            if ($this->has($key)) {
                $changes[$key] = $key === 'name' ? $this->validated('name') : $this->boolean($key);
            }
        }

        $definition = $this->definition();

        return $definition === null ? $changes : [...$changes, 'definition' => $definition];
    }

    private function view(): TableView
    {
        $view = $this->route('tableView');

        return $view instanceof TableView ? $view : throw new LogicException('The route binds no saved view.');
    }
}
