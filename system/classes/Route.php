<?php defined('SYSPATH') OR die('No direct script access.');

class Route extends KO7_Route {
    /**
     * Defines route types
     */
    const ROUTE_DEFAULT = 'default';
    const ROUTE_JS      = 'js';

    /**
     * Holds info about active route
     */
    public static $active_route;
}
