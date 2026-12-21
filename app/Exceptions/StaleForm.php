<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Http\Forms\Schema\Form;
use App\Http\Resources\FormResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The record changed since its form was opened: the answer is the form as `edit` gives it now, with its new version,
 * and the translated reason, so the reader sees what is stored without losing what they wrote.
 */
final class StaleForm extends HttpException
{
    public function __construct(private readonly Form $form)
    {
        parent::__construct(412);
    }

    public function render(Request $request): JsonResponse
    {
        return FormResource::make($this->form)
            ->additional(['message' => __('errors.412')])
            ->response($request)
            ->setStatusCode(412);
    }
}
