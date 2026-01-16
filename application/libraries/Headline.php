<?php

/**
 * Holds info about headline 
 * - important for proper data formatting in JSON responses
 */
class Headline implements JsonSerializable
{
    /** @var string */
    private $title = "";

    /** @var string */
    private $help = "";

    /**
     * Constructor
     */
    public function __construct($title, $help = "")
    {
        $this->title = $title;
        $this->help = $help;
    }

    /**
     * Renders HTML
     */
    public function __toString()
    {
        return $this->title . ($this->help ? "&nbsp;" . $this->help : "");
    }

    /**
     * Prepare data for JSON parser
     * 
     * @return array
     */
    public function jsonSerialize() : mixed
    {
    	return array
     	(
            'title' => $this->title,
            'help' => $this->help
        );
    }
}
