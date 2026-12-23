<?php

declare(strict_types=1);

namespace App\Http\Requests\Users;

use App\Http\Forms\Users\SshKeyForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\User;
use App\Models\UsersKey;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateSshKeyRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('update', [$this->key(), $this->subject()]);
    }

    public function form(): SshKeyForm
    {
        return SshKeyForm::of($this->key(), $this->subject());
    }

    private function subject(): User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : abort(404);
    }

    private function key(): UsersKey
    {
        $key = $this->route('sshKey');

        return $key instanceof UsersKey ? $key : abort(404);
    }
}
