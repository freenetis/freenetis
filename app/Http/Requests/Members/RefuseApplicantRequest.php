<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Forms\Members\RefusalForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Affiliation;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class RefuseApplicantRequest extends FormRequest
{
    use ReadsForm;

    private ?RefusalForm $form = null;

    public function authorize(): Response
    {
        return Gate::inspect('refuseApplicant', $this->affiliation());
    }

    public function form(): RefusalForm
    {
        return $this->form ??= RefusalForm::for($this->affiliation());
    }

    public function note(): ?string
    {
        $note = $this->values()['deleted_note'] ?? null;

        return is_string($note) ? $note : null;
    }

    private function affiliation(): Affiliation
    {
        $affiliation = $this->route('affiliation');

        return $affiliation instanceof Affiliation ? $affiliation : abort(404);
    }
}
