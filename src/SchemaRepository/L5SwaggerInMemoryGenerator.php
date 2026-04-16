<?php

declare(strict_types=1);

namespace KentarouTakeda\Laravel\OpenApiValidator\SchemaRepository;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use L5Swagger\Generator;
use L5Swagger\SecurityDefinitions;

class L5SwaggerInMemoryGenerator extends Generator
{
    private string $generatedJson = '';

    /**
     * @param  array<string,mixed>  $securitySchemesConfig
     * @param  array<string,mixed>  $securityConfig
     */
    public function __construct(
        array $paths,
        array $constants,
        bool $yamlCopyRequired,
        SecurityDefinitions $security,
        array $scanOptions,
        ?Filesystem $filesystem = null,
        private readonly array $securitySchemesConfig = [],
        private readonly array $securityConfig = [],
    ) {
        parent::__construct($paths, $constants, $yamlCopyRequired, $security, $scanOptions, $filesystem);
    }

    protected function prepareDirectory(): self
    {
        return $this;
    }

    protected function saveJson(): self
    {
        if ($this->openApi !== null) {
            $documentation = collect(
                json_decode($this->openApi->toJson(
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                ))
            );

            if (!empty($this->securitySchemesConfig)) {
                $documentation = $this->injectSecuritySchemes($documentation, $this->securitySchemesConfig);
            }

            if (!empty($this->securityConfig)) {
                $documentation = $this->injectSecurity($documentation, $this->securityConfig);
            }

            $this->generatedJson = $documentation->toJson(
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }

        return $this;
    }

    protected function makeYamlCopy(): void
    {
    }

    public function getJson(): string
    {
        return $this->generatedJson;
    }

    /**
     * @param  Collection<int|string, mixed>  $documentation
     * @param  array<string, mixed>  $config
     * @return Collection<int|string, mixed>
     */
    private function injectSecuritySchemes(Collection $documentation, array $config): Collection
    {
        $components = collect($documentation->get('components') ?? new \stdClass());

        $securitySchemes = collect($components->get('securitySchemes') ?? new \stdClass());

        foreach ($config as $key => $cfg) {
            $securitySchemes->offsetSet($key, json_decode(json_encode($cfg) ?: ''));
        }

        $components->offsetSet('securitySchemes', $securitySchemes);
        $documentation->offsetSet('components', $components);

        return $documentation;
    }

    /**
     * @param  Collection<int|string, mixed>  $documentation
     * @param  array<string, mixed>  $config
     * @return Collection<int|string, mixed>
     */
    private function injectSecurity(Collection $documentation, array $config): Collection
    {
        $security = collect($documentation->get('security') ?? []);

        foreach ($config as $key => $cfg) {
            if (!empty($cfg)) {
                $security->put($key, json_decode(json_encode($cfg) ?: ''));
            }
        }

        if ($security->count()) {
            $documentation->offsetSet('security', $security);
        }

        return $documentation;
    }
}
