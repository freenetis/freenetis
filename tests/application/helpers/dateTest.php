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
 * Integration test class for date helper (integration because it uses Settings).
 *
 * @author Ondřej Fibich <fibich@freenetis.org>
 * @since 1.2
 */
class dateTest extends AbstractItCase
{
    /**
     * @covers date::create
     */
    public function test_create()
    {
        $this->assertEquals('2017-01-01', date::create(1, 1, 2017));
        $this->assertEquals('2017-12-01', date::create(1, 12, 2017));
        $this->assertEquals('2017-01-31', date::create(31, 1, 2017));
    }

    /**
     * @covers date::days_of_month
     */
    public function test_days_of_month()
    {
        $this->assertEquals(31, date::days_of_month(1, 2017));
        $this->assertEquals(28, date::days_of_month(2, 2014));
        $this->assertEquals(28, date::days_of_month(2, 2015));
        $this->assertEquals(29, date::days_of_month(2, 2016));
        $this->assertEquals(28, date::days_of_month(2, 2017));
        $this->assertEquals(31, date::days_of_month(3, 2017));
        $this->assertEquals(30, date::days_of_month(4, 2017));
        $this->assertEquals(31, date::days_of_month(5, 2017));
        $this->assertEquals(30, date::days_of_month(6, 2017));
        $this->assertEquals(31, date::days_of_month(7, 2017));
        $this->assertEquals(31, date::days_of_month(8, 2017));
        $this->assertEquals(30, date::days_of_month(9, 2017));
        $this->assertEquals(31, date::days_of_month(10, 2017));
        $this->assertEquals(30, date::days_of_month(11, 2017));
        $this->assertEquals(31, date::days_of_month(12, 2017));
    }

    /**
     * @covers date::dos2unix
     */
    public function test_dos2unix()
    {
        $timestamp = mktime(12, 30, 40, 6, 15, 2017);
        $this->assertEquals($timestamp, date::dos2unix(date::unix2dos($timestamp)));
        // empty value from URL/form must not fail (bitwise operation on string)
        $this->assertEquals(date::dos2unix(0), date::dos2unix(''));
    }

    /**
     * @covers date::interval
     * @covers date::day_diff
     */
    public function test_interval()
    {
        $this->assertEquals(59, date::day_diff('2017-03-01', '2017-01-01'));
        $this->assertEquals(365, date::day_diff('2018-01-01', '2017-01-01'));

        $interval = date::interval('2017-03-01 12:00:00', '2017-01-01 10:00:00');
        $this->assertEquals(2, $interval['m']);
        $this->assertEquals(2, $interval['h']);
    }

    /**
     * Invalid dates used to cause endless loop (FALSE year never increases).
     * Interval is computed in a separate PHP process with time limit,
     * so possible endless loop fails only this test.
     *
     * @covers date::interval
     */
    public function test_interval_invalid_dates()
    {
        $code = 'define("SYSPATH", 1); require ' . var_export(APPPATH . 'helpers/date.php', TRUE) . ';'
              . 'echo json_encode(array('
              . 'date::interval("aaa", "bbb"), date::interval("", "2017-01-01"),'
              . 'date::day_diff("aaa", "bbb")));';

        $process = proc_open(
            array(PHP_BINARY, '-r', $code),
            array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')),
            $pipes
        );
        $this->assertIsResource($process);
        stream_set_blocking($pipes[1], FALSE);

        $output = '';
        $deadline = microtime(TRUE) + 10;
        do
        {
            usleep(10000);
            $output .= stream_get_contents($pipes[1]);
            $status = proc_get_status($process);
        }
        while ($status['running'] && microtime(TRUE) < $deadline);

        if ($status['running'])
        {
            proc_terminate($process, 9);
            proc_close($process);
            $this->fail('date::interval with invalid dates does not finish');
        }

        $output .= stream_get_contents($pipes[1]);
        proc_close($process);

        $result = json_decode($output, TRUE);
        $this->assertIsArray($result, $output);
        $this->assertIsArray($result[0]);
        $this->assertIsArray($result[1]);
        $this->assertEquals(0, $result[2]);
    }

    /**
     * @covers date::get_next_deduct_date_to
     * @dataProvider provider_arithmetic
     */
    public function test_get_next_deduct_date_to($deductDay, $dateStr, $exp)
    {
        static $prevDd = null;
        if ($prevDd !== $deductDay)
        {
            Settings::set('deduct_day', $deductDay);
            $prevDd = $deductDay;
        }
        $this->assertEquals($exp, date::get_next_deduct_date_to($dateStr));
    }

    /**
     * Provider for test_get_next_deduct_date_to.
     *
     * @return array
     */
    public static function provider_arithmetic()
    {
        // deduct day, input date, expected output
        return array
        (
            array(1, '2015-01-01', '2015-02-01'),
            array(1, '2015-01-15', '2015-02-01'),
            array(1, '2015-01-28', '2015-02-01'),
            array(1, '2015-01-29', '2015-02-01'),
            array(1, '2015-01-30', '2015-02-01'),
            array(1, '2015-01-31', '2015-02-01'),
            array(1, '2015-05-31', '2015-06-01'),

            array(15, '2015-01-01', '2015-02-15'),
            array(15, '2015-01-15', '2015-02-15'),
            array(15, '2015-01-28', '2015-02-15'),
            array(15, '2015-01-29', '2015-02-15'),
            array(15, '2015-01-30', '2015-02-15'),
            array(15, '2015-01-31', '2015-02-15'),
            array(15, '2015-05-31', '2015-06-15'),

            array(31, '2015-01-01', '2015-02-28'),
            array(31, '2015-01-15', '2015-02-28'),
            array(31, '2015-01-28', '2015-02-28'),
            array(31, '2015-01-29', '2015-02-28'),
            array(31, '2015-01-30', '2015-02-28'),
            array(31, '2015-01-31', '2015-02-28'),
            array(31, '2015-05-31', '2015-06-30'),
            array(31, '2015-06-30', '2015-07-31'),
            array(31, '2015-07-31', '2015-08-31'),
        );
    }

}
