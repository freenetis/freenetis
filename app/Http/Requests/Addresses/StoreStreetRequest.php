<?php

declare(strict_types=1);

namespace App\Http\Requests\Addresses;

use App\Http\Forms\Addresses\StreetForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Street;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreStreetRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('create', Street::class);
    }

    public function form(): StreetForm
    {
        $town = $this->query('town');

        return StreetForm::in(is_string($town) ? $town : '');
    }
}
