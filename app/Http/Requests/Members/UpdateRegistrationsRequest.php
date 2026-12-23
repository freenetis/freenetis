<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Forms\Members\RegistrationsForm;
use App\Http\Requests\Concerns\PicksAffiliations;
use App\Http\Requests\Concerns\ReadsForm;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateRegistrationsRequest extends FormRequest
{
    use PicksAffiliations, ReadsForm;

    private ?RegistrationsForm $form = null;

    public function authorize(): Response
    {
        return $this->mayAll('markRegistration');
    }

    public function form(): RegistrationsForm
    {
        return $this->form ??= RegistrationsForm::for($this->picked());
    }
}
