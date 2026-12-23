<?php

declare(strict_types=1);

namespace App\Http\Forms\Users;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Models\User;
use LogicException;

/** Legacy `users/change_application_password`: the password of the services behind RADIUS, kept in plain text for them. */
final class ApplicationPasswordForm extends Form
{
    protected string $translations = 'users';

    public function submit(): array
    {
        $user = $this->model instanceof User ? $this->model : throw new LogicException('The form changes the password of a user.');

        return ['method' => 'PUT', 'uri' => "users/{$user->id}/application-password"];
    }

    public function version(): ?string
    {
        return null;
    }

    protected function schema(): array
    {
        return [
            Group::make('application_password')->columns(1)->fields(
                Field::password('application_password')->span(Span::Full)->rules(['required', 'string', 'min:3', 'max:50', 'confirmed']),
            ),
        ];
    }
}
