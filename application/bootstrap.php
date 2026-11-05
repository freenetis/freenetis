<?php defined('SYSPATH') or die('No direct script access.');

if (file_exists('config.php'))
    require './config.php';
else
    $config = array();

// -- Environment setup --------------------------------------------------------

/// Required for handling frontend request
header("Access-Control-Allow-Headers: *");

if (array_key_exists('allowed_frontend_domain', $config))
	header("Access-Control-Allow-Origin: " . $config['allowed_frontend_domain']);

header("Access-Control-Allow-Credentials: true");

// If OPTIONS request, just return empty response
if($_SERVER['REQUEST_METHOD'] == 'OPTIONS')
{
	die();
}

// Load the core KO7 class
require SYSPATH.'classes/KO7/Core'.EXT;

if (is_file(APPPATH.'classes/KO7'.EXT))
{
	// Application extends the core
	require APPPATH.'classes/KO7'.EXT;
}
else
{
	// Load empty core extension
	require SYSPATH.'classes/KO7'.EXT;
}


// Kohana benchmarks are prefixed by a random string to prevent collisions
define('SYSTEM_BENCHMARK', uniqid());

// Load benchmarking support
require SYSPATH.'classes/Benchmark'.EXT;

// Start: total_execution
Benchmark::start(SYSTEM_BENCHMARK.'_total_execution');

// Start: kohana_loading
Benchmark::start(SYSTEM_BENCHMARK.'_kohana_loading');

/**
 * Enable the Kohana auto-loader.
 *
 * @link http://kohanaframework.org/guide/using.autoloading
 * @link http://www.php.net/manual/function.spl-autoload-register
 */
spl_autoload_register(array('KO7', 'auto_load'));

/**
 * Set the default time zone.
 *
 * @link http://kohanaframework.org/guide/using.configuration
 * @link http://www.php.net/manual/timezones
 */
// @todo FIXME: This is not clean solution //
$timezone = 'Europe/Prague';

// Set default timezone, due to increased validation of date settings
// which cause massive amounts of E_NOTICEs to be generated in PHP 5.2+
date_default_timezone_set($timezone);

/**
 * Set the default locale.
 *
 * @link http://kohanaframework.org/guide/using.configuration
 * @link http://www.php.net/manual/function.setlocale
 */
setlocale(LC_ALL, Config::get('language').'.UTF-8');


/**
 * Optionally, you can enable a compatibility auto-loader for use with
 * older modules that have not been updated for PSR-0.
 *
 * It is recommended to not enable this unless absolutely necessary.
 */
//spl_autoload_register(array('Kohana', 'auto_load_lowercase'));

/**
 * Enable the Kohana auto-loader for unserialization.
 *
 * @link http://www.php.net/manual/function.spl-autoload-call
 * @link http://www.php.net/manual/var.configuration#unserialize-callback-func
 */
ini_set('unserialize_callback_func', 'spl_autoload_call');


/**
 * Enable Custom Kohana Classes for Backwards Compatibility
 */
if (KO7::$compatibility AND is_file(APPPATH.'classes/Kohana'.EXT))
{
	// Application extends the core
	require APPPATH.'classes/Kohana'.EXT;
}

/**
 * Enable composer autoload libraries
 */
if (is_file(DOCROOT.'vendor/autoload.php'))
{
	require DOCROOT.'vendor/autoload.php';
}


/**
 * Set the mb_substitute_character to "none"
 *
 * @link http://www.php.net/manual/function.mb-substitute-character.php
 */
mb_substitute_character('none');

// -- Configuration and initialization -----------------------------------------

/**
 * Set the default language
 */
// I18n::lang('en-us');

if (isset($_SERVER['SERVER_PROTOCOL']))
{
	// Replace the default protocol.
	HTTP::$protocol = $_SERVER['SERVER_PROTOCOL'];
}

/**
 * Set Kohana::$environment if a 'KOHANA_ENV' environment variable has been supplied.
 *
 * Note: If you supply an invalid environment name, a PHP warning will be thrown
 * saying "Couldn't find constant Kohana::<INVALID_ENV_NAME>"
 */
// if (isset($_SERVER['KOHANA_ENV']))
// {
	// 	Kohana::$environment = constant('Kohana::'.strtoupper($_SERVER['KOHANA_ENV']));
	// }
	
	/**
	 * Set KO7::$environment if a 'KOSEVEN_ENV' environment variable has been supplied.
	 *
 * Note: If you supply an invalid environment name, a PHP warning will be thrown
 * saying "Couldn't find constant KO7::<INVALID_ENV_NAME>"
 */
if (isset($_SERVER['KOSEVEN_ENV']))
{
	KO7::$environment = constant('KO7::'.strtoupper($_SERVER['KOSEVEN_ENV']));
}

