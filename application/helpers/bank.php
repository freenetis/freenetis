<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 */

/**
 * Bank account numbers and the Czech QR payment string.
 *
 * The payment calculator used to hand the account number, the amount and the
 * variable symbol to api.paylibo.com over plain HTTP and show the image it
 * answered with - a third party being told who pays whom, on an unencrypted
 * connection, from an HTTPS page (JS-01). The string a Czech QR payment code
 * holds is a documented format, so it is built here and drawn by the frontend.
 *
 * @author Jakub Juračka
 * @since 1.2
 */
class bank
{
	/**
	 * A Czech account number as an IBAN.
	 *
	 * A Czech IBAN is CZkk BBBB PPPP PPNN NNNN NNNN: the four-digit bank
	 * code, the six-digit prefix and the ten-digit number, each padded with
	 * leading zeros. The two check digits are the mod-97 remainder of the
	 * rearranged number, the same rule every IBAN follows.
	 *
	 * @param string $account_nr  "2212510247" or "86-2212510247"
	 * @param string $bank_nr     four-digit bank code
	 * @return string             the IBAN, or '' when the input cannot be one
	 */
	public static function czech_iban($account_nr, $bank_nr)
	{
		$bank = preg_replace('/\D/', '', (string) $bank_nr);
		$parts = explode('-', (string) $account_nr, 2);
		$prefix = count($parts) == 2 ? preg_replace('/\D/', '', $parts[0]) : '';
		$number = preg_replace('/\D/', '', count($parts) == 2 ? $parts[1] : $parts[0]);

		if (strlen($bank) != 4 || $number === '' || strlen($number) > 10 ||
			strlen($prefix) > 6)
		{
			return '';
		}

		$body = $bank . str_pad($prefix, 6, '0', STR_PAD_LEFT)
				. str_pad($number, 10, '0', STR_PAD_LEFT);

		// "CZ00" moved to the end, C and Z as 12 and 35 (A = 10)
		$check = 98 - self::mod97($body . '123500');

		return 'CZ' . str_pad($check, 2, '0', STR_PAD_LEFT) . $body;
	}

	/**
	 * The string a Czech QR payment code carries (Short Payment Descriptor).
	 *
	 * @param string $account_nr
	 * @param string $bank_nr
	 * @param mixed $amount        left out when it is not a positive number
	 * @param string $currency
	 * @param mixed $variable_symbol
	 * @param string $message      [optional]
	 * @return string              '' when there is no account to pay to
	 */
	public static function czech_payment_string($account_nr, $bank_nr,
			$amount = NULL, $currency = 'CZK', $variable_symbol = NULL,
			$message = NULL)
	{
		$iban = self::czech_iban($account_nr, $bank_nr);

		if ($iban === '')
		{
			return '';
		}

		$parts = array('SPD*1.0', 'ACC:' . $iban);

		if (is_numeric($amount) && $amount > 0)
		{
			$parts[] = 'AM:' . number_format((float) $amount, 2, '.', '');
		}

		if ($currency !== NULL && $currency !== '')
		{
			$parts[] = 'CC:' . strtoupper(self::spd_safe($currency));
		}

		if ($variable_symbol !== NULL && $variable_symbol !== '')
		{
			$parts[] = 'X-VS:' . preg_replace('/\D/', '', (string) $variable_symbol);
		}

		if ($message !== NULL && $message !== '')
		{
			$parts[] = 'MSG:' . self::spd_safe($message);
		}

		return implode('*', $parts);
	}

	/**
	 * The remainder of a long numeric string divided by 97, taken in chunks
	 * so it never has to be held as a number.
	 *
	 * @param string $digits
	 * @return integer
	 */
	private static function mod97($digits)
	{
		$remainder = 0;

		foreach (str_split($digits, 7) as $chunk)
		{
			$remainder = intval($remainder . $chunk) % 97;
		}

		return $remainder;
	}

	/**
	 * A value that cannot break out of its field: the format separates
	 * fields with `*`, and expects plain ASCII.
	 *
	 * @param string $value
	 * @return string
	 */
	private static function spd_safe($value)
	{
		return str_replace('*', ' ', text::cs_utf2ascii((string) $value));
	}

} // End bank
