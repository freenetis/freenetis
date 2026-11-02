<?php defined('SYSPATH') or die('No direct script access.');

$config['protocol'] = 'http';

$config['domain'] = 'localhost';

$config['suffix'] = '/';

$config['db_name'] = 'freenetis';

$config['db_host'] = 'localhost';

$config['db_user'] = 'freenetis';

$config['db_password'] = 'password';

$config['log_threshold'] = 1;

# Required for cross-origin CORS policy proper working, especially for development
$config['allowed_frontend_domain'] = ""; # e.g.'http://192.168.0.183:3000';

# Addresses (or CIDR ranges) of the new frontend's server, whose
# X-Forwarded-For header carries the address of the user's browser. Leave
# empty unless the frontend runs behind a reverse proxy that sets that header
# itself (nginx: proxy_set_header X-Forwarded-For $remote_addr;) - otherwise
# a client can write any address into it.
$config['trusted_proxies'] = array(); # e.g. array('10.0.0.5', '172.16.0.0/12');

$config['files_basepath'] = '/var/www/html/media/upload/';

$config['unit_tester'] = FALSE;

$config['mobile_app_files'] = '/var/www/html/media/mobile_app/';