/**
 * Initialize Kohana, setting the default options.
 *
 * The following options are available:
 *
 * - string   base_url    path, and optionally domain, of your application   NULL
 * - string   index_file  name of your index file, usually "index.php"       index.php
 * - string   charset     internal character set used for input and output   utf-8
 * - string   cache_dir   set the internal cache directory                   APPPATH/cache
 * - integer  cache_life  lifetime, in seconds, of items cached              60
 * - boolean  errors      enable or disable error handling                   TRUE
 * - boolean  profile     enable or disable internal profiling               TRUE
 * - boolean  caching     enable or disable internal caching                 FALSE
 * - boolean  expose      set the X-Powered-By header                        FALSE
 */

Settings::set_offline_mode(FALSE);

// Check, if DB structure exists. IF not, work in offline mode
try
{
	Settings::get('version');
}
catch (Exception $e)
{
	Settings::set_offline_mode(TRUE);
}

KO7::init(array(
	'base_url'   => '/kohana/',
));

// Expose the frontend's own domain (already set for the CORS header above)
// through Config::get(), so url::frontend_base()/url_lang::frontend_site()
// can build links that point at the new Next.js frontend instead of this
// backend's own host.
if (array_key_exists('allowed_frontend_domain', $config))
{
	Config::set('allowed_frontend_domain', $config['allowed_frontend_domain']);
}

/** Set language */
$allowed_langs = array
(
	'cs' => 'cs-CZ',
	'en' => 'en-US'
);

/** Prefere URL set language */
$url_lang = server::request_uri() ? explode('/',trim(server::request_uri(), '/'))[0] : ''; /** Must be first non-empty argument */
if(array_key_exists($url_lang, $allowed_langs))
{
	I18n::lang($allowed_langs[$url_lang]);
	// Set also to config
	Config::set('lang', $url_lang);
}
else /** Else, set default language */
{
	
	I18n::lang(Config::get('language'));
}

/**
 * Attach the file write to logging. Multiple writers are supported.
 */
KO7::$log->attach(new Log_File('logs'));

/**
 * Attach a file reader to config. Multiple readers are supported.
 */
KO7::$config->attach(new Config_File);

/**
 * Enable modules. Modules are referenced by a relative or absolute path.
 * 
 * !!!! APP currently uses older libraries saved in SYSPATH/libraries/* !!!!
 */
$modules = array(
	// 'auth'       => MODPATH.'auth',       // Basic authentication
	// 'cache'      => MODPATH.'cache',      // Caching with multiple backends
	// 'codebench'  => MODPATH.'codebench',  // Benchmarking tool
	'database'   => MODPATH.'database',   // Database access ################# Currently, only for access of KO7 Exception Classes
	// 'encrypt'    => MODPATH.'encrypt',    // Encryption support
	// 'image'      => MODPATH.'image',      // Image manipulation
	// 'minion'     => MODPATH.'minion',     // CLI Tasks
	// 'orm'        => MODPATH.'orm',        // Object Relationship Mapping
	// 'pagination' => MODPATH.'pagination', // Pagination
	// 'unittest'   => MODPATH.'unittest',   // Unit testing
	// 'userguide'  => MODPATH.'userguide',  // User guide and API documentation
);

/**
 * Load legacy Module for Kohana Support
 */
if (KO7::$compatibility)
{
	$modules = ['kohana' => MODPATH.'kohana'] + $modules;
}

/**
 * Initialize Modules
 */
KO7::modules($modules);

/**
 * Cookie Salt
 * @see  http://kohanaframework.org/3.3/guide/kohana/cookies
 * 
 * If you have not defined a cookie salt in your Cookie class then
 * uncomment the line below and define a preferrably long salt.
 */
// Cookie::$salt = "";

/**
 * Set the routes. Each route must have a minimum of a name, a URI and a set of
 * defaults for the URI.
 * 
 * Must be long enought for all possible URIs
 * Max 10 optional params
 */

// Define Kohana error constant
defined('E_KOHANA') or define('E_KOHANA', 42);
// Define 404 error constant
defined('E_PAGE_NOT_FOUND') or define('E_PAGE_NOT_FOUND', 43);
// Define database error constant
defined('E_DATABASE_ERROR') or define('E_DATABASE_ERROR', 44);
// Define extra E_RECOVERABLE_ERROR for PHP < 5.2
defined('E_RECOVERABLE_ERROR') or define('E_RECOVERABLE_ERROR', 4096);

// JS loader pattern
Route::set(Route::ROUTE_JS, '(<lang>/js(/<controller>(/<action>(/<param1>)(/<param2>)(/<param3>)(/<param4>)(/<param5>)(/<param6>)(/<param7>)(/<param8>)(/<param9>)(/<param10>))))')
	->defaults(array(
		'controller' => 'js',
		'action'     => 'index',
	));

// Default route
Route::set(Route::ROUTE_DEFAULT, '(<lang>(/<controller>(/<action>(/<param1>)(/<param2>)(/<param3>)(/<param4>)(/<param5>)(/<param6>)(/<param7>)(/<param8>)(/<param9>)(/<param10>))))')
	->defaults(array(
		'controller' => 'login',
		'action'     => 'index',
	));
