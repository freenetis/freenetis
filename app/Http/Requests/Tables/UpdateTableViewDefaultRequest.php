<?php

declare(strict_types=1);

namespace App\Http\Requests\Tables;

use App\Models\TableView;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** A reader opens a listing with a view of that listing they can see, or with none. */
final class UpdateTableViewDefaultRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('viewAny', [TableView::class, $this->table()]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $reader = $this->user()?->getKey();

        return [
            'view' => ['present', 'nullable', 'integer', Rule::exists('table_views', 'id')
                ->where('table', $this->table())
                ->where(static function (Builder $visible) use ($reader): void {
                    $visible->where('user_id', $reader)->orWhere('is_public', true);
                })],
        ];
    }

    public function viewId(): ?int
    {
        $view = $this->validated('view');

        return is_numeric($view) ? (int) $view : null;
    }

    public function table(): string
    {
        $table = $this->route('table');

        return is_string($table) ? $table : '';
    }
}
