<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class MakeRepository extends Command
{
    protected $signature = 'make:repo {name} {--module=} {--migration}';
    protected $description = 'Creates a repository with optional module support';

    public function handle()
    {
        $name = Str::studly($this->argument('name'));
        $module = $this->option('module') ? Str::studly($this->option('module')) : null;

        $basePath = $module ? base_path("Modules/{$module}") : app_path();
        $classPath = str_replace(
            ['/', '\\'],
            '\\',
            str_replace(
                ['.php', base_path() . '/'],
                '',
                $basePath
            )
        );

        $interfacePath  = $basePath . '/Interfaces';
        $repositoryPath = $basePath . '/Repositories';
        $servicePath    = $basePath . '/Services';
        $controllerPath = $basePath . '/Http/Controllers';
        $requestPath    = $basePath . '/Http/Requests';

        $repositoryName      = "{$name}Repository";
        $interfaceName       = "{$repositoryName}Interface";
        $controllerName      = "{$name}Controller";
        $modelNamespace      = $module ? "Modules\\{$module}\\Entities" : "App\\Models";
        $controllerNamespace = $module ? "Modules\\{$module}\\Http\\Controllers" : "App\\Http\\Controllers";
        $requestNamespace    = $module ? "Modules\\{$module}\\Http\\Requests" : "App\\Http\\Requests";

        // Ensure directories exist
        if (!is_dir($interfacePath)) mkdir($interfacePath, 0775, true);
        if (!is_dir($repositoryPath)) mkdir($repositoryPath, 0775, true);
        if (!is_dir($servicePath)) mkdir($servicePath, 0775, true);
        if (!is_dir($controllerPath)) mkdir($controllerPath, 0775, true);
        if (!is_dir($requestPath)) mkdir($requestPath, 0775, true);

        // Define namespaces
        $namespaceBase       = $module ? "Modules\\{$module}" : "App";
        $interfaceNamespace  = "{$namespaceBase}\\Interfaces";
        $repositoryNamespace = "{$namespaceBase}\\Repositories";
        $controllerNamespace = "{$namespaceBase}\\Http\\Controllers";

        // Create Interface
        $interfaceStub = file_get_contents(__DIR__ . '/stubs/interface.stub');
        $interfaceStub = str_replace(
            ['{{interfaceName}}', '{{interfaceNamespace}}', '{{module}}'],
            [$interfaceName, $interfaceNamespace, $module],
            $interfaceStub
        );

        $interfaceFile = "{$interfacePath}/{$interfaceName}.php";
        if (!file_exists($interfaceFile)) {
            file_put_contents($interfaceFile, $interfaceStub);
            $this->info("Interface {$interfaceName} created successfully.");
        } else {
            $this->warn("Interface {$interfaceName} already exists, skipping.");
        }

        // Create Repository
        $repositoryStub = file_get_contents(__DIR__ . '/stubs/repository.stub');
        $repositoryStub = str_replace(
            ['{{repositoryName}}', '{{repositoryNamespace}}', '{{interfaceNamespace}}', '{{interfaceName}}', '{{modelNamespace}}', '{{name}}'],
            [$repositoryName, $repositoryNamespace, $interfaceNamespace, $interfaceName, $modelNamespace, $name],
            $repositoryStub
        );

        $repositoryFile = "{$repositoryPath}/{$repositoryName}.php";
        if (!file_exists($repositoryFile)) {
            file_put_contents($repositoryFile, $repositoryStub);
            $this->info("Repository {$repositoryName} created successfully.");
        } else {
            $this->warn("Repository {$repositoryName} already exists, skipping.");
        }

        // Create Controller
        $controllerStub = file_get_contents(__DIR__ . '/stubs/controller.stub');
        $controllerStub = str_replace(
            ['{{classPath}}', '{{controllerName}}', '{{controllerNamespace}}', '{{interfaceNamespace}}', '{{interfaceName}}', '{{name}}', '{{lowerName}}', '{{pluralName}}', '{{requestNamespace}}'],
            [$classPath, $controllerName, $controllerNamespace, $interfaceNamespace, $interfaceName, $name, strtolower($name), Str::plural(Str::camel($name)), $requestNamespace],
            $controllerStub
        );

        $controllerFile = "{$controllerPath}/{$controllerName}.php";
        file_put_contents($controllerFile, $controllerStub);
        $this->info("Controller {$controllerName} created/updated successfully.");

        // Create Request
        $requestStub = file_get_contents(__DIR__ . '/stubs/request.stub');
        $requestStub = str_replace(
            ['{{name}}', '{{requestNamespace}}'],
            [$name, $requestNamespace],
            $requestStub
        );

        $requestFile = "{$requestPath}/{$name}Request.php";
        if (!file_exists($requestFile)) {
            file_put_contents($requestFile, $requestStub);
            $this->info("Request {$name}Request created successfully.");
        } else {
            $this->warn("Request {$name}Request already exists, skipping.");
        }

        // Create resource and collections
        $this->execCommands($name, $module);
    }

    protected function execCommands($name, $module)
    {
        $nameResource   = $name . 'Resource';
        $nameCollection = $name . 'Collection';

        // Generate model (using module command)
        $modelCommand = [
            'model'  => $name,
            'module' => $module,
        ];

        if ($this->option('migration')) {
            $modelCommand['--migration'] = true;
        }

        try {
            Artisan::call('module:make-model', $modelCommand);
            $this->info("{$name} model stub created.");

            // Now generate fillable from migration
            $this->generateModelWithFillable($name, $module);
        } catch (\Exception $e) {
            $this->warn("Model {$name} generation failed: " . $e->getMessage());
            return; // Stop further execution if model fails
        }

        // Generate Resource
        try {
            Artisan::call('module:make-resource', [
                'name'   => $nameResource,
                'module' => $module,
            ]);
            $this->info("{$nameResource} created.");
        } catch (\Exception $e) {
            $this->warn("Resource {$nameResource} failed: " . $e->getMessage());
        }

        // Generate Resource Collection
        try {
            Artisan::call('module:make-resource', [
                'name'         => $nameCollection,
                'module'       => $module,
                '--collection' => true,
            ]);
            $this->info("{$nameCollection} created.");
        } catch (\Exception $e) {
            $this->warn("Collection {$nameCollection} failed: " . $e->getMessage());
        }
    }

    protected function generateModelWithFillable(string $name, ?string $module)
    {
        $modelPath = $module
            ? base_path("Modules/{$module}/Entities/{$name}.php")
            : app_path("Models/{$name}.php");

        $migrationDir = $module
            ? base_path("Modules/{$module}/Database/Migrations")
            : database_path('migrations');

        $tableName = Str::snake(Str::pluralStudly($name));
        $columns = [];

        foreach (glob("{$migrationDir}/*.php") as $file) {
            $contents = file_get_contents($file);

            if (preg_match("/Schema::create\(['\"]{$tableName}['\"]/", $contents)) {
                preg_match_all(
                    "/->(string|longText|integer|boolean|date|datetime|timestamp|json|text|decimal|float|double)\(['\"](\w+)['\"]/",
                    $contents,
                    $matches
                );
                $columns = $matches[2] ?? [];
                break;
            }
        }

        // Exclude common non-fillable system fields
        $excluded = ['id', 'uuid', 'created_at', 'updated_at', 'deleted_at'];
        $fillableColumns = array_values(array_diff($columns, $excluded));

        $fillableCode = '[\'' . implode("', '", $fillableColumns) . '\']';

        $stubPath = $module
            ? base_path("stubs/nwidart-stubs/model.stub")
            : base_path("stubs/model.stub");

        if (!file_exists($stubPath)) {
            $this->error("Model stub not found at: {$stubPath}");
            return;
        }

        $namespace = $module ? "Modules\\{$module}\\Entities" : "App\\Models";

        $modelStub = file_get_contents($stubPath);
        $modelStub = str_replace(
            ['$NAMESPACE$', '$CLASS$', '$FILLABLE$'],
            [$namespace, $name, $fillableCode],
            $modelStub
        );

        file_put_contents($modelPath, $modelStub);
        $this->info("Model {$name} created/updated with fillable columns.");
    }
}
