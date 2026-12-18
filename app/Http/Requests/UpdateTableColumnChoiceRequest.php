<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Any column name is taken: the columns of a listing depend on the reader and
 * the record it hangs under, and the listing leaves out what it does not declare.
 */
final class UpdateTableColumnChoiceRequest extends FormRequest
{
    /** How many names one list may hold, well over the columns of any listing. */
    private const int MOST = 100;

    /** How long one name may be, well over the name of any column. */
    private const int LONGEST = 64;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'shown' => ['present', 'array', 'list', 'max:'.self::MOST],
            'shown.*' => ['required', 'string', 'distinct', 'max:'.self::LONGEST, 'regex:/^[a-z0-9_]+$/'],
            'hidden' => ['present', 'array', 'list', 'max:'.self::MOST],
            'hidden.*' => ['required', 'string', 'distinct', 'max:'.self::LONGEST, 'regex:/^[a-z0-9_]+$/', Rule::notIn($this->names('shown'))],
        ];
    }

    /** @return list<string> */
    public function names(string $list): array
    {
        return array_values(array_filter($this->array($list), is_string(...)));
    }
}
