<?php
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

require_once __DIR__ . '/Fio_Bank_Statement_File_Importer.php';

/**
 * FIO importer for statements in JSON format that are obtained from the FIO API.
 *
 * @author Ondrej Fibich
 * @since 1.1
 */
class Json_Fio_Bank_Statement_File_Importer extends Fio_Bank_Statement_File_Importer
{
	/**
	 * Reprezentation of import.
	 *
	 * @var array
	 */
	private $data = NULL;

	/**
	 * Parsed reprezentation of import (transactions without header).
	 *
	 * @var array
	 */
	private $parsed_transactions = NULL;

	/*
	 * @Override
	 */
	protected function check_file_data_format()
	{
		// check JSON format
		$json = json_decode($this->get_file_data(), TRUE);

		if (!$json)
		{
			$d = mb_substr($this->get_file_data(), 0, 150);
			$this->add_error(__('Invalid file format (json_decode failed): %s', $d), FALSE);
			return FALSE; // invalid
		}

		// check content fields
		if (!is_array($json) ||
			!array_key_exists('accountStatement', $json) ||
			!array_key_exists('info', $json['accountStatement']) ||
			!array_key_exists('accountId', $json['accountStatement']['info']) ||
			!array_key_exists('bankId', $json['accountStatement']['info']) ||
			!array_key_exists('transactionList', $json['accountStatement']))
		{
			$d = mb_substr($this->get_file_data(), 0, 150);
			$this->add_error(__('Invalid JSON file document structure: %s', $d), FALSE);
			return FALSE;
		}

		// stored parsed data
		$this->data = $json;

		// ok
		return TRUE;
	}

	/*
	 * @Override
	 */
	protected function get_header_data()
	{
		$hd = new Header_Data(
				$this->data['accountStatement']['info']['accountId'],
				$this->data['accountStatement']['info']['bankId']
		);

		$hd->currency = $this->data['accountStatement']['info']['currency'];
		$hd->iban = $this->data['accountStatement']['info']['iban'];
		$hd->bic = $this->data['accountStatement']['info']['bic'];
		$hd->openingBalance = $this->data['accountStatement']['info']['openingBalance'];
		$hd->closingBalance = $this->data['accountStatement']['info']['closingBalance'];
		$hd->dateStart = date('Y-m-d H:i:s', strtotime($this->data['accountStatement']['info']['dateStart']));
		$hd->dateEnd = date('Y-m-d H:i:s', strtotime($this->data['accountStatement']['info']['dateEnd']));
		$hd->idFrom = $this->data['accountStatement']['info']['idFrom'];
		$hd->idTo = $this->data['accountStatement']['info']['idTo'];
		$hd->idLastDownload = $this->data['accountStatement']['info']['idLastDownload'];

		return $hd;
	}

	/**
	 * Get value from JSON row.
	 *
	 * @author Michal Kliment
	 * @param array $row
	 * @param mixed $column
	 * @param bool $required
	 * @return string
	 * @throws Exception
	 */
	private static function get_column_value($row, $column, $required = FALSE)
	{
		// row has to be an array
		if (!is_array($row))
			throw new Exception('Row is not an array.');

		// column has to be an array
		if (!is_array($column))
			$column = array($column);

		foreach ($column as $c)
		{
			if (array_key_exists($c, $row) && $row[$c])
				return $row[$c]['value'];
		}

		// column is required
		if ($required)
			throw new Exception('Column ' . implode(', ', $column) . ' is missing.');

		else
			return '';
	}

	/*
	 * @Override
	 */
	protected function parse_file_data()
	{
		$this->parsed_transactions = array();

		if (empty($this->data['accountStatement']['transactionList']) ||
			!array_key_exists('transaction', $this->data['accountStatement']['transactionList']))
		{ // no transactions available
			return TRUE;
		}

		foreach ($this->data['accountStatement']['transactionList']['transaction'] as $t)
		{
			// array keys corresponds to old Fio CSV parser
			$this->parsed_transactions[] = array
			(
				'datum'				=> date('Y-m-d', strtotime(self::get_column_value($t, 'column0'))),
				'id_pohybu'			=> self::get_column_value($t, 'column22'),
				'id_pokynu'			=> self::get_column_value($t, 'column17'),
				'kod_banky'			=> self::get_column_value($t, 'column3', FALSE),
				'ks'				=> self::get_column_value($t, 'column4', FALSE),
				'mena'				=> self::get_column_value($t, 'column14'),
				'nazev_banky'		=> self::get_column_value($t, 'column12', FALSE),
				'nazev_protiuctu'	=> self::get_column_value($t, array('column7', 'column10')),
				'castka'			=> self::get_column_value($t, 'column1'),
				'protiucet'			=> self::get_column_value($t, 'column2', FALSE),
				'provedl'			=> self::get_column_value($t, 'column9', FALSE),
				'prevod'			=> NULL, // not available
				'ss'				=> self::get_column_value($t, 'column6', FALSE),
				'typ'				=> self::get_column_value($t, 'column8'),
				'upresneni'			=> self::get_column_value($t, 'column22'),
				'identifikace'		=> self::get_column_value($t, 'column7', FALSE),
				'vs'				=> text::ltrim(self::get_column_value($t, 'column5'), '0'),
				'zprava'			=> self::get_column_value($t, 'column16', FALSE),
			);
		}

		return TRUE;
	}

	/*
	 * @Override
	 */
	protected function get_parsed_transactions()
	{
		return $this->parsed_transactions;
	}

}
