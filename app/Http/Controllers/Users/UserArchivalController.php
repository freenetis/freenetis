<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Forms\Archive\ArchiveForm;
use App\Http\Resources\FormResource;
use App\Models\User;

final class UserArchivalController extends Controller
{
    public function create(User $user): FormResource
    {
        return FormResource::make(ArchiveForm::for($user));
    }
}
