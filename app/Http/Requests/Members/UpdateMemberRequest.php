<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Forms\Members\MemberForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Member;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateMemberRequest extends FormRequest
{
    use ReadsForm;

    private ?MemberForm $form = null;

    /** Who may not see the member does not edit them either. */
    public function authorize(): Response
    {
        $view = Gate::inspect('view', $this->member());

        return $view->allowed() ? Gate::inspect('update', $this->member()) : $view;
    }

    public function form(): MemberForm
    {
        return $this->form ??= MemberForm::for($this->member()->loadAddresses());
    }

    private function member(): Member
    {
        $member = $this->route('member');

        return $member instanceof Member ? $member : abort(404);
    }
}
