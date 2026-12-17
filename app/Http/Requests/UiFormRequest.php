<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Ui\Form\ProvidesRules;
use App\Ui\Form\RuleTranslator;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * On failure the frontend expects the same form again, with the user's input
 * and per-field errors, as legacy does. Hence no exception: the controller
 * asks `isInvalid()` and returns the form itself.
 */
abstract class UiFormRequest extends FormRequest implements ProvidesRules
{
    private ?Validator $failed = null;

    public function isInvalid(): bool
    {
        return $this->failed instanceof Validator;
    }

    /**
     * Rule tokens the frontend translates itself, and messages where a rule has
     * no token.
     *
     * @return array<string, array{rules: list<string>, messages: list<string>}>
     */
    public function failures(): array
    {
        if (! $this->failed instanceof Validator) {
            return [];
        }

        $failures = [];

        foreach ($this->failed->failed() as $field => $rules) {
            $field = (string) $field;
            $tokens = [];
            $withoutToken = false;

            foreach (is_array($rules) ? array_keys($rules) : [] as $rule) {
                $token = RuleTranslator::failureToken((string) $rule);
                $withoutToken = $withoutToken || $token === null;

                if ($token !== null) {
                    $tokens[] = $token;
                }
            }

            $failures[$field] = [
                'rules' => $tokens,
                'messages' => $withoutToken ? $this->messagesFor($field) : [],
            ];
        }

        return $failures;
    }

    /** @return list<string> */
    private function messagesFor(string $field): array
    {
        return array_values(array_filter(
            $this->failed?->errors()->get($field) ?? [],
            is_string(...),
        ));
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->failed = $validator;
    }
}
