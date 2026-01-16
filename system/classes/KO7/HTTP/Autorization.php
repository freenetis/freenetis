<?php
/**
 * Authorization header handler.
 *
 * @package    KO7
 * @category   HTTP
 * @author Jakub Juracka
 */
class KO7_HTTP_Autorization extends ArrayObject 
{
    /** @var string */
	const AUTH_BASIC = 'basic'; // @todo: implement more if required

    /** @var array */
    private static $valid_auth_types = array
    (
        self::AUTH_BASIC
    );

    /** @var string */
    private $auth_current = '';

    ##### User info ######
    
    /** @var string */
    private $username = '';
    
    /** @var string */
    private $token = '';

    ##### End of user info #####

    /**
     * Constructor
     * 
     * @param string $type
     * @param array $data
     */
    public function __construct($type = self::AUTH_BASIC, $data = array())
    {
        if(!in_array($type, self::$valid_auth_types))
        {
            throw new HTTP_Exception('invalid.authorization.type');
        }

        $this->auth_current = $type;

        switch($this->auth_current)
        {
            case self::AUTH_BASIC:
                $this->username = isset($data['username']) ? $data['username'] : '';
                $this->token = isset($data['token']) ? $data['token'] : '';
                break;
        }
    }

    
    /**
     * Tries to authenticate
     * 
     * @return User_Model
     */
    public function authenticate() : User_Model
    {
        if($this->auth_current == '')
        {
            return false;
        }

        $aa_model = new Api_account_Model();
        $user = new User_Model();

        switch($this->auth_current)
        {
            case self::AUTH_BASIC:
                $aa = $aa_model->where(array
                (
                    'username' => $this->username,
                    'token'    => $this->token
                ))->find();
                break;
        }

        return isset($aa) && $aa->user_id ? new User_Model($aa->user_id) : $user;
    }
}
