<?php

declare(strict_types=1);

namespace App\Services\Ares;

use App\Domain\Addresses\FoundTown;
use App\Services\ServiceUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Throwable;

/** The Czech register of businesses (ARES). */
final class AresClient
{
    /** A person in business, whose name is a first name and a surname. */
    private const string PERSON = '101';

    /** @throws ServiceUnavailable */
    public function byIdentifier(string $identifier): ?AresSubject
    {
        $subject = $this->first(['ico' => [$identifier]]);

        return $subject?->organizationIdentifier === $identifier ? $subject : null;
    }

    /** @throws ServiceUnavailable */
    public function byName(string $name, ?string $town = null): ?AresSubject
    {
        return $this->first(['obchodniJmeno' => $name, ...$town === null ? [] : ['sidlo' => ['textovaAdresa' => $town]]]);
    }

    /**
     * @param  array<string, mixed>  $question
     *
     * @throws ServiceUnavailable
     */
    private function first(array $question): ?AresSubject
    {
        try {
            $response = Http::timeout(8)->retry(2, 200, $this->isWorthRepeating(...), throw: false)->acceptJson()
                ->post(Config::string('services.ares.url'), ['start' => 0, 'pocet' => 1, 'razeni' => ['ico'], ...$question]);

            // An identifier with a wrong check digit is answered 400, a name too common 400 as well.
            if ($response->badRequest() || $response->notFound()) {
                return null;
            }

            $subjects = $response->throw()->json('ekonomickeSubjekty');
        } catch (ConnectionException|RequestException $exception) {
            throw new ServiceUnavailable('ARES', $exception);
        }

        if (! is_array($subjects)) {
            throw new ServiceUnavailable('ARES');
        }

        return $subjects === [] ? null : $this->read($subjects[0] ?? null);
    }

    private function isWorthRepeating(Throwable $failure): bool
    {
        return ! $failure instanceof RequestException || $failure->response->serverError();
    }

    private function read(mixed $subject): ?AresSubject
    {
        $identifier = $this->text($subject, 'ico');
        $name = $this->text($subject, 'obchodniJmeno');

        if ($identifier === null || $name === null) {
            return null;
        }

        $person = $this->text($subject, 'pravniForma') === self::PERSON;
        $words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $named = $person && count($words) > 1;
        $town = $this->town($subject);

        return new AresSubject(
            $identifier,
            $name,
            $person ? null : $this->text($subject, 'dic'),
            $named ? $words[0] : null,
            $named ? $words[count($words) - 1] : null,
            $town,
            $town instanceof FoundTown ? $this->text($subject, 'sidlo.nazevUlice') ?? $town->quarter : null,
            $this->houseNumber($subject),
        );
    }

    private function town(mixed $subject): ?FoundTown
    {
        $zip = $this->text($subject, 'sidlo.psc');
        $town = $this->text($subject, 'sidlo.nazevObce');

        return $zip === null || $town === null
            ? null
            : new FoundTown(str_pad($zip, 5, '0', STR_PAD_LEFT), $town, (string) $this->text($subject, 'sidlo.nazevCastiObce'));
    }

    private function houseNumber(mixed $subject): ?string
    {
        $house = $this->text($subject, 'sidlo.cisloDomovni');
        $orientation = $this->text($subject, 'sidlo.cisloOrientacni');

        return $house === null || $orientation === null
            ? $house
            : "{$house}/{$orientation}".$this->text($subject, 'sidlo.cisloOrientacniPismeno');
    }

    private function text(mixed $subject, string $path): ?string
    {
        $value = data_get($subject, $path);

        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }
}
