<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Ui\Form\ProvidesRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Stará verze porovnává jen `password` a `confirm_password`
 * (`controllers/login.php:281`) a sílu hesla u jednorázového nekontroluje.
 */
class ChangeOneTimePasswordRequest extends FormRequest implements ProvidesRules
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed'],
        ];
    }
}
