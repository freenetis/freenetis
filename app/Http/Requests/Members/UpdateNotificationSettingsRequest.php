<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Forms\Members\NotificationSettingsForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Member;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateNotificationSettingsRequest extends FormRequest
{
    use ReadsForm;

    private ?NotificationSettingsForm $form = null;

    public function authorize(): Response
    {
        return Gate::inspect('editNotificationSettings', $this->member());
    }

    public function form(): NotificationSettingsForm
    {
        return $this->form ??= NotificationSettingsForm::for($this->member());
    }

    private function member(): Member
    {
        $member = $this->route('member');

        return $member instanceof Member ? $member : abort(404);
    }
}
