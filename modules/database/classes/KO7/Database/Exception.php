<?php
/**
 * Database exceptions.
 *
 * @package    KO7/Database
 * @category   Exceptions
 * 
 * @copyright  (c) 2007-2016  Kohana Team
 * @copyright  (c) since 2016 Koseven Team
 * @license    https://koseven.dev/LICENSE
 */
class KO7_Database_Exception extends KO7_Exception {
    protected $code = E_DATABASE_ERROR;

    public function __construct($error_text)
    {
        parent::__construct($error_text);
    }
}
