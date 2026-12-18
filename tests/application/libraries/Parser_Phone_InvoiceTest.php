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

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for phone invoice parsers (Vodafone) and their models.
 *
 * Parsing runs under an error handler that turns every PHP error, deprecations
 * included, into an exception - the application's own handler does the same,
 * while PHPUnit would only report a deprecation and let the test pass.
 *
 * @since 1.2
 */
class Parser_Phone_InvoiceTest extends TestCase
{

    /** Phone number of the invoice in the fixtures */
    const PHONE = '420777123456';

    /**
     * Runs the callback with every PHP error turned into an exception.
     *
     * @param callable $callback
     * @return mixed What the callback returns
     */
    private static function strict(callable $callback)
    {
        set_error_handler(function ($severity, $message, $file, $line)
        {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try
        {
            return $callback();
        }
        finally
        {
            restore_error_handler();
        }
    }

    /**
     * @covers Parser_Phone_Invoice::factory
     */
    public function testFactoryLoadsEveryParser()
    {
        $parsers = Parser_Phone_Invoice::get_parsers_for_dropdown();
        $this->assertNotEmpty($parsers);

        foreach (array_keys($parsers) as $parser)
        {
            $instance = self::strict(function () use ($parser)
            {
                return Parser_Phone_Invoice::factory($parser);
            });

            $this->assertInstanceOf('Parser_Phone_Invoice', $instance, $parser);
        }

        $this->assertNull(Parser_Phone_Invoice::factory('unknown'));
    }

    /**
     * @covers Vodafone_Invoice_Object
     */
    public function testVodafoneInvoiceObject()
    {
        Parser_Phone_Invoice::factory('vodafone_onenet_xml');

        $service = new Internet_Service();
        // setter set_price converts to float
        $service->price = '12.5';
        $this->assertSame(12.5, $service->price);
        // property without a setter is set directly
        $service->number = self::PHONE;
        $this->assertSame(self::PHONE, $service->number);

        $string = (string) $service;
        $this->assertIsString($string);
        $this->assertStringContainsString(self::PHONE, $string);
    }

    /**
     * @covers Vodafone_Onenet_Xml::parse
     */
    public function testParseOnenetXml()
    {
        $parser = Parser_Phone_Invoice::factory('vodafone_onenet_xml');

        $items = '';
        $rows = array
        (
            // service id, pB, cost, cost with tax, r_dur, data
            array(1, '420777654321', '10', '12.1', '75', ''),
            array(2, '420777654321', '2', '2.42', '', ''),
            array(3, '', '3', '3.63', '', '20480'),
        );

        foreach ($rows as $row)
        {
            list($id, $pb, $cost, $cost_tax, $r_dur, $transfered) = $row;

            $items .= '<dur><pA>' . self::PHONE . '</pA><pB>' . $pb . '</pB>'
                . '<service>' . $id . '</service>'
                . '<event_date>2012-09-05T10:15:00</event_date>'
                . '<data>' . $transfered . '</data>'
                . '<cost>' . $cost . '</cost><discount>0</discount>'
                . '<cost_tax>' . $cost_tax . '</cost_tax>'
                . '<real_cost>' . $cost . '</real_cost>'
                . '<r_dur>' . $r_dur . '</r_dur></dur>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?><Document>'
            . '<from_date>2012-09-01T00:00:00</from_date>'
            . '<to_date>2012-09-30T00:00:00</to_date>'
            . '<invoice_number>1234567890</invoice_number>'
            . '<wallet_id>987654</wallet_id>'
            . '<str_list><id>1</id><str>Z mobilní do mobilní sítě Vodafonu</str></str_list>'
            . '<str_list><id>2</id><str>SMS v síti Vodafone</str></str_list>'
            . '<str_list><id>3</id><str>Připojení na den</str></str_list>'
            . '<bill_sum><service>-2</service><cost>15</cost><cost_tax>18.15</cost_tax></bill_sum>'
            . '<phone_list><pA>' . self::PHONE . '</pA><cost>15</cost><cost_tax>18.15</cost_tax></phone_list>'
            . $items
            . '</Document>';

        $data = self::strict(function () use ($parser, $xml)
        {
            return $parser->parse($xml);
        });

        $this->assertBillData($data, '1234567890', '987654', '2012-09-01');

        $services = $data->get_bill_number(self::PHONE);
        $this->assertSame('00:01:15', $services->calls[0]->length);
        $this->assertSame(20480, $services->internet[0]->transfered);
    }

    /**
     * @covers Vodafone_Onenet_Csv_Ge_8_2012::parse
     */
    public function testParseOnenetCsvGe82012()
    {
        $parser = Parser_Phone_Invoice::factory('vodafone_onenet_xls_csv_ge_8_2012');

        // phone list: header, one number, totals
        $fields = array_fill(0, 14, '');
        $fields[0] = 'Seznam čísel';
        $fields = array_merge($fields, array_fill(0, 14, ''));
        $fields[14] = self::PHONE;
        $fields = array_merge($fields, array_fill(0, 14, ''));
        $fields[29] = '15,00';
        // invoice header (starts at 42)
        $fields = array_merge($fields, array_fill(0, 45, ''));
        $fields[43] = 'Podrobné vyúčtování služeb';
        $fields[63] = 'Customer';
        $fields[64] = '12345678';
        $fields[65] = '111';
        $fields[66] = '987654';
        $fields[67] = '1.9.2012';
        $fields[68] = '30.9.2012';
        $fields[69] = '1234567890';
        $fields[70] = 'Faktura č.';

        $rows = array
        (
            // service, pB, duration, data, price, price with tax
            array('Z mobilní do mobilní sítě Vodafonu', '420777654321', '00:01:15', '', '10,00', '12,10'),
            array('SMS v síti Vodafone', '420777654321', '', '', '2,00', '2,42'),
            array('Připojení na den', '', '', '20480', '3,00', '3,63'),
        );

        foreach ($rows as $row)
        {
            $item = array_fill(0, 17, '');
            $item[1] = self::PHONE;
            $item[6] = $row[0];
            $item[7] = '5.9.12 10:15';
            $item[8] = $row[1];
            $item[9] = $row[2];
            $item[11] = $row[3];
            $item[15] = $row[4];
            $item[16] = $row[5];
            $fields = array_merge($fields, $item);
        }

        $fields[] = '';

        $csv = iconv('UTF-8', 'Windows-1250', implode(';', $fields));

        $data = self::strict(function () use ($parser, $csv)
        {
            return $parser->parse($csv);
        });

        $this->assertBillData($data, '1234567890', '987654', '2012-09-01');

        $services = $data->get_bill_number(self::PHONE);
        $this->assertSame('00:01:15', $services->calls[0]->length);
        $this->assertSame(20480, $services->internet[0]->transfered);
    }

    /**
     * Checks invoice data parsed from the fixtures: one phone with one call,
     * one SMS and one data item, 15 CZK without and 18.15 CZK with 21% VAT.
     */
    private function assertBillData($data, $variable_symbol, $specific_symbol, $from)
    {
        $this->assertInstanceOf('Bill_Data', $data);
        $this->assertSame($variable_symbol, $data->variable_symbol);
        $this->assertSame($specific_symbol, $data->specific_symbol);
        $this->assertSame($from, $data->billing_period_from->format('Y-m-d'));
        $this->assertEqualsWithDelta(15.0, $data->total_price, 0.001);
        $this->assertEqualsWithDelta(3.15, $data->dph, 0.001);
        $this->assertEquals(21, $data->dph_rate);

        // numeric phone number keys become integers in PHP arrays
        $this->assertEquals(array(self::PHONE), array_keys($data->bill_numbers));

        $services = $data->get_bill_number(self::PHONE);
        $this->assertCount(1, $services->calls);
        $this->assertCount(1, $services->smss);
        $this->assertCount(1, $services->internet);
        $this->assertEqualsWithDelta(10.0, $services->calls[0]->price, 0.001);
        $this->assertSame('420777654321', $services->calls[0]->number);
        $this->assertSame('420777654321', $services->smss[0]->number);

        $internet = $services->internet[0];
        $this->assertInstanceOf('Internet_Service', $internet);
        $this->assertEqualsWithDelta(3.0, $internet->price, 0.001);
        $this->assertSame('2012-09-05', $internet->date_time->format('Y-m-d'));
    }

}
