<?php

/*
 *  This file is part of open source system FreenetIS
 *  and it is release under GPLv3 licence.
 *  
 *  More info about licence can be found:
 *  http://www.gnu.org/licenses/gpl-3.0.html
 *  
 *  More info about project can be found:
 *  http://www.freenetis.org/
 */

/**
 * Test class for the bank helper - account numbers as IBANs and the string a
 * Czech QR payment code carries (JS-08).
 *
 * @author Jakub Juračka
 * @since 1.2
 */
class bankTest extends AbstractItCase
{
    /**
     * Check digits taken from the IBANs these accounts are published with.
     *
     * @covers bank::czech_iban
     */
    public function test_czech_iban()
    {
        $this->assertEquals(
                'CZ6508000000192000145399',
                bank::czech_iban('19-2000145399', '0800')
        );
        // no prefix, so the six prefix digits are zeros
        $this->assertEquals(
                'CZ3101000000002212510247',
                bank::czech_iban('2212510247', '0100')
        );
    }

    /**
     * Every IBAN satisfies this: move the country code and check digits to
     * the end, read the letters as numbers, and the whole thing divides by 97
     * with a remainder of one. It says the check digits are right without
     * needing a published example for each account.
     *
     * @covers bank::czech_iban
     */
    public function test_czech_iban_check_digits()
    {
        $accounts = array(
            array('19-2000145399', '0800'),
            array('2212510247', '0100'),
            array('123456', '0300'),
            array('184932848', '5500'),
            array('1', '0800'),
        );

        foreach ($accounts as $account)
        {
            $iban = bank::czech_iban($account[0], $account[1]);
            // CZ as 12 and 35, moved to the end with the check digits
            $rearranged = substr($iban, 4) . '1235' . substr($iban, 2, 2);
            $remainder = 0;

            foreach (str_split($rearranged, 7) as $chunk)
            {
                $remainder = intval($remainder . $chunk) % 97;
            }

            $this->assertEquals(1, $remainder, $account[0] . '/' . $account[1]);
        }
    }

    /**
     * @covers bank::czech_iban
     */
    public function test_czech_iban_pads_both_halves()
    {
        // the prefix and the number reach their six and ten digits with
        // leading zeros, so a short account number is still an IBAN
        $this->assertEquals(24, strlen(bank::czech_iban('123456', '0300')));
        $this->assertEquals(
                '0300' . '000000' . '0000123456',
                substr(bank::czech_iban('123456', '0300'), 4)
        );
    }

    /**
     * @covers bank::czech_iban
     */
    public function test_czech_iban_of_nothing_usable()
    {
        $this->assertEquals('', bank::czech_iban('', '0800'));
        $this->assertEquals('', bank::czech_iban('192000145399', ''));
        // a bank code is four digits, an account number at most ten - and
        // twelve digits with no prefix is not an account number at all
        $this->assertEquals('', bank::czech_iban('12345', '08'));
        $this->assertEquals('', bank::czech_iban('12345678901', '0800'));
        $this->assertEquals('', bank::czech_iban('192000145399', '0100'));
    }

    /**
     * @covers bank::czech_payment_string
     */
    public function test_czech_payment_string()
    {
        $this->assertEquals(
                'SPD*1.0*ACC:CZ6508000000192000145399*AM:250.00*CC:CZK*X-VS:1234',
                bank::czech_payment_string(
                        '19-2000145399', '0800', 250, 'CZK', '1234'
                )
        );
    }

    /**
     * An amount nobody has typed yet is left out rather than sent as zero -
     * the code then asks the payer for it.
     *
     * @covers bank::czech_payment_string
     */
    public function test_czech_payment_string_without_an_amount()
    {
        $this->assertEquals(
                'SPD*1.0*ACC:CZ6508000000192000145399*CC:CZK*X-VS:1234',
                bank::czech_payment_string(
                        '19-2000145399', '0800', NULL, 'CZK', '1234'
                )
        );
        $this->assertEquals(
                'SPD*1.0*ACC:CZ6508000000192000145399*CC:CZK*X-VS:1234',
                bank::czech_payment_string(
                        '19-2000145399', '0800', 0, 'CZK', '1234'
                )
        );
    }

    /**
     * @covers bank::czech_payment_string
     */
    public function test_czech_payment_string_of_no_account()
    {
        $this->assertEquals(
                '', bank::czech_payment_string('', '', 250, 'CZK', '1234')
        );
    }

    /**
     * The format separates its fields with `*`, so a value carrying one
     * cannot be passed through as it is.
     *
     * @covers bank::czech_payment_string
     */
    public function test_czech_payment_string_keeps_a_message_inside_its_field()
    {
        $this->assertEquals(
                'SPD*1.0*ACC:CZ6508000000192000145399*CC:CZK*MSG:a b',
                bank::czech_payment_string(
                        '19-2000145399', '0800', NULL, 'CZK', NULL, 'a*b'
                )
        );
    }

}
