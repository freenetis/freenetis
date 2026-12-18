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
 * Unit tests for signed links to the redirection preview.
 *
 * @since 1.2
 */
class Redirection_PreviewTest extends TestCase
{

    const KEY = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
    const NOW = 1800000000;

    /**
     * Parses a query string made by Redirection_Preview::query().
     *
     * @return array
     */
    private static function parse($query)
    {
        $params = array();
        parse_str($query, $params);
        return $params;
    }

    /**
     * Verifies parsed link params as redirection/index.php does.
     */
    private static function verify_params(array $p, $key = self::KEY, $now = self::NOW)
    {
        return Redirection_Preview::verify(
            $key,
            isset($p['ip_address']) ? $p['ip_address'] : NULL,
            isset($p['id']) ? $p['id'] : NULL,
            isset($p['expires']) ? $p['expires'] : NULL,
            isset($p['token']) ? $p['token'] : NULL,
            $now
        );
    }

    /**
     * @covers Redirection_Preview::query
     * @covers Redirection_Preview::verify
     */
    public function testLinkOfIpAddressIsValid()
    {
        $p = self::parse(Redirection_Preview::query(self::KEY, '10.0.1.0', NULL, self::NOW));

        $this->assertSame('10.0.1.0', $p['ip_address']);
        $this->assertArrayNotHasKey('id', $p);
        $this->assertEquals(self::NOW + Redirection_Preview::TTL, $p['expires']);
        $this->assertTrue(self::verify_params($p));
    }

    /**
     * @covers Redirection_Preview::query
     * @covers Redirection_Preview::verify
     */
    public function testLinkOfMessageIsValid()
    {
        $p = self::parse(Redirection_Preview::query(self::KEY, NULL, 5, self::NOW));

        $this->assertSame('5', $p['id']);
        $this->assertArrayNotHasKey('ip_address', $p);
        $this->assertTrue(self::verify_params($p));
    }

    /**
     * A token is bound to the IP address, the message and the expiration.
     *
     * @covers Redirection_Preview::verify
     */
    public function testTamperedLinkIsInvalid()
    {
        $ip = self::parse(Redirection_Preview::query(self::KEY, '10.0.0.1', NULL, self::NOW));
        $msg = self::parse(Redirection_Preview::query(self::KEY, NULL, 5, self::NOW));

        $other_ip = $ip;
        $other_ip['ip_address'] = '10.0.0.2';
        $this->assertFalse(self::verify_params($other_ip));

        $with_id = $ip;
        $with_id['id'] = '5';
        $this->assertFalse(self::verify_params($with_id));

        $other_id = $msg;
        $other_id['id'] = '6';
        $this->assertFalse(self::verify_params($other_id));

        // a message token does not open the preview of an IP address
        $msg_as_ip = $msg;
        $msg_as_ip['ip_address'] = '10.0.0.1';
        $this->assertFalse(self::verify_params($msg_as_ip));

        // a token binds exactly the parameters it was issued for
        foreach (array('0', 'abc', '', ' 0') as $id)
        {
            $extra_id = $ip;
            $extra_id['id'] = $id;
            $this->assertFalse(self::verify_params($extra_id), "id=$id");
        }

        $suffixed_id = $msg;
        $suffixed_id['id'] = '5abc';
        $this->assertFalse(self::verify_params($suffixed_id));

        $empty_ip = $msg;
        $empty_ip['ip_address'] = '';
        $this->assertFalse(self::verify_params($empty_ip));

        $longer = $ip;
        $longer['expires'] = (string) ($ip['expires'] + 1);
        $this->assertFalse(self::verify_params($longer));

        $other_token = $ip;
        $other_token['token'] = str_repeat('0', 64);
        $this->assertFalse(self::verify_params($other_token));

        $this->assertFalse(self::verify_params($ip, str_repeat('f', 64)));
    }

    /**
     * @covers Redirection_Preview::verify
     */
    public function testExpiry()
    {
        $p = self::parse(Redirection_Preview::query(self::KEY, '10.0.0.1', NULL, self::NOW));
        $expires = self::NOW + Redirection_Preview::TTL;

        $this->assertTrue(self::verify_params($p, self::KEY, $expires));
        $this->assertFalse(self::verify_params($p, self::KEY, $expires + 1));

        // clock of redirection/ slightly behind the issuer's
        $ahead = Redirection_Preview::query(self::KEY, '10.0.0.1', NULL,
            self::NOW + Redirection_Preview::CLOCK_SKEW);
        $this->assertTrue(self::verify_params(self::parse($ahead)));

        // a link valid far into the future was not issued here
        $far = Redirection_Preview::query(self::KEY, '10.0.0.1', NULL, self::NOW + 3600);
        $this->assertFalse(self::verify_params(self::parse($far)));
    }

    /**
     * Without a token, or with values that are not plain strings, nothing
     * is valid and nothing raises an error.
     *
     * @covers Redirection_Preview::verify
     */
    public function testMissingOrMalformedValues()
    {
        $p = self::parse(Redirection_Preview::query(self::KEY, '10.0.0.1', NULL, self::NOW));

        $this->assertFalse(self::verify_params(array('ip_address' => '10.0.0.1')));

        $no_token = $p;
        unset($no_token['token']);
        $this->assertFalse(self::verify_params($no_token));

        $no_expires = $p;
        unset($no_expires['expires']);
        $this->assertFalse(self::verify_params($no_expires));

        $array_ip = $p;
        $array_ip['ip_address'] = array('10.0.0.1');
        $this->assertFalse(self::verify_params($array_ip));

        $array_token = $p;
        $array_token['token'] = array($p['token']);
        $this->assertFalse(self::verify_params($array_token));

        $text_expires = $p;
        $text_expires['expires'] = $p['expires'] . 'x';
        $this->assertFalse(self::verify_params($text_expires));

        // no key configured yet
        $this->assertFalse(self::verify_params($p, ''));
        $this->assertFalse(self::verify_params($p, NULL));
    }

}
