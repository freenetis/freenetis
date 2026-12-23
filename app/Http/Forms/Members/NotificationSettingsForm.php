<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Models\Member;
use LogicException;

/** Legacy `members/settings`: which ways the member is notified. */
final class NotificationSettingsForm extends Form
{
    protected string $translations = 'memberships';

    public function submit(): array
    {
        return ['method' => 'PUT', 'uri' => "members/{$this->record()->id}/notification-settings"];
    }

    protected function schema(): array
    {
        return [
            Group::make('notifications')->fields(...array_map(
                static fn (string $name): Field => Field::checkbox($name)->span(Span::Full)->rules(['boolean']),
                ['notification_by_redirection', 'notification_by_email', 'notification_by_sms'],
            )),
        ];
    }

    private function record(): Member
    {
        return $this->model instanceof Member ? $this->model : throw new LogicException('The form is of one member.');
    }
}
