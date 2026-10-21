<?php

declare(strict_types=1);

namespace App\Ui\Form;

use App\Ui\Envelope\UiPayload;

/**
 * Formulář v obálce `_instance`.
 *
 * Objekt chodí zabalený, aby frontend poznal model od holé hodnoty, aniž
 * by musel vědět, který endpoint se ptal.
 */
final readonly class WrappedForm implements UiPayload
{
    public function __construct(private FormDefinition $form) {}

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return ['_instance' => 'Forge', 'data' => $this->form->toUiArray()];
    }
}
