<?php

declare(strict_types=1);

namespace App\Ui\Form;

/**
 * Pravidla validace z `FormRequest` přeložená do tokenů, které čte frontend.
 *
 * Zdroj pravdy je **FormRequest** — ve staré verzi jsou pravidla ručně
 * psané řetězce v controlleru a **ještě jednou** ve frontendu, takže se
 * rozcházejí. Tady se píšou jednou a frontend z nich dostane svou
 * podobu (kapitola 5.2).
 *
 * Co legacy protějšek nemá, se **nevymýšlí**: token, který frontend nezná,
 * by vypadal jako validace a nic by nehlídal. Takové pravidlo hlídá server
 * a frontend se o něj dozví, až k němu vznikne Rule objekt s vlastním
 * tokenem (`VAL-01`–`VAL-06`).
 */
final class RuleTranslator
{
    /** Pravidlo → token, kde se jméno jen přeloží. */
    private const array DIRECT = [
        'required' => 'required',
        'numeric' => 'valid_numeric',
        'integer' => 'valid_digit',
        'email' => 'valid_email',
        'url' => 'valid_url',
        'ip' => 'valid_ip_address',
        'mac_address' => 'valid_mac_address',
        'digits_between' => 'valid_digit',
    ];

    /**
     * Pravidlo, které při odeslání neprošlo → token, který frontend umí
     * přeložit. Jména jsou, jak je hlásí `Validator::failed()`. Co token
     * nemá (unikátnost, vlastní pravidla), nese hlášku.
     */
    private const array FAILURES = [
        'Required' => 'required',
        'Integer' => 'valid_digit',
        'Digits' => 'valid_digit',
        'DigitsBetween' => 'valid_digit',
        'Numeric' => 'valid_numeric',
        'Email' => 'valid_email',
        'Url' => 'valid_url',
        'Ip' => 'valid_ip_address',
        'MacAddress' => 'valid_mac_address',
        'Same' => 'matches',
        'Min' => 'min_length',
        'Max' => 'max_length',
        'Size' => 'exact_length',
    ];

    public static function failureToken(string $failedRule): ?string
    {
        return self::FAILURES[$failedRule] ?? null;
    }

    /**
     * @param  list<string>  $rules  pravidla jednoho pole, jako je píše FormRequest
     * @return array{rules: list<string>, matches: list<string>}
     */
    public static function of(array $rules): array
    {
        $parsed = self::parse($rules);
        $tokens = [];
        $matches = [];

        foreach ($parsed as $name => $argument) {
            if (isset(self::DIRECT[$name])) {
                $tokens[] = self::DIRECT[$name];

                continue;
            }

            if ($name === 'in') {
                $tokens[] = 'allow['.$argument.']';
            }

            if ($name === 'same') {
                $matches[] = $argument;
            }
        }

        $length = self::length($parsed);

        if ($length !== null) {
            $tokens[] = $length;
        }

        return ['rules' => array_values(array_unique($tokens)), 'matches' => $matches];
    }

    /**
     * `length[min,max]` je rozsah, `length[n]` přesná délka.
     *
     * Minimum bez maxima proto **žádný token nedostane** — `length[3]` by
     * znamenalo „přesně tři". Takové pravidlo hlídá server.
     *
     * @param  array<string, string>  $parsed
     */
    private static function length(array $parsed): ?string
    {
        // Na čísle je `max` horní hranice hodnoty, ne délky: `['integer',
        // 'max:4094']` by jako `length[0,4094]` pustilo `99999` a hlídalo
        // místo rozsahu počet znaků. Token pro rozsah kontrakt nemá, takže
        // tohle pravidlo hlídá server.
        if (self::isNumber($parsed)) {
            return null;
        }

        $min = $parsed['min'] ?? null;
        $max = $parsed['max'] ?? null;

        if ($min !== null && $max !== null) {
            return 'length['.$min.','.$max.']';
        }

        if ($max !== null) {
            return 'length[0,'.$max.']';
        }

        return null;
    }

    /** @param  array<string, string>  $parsed */
    private static function isNumber(array $parsed): bool
    {
        foreach (['integer', 'numeric', 'digits', 'digits_between'] as $rule) {
            if (array_key_exists($rule, $parsed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $rules
     * @return array<string, string> jméno pravidla → jeho argument
     */
    private static function parse(array $rules): array
    {
        $parsed = [];

        foreach ($rules as $rule) {
            [$name, $argument] = array_pad(explode(':', $rule, 2), 2, '');
            $parsed[$name] = $argument;
        }

        return $parsed;
    }
}
