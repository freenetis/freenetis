<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Http\Forms\Users\ApplicationPasswordForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateApplicationPasswordRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('editApplicationPassword', $this->subject());
    }

    public function form(): ApplicationPasswordForm
    {
        return ApplicationPasswordForm::for($this->subject());
    }

    private function subject(): User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : abort(404);
    }
}
