<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Event;

use Spyck\VisualizationBundle\Model\Route as RouteAsModel;
use Spyck\VisualizationBundle\Route\RouteInterface;
use Symfony\Contracts\EventDispatcher\Event;

final class RouteEvent extends Event
{
    private ?RouteAsModel $routeAsModel = null;

    public function __construct(private RouteInterface $route, private array $data)
    {
        $this->data = $data;
        $this->route = $route;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function getRoute(): RouteInterface
    {
        return $this->route;
    }

    public function getRouteAsModel(): ?RouteAsModel
    {
        return $this->routeAsModel;
    }

    public function setRouteAsModel(RouteAsModel $routeAsModel): void
    {
        $this->routeAsModel = $routeAsModel;
    }
}
