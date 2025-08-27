<?php

namespace Tests;

use IDevelopThings\TestStaticSite\Application;

class TestCase extends \PHPUnit\Framework\TestCase
{

	public function setUp(): void
	{
		parent::setUp();

		Application::initialize(getcwd() . DIRECTORY_SEPARATOR . '..');
	}

}
