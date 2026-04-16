<?php

declare(strict_types=1);

namespace KentarouTakeda\Laravel\OpenApiValidator\SchemaRepository;

use KentarouTakeda\Laravel\OpenApiValidator\Exceptions\LackOfDependenciesException;
use KentarouTakeda\Laravel\OpenApiValidator\ResolverInterface;
use L5Swagger\ConfigFactory;
use L5Swagger\SecurityDefinitions;

use function KentarouTakeda\Laravel\OpenApiValidator\isl5SwaggerInstalled;

class L5SwaggerResolver implements ResolverInterface
{
    private readonly ConfigFactory $configFactory;

    public function __construct(
    ) {
        if (!isl5SwaggerInstalled()) {
            throw new LackOfDependenciesException('L5Swagger is not installed.', class: ConfigFactory::class);
        }

        $this->configFactory = app()->make(ConfigFactory::class);
    }

    public function getJson(array $options): string
    {
        $name = $options['documentation'];
        $config = $this->configFactory->documentationConfig($name);

        $paths = $config['paths'];
        $scanOptions = $config['scanOptions'] ?? [];
        $constants = $config['constants'] ?? [];
        $yamlCopyRequired = $config['generate_yaml_copy'] ?? false;

        $secSchemesConfig = $config['securityDefinitions']['securitySchemes'] ?? [];
        $secConfig = $config['securityDefinitions']['security'] ?? [];

        $security = new SecurityDefinitions($secSchemesConfig, $secConfig);

        $generator = new L5SwaggerInMemoryGenerator(
            $paths,
            $constants,
            $yamlCopyRequired,
            $security,
            $scanOptions,
            securitySchemesConfig: $secSchemesConfig,
            securityConfig: $secConfig,
        );

        $generator->generateDocs();

        return $generator->getJson();
    }
}
