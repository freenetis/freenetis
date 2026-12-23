<?php

declare(strict_types=1);

namespace App\Http\Forms\Users;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\User;
use App\Models\UsersKey;
use App\Rules\SshPublicKey;
use LogicException;

final class SshKeyForm extends Form
{
    protected string $translations = 'users_keys';

    public static function of(UsersKey $key, User $owner): self
    {
        return self::for($key->setRelation('user', $owner));
    }

    public function submit(): array
    {
        $key = $this->model instanceof UsersKey ? $this->model : throw new LogicException('The form is of an SSH key.');
        $uri = "users/{$key->user?->id}/ssh-keys";

        return $key->exists ? ['method' => 'PUT', 'uri' => $uri.'/'.$key->id] : ['method' => 'POST', 'uri' => $uri];
    }

    protected function schema(): array
    {
        return [
            Group::make('key')->fields(Field::textarea('key')->rules(['required', 'string', 'max:20000', new SshPublicKey])),
        ];
    }
}
