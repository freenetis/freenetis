<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Forms\Members\BulkApprovalForm;
use App\Http\Requests\Concerns\PicksAffiliations;
use App\Http\Requests\Concerns\ReadsForm;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/** Who is no longer an applicant, or is not there any more, does not stop the others: the answer says so of them. */
final class ApproveApplicantsRequest extends FormRequest
{
    use PicksAffiliations, ReadsForm;

    private ?BulkApprovalForm $form = null;

    public function authorize(): Response
    {
        return $this->mayApprove();
    }

    public function form(): BulkApprovalForm
    {
        return $this->form ??= BulkApprovalForm::for($this->picked());
    }
}
