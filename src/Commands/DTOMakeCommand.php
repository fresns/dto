<?php

/*
 * Fresns (https://fresns.org)
 * Copyright (C) 2021-Present Jevan Tang
 * Released under the Apache-2.0 License.
 */

namespace Fresns\DTO\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;

class DTOMakeCommand extends GeneratorCommand
{
    protected $signature = 'make:dto {name : The name of the DTO}
        {--path= : The location where the DTO file should be created}';

    protected $description = 'Create a new DTO file';

    protected $type = 'DTO';

    /**
     * This function returns the path to the DTO stub file.
     */
    protected function getStub(): string
    {
        if (file_exists(base_path('stubs/dto.stub'))) {
            return base_path('stubs/dto.stub');
        }

        return dirname(dirname(__DIR__)).'/stubs/dto.stub';
    }

    /**
     * If the --path option is used, the root namespace is generated from the path, so that the class
     * can be autoloaded. Otherwise, it is the namespace of the project.
     */
    protected function rootNamespace(): string
    {
        $path = $this->getPathOption();

        if (! $path) {
            return parent::rootNamespace();
        }

        $basePath = str_replace('\\', '/', $this->laravel['path.base']);
        $appPath = trim(Str::after(str_replace('\\', '/', $this->laravel['path']), $basePath), '/');

        // Under the app directory, "app/" corresponds to the namespace of the project
        $namespace = '';
        if (Str::startsWith($path.'/', $appPath.'/')) {
            $namespace = parent::rootNamespace();
            $path = trim(Str::after($path.'/', $appPath.'/'), '/');
        }

        foreach (array_filter(explode('/', $path)) as $segment) {
            $namespace .= Str::studly($segment).'\\';
        }

        return $namespace;
    }

    /**
     * If the --path option is used, the default namespace is the root namespace. Otherwise, the
     * default namespace is the root namespace + DTO.
     *
     * @param  string  $rootNamespace  The namespace of the project.
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        if ($this->getPathOption()) {
            return $rootNamespace;
        }

        return $rootNamespace.'\DTO';
    }

    /**
     * If the path option is set, then the path is used to generate the path of the file. Otherwise,
     * the parent class' getPath function is used.
     *
     * @param  string  $name  The name of the class being generated.
     */
    protected function getPath($name): string
    {
        if ($path = $this->getPathOption()) {
            $name = Str::replaceFirst($this->rootNamespace(), '', $name);
            $filename = str_replace('\\', '/', $name);

            return sprintf('%s/%s/%s.php',
                $this->laravel['path.base'],
                $path,
                $filename
            );
        }

        return parent::getPath($name);
    }

    protected function getPathOption(): string
    {
        return trim(str_replace('\\', '/', (string) $this->option('path')), '/');
    }
}
