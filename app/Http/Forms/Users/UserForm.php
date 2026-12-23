<?php

declare(strict_types=1);

namespace App\Http\Forms\Users;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Models\Member;
use App\Models\User;
use App\Rules\MemberChoice;
use Illuminate\Support\Facades\Gate;
use LogicException;

/** Legacy `users/edit`; the login, the comment and whom the user belongs to are there by rights of their own. */
final class UserForm extends Form
{
    public const int SHORTEST_LOGIN = 3;

    public const int LONGEST_LOGIN = 50;

    protected string $translations = 'users';

    public function submit(): array
    {
        return ['method' => 'PUT', 'uri' => "users/{$this->user()->id}"];
    }

    protected function schema(): array
    {
        $user = $this->user();

        return [
            Group::make('basic')->fields(
                ...Gate::allows('editLogin', $user) ? [UserFields::username($user, self::SHORTEST_LOGIN, self::LONGEST_LOGIN)] : [],
                ...UserFields::name(),
                ...Gate::allows('editMember', $user) ? [$this->owner()] : [],
            ),
            Group::make('additional')->fields(
                UserFields::birthday(),
                ...Gate::allows('editComment', $user) ? [UserFields::comment()] : [],
            ),
        ];
    }

    private function owner(): Field
    {
        $member = $this->user()->member()->withTrashed()->first();

        return Field::select('member_id')->texts('users.member')
            ->searchVia('members', selected: $member instanceof Member ? [$member->id => $member->choiceLabel()] : [])
            ->rules(['required', new MemberChoice($this->user()->member_id)]);
    }

    private function user(): User
    {
        return $this->model instanceof User ? $this->model : throw new LogicException('The form edits a user.');
    }
}
