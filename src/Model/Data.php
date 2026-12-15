<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Model;

use DateTimeInterface;
use Spyck\VisualizationBundle\Controller\WidgetController;
use Symfony\Component\Serializer\Attribute as Serializer;

final class Data
{
    #[Serializer\Groups(groups: [WidgetController::GROUP_ITEM])]
    private array|bool|DateTimeInterface|float|int|string|null $value;

    #[Serializer\Groups(groups: [WidgetController::GROUP_ITEM])]
    private array $routes = [];

    public function getValue(): array|bool|DateTimeInterface|float|int|string|null
    {
        return $this->value;
    }

    public function setValue(array|bool|DateTimeInterface|float|int|string|null $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function setRoutes(array $routes): static
    {
        $this->routes = $routes;

        return $this;
    }
}
