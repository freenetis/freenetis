<?php

/**
 * Class for handling with autobackup service
 * 
 * @author Jakub Juracka
 */
class Device_autobackup
{
    /** API CLIENT */
    private $client;

    /** Remote server address */
    private $server_address;

    /** Indicates, if server is reachable */
    private $connected = FALSE;

    /** Device ID */
    private $device_id;

    /**
     * Constructor
     */
    function __construct($id = NULL)
    {
        $this->device_id = $id;
        $this->server_address = Settings::get('device_autobackup_address');
        $username = Settings::get('device_autobackup_username');
        $password = Settings::get('device_autobackup_password');
        $this->client = new API_request($this->server_address, $username, $password);

        $this->connected = $this->client->test_connection();
    }

    /**
     * Returns, if server is reachable
     * 
     * @return boolean
     */
    public function is_connected()
    {
        return $this->connected;
    }

    /**
     * Checks if config for given device is updated
     * 
     * @param int $device_id
     * 
     * @return bool
     */
    public function is_active($device_id = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'is_active/' . $device_id;

        $this->client->send_request($target);
        
        return TRUE;
    }

    /**
     * Checks if remote config for given device is valid
     * 
     * @param int $device_id
     * 
     * @return bool
     */
    public function is_valid($device_id = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'is_valid/' . $device_id;

        $this->client->send_request($target);
        
        return TRUE;
    }

    /**
     * Sends signal to remote server for downloading all configs
     * 
     * @return bool
     */
    public function update_all()
    {
        if(!$this->is_connected())
        {
            return FALSE;
        }

        $this->client->send_request('update');
        return true;
    }

    /**
     * Returns LOG file content for given device id
     * 
     * @param int $device_id
     * 
     * @return string
     */
    public function get_log($device_id = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'get/log/' . $device_id;

        $log_file = $this->client->send_request($target);

        return implode("<br/>", $log_file);
    }

    /**
     * Returns supported device types
     * 
     * @param bool $as_array
     * 
     * @return array
     */
    public function get_types($as_array = FALSE)
    {
        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'get/types/';
        $types = $this->client->send_request($target);

        if(!$as_array)
        {
            return $types;
        }

        $res = [];

        foreach($types as $t)
        {
            $res[$t->type] = $t->name;
        }

        return $res;
    }

    /**
     * Checks if device has required fields filled in
     * 
     * @param Device_Model $device
     * 
     * @return bool
     */
    public function is_device_valid($device = NULL)
    {
        if(!$device && $this->device_id)
        {
            $device = new Device_Model($this->device_id);
        }

        if(!$device->id || !$device->autobackup_type)
        {
            throw new Exception('Device not found.');
        }

        return $device->id && $device->get_service_ip_address() && $device->autobackup_type && $device->login && $device->password;
    }

    /**
     * Add device to the remote config file
     * 
     * @param Device_Model $device
     * 
     */
    public function add_device($device = NULL)
    {
        if(!$device && $this->device_id)
        {
            $device = new Device_Model($this->device_id);
        }

        if(!$device->id || !$device->autobackup_type)
        {
            throw new Exception('Device not found.');
        }

        if(!$this->is_device_valid($device))
        {
            $device->autobackup_type = NULL;
            $device->autobackup_state = NULL;
            $device->save_throwable();

            return NULL;
        }

        $target = 'add';

        $post_data = array
        (
            'id' => $device->id,
            'ip' => $device->get_service_ip_address(),
            'type' => $device->autobackup_type,
            'username' => $device->login,
            'password' => $device->password
        );

        $this->client->send_request($target, API_request::METHOD_POST, FALSE, $post_data);

        $device->autobackup_state = Device_Model::AB_REQUESTED;
        $device->save_throwable();

        return NULL;
    }

    /**
     * Removes given device from remote config file
     * 
     * @param int|array $device_id
     * 
     */
    public function remove_device($device_id)
    {
        $target = 'remove';

        if(is_array($device_id))
        {
            $device_id = implode(';', $device_id);
        }

        $post_data = array
        (
            'id' => $device_id
        );

        $this->client->send_request($target, API_request::METHOD_POST, FALSE, $post_data);

        return TRUE;
    }

    /**
     * Clears remote config
     * 
     * @author Jakub Juracka
     */
    public function clear_remote_config()
    {
        if(!$this->is_connected())
        {
            return FALSE;
        }

        $target = 'clear';

        $this->client->send_request($target);

        return TRUE;
    }

    /**
     * Returns last config download attemp
     * 
     * @param int $device_id
     * 
     * @return int timestamp 
     */
    public function get_last_attemp($device_id = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'get/last_attemp/' . $device_id;
        $timestamp = $this->client->send_request($target);

        return count($timestamp) ? $timestamp[0] : NULL;

    }

    /**
     * Returns all config versions
     * 
     * @param int $device_id
     * 
     * @return array
     */
    public function get_all_versions($device_id = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'get/versions/' . $device_id;
        $versions = $this->client->send_request($target);

        return $versions;

    }

    /**
     * Returns device config
     * 
     * @param int $device_id
     * @param int $timestamp
     * 
     * @return string
     */
    public function get_config($device_id = NULL, $hash = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'get/config/' . $device_id;
        $target .= $hash ? '/' . $hash : '';

        $content = $this->client->send_request($target);
        return implode("\n", $content);

    }

    /**
     * Download current config and returns it
     * 
     * @param int $device_id
     * 
     * @return string
     */
    public function download_current_config($device_id = NULL, $type = NULL)
    {
        if(!$device_id && !$this->device_id)
        {
            throw new Exception('Device ID is not set.');
        }

        if(!$device_id)
        {
            $device_id = $this->device_id;
        }

        if(!$this->is_connected())
        {
            return NULL;
        }

        $target = 'get/current_config';

        $device = new Device_Model($device_id);

        if(!$device->id || !$device->get_service_ip_address() || !$device->login || !$device->password || (!$device->autobackup_type && !$type))
        {
            $device->autobackup_type = NULL;
            $device->save_throwable();

            throw new Exception("Missing device info.");
        }

        $params = array
        (
            'id' => $device->id,
            'ip' => $device->get_service_ip_address(),
            'type' => $type ? $type : $device->autobackup_type,
            'username' => $device->login,
            'password' => $device->password
        );

        $content = $this->client->send_request($target, API_request::METHOD_POST, FALSE, $params);

        return implode("\n", $content);
    }
}
