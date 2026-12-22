<?php

declare(strict_types=1);

namespace App\Domain\Addresses;

use App\Models\AddressPoint;

/** A place on the map in WGS 84. It is read as decimal degrees, `49.0880, 17.8735`, or as `49°5′16.8″N, 17°52′24.6″E`. */
final readonly class Coordinates
{
    /** Two places nearer than this are one: the conversions to degrees and back round differently (legacy `get_address_point`). */
    private const float NEAR_LATITUDE = 0.000002;

    private const float NEAR_LONGITUDE = 0.000001;

    private const string DECIMAL = '/^(-?\d{1,3}(?:\.\d+)?)\s*°?\s*([NS]?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*°?\s*([EW]?)$/iu';

    /** With decimal commas both numbers have one, or the comma between them could not be told. */
    private const string DECIMAL_COMMAS = '/^(-?\d{1,3},\d+)\s*°?\s*([NS]?)\s*[,;\s]\s*(-?\d{1,3},\d+)\s*°?\s*([EW]?)$/iu';

    private const string SIDES_FIRST = '/^([NS])\s*(.+?)\s*[,;\s]\s*([EW])\s*(.+)$/iu';

    private const string DEGREES = '/^(\d{1,3})°\s*(\d{1,2})[′\']\s*(\d{1,2}(?:[.,]\d+)?)(?:″|"|\'\')\s*([NS]?)\s*[,;\s]\s*(\d{1,3})°\s*(\d{1,2})[′\']\s*(\d{1,2}(?:[.,]\d+)?)(?:″|"|\'\')\s*([EW]?)$/iu';

    public function __construct(public float $latitude, public float $longitude) {}

    /** Null for a text that names no place. */
    public static function parse(string $text): ?self
    {
        $text = (string) preg_replace(self::SIDES_FIRST, '$2 $1, $4 $3', trim($text));

        if (preg_match(self::DECIMAL, $text, $part) === 1 || preg_match(self::DECIMAL_COMMAS, $text, $part) === 1) {
            return self::within(self::signed(self::number($part[1]), $part[2]), self::signed(self::number($part[3]), $part[4]));
        }

        if (preg_match(self::DEGREES, $text, $part) === 1) {
            return self::within(
                self::signed(self::ofDegrees($part[1], $part[2], $part[3]), $part[4]),
                self::signed(self::ofDegrees($part[5], $part[6], $part[7]), $part[8]),
            );
        }

        return null;
    }

    /** Of a point read by `withCoordinates()`; null where it has none. */
    public static function of(AddressPoint $point): ?self
    {
        $latitude = $point->getAttribute('latitude');
        $longitude = $point->getAttribute('longitude');

        return is_numeric($latitude) && is_numeric($longitude) ? new self((float) $latitude, (float) $longitude) : null;
    }

    public function isNear(self $other): bool
    {
        return abs($this->latitude - $other->latitude) < self::NEAR_LATITUDE
            && abs($this->longitude - $other->longitude) < self::NEAR_LONGITUDE;
    }

    /** As PostGIS reads a point: the longitude is the X. */
    public function toEwkt(): string
    {
        return 'SRID=4326;POINT('.$this->text($this->longitude).' '.$this->text($this->latitude).')';
    }

    public function toText(): string
    {
        return $this->text($this->latitude).', '.$this->text($this->longitude);
    }

    private static function within(float $latitude, float $longitude): ?self
    {
        return abs($latitude) <= 90 && abs($longitude) <= 180 ? new self($latitude, $longitude) : null;
    }

    private static function ofDegrees(string $degrees, string $minutes, string $seconds): float
    {
        return (int) $degrees + (int) $minutes / 60 + self::number($seconds) / 3600;
    }

    private static function number(string $text): float
    {
        return (float) str_replace(',', '.', $text);
    }

    private static function signed(float $value, string $side): float
    {
        return in_array(strtoupper($side), ['S', 'W'], true) ? -$value : $value;
    }

    /** Seven places are about a centimetre. */
    private function text(float $value): string
    {
        $text = rtrim(rtrim(sprintf('%.7F', $value), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
