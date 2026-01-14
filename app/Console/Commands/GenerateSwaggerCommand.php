<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class GenerateSwaggerCommand extends Command
{
    protected $signature = 'gen:swagger {name} {--module=}';
    protected $description = 'Add Swagger annotations to a controller based on a model';

    public function handle()
    {
        $name = Str::studly($this->argument('name'));
        $module = $this->option('module') ? Str::studly($this->option('module')) : null;

        // Set base namespace and paths
        if ($module) {
            $baseNamespace = "Modules\\{$module}";
            $basePath = base_path("Modules/{$module}");
        } else {
            $baseNamespace = "App";
            $basePath = app_path();
        }

        $repositoryName       = "{$name}Repository";
        $interfaceName        = "{$repositoryName}Interface";
        $controllerName       = "{$name}Controller";
        $controllerNamespace  = "{$baseNamespace}\\Http\\Controllers";
        $interfaceNamespace   = "{$baseNamespace}\\Interfaces";
        $requestNamespace     = "{$baseNamespace}\\Http\\Requests";
        $transformerNamespace = "{$baseNamespace}\\Transformers";
        $namespace       = $module ? "Modules\\{$module}\\Entities\\{$name}" : "App\\Models\\{$name}";
        $lowerName            = Str::lower($name);

        // Check if model exists
        if (!class_exists($namespace)) {
            $this->error("Model {$namespace} does not exist!");
            return 1;
        }

        // Get fillable fields
        $modelInstance = new $namespace();
        $fillable = $modelInstance->getFillable();

        // Generate annotations
        $schemaProperties = $this->generateSchemaProperties($fillable);
        $requiredFields = $this->formatRequiredArray($fillable);

        // Generate stub
        $stub = $this->getControllerStub(
            $name,
            $lowerName,
            $controllerName,
            $controllerNamespace,
            $interfaceNamespace,
            $interfaceName,
            $requestNamespace,
            $transformerNamespace,
            $schemaProperties,
            $requiredFields
        );

        // Write controller
        $controllerPath = "{$basePath}/Http/Controllers/{$controllerName}.php";
        File::ensureDirectoryExists(dirname($controllerPath));
        File::put($controllerPath, $stub);

        $this->info("Swagger controller created at: {$controllerPath}");
        return 0;
    }

    protected function generateSchemaProperties(array $fillable): string
    {
        return collect($fillable)->map(function ($field) {
            return " *     @OA\\Property(property=\"{$field}\", type=\"string\", example=\"example_{$field}\")";
        })->implode("\n");
    }

    protected function formatRequiredArray(array $fillable): string
    {
        return collect($fillable)->map(fn($field) => "\"$field\"")->implode(', ');
    }

    protected function getControllerStub(
        string $name,
        string $lowerName,
        string $controllerName,
        string $controllerNamespace,
        string $interfaceNamespace,
        string $interfaceName,
        string $requestNamespace,
        string $transformerNamespace,
        string $schemaProperties,
        string $requiredFields
    ): string {
        return <<<PHP
<?php

namespace {$controllerNamespace};

use App\\Base\\BaseController as Controller;
use {$interfaceNamespace}\\{$interfaceName};
use {$requestNamespace}\\{$name}Request;
use {$transformerNamespace}\\{$name}Collection;
use {$transformerNamespace}\\{$name}Resource;

/**
 * @OA\\Info(
 *     title="{$name} API",
 *     version="1.0.0",
 *     description="API endpoints for managing {$name} resources"
 * )
 * 
 * @OA\\Schema(
 *     schema="{$name}Request",
 *     type="object",
 *     required={{{$requiredFields}}},
{$schemaProperties}
 * )
 */
class {$controllerName} extends Controller
{
    public function __construct(protected {$interfaceName} \${$lowerName}Repository) {}

     /**
     * @OA\\Get(
     *     path="/api/{$lowerName}s",
     *     operationId="get{$name}List",
     *     tags={"{$name}"},
     *     summary="List all {$name}s",
     *     description="Retrieve a paginated list of all {$name}s",
     *     @OA\\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\\JsonContent(ref="#/components/schemas/{$name}Collection")
     *     ),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function index()
    {
        \${$lowerName}s = \$this->{$lowerName}Repository->all();
        \$payload = new {$name}Collection(\${$lowerName}s);

        return \$this->listResponse(\$payload);
    }

    /**
     * @OA\\Get(
     *     path="/api/{$lowerName}s/create",
     *     operationId="create{$name}Form",
     *     tags={"{$name}"},
     *     summary="Show {$name} creation form",
     *     description="Returns data needed to render the {$name} creation form",
     *     @OA\\Response(response=200, description="Successful operation", @OA\\JsonContent()),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function create()
    {
        return \$this->createResponse();
    }

    /**
     * @OA\\Get(
     *     path="/api/{$lowerName}s/{id}/edit",
     *     operationId="edit{$name}",
     *     tags={"{$name}"},
     *     summary="Show {$name} edit form",
     *     description="Retrieve a specific {$name} by ID for editing",
     *     @OA\\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\\Schema(type="integer")
     *     ),
     *     @OA\\Response(response=200, description="Successful operation", @OA\\JsonContent(ref="#/components/schemas/{$name}Resource")),
     *     @OA\\Response(response=404, description="Resource not found"),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function edit(\$id)
    {
        \${$lowerName} = \$this->{$lowerName}Repository->findOne(\$id);
        \$payload = new {$name}Resource(\${$lowerName});

        return \$this->editResponse(\$payload);
    }

    /**
     * @OA\\Post(
     *     path="/api/{$lowerName}s",
     *     operationId="store{$name}",
     *     tags={"{$name}"},
     *     summary="Create a new {$name}",
     *     description="Store a new {$name} in the database",
     *     @OA\\RequestBody(required=true, @OA\\JsonContent(ref="#/components/schemas/{$name}Request")),
     *     @OA\\Response(response=201, description="Resource created successfully", @OA\\JsonContent(ref="#/components/schemas/{$name}Resource")),
     *     @OA\\Response(response=422, description="Validation error"),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function store({$name}Request \$request)
    {
        \${$lowerName} = \$this->{$lowerName}Repository->store(\$request);
        \$payload = new {$name}Resource(\${$lowerName});

        return \$this->createdResponse(\$payload);
    }

    /**
     * @OA\\Get(
     *     path="/api/{$lowerName}s/{uuid}",
     *     operationId="show{$name}",
     *     tags={"{$name}"},
     *     summary="Show a specific {$name}",
     *     description="Retrieve a specific {$name} by UUID",
     *     @OA\\Parameter(
     *         name="uuid",
     *         in="path",
     *         required=true,
     *         @OA\\Schema(type="string", format="uuid")
     *     ),
     *     @OA\\Response(response=200, description="Successful operation", @OA\\JsonContent(ref="#/components/schemas/{$name}Resource")),
     *     @OA\\Response(response=404, description="Resource not found"),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function show(\$uuid)
    {
        \${$lowerName} = \$this->{$lowerName}Repository->findByUuid(\$uuid);
        \$payload = new {$name}Resource(\${$lowerName});

        return \$this->showResponse(\$payload);
    }

    /**
     * @OA\\Put(
     *     path="/api/{$lowerName}s/{uuid}",
     *     operationId="update{$name}",
     *     tags={"{$name}"},
     *     summary="Update a specific {$name}",
     *     description="Update a specific {$name} by UUID",
     *     @OA\\Parameter(name="uuid", in="path", required=true, @OA\\Schema(type="string", format="uuid")),
     *     @OA\\RequestBody(required=true, @OA\\JsonContent(ref="#/components/schemas/{$name}Request")),
     *     @OA\\Response(response=200, description="Resource updated successfully", @OA\\JsonContent(ref="#/components/schemas/{$name}Resource")),
     *     @OA\\Response(response=404, description="Resource not found"),
     *     @OA\\Response(response=422, description="Validation error"),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function update({$name}Request \$request, \$uuid)
    {
        \${$lowerName} = \$this->{$lowerName}Repository->update(\$request, \$uuid);
        \$payload = new {$name}Resource(\${$lowerName});

        return \$this->updatedResponse(\$payload);
    }

    /**
     * @OA\\Delete(
     *     path="/api/{$lowerName}s/{uuid}",
     *     operationId="delete{$name}",
     *     tags={"{$name}"},
     *     summary="Delete a specific {$name}",
     *     description="Delete a specific {$name} by UUID",
     *     @OA\\Parameter(name="uuid", in="path", required=true, @OA\\Schema(type="string", format="uuid")),
     *     @OA\\Response(response=200, description="Resource deleted successfully", @OA\\JsonContent(@OA\\Property(property="message", type="string", example="{$name} Delete Success..."))),
     *     @OA\\Response(response=404, description="Resource not found"),
     *     @OA\\Response(response=401, description="Unauthorized")
     * )
     */
    public function destroy(\$uuid)
    {
        \$this->{$lowerName}Repository->destroy(\$uuid);
        return \$this->deletedResponse("{$name} Delete Success...");
    }
}
PHP;
    }
}
