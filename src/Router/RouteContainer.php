<?php

namespace IDevelopThings\TestStaticSite\Router;

class RouteContainer
{

	public ?string $path = null;

	/**
	 * @var array<string, RouteContainer> $children
	 */
	public array $children = [];

	public ?RouteContainer $parent = null;

	public ?string $fullPath = null;

	public ?array $handler = null;

	public function hasChild(string $path): bool
	{
		return isset($this->children[$path]);
	}

	public function build(): void
	{
		$path   = $this->path;
		$parent = $this->parent;
		while ($parent !== null) {
			$path   = ($parent->path === '/' ? '' : $parent->path) . $path;
			$parent = $parent->parent;
		}

		$this->fullPath = $path;
	}
}
