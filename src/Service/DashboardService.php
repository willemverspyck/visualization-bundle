<?php

declare(strict_types=1);

namespace Spyck\VisualizationBundle\Service;

use Doctrine\Common\Collections\ArrayCollection;
use Exception;
use Psr\Cache\InvalidArgumentException;
use ReflectionClass;
use Spyck\VisualizationBundle\Entity\Dashboard as DashboardAsEntity;
use Spyck\VisualizationBundle\Event\DashboardEvent;
use Spyck\VisualizationBundle\Exception\ParameterException;
use Spyck\VisualizationBundle\Model\Dashboard as DashboardAsModel;
use Spyck\VisualizationBundle\Model\Route as RouteAsModel;
use Spyck\VisualizationBundle\Model\View as ViewAsModel;
use Spyck\VisualizationBundle\Parameter\DateParameterInterface;
use Spyck\VisualizationBundle\Parameter\EntityParameterInterface;
use Spyck\VisualizationBundle\Parameter\ParameterInterface;
use Spyck\VisualizationBundle\View\ViewInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

readonly class DashboardService
{
    public function __construct(private BlockService $blockService, private EventDispatcherInterface $eventDispatcher, private RouterInterface $router, private TranslatorInterface $translator, private UserService $userService, private WidgetService $widgetService, private ViewService $viewService)
    {
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function getDashboardAsModel(DashboardAsEntity $dashboardAsEntity, array $variables = [], ?string $view = null, bool $preload = false): DashboardAsModel
    {
        $user = $this->userService->getUserAsString();

        $variables = $this->getVariables($dashboardAsEntity, $variables);

        $dashboardRoute = $this->getRoute($dashboardAsEntity, $variables);

        $dashboardAsModel = new DashboardAsModel();

        $dashboardAsModel
            ->setId($dashboardAsEntity->getId())
            ->setUser($user)
            ->setName($dashboardAsEntity->getName())
            ->setDescription($dashboardAsEntity->getDescription())
            ->setUrl($dashboardRoute->getUrl())
            ->setParameters($this->getParameters($dashboardAsEntity, $variables))
            ->setParametersAsString($this->getParametersAsString($dashboardAsEntity, $variables))
            ->setParametersAsStringForSlug($this->getParametersAsString($dashboardAsEntity, $variables, true))
            ->setVariables($variables)
            ->setViews($this->getViews());

        foreach ($dashboardAsEntity->getBlocks() as $block) {
            $blockAsModel = $this->blockService->getBlockAsModel($block, $variables, $view, $preload);

            $dashboardAsModel->addBlock($blockAsModel);
        }

        $dashboardEvent = new DashboardEvent($dashboardAsModel);

        $this->eventDispatcher->dispatch($dashboardEvent);

        return $dashboardAsModel;
    }

    /**
     * Check for missing dashboard parameters.
     *
     * @throws Exception
     * @throws ParameterException
     */
    public function getErrors(DashboardAsEntity $dashboardAsEntity, array $variables = []): array
    {
        $data = [];

        $parameters = $this->getParametersByDashboard($dashboardAsEntity, $variables);

        foreach ($parameters as $parameter) {
            if (null === $parameter->getDataAsString()) {
                $data[] = [
                    'url' => $this->router->generate($parameter->getRoute()),
                    'variables' => $variables,
                    'field' => $parameter::getField(),
                ];
            }
        }

        return $data;
    }

    /**
     * @return array<string, string>
     *
     * @throws Exception
     * @throws ParameterException
     */
    public function getParameters(DashboardAsEntity $dashboardAsEntity, array $variables): array
    {
        $data = [];

        foreach ($this->getParametersByDashboard($dashboardAsEntity, $variables, true) as $parameter) {
            $name = new ReflectionClass($parameter)->getShortName();

            if ($parameter instanceof DateParameterInterface) {
                $data[] = [
                    'code' => $name,
                    'name' => $this->translator->trans(id: sprintf('parameter.%s.name', $parameter->getName()), domain: 'SpyckVisualizationBundle'),
                    'data' => $parameter->getDataForRequest(),
                ];
            }

            if ($parameter instanceof EntityParameterInterface) {
                $data[] = [
                    'code' => $name,
                    'name' => $this->translator->trans(id: sprintf('parameter.%s.name', $parameter->getName()), domain: 'SpyckVisualizationBundle'),
                    'data' => $parameter,
                ];
            }
        }

        return $data;
    }

    /**
     * @throws ParameterException
     */
    public function getParametersAsArray(DashboardAsEntity $dashboard, array $variables = []): array
    {
        $data = [];

        $parameters = $this->getParametersByDashboard($dashboard, $variables);

        foreach ($parameters as $parameter) {
            if ($parameter instanceof ParameterInterface && null === $parameter->getDataAsString()) {
                $data[] = $parameter::getField();
            }
        }

        return $data;
    }

    /**
     * @return array<string, string>
     *
     * @throws Exception
     * @throws ParameterException
     */
    public function getParametersAsString(DashboardAsEntity $dashboardAsEntity, array $variables, bool $slug = false): array
    {
        $data = [];

        $multipleParameters = new ArrayCollection();

        $parameters = $this->getParametersByDashboard($dashboardAsEntity, $variables, true);

        array_walk($parameters, function (ParameterInterface $parameter) use (&$data, &$multipleParameters, $slug): void {
            $parent = $parameter->getParent();

            if (null === $parent) {
                $name = get_class($parameter);

                $data[$name] = $parameter->getDataAsString($slug);

                return;
            }

            if (false === $multipleParameters->contains($parent)) {
                $multipleParameters->add($parent);
            }
        });

        foreach ($multipleParameters as $parameter) {
            $name = get_class($parameter);

            $data[$name] = $parameter->getDataAsString($slug);
        }

        return $data;
    }

    /**
     * Get required parameters for dashboard.
     *
     * @return array<string, ParameterInterface>
     *
     * @throws Exception
     * @throws ParameterException
     */
    public function getParametersByDashboard(DashboardAsEntity $dashboardAsEntity, array $variables = [], bool $request = false): array
    {
        $data = [];

        foreach ($dashboardAsEntity->getBlocks() as $block) {
            $widget = $this->widgetService->getWidgetByBlock($block, $variables, false);

            foreach ($widget->getParameterData() as $parameter) {
                $name = $parameter->getName();

                if (false === array_key_exists($name, $data) && $this->isParameter($parameter, $request)) {
                    $data[$name] = $parameter;
                }
            }
        }

        return array_values($data);
    }

    public function getRoute(DashboardAsEntity $dashboardAsEntity, array $variables = []): RouteAsModel
    {
        $url = $this->router->generate('spyck_visualization_dashboard_show', [
            'dashboardId' => $dashboardAsEntity->getId(),
        ]);

        return new RouteAsModel()
            ->setName($dashboardAsEntity->getName())
            ->setDescription($dashboardAsEntity->getDescription())
            ->setUrl($url)
            ->setVariables($variables);
    }

    /**
     * Remove variables that are not part of the dashboard.
     *
     * @throws Exception
     */
    public function getVariables(DashboardAsEntity $dashboardAsEntity, array $variables = [], bool $required = true): array
    {
        $data = [];

        foreach ($dashboardAsEntity->getBlocks() as $block) {
            $widget = $this->widgetService->getWidgetByBlock($block, $variables, $required);

            $data = array_replace($data, $widget->getParameterDataRequest(), $widget->getFilterDataRequest());
        }

        return array_intersect_key($variables, $data);
    }

    /**
     * @return list<ViewAsModel>
     *
     * @throws Exception
     */
    private function getViews(): array
    {
        return array_map(function (ViewInterface $view): ViewAsModel {
            $code = $view->getCode();

            $viewAsModel = new ViewAsModel();
            $viewAsModel->setCode($code);
            $viewAsModel->setName($this->translator->trans(id: sprintf('view.%s.name', $code), domain: 'SpyckVisualizationBundle'));

            return $viewAsModel;
        }, $this->viewService->getViews());
    }

    private function isParameter(ParameterInterface $parameter, bool $request): bool
    {
        if (false === $request) {
            return true;
        }

        if ($parameter instanceof DateParameterInterface) {
            return true;
        }

        if ($parameter instanceof EntityParameterInterface) {
            return $parameter->isRequest() === $request;
        }

        return true;
    }
}
