<?php

namespace IDevelopThings\TestStaticSite\Router;

use Closure;

class Route
{

	public ?string     $path    = null;
	public ?HttpMethod $method  = null;
	public ?Closure    $handler = null;

}
