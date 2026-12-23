<?php

declare(strict_types=1);

namespace App\Http\Forms\Users;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Models\User;
use App\Rules\CurrentPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Legacy `users/change_password`. The old password is asked of who changes their own and of who may change only those
 * of their member; who may reset any gives a new one or has it generated for a single use.
 */
final class PasswordForm extends Form
{
    protected string $translations = 'users';

    public function submit(): array
    {
        return ['method' => 'PUT', 'uri' => "users/{$this->user()->id}/password"];
    }

    /** Whoever changed the password in the meantime, this one replaces it. */
    public function version(): ?string
    {
        return null;
    }

    protected function schema(): array
    {
        $resets = Gate::allows('resetPassword', $this->user());

        return [
            Group::make('password')->columns(1)->fields(...$resets ? UserFields::newPassword() : [$this->old(), UserFields::password()]),
        ];
    }

    private function old(): Field
    {
        $reader = Auth::user();

        return Field::password('old_password')->span(Span::Full)
            ->rules(['required', 'string', new CurrentPassword($this->user(), $reader instanceof User ? $reader : null)]);
    }

    private function user(): User
    {
        return $this->model instanceof User ? $this->model : throw new LogicException('The form changes the password of a user.');
    }
}
