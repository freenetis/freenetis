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
 *
 */

/**
 * Money helper.
 *
 * @author Michal Kliment
 * @package Helper
 */
class Money
{
	/**
	 * Formats given amount of money.
	 *
	 * @author Ondrej Fibich
	 * @param double $amount
	 * @return string Formated money string
	 */
	public static function format($amount)
	{
		return text::str_replace(' ', '&nbsp;', number_format(doubleval($amount), 2, ',', ' '));
	}

	/**
	 * Finds all payments by given payment rate
	 *
	 * @author Michal Kliment
	 * @param array $payments
	 * @param integer $month
	 * @param integer $year
	 * @param integer $payment_left
	 * @param integer $payment_rate
	 */
	public static function find_debt_payments(
			&$payments, $month, $year, $payment_left, $payment_rate)
	{
		while ($payment_left > 0)
		{
			if ($payment_left > $payment_rate)
				$payment = $payment_rate;
			else
				$payment = $payment_left;

			if (isset($payments[$year][$month]))
				$payments[$year][$month] += $payment;
			else
				$payments[$year][$month] = $payment;

			$month++;
			if ($month > 12)
			{
				$year++;
				$month = 1;
			}
			$payment_left -= $payment;
		}
	}

	/**
	 * Returns price without vat from given parameters
	 *
	 * @author Jan Dubina
	 * @param double $price
	 * @param integer $vat_included
	 * @param double $vat_rate
	 * @return double
	 */
	public static function get_price($price, $vat_included,
										$vat_rate, $discount = 0)
	{
		if ($vat_included)
			return round(($price - $price * round($vat_rate / ($vat_rate + 1), 4)) * (1 - $discount), 2);

		return round($price * (1 - $discount), 2);
	}

	/**
	 * Returns price with vat from given parameters
	 *
	 * @author Jan Dubina
	 * @param double $price
	 * @param integer $vat_included
	 * @param double $vat_rate
	 * @return double
	 */
	public static function get_price_with_vat($price, $vat_included,
												$vat_rate, $discount = 0)
	{
		if ($vat_included)
			return round($price * (1 - $discount), 2);

		return round(($price * (1 + $vat_rate)) * (1 - $discount), 2);
	}

	/**
	 * Returns vat from given parameters
	 *
	 * @author Jan Dubina
	 * @param double $price
	 * @param integer $vat_included
	 * @param double $vat_rate
	 * @return double
	 */
	public static function get_vat($price, $vat_included,
									$vat_rate, $discount = 0)
	{
		if ($vat_included)
			return round($price * round($vat_rate / (1 + $vat_rate), 4) * (1 - $discount), 2);

		return round(($price * $vat_rate) * (1 - $discount), 2);
	}

	/**
	 * Returns SPAYD (Short Payment Descriptor) from given params
	 *
	 * @author Michal Kliment
	 * @param  string $iban     Account number in IBAN
	 * @param  string $price    Price to pay
	 * @param  string $currency Currency
	 * @param  string $var_sym  Variable symbol
	 * @param  string $con_sym  Constant symbol
	 * @param  string $spec_sym Specific symbol
	 * @return string           SPAYD string
	 */
	public static function spayd($iban, $price, $currency, $var_sym, $con_sym, $spec_sym)
	{
		return sprintf ('SPD*1.0*ACC:%s*AM:%s*CC:%s*X-VS:%s*X-KS:%s*X-SS:%s',
			$iban,
			$price,
			$currency,
			$var_sym,
			$con_sym,
			$spec_sym
		);
	}
}
