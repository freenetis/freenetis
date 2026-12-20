<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Http\Forms\Schema\Form;

/** A request whose rules, messages and field names are its form's; it adds no rules of its own. */
trait ReadsForm
{
    abstract public function form(): Form;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return $this->form()->rules($this->all());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->form()->messages();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return $this->form()->attributes();
    }

    /**
     * What the controller saves.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->form()->values($this->validated());
    }
}
