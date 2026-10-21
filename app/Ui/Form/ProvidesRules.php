<?php

declare(strict_types=1);

namespace App\Ui\Form;

/**
 * Požadavek, který o sobě umí říct pravidla validace.
 *
 * `FormRequest` sám `rules()` nedeklaruje — je to zvyklost, ne smlouva.
 * Formulář z něj ale pravidla bere jako z jediného zdroje pravdy, takže
 * tady z toho smlouva je.
 */
interface ProvidesRules
{
    /** @return array<string, list<string>|string> */
    public function rules(): array;
}
