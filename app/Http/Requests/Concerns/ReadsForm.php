<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Exceptions\StaleForm;
use App\Http\Forms\Schema\Form;
use Illuminate\Contracts\Validation\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A request whose rules, messages and field names are its form's; it adds no rules of its own. A form that edits a
 * stored record is saved only from the version it was opened with (`If-Match`), asked after the authorization and
 * before the rules, so a stale form is not answered with errors of values that no longer hold.
 */
trait ReadsForm
{
    abstract public function form(): Form;

    protected function getValidatorInstance(): Validator
    {
        if ($this->validator === null) {
            $this->ensureCurrent();
            $this->merge($this->form()->tidied($this->all()));
        }

        return parent::getValidatorInstance();
    }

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

    private function ensureCurrent(): void
    {
        $form = $this->form();
        $version = $form->version();

        if ($version === null) {
            return;
        }

        $asked = trim((string) $this->header('If-Match'));

        if ($asked === '') {
            throw new HttpException(428);
        }

        if ($asked !== '*' && ! in_array('"'.$version.'"', array_map(trim(...), explode(',', $asked)), true)) {
            throw new StaleForm($form);
        }
    }
}
