<?php

/**
 * Class for working with OKU codes
 * 
 * @author Jakub Juračka
 */
class oku
{
    // Prefix CANNOT START with ZERO!! - intval() would lose the required length
    const PREFIX = '119'; 
    private static $prime = 97;
    const LENGTH = 14;

    /**
     * Generates new OKU code for the NONNEGATIVE pair of numbers
     * 
     * @param int $a - Must be >= 0
     * @param int $b - Must be >= 0
     * 
     * @return string
     */
    public static function generate($a, $b)
    {
        // At first, find one unique number based on $a and $b
        $t = strval(self::cantor_pairing($a, $b));

        $t_len = self::LENGTH - strlen(self::PREFIX) - self::prime_remainder_digits();

        if(strlen($t) > $t_len)
        {
            throw new Exception(sprintf('Cannot generate OKU code for such big numbers %d and %d. 
                Canton pairing function returns more than %s digits.', $a, $b, $t_len));
        }

        // Compute remainder modulo $prime
        $remainder = strval(intval($t) % self::$prime);
        // Add missing digits to the remainder     
        for($i = 0; $i < self::prime_remainder_digits() - strlen($remainder); $i++)
        {
            $remainder = '0' . $remainder;
        }

        // Add missing zeroes at the beggining of $t
        while(strlen($t) != $t_len)
        {
            $t = '0' . $t;
        }

        // Append to the final number and prepend prefix
        $t = self::PREFIX . $t . $remainder;

        return $t;
    }

    /**
     * Checks, if given number is valid OKU code
     * 
     * @param string $oku_code
     * 
     * @return bool
     */
    public static function is_valid($oku_code)
    {
        if(strlen($oku_code) != self::LENGTH || 
            substr($oku_code, 0, strlen(self::PREFIX)) != self::PREFIX)
        {
            return false;
        }

        // Remove prefix
        $oku_code = substr(strval($oku_code), strlen(self::PREFIX));
        // Get control suffix
        $remainder = intval(substr($oku_code, strlen($oku_code) - self::prime_remainder_digits()));
        // And remove from oku_code
        $oku_code = intval(substr($oku_code, 0, strlen($oku_code) - self::prime_remainder_digits()));

        return $oku_code % self::$prime == $remainder;
    }

    /**
     * Deciphres OKU code and returns member_id and fee_id
     * 
     * @param string $oku_code
     * 
     * @return null|array - Associative array with following keys: member_id, fee_id
     *  - Null, if code is invalid
     */
    public static function deciphre($oku_code)
    {
        if(!self::is_valid($oku_code))
        {
            return null;
        }

        $oku_code = substr($oku_code, 3);
        $oku_code = intval(substr($oku_code, 0, strlen($oku_code) - self::prime_remainder_digits()));

        $t = self::cantor_unpairing($oku_code);

        return array
        (
            'member_id' => $t[0],
            'fee_type_id'    => $t[1]
        );
    }

    /**
     * Cantor pairing function
     * - bijective function, pairing each integer touple to the UNIQUE integer
     * 
     * @param int $a
     * @param int $b
     * 
     * @return int
     */
    private static function cantor_pairing($a,$b)
    {
        if($a < 0 || $b < 0)
        {
            throw new Exception('Cannot generate OKU code for non-positive numbers.');
        }

        return 1/2 * ($a+$b)*($a+$b+1)+$b;
    }

    /**
     * Reverse operation of cantor pairing function
     * 
     * @param int $c
     * 
     * @return array|null - Null, if tuple not exists
     */
    private static function cantor_unpairing($c)
    {
        $w = (int) ((sqrt(8*$c+1)-1)/2);
        $t = ($w*$w + $w) / 2;
        return array
        (
            // a
            $w - ($c - $t),
            // b
            $c - $t
        );
    }


    /**
     * Get length of prime remainder
     * 
     * @return int
     */
    public static function prime_remainder_digits()
    {
        return strlen(strval(self::$prime-1));
    }
}