<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Http\Requests\Concerns\PicksAffiliations;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

final class EditRegistrationsRequest extends FormRequest
{
    use PicksAffiliations;

    public function authorize(): Response
    {
        return $this->mayAll('markRegistration');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [];
    }
}
