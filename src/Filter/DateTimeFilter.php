<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Filter;

use Spyck\VisualizationBundle\Request\RequestInterface;

final class DateTimeFilter extends AbstractFilter
{
    public static function getField(): string
    {
        return RequestInterface::DATETIME;
    }

    public static function getName(): string
    {
        return RequestInterface::DATETIME;
    }

    public function getType(): string
    {
        return FilterInterface::TYPE_DATETIME;
    }
}
