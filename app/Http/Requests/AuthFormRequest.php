<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Ui\Envelope\UiView;
use App\Ui\Form\ProvidesRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

/**
 * The auth screens show one sentence, not per-field errors, so a failed rule
 * is a refusal like any other (`statesbox` in the envelope) and the endpoint
 * refuses in one shape only.
 */
abstract class AuthFormRequest extends FormRequest implements ProvidesRules
{
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            UiView::refused(
                (new ValidationException($validator))->getMessage(),
                422,
            )->toResponse($this),
        );
    }
}
