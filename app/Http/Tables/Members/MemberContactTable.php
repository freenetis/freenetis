<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\ContactResource;
use App\Http\Tables\Contacts\ContactSchema;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Member;

/**
 * The contacts of a member are those of their main user, and are changed as such.
 *
 * @extends Table<Member>
 */
final class MemberContactTable extends Table
{
    protected string $key = 'members.contacts';

    protected string $translations = 'contacts';

    protected string $resource = ContactResource::class;

    /** The kind first, then the value as stored: the prefix of a number is not what it sorts by. */
    protected array $defaultSort = ['type_name', 'value', 'id'];

    protected function columns(): array
    {
        return ContactSchema::columns();
    }

    protected function actions(): array
    {
        return ContactSchema::actions($this->parent->mainUser);
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'value', identifier: 'id')->lines('type_name', 'verify', 'comment');
    }
}
