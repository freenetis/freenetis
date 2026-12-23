<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Domain\Members\Queries\NewMembers;
use App\Exceptions\Conflict;
use App\Http\Forms\Members\NewMemberForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Member;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreMemberRequest extends FormRequest
{
    use ReadsForm;

    private ?Member $draft = null;

    public function authorize(NewMembers $members): Response
    {
        $allowed = Gate::inspect('create', Member::class);

        if ($allowed->allowed() && $members->toChoose($this->draft()) !== []) {
            throw new Conflict((string) __('members.choose_operator'));
        }

        return $allowed;
    }

    public function form(): NewMemberForm
    {
        return NewMemberForm::for($this->draft());
    }

    public function draft(): Member
    {
        return $this->draft ??= app(NewMembers::class)->draft($this->query('operator') === null ? null : $this->integer('operator'));
    }
}
