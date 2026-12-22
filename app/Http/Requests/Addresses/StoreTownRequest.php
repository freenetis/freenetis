<?php

declare(strict_types=1);

namespace App\Http\Requests\Addresses;

use App\Http\Forms\Addresses\TownForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Town;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreTownRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('create', Town::class);
    }

    public function form(): TownForm
    {
        return TownForm::for();
    }
}
