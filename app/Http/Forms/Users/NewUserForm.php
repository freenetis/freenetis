<?php

declare(strict_types=1);

namespace App\Http\Forms\Users;

use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use LogicException;

/** Legacy `users/add`: another user of a member, the relation of the draft. */
final class NewUserForm extends Form
{
    protected string $translations = 'users';

    public static function of(Member $member): self
    {
        return self::for((new User)->setRelation('member', $member));
    }

    public function submit(): array
    {
        return ['method' => 'POST', 'uri' => "members/{$this->member()->id}/users"];
    }

    protected function schema(): array
    {
        return [
            Group::make('basic')->fields(...UserFields::name()),
            Group::make('login')->fields(
                ...Gate::allows('createLogin', $this->member()) ? [UserFields::username(null, UserForm::SHORTEST_LOGIN, UserForm::LONGEST_LOGIN)] : [],
                ...UserFields::newPassword(),
            ),
            Group::make('additional')->fields(
                UserFields::birthday(),
                ...Gate::allows('createUserComment', $this->member()) ? [UserFields::comment()] : [],
            ),
        ];
    }

    private function member(): Member
    {
        $member = $this->model instanceof User ? $this->model->member : null;

        return $member instanceof Member ? $member : throw new LogicException('A user is added to a member.');
    }
}
