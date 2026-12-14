<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Route;

use Closure;

final class Route implements RouteInterface
{
    public function __construct(private readonly Closure|string $name, private readonly Closure|string $url, private readonly Closure|array $variables = [])
    {
    }

    public function getName(): Closure|string
    {
        return $this->name;
    }

    public function getUrl(): Closure|string
    {
        return $this->url;
    }

    public function getVariables(): Closure|array
    {
        return $this->variables;
    }
}
