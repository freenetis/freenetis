<?php

class Ssh 
{
    /** HOST */
    private $host;
    /** SSH USERNAME */
    private $user;
    /** PASSWORD */
    private $pass;
    /** SSH PORT */
    private $port = 22;
    /** CONNECTION HANDLER */
    private $conn = false;
    /** CONNECTION ACTIVE STREAM */
    private $stream;
    /** ACTIVE STREAM TIMEOUT */
    private $stream_timeout = 100;
    /** LOG HOLDER */
    private $log = '';

    private $lastLog;

    private $shellStream;

    public function __construct ( $host, $user, $pass, $port = 22) {
        $this->host = $host;
        $this->user = $user;
        $this->pass = $pass;
        $this->port = $port;

        // Try to connect
        if ( $this->connect()->authenticate()) {
            return true;
        }
    }

    /**
     * Checks, if connection is established
     */
    public function is_connected() 
    {
        return (bool) $this->conn;
    }

    /**
     * 
     */
    public function __get($name) {
        return $this->$name;
    }

    /**
     * Saves log action
     */
    private function logAction($text)
    {
        $this->log .= $text . '\n';
        return $this;
    }

    /**
     * Establishes connection to remote server
     */
    public function connect() 
    {
        $this->logAction( "Connecting to {$this->host}" );

        if (!function_exists('ssh2_connect'))
        {
            throw new Exception("PHP extension ssh2 is not installed");
        }

        if ($this->conn = ssh2_connect($this->host, $this->port)) 
        {
            return $this;
        }

        $this->logAction("Connection to {$this->host} failed");
        throw new Exception ("Unable to connect to {$this->host}:{$this->port}");
    }

    /**
     * Tries to authenticate on remote server
     */
    public function authenticate() 
    {
        $this->logAction ("Authenticating to {$this->host}");

        if (ssh2_auth_password($this->conn, $this->user, $this->pass)) 
        {
            return $this;
        }
        $this->logAction ( "Authentication to {$this->host} failed" );
        throw new Exception ( "Unable to authenticate to {$this->host}" );
    }

    /**
     * Sends file to remote server
     */
    public function sendFile ( $localFile, $remoteFile, $permision = 0644) 
    {
        if ( ! is_file ( $localFile ) ) throw new Exception ( "Local file {$localFile} does not exist" );
        $this->logAction ( "Sending file $localFile as $remoteFile" );

        $sftp = ssh2_sftp ( $this->conn );
        $sftpStream = @fopen ( 'ssh2.sftp://' . $sftp . $remoteFile, 'w' );
        if ( ! $sftpStream ) {
            //  if 1 method failes try the other one
            if ( ! @ssh2_scp_send ( $this->conn, $localFile, $remoteFile, $permision ) ) {
                throw new Exception ( "Could not open remote file: $remoteFile" );
            }
            else {
                return true;
            }
        }

        $data_to_send = @file_get_contents ( $localFile );

        if ( @fwrite ( $sftpStream, $data_to_send ) === false ) {
            throw new Exception ( "Could not send data from file: $localFile." );
        }

        fclose ( $sftpStream );

        $this->logAction ( "Sending file $localFile as $remoteFile succeeded" );
        return true;
    }

    /**
     * Downloads file from remote server
     */
    public function getFile ( $remoteFile, $localFile) 
    {
        $this->logAction ( "Receiving file $remoteFile as $localFile" );
        if ( ssh2_scp_recv ( $this->conn, $remoteFile, $localFile ) ) {
            return true;
        }
        $this->logAction ( "Receiving file $remoteFile as $localFile failed" );
        throw new Exception ( "Unable to get file to {$remoteFile}" );
    }

    /**
     * Executes command on remote server
     */
    public function cmd ( $cmd, $returnOutput = false ) {
        $this->logAction ( "Executing command $cmd" );
        $this->stream = ssh2_exec ( $this->conn, $cmd );

        if ( FALSE === $this->stream ) {
            $this->logAction ( "Unable to execute command $cmd" );
            throw new Exception ( "Unable to execute command '$cmd'" );
        }
        $this->logAction ( "$cmd was executed" );

        stream_set_blocking ( $this->stream, true );
        stream_set_timeout ( $this->stream, $this->stream_timeout );
        $this->lastLog = stream_get_contents ( $this->stream );

        $this->logAction ( "$cmd output: {$this->lastLog}" );
        fclose ( $this->stream );
        $this->log .= $this->lastLog . "\n";
        return ( $returnOutput ) ? $this->lastLog : $this;
    }

    /**
     * Executes shell command on remote server
     */
    public function shellCmd ( $cmds = array () ) 
    {
        $this->logAction ( "Openning ssh2 shell" );
        $this->shellStream = ssh2_shell ( $this->conn );

        sleep ( 1 );
        $out = '';
        while ( $line = fgets ( $this->shellStream ) ) {
            $out .= $line;
        }

        $this->logAction ( "ssh2 shell output: $out" );

        foreach ( $cmds as $cmd ) {
            $out = '';
            $this->logAction ( "Writing ssh2 shell command: $cmd" );
            fwrite ( $this->shellStream, "$cmd" . PHP_EOL );
            sleep ( 1 );
            while ( $line = fgets ( $this->shellStream ) ) {
                $out .= $line;
                sleep ( 1 );
            }
            $this->logAction ( "ssh2 shell command $cmd output: $out" );
        }

        $this->logAction ( "Closing shell stream" );
        fclose ( $this->shellStream );
    }

    /**
     * Returns last log output
     */
    public function getLastOutput() 
    {
        return $this->lastLog;
    }

    /**
     * Returns whole connection log
     */
    public function getOutput()
    {
        return $this->log;
    }

    /**
     * Disconnects from remnote server
     */
    public function disconnect() 
    {
        $this->logAction ( "Disconnecting from {$this->host}" );
        // if disconnect function is available call it..
        if ( function_exists ( 'ssh2_disconnect' ) ) {
            ssh2_disconnect ( $this->conn );
        }
        else { // if no disconnect func is available, close conn, unset var
            @fclose ( $this->conn );
            $this->conn = false;
        }
        // return null always
        return NULL;
    }

    /**
     * Checks, if file exists
     */
    public function fileExists($path) 
    {
        $output = $this->cmd ( "[ -f $path ] && echo 1 || echo 0", true );
        return ( bool ) trim ( $output );
    }
}