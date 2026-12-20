<?php

declare(strict_types=1);

namespace App\Http\Requests\Archive;

use App\Http\Forms\Archive\ArchiveForm;
use App\Http\Requests\Concerns\ReadsForm;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** `DELETE {resource}/{id}` with its optional note, asked of the Policy's `delete` over the last record of the route. */
final class ArchiveRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('delete', $this->record());
    }

    public function form(): ArchiveForm
    {
        return ArchiveForm::for($this->record());
    }

    public function note(): ?string
    {
        $note = $this->values()['deleted_note'] ?? null;

        return is_string($note) ? $note : null;
    }

    private function record(): Model
    {
        $models = array_filter($this->route()?->parameters() ?? [], static fn (mixed $parameter): bool => $parameter instanceof Model);
        $record = end($models);

        return $record instanceof Model ? $record : abort(404);
    }
}
