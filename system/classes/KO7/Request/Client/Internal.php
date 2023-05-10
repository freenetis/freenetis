<?php
/**
 * Request Client for Internal Execution
 *
 * @package        KO7\Base
 *
 * @copyright  (c) 2007-2016  Kohana Team
 * @copyright  (c) since 2016 Koseven Team
 * @license        https://koseven.dev/LICENSE
 *
 * @since          3.1.0
 */
class KO7_Request_Client_Internal extends Request_Client {

	/**
	 * Processes the request, executing the controller action that handles this
	 * request, determined by the [Route].
	 *
	 *     $request->execute();
	 *
	 * @param Request  $request		Request Object
	 * @param Response $response	Response Object
	 *
	 * @return  Response
	 */
	public function execute_request(Request $request, Response $response)
	{
		// Create the class suffix
		$suffix = '_Controller';

		// Directory
		// $directory = $request->directory();

		// Controller
		$controller = $request->controller();

		// Deprecated
		// if ($directory)
		// {
		// 	// Add the directory name to the class prefix
		// 	$prefix .= str_replace(['\\', '/'], '_', trim($directory, '/')) . '_';
		// }

		if (KO7::$profiling)
		{
			// Set the benchmark name
			$benchmark = '"' . $request->uri() . '"';

			if ($request !== Request::$initial AND Request::$current)
			{
				// Add the parent request uri
				$benchmark .= ' « "' . Request::$current->uri() . '"'; // @codeCoverageIgnore
			}

			// Start benchmarking
			$benchmark = Profiler::start('Requests', $benchmark);
		}

		// Store the currently active request
		$previous = Request::$current;

		// Change the current request to this request
		Request::$current = $request;

		try
		{
			switch(Route::$active_route)
			{
				case Route::ROUTE_JS:
					// If JS, edit params and execute _remap method
					$controller_name = 'Js_Controller';
					
					$action = $request->action();
					$params = $request->param();
					
					$ps = array($request->controller());
					$ps[] = arr::merge(array($action), array_values($params));

					// Set new action
					$request->action('_remap');

					// Set new params
					$request->reload_params($ps);
					break;

				case Route::ROUTE_DEFAULT:
					$controller_name = $controller.$suffix;
					break;

				default:
					throw new KO7_Exception("Route behaviour is not defined.");
			}

			if ( ! class_exists($controller_name))
			{
				KO7::$request = $request;
				$c = new Controller();
				$c->error(RECORD);
			}

			// If API call, remap parameters
			if($controller_name == 'Api_Controller')
			{
				$ps = [$request->action(), array_values($request->param())];
				$request->action('_remap');
				$request->reload_params($ps);
			}

			// Load the controller using reflection
			$class = new ReflectionClass($controller_name);

			if ($class->isAbstract())
			{
				throw new KO7_Exception('Cannot create instances of abstract :controller', [
					':controller' => $controller_name
				]);
			}

			KO7::$request = $request;
			KO7::$response = $response;

			// Create a new instance of the controller
			$controller = $class->newInstance();

			// Run the controller's execute() method
			$response = $class->getMethod('execute')->invoke($controller);

			if ( ! $response instanceof Response)
			{
				// Controller failed to return a Response.
				throw new KO7_Exception('Controller failed to return a Response');
			}
		}
		catch (HTTP_Exception $e)
		{
			// Store the request context in the Exception
			if ($e->request() === NULL)
			{
				$e->request($request); // @codeCoverageIgnore
			}

			// Get the response via the Exception
			$response = $e->get_response();
		}
		catch (Exception $e)
		{
			// Generate an appropriate Response object
			$response = KO7_Exception::_handler($e);
		}

		// Restore the previous request
		Request::$current = $previous;

		if (isset($benchmark))
		{
			// Stop the benchmark
			Profiler::stop($benchmark);
		}

		// End: kohana_loading
		Benchmark::stop(SYSTEM_BENCHMARK.'_kohana_loading');

		// Start: system_initialization
		Benchmark::start(SYSTEM_BENCHMARK.'_system_initialization');

		// Return the response
		return $response;
	}
}
