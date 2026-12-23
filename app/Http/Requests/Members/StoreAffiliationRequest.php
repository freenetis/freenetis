<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Domain\Members\Queries\NewMembers;
use App\Exceptions\Conflict;
use App\Http\Forms\Members\NewAffiliationForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Affiliation;
use App\Models\Member;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreAffiliationRequest extends FormRequest
{
    use ReadsForm;

    private ?NewAffiliationForm $form = null;

    private ?Affiliation $draft = null;

    public function authorize(): Response
    {
        $allowed = Gate::inspect('createAffiliation', $this->member());

        if ($allowed->allowed()) {
            $this->draft();
        }

        return $allowed;
    }

    public function form(): NewAffiliationForm
    {
        return $this->form ??= NewAffiliationForm::for($this->draft());
    }

    /** @throws Conflict while it is not said which operator */
    public function draft(): Affiliation
    {
        return $this->draft ??= app(NewMembers::class)->another($this->member(), $this->query('operator') === null ? null : $this->integer('operator'))
            ?? throw new Conflict((string) __('members.choose_operator'));
    }

    private function member(): Member
    {
        $member = $this->route('member');

        return $member instanceof Member ? $member : abort(404);
    }
}
