<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Forms\Members\NotificationSettingsForm;
use App\Http\Requests\Members\UpdateNotificationSettingsRequest;
use App\Http\Resources\FormResource;
use App\Models\Member;
use Illuminate\Http\JsonResponse;

/** Which ways a member is notified. */
final class NotificationSettingsController extends Controller
{
    public function edit(Member $member): FormResource
    {
        return FormResource::make(NotificationSettingsForm::for($member));
    }

    public function update(UpdateNotificationSettingsRequest $request, Member $member): JsonResponse
    {
        $member->update($request->values());

        return new JsonResponse(['data' => ['id' => $member->id], 'meta' => ['message' => __('memberships.messages.notifications_saved')]]);
    }
}
