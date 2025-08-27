<?php

namespace IDevelopThings\TestStaticSite;

use Spatie\YamlFrontMatter\YamlFrontMatter;

class Loader
{

	/**
	 * @var array<string, Page> $paths
	 */
	public array $paths = [];

	public string $rootPath;

	public function load(string $path)
	{
		$this->rootPath = $path;
		$this->loadDirectory($path);
	}

	public function loadDirectory(string $path)
	{
		$files = scandir($path);
		foreach ($files as $file) {
			if ($file === '.' || $file === '..') {
				continue;
			}

			$fullPath = $path . DIRECTORY_SEPARATOR . $file;
			if (is_dir($fullPath)) {
				$this->loadDirectory($fullPath);
				continue;
			}

			$this->paths[str_replace($this->rootPath, '', $fullPath)] = new Page(
				str_replace($this->rootPath, '', $fullPath),
				$fullPath,
			);

		}
	}
}
