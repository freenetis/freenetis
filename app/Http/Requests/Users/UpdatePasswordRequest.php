<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Http\Forms\Users\PasswordForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdatePasswordRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('editPassword', $this->subject());
    }

    public function form(): PasswordForm
    {
        return PasswordForm::for($this->subject());
    }

    private function subject(): User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : abort(404);
    }
}
