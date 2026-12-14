<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Route;

final class RouteForDashboard implements RouteInterface
{
    public function __construct(private readonly string $code, private readonly array $fields)
    {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getFields(): array
    {
        return $this->fields;
    }
}
