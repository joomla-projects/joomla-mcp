<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\Exception\ResourceNotFound;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Application\ApiApplication;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Application\ApplicationClosed;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Input\WebserviceInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Registry\Registry;
use Tobscure\JsonApi\Exception\InvalidParameterException;

/**
 * Dispatches a compiled operation directly to its existing Joomla component controller and task.
 *
 * No route is parsed and no network request is made. The component is booted through Joomla's extension manager, and
 * its own dispatcher and MVC factory are used. This preserves existing controllers and third-party component service
 * providers while keeping the internal request and response isolated from the outer MCP request.
 *
 * @since  __DEPLOY_VERSION__
 */
class WebserviceDispatcher
{
    public function __construct(private readonly ?CMSApplication $application = null)
    {
    }

    public function dispatch(OperationDefinition $operation, OperationInput $input): OperationResult
    {
        $parent = $this->application ?? Factory::getApplication();

        if (!$parent instanceof CMSApplication || !$parent->isClient('api')) {
            throw new \RuntimeException('Internal API dispatch requires the Joomla API application.');
        }

        $component = $operation->acl['component'] ?? null;

        if (!\is_string($component) || $component === '') {
            throw new \LogicException(
                \sprintf('Operation %s does not define a Joomla component.', $operation->operationId),
            );
        }

        $source = $this->requestSource($operation, $input, $component);

        $requestInput = new WebserviceInput($source, $input->body, $input->query, $operation->method, routeVariables: array_replace($operation->context, $input->path));
        $application  = new ApiApplication($parent, $requestInput, $this->createActiveRoute($operation, $input, $component));
        $factoryState = $this->replaceFactoryState($application);
        $outputLevel  = ob_get_level();
        ob_start();
        $exception = null;

        try {
            $extension  = $application->bootComponent($component);
            $dispatcher = $extension->getDispatcher($application);
            $dispatcher->dispatch();
        } catch (ApplicationClosed) {
            // The controller has deliberately completed the internal response.
        } catch (\Throwable $caught) {
            $exception = $caught;
        } finally {
            $output = $this->cleanOutputBuffer($outputLevel);
            $this->restoreFactoryState($factoryState);
        }

        if ($exception !== null) {
            return $this->exceptionResponse($exception, $parent);
        }

        $statusCode = $this->statusCode($application, $operation->successStatus);

        return new OperationResult($statusCode, $this->responseBody($application, $output, $statusCode));
    }

    /**
     * Builds the request source an existing API controller expects.
     *
     * ApiRouter splits a "controller.task" route into both values before any dispatcher sees them, so a controller
     * receives the task unprefixed. This mirrors that: BaseController::execute() looks the task up in its task map
     * and silently falls back to __default, which is display(), when it does not match. That fallback renders a view
     * without the content type and is not the task the operation asked for.
     *
     * @return array<string, mixed>
     *
     * @since  __DEPLOY_VERSION__
     */
    private function requestSource(
        OperationDefinition $operation,
        OperationInput $input,
        string $component,
    ): array {
        // The context of the operation stands in for the defaults its route would have set.
        $source               = array_replace_recursive($input->body, $input->query, $operation->context, $input->path);
        $source['data']       = $input->body;
        $source['option']     = $component;
        $source['controller'] = $operation->controller;
        $source['task']       = $operation->task;
        $source['format']     = 'jsonapi';

        return $source;
    }

    /**
     * Describes the route of the operation the way the API application does for a request.
     *
     * The dispatchers of the web services read it to decide which permission a request needs: whether the route is
     * public, and for a controller several components share, which of them is meant.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createActiveRoute(OperationDefinition $operation, OperationInput $input, string $component): Registry
    {
        $vars = array_replace($operation->context, $input->path, ['component' => $component, 'public' => $operation->public]);

        return new Registry(['controller' => $operation->controller, 'task' => $operation->task, 'vars' => $vars]);
    }

    /**
     * Makes the internal application the one Factory hands out, and returns the state to restore afterwards.
     *
     * Factory offers no setter, and models and helpers reach the application through it rather than through the
     * controller, so the static properties are swapped for the duration of the dispatch.
     *
     * @return array{application: mixed, document: mixed}
     */
    private function replaceFactoryState(ApiApplication $application): array
    {
        $state = ['application' => Factory::$application, 'document' => Factory::$document];

        Factory::$application = $application;
        Factory::$document    = $application->getDocument();

        return $state;
    }

    /**
     * @param array{application: mixed, document: mixed} $state
     */
    private function restoreFactoryState(array $state): void
    {
        Factory::$application = $state['application'];
        Factory::$document    = $state['document'];
    }

    private function cleanOutputBuffer(int $startingLevel): string
    {
        $output = '';

        while (ob_get_level() > $startingLevel) {
            $output = (string) ob_get_clean() . $output;
        }

        return trim($output);
    }

    /**
     * Reads the status the controller set on the internal application, which is the last one it set.
     */
    private function statusCode(ApiApplication $application, int $default): int
    {
        $status = $default;

        foreach ($application->getHeaders() as $header) {
            if (strtolower($header['name']) === 'status' && preg_match('/\d{3}/', (string) $header['value'], $matches) === 1) {
                $status = (int) $matches[0];
            }
        }

        return $status;
    }

    private function responseBody(ApiApplication $application, string $output, int $statusCode): mixed
    {
        // A controller that closes the application has echoed its own body instead of filling the document.
        if ($output !== '') {
            return $this->decodeJson($output);
        }

        if ($statusCode === 204) {
            return null;
        }

        return $application->getDocument()->toArray() ?: null;
    }

    private function decodeJson(string $body): mixed
    {
        try {
            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $body;
        }
    }

    private function exceptionResponse(\Throwable $exception, CMSApplication $parent): OperationResult
    {
        $status = $this->exceptionStatus($exception);
        $detail = $status >= 500 && !(bool) $parent->get('debug')
            ? 'The internal Joomla API request failed.'
            : $exception->getMessage();

        return new OperationResult(
            $status,
            [
                'errors' => [
                    [
                        'status' => (string) $status,
                        'title'  => $this->statusTitle($status),
                        'detail' => $detail,
                    ],
                ],
            ],
        );
    }

    private function exceptionStatus(\Throwable $exception): int
    {
        $code = (int) $exception->getCode();

        return match (true) {
            $exception instanceof NotAllowed                => 403,
            $exception instanceof ResourceNotFound          => 404,
            $exception instanceof InvalidParameterException => 400,
            $code >= 400 && $code <= 599                    => $code,
            default                                         => 500,
        };
    }

    private function statusTitle(int $status): string
    {
        return match ($status) {
            400     => 'Bad Request',
            401     => 'Unauthorised',
            403     => 'Forbidden',
            404     => 'Not Found',
            409     => 'Conflict',
            422     => 'Unprocessable Content',
            default => $status >= 500 ? 'Internal Server Error' : 'API Error',
        };
    }
}
