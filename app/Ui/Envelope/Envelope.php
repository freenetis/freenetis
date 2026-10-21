<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

use stdClass;

/**
 * Jediné místo, které ví, jak vypadá obálka odpovědi pro frontend.
 *
 * `{data, _global: {uri, status_messages}, _view: {name}}`. Odeslání
 * bez `_view` je podle kontraktu odpověď na odeslaný formulář, po které
 * se nic nevykresluje, jen přesměrovává.
 */
final class Envelope
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{message: string, type: int}>  $messages
     * @return array<string, mixed>
     */
    public static function view(array $data, string $viewName, string $uri, array $messages): array
    {
        return [
            // Prázdné `data` musí odejít jako `{}`, ne jako `[]`. PHP mezi
            // nimi nerozlišuje, kontrakt ano — `data` je vždy objekt.
            'data' => $data === [] ? new stdClass : $data,
            '_global' => ['uri' => $uri, 'status_messages' => $messages],
            '_view' => ['name' => $viewName],
        ];
    }

    /**
     * Odpověď na odeslaný formulář, po které se jen přesměrovává.
     *
     * `_view` tu schválně není — právě podle toho ji frontend pozná.
     *
     * @param  list<array{message: string, type: int}>  $messages
     * @return array<string, mixed>
     */
    public static function redirect(bool $success, string $uri, array $messages, ?string $redirect = null): array
    {
        $data = ['success' => $success];

        if ($redirect !== null) {
            $data['redirect'] = $redirect;
        }

        return [
            'data' => $data,
            '_global' => ['uri' => $uri, 'status_messages' => $messages],
        ];
    }

    /**
     * Cesta, kterou frontend dostane v `_global.uri`.
     *
     * Stará verze sem posílala tři různé věci — absolutní URL s hostitelem
     * i jazykem, cestu s jazykem a holou cestu —, takže frontend si je
     * přepisoval. Nově je to vždy **relativní cesta bez jazyka a bez
     * předpony `/app/v1`**, tedy přesně to, kam frontend umí navigovat
     * (cílená změna kontraktu, kapitola 4.1).
     */
    public static function uriOf(string $path): string
    {
        $path = ltrim($path, '/');

        foreach (['app/v1/', 'api/v1/', 'machine/v1/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return substr($path, strlen($prefix));
            }
        }

        return $path;
    }
}
