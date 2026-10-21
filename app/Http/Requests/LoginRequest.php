<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Ui\Form\ProvidesRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Stará verze na přihlašovacím formuláři žádné pravidlo nemá — ptá se
 * databáze rovnou. Povinnost obou polí je tedy jediné, co se přidává, a to
 * proto, že prázdný dotaz nemá co hledat.
 */
class LoginRequest extends FormRequest implements ProvidesRules
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }
}
