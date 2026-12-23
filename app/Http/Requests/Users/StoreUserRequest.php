<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Http\Forms\Users\NewUserForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Member;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreUserRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('createUsers', $this->member());
    }

    public function form(): NewUserForm
    {
        return NewUserForm::of($this->member());
    }

    private function member(): Member
    {
        $member = $this->route('member');

        return $member instanceof Member ? $member : abort(404);
    }
}
