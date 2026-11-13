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
 * Formulář přihlašovacích obrazovek.
 *
 * Ty si frontend kreslí sám a ukazují jednu větu, ne chyby po polích jako
 * formuláře z metadat (`UiFormRequest`). Když pravidlo neprojde, je to
 * odmítnutí jako každé jiné — `statesbox` se zprávou v obálce — aby
 * endpoint neodpovídal na odmítnutí dvěma tvary podle toho, co ho odmítlo.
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
