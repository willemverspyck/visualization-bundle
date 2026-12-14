<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Event\Subscriber;

use Closure;
use Exception;
use Psr\Log\LoggerInterface;
use Spyck\VisualizationBundle\Event\RouteEvent;
use Spyck\VisualizationBundle\Exception\RouteException;
use Spyck\VisualizationBundle\Model\Route as RouteAsModel;
use Spyck\VisualizationBundle\Parameter\EntityParameterInterface;
use Spyck\VisualizationBundle\Repository\DashboardRepository;
use Spyck\VisualizationBundle\Route\Route;
use Spyck\VisualizationBundle\Route\RouteForDashboard;
use Spyck\VisualizationBundle\Service\DashboardService;
use Spyck\VisualizationBundle\Utility\CacheUtility;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\Attribute\AutowireInline;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final class RouteEventSubscriber implements EventSubscriberInterface
{
    public function __construct(#[AutowireInline(class: ArrayAdapter::class)] private readonly CacheInterface $cache, private readonly DashboardService $dashboardService, private readonly DashboardRepository $dashboardRepository, private readonly LoggerInterface $logger, private readonly RequestStack $requestStack, private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            RouteEvent::class => [
                'onRoute',
            ],
        ];
    }

    /**
     * @throws Exception
     */
    public function onRoute(RouteEvent $event): void
    {
        $route = $event->getRoute();
        $data = $event->getData();

        $routeAsModel = match (true) {
            $route instanceof Route => $this->getRouteAsModel($route, $data),
            $route instanceof RouteForDashboard => $this->getRouteAsModelForDashboard($route, $data),
            default => null,
        };

        if (null === $routeAsModel) {
            return;
        }

        $event->setRouteAsModel($routeAsModel);
    }

    private function getRouteAsModel(Route $route, array $data): RouteAsModel
    {
        $name = $route->getName();
        $url = $route->getUrl();
        $variables = $route->getVariables();

        return new RouteAsModel()
            ->setName($name instanceof Closure ? $name($data) : $name)
            ->setUrl($url instanceof Closure ? $url($data) : $url)
            ->setVariables($variables instanceof Closure ? $variables($data) : $variables);
    }

    private function getRouteAsModelForDashboard(RouteForDashboard $route, array $data): ?RouteAsModel
    {
        $cache = $this->getCacheForDashboard($route->getCode());

        if (null === $cache) {
            return null;
        }

        $name = $cache['name'];
        $url = $cache['url'];
        $variables = [];

        $fields = $route->getFields();

        $request = $this->requestStack->getCurrentRequest();

        foreach ($cache['parameters'] as $field => $name) {
            $variables[$field] = array_key_exists($name, $fields) ? $this->getVariable($fields[$name], $data) : $request?->query->get($field);
        }

        return new RouteAsModel()
            ->setName($name)
            ->setUrl($url)
            ->setVariables($variables);
    }

    /**
     * @return array{name: string, url: string, parameters: array<string, string>}|null
     */
    private function getCacheForDashboard(string $code): ?array
    {
        return $this->cache->get(CacheUtility::getCacheKey(__CLASS__, ['code' => $code]), function (ItemInterface $item) use ($code): ?array {
            $dashboard = $this->dashboardRepository->getDashboardByCode($code);

            if (null === $dashboard) {
                $this->logger->warning(sprintf('Dashboard not found (%s)', $code));

                return null;
            }

            $parameters = [];

            foreach ($this->dashboardService->getParametersByDashboard($dashboard) as $parameter) {
                if ($parameter instanceof EntityParameterInterface) {
                    $parameters[$parameter::getField()] = $parameter::getName();
                }
            }

            return [
                'name' => $dashboard->getName(),
                'url' => $this->urlGenerator->generate('spyck_visualization_dashboard_show', [
                    'dashboardId' => $dashboard->getId(),
                ]),
                'parameters' => $parameters,
            ];
        });
    }

    private function getVariable(int|string $name, array $data): int|string
    {
        if (array_key_exists($name, $data)) {
            return $data[$name];
        }

        throw new RouteException(sprintf('Route "%s" not found', $name));
    }
}
