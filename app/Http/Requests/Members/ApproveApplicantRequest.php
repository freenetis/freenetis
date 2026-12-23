<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Forms\Members\ApprovalForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Affiliation;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class ApproveApplicantRequest extends FormRequest
{
    use ReadsForm;

    private ?ApprovalForm $form = null;

    public function authorize(): Response
    {
        return Gate::inspect('approveApplicant', $this->affiliation());
    }

    public function form(): ApprovalForm
    {
        return $this->form ??= ApprovalForm::for($this->affiliation());
    }

    private function affiliation(): Affiliation
    {
        $affiliation = $this->route('affiliation');

        return $affiliation instanceof Affiliation ? $affiliation : abort(404);
    }
}
