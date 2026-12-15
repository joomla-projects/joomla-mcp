<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Error\JsonApi\AuthenticationFailedExceptionHandler;
use Joomla\CMS\Error\JsonApi\CheckinCheckoutExceptionHandler;
use Joomla\CMS\Error\JsonApi\InvalidParameterExceptionHandler;
use Joomla\CMS\Error\JsonApi\InvalidRouteExceptionHandler;
use Joomla\CMS\Error\JsonApi\NotAcceptableExceptionHandler;
use Joomla\CMS\Error\JsonApi\NotAllowedExceptionHandler;
use Joomla\CMS\Error\JsonApi\ResourceNotFoundExceptionHandler;
use Joomla\CMS\Error\JsonApi\SaveExceptionHandler;
use Joomla\CMS\Error\JsonApi\SendEmailExceptionHandler;
use Joomla\CMS\Factory;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Application\ApiApplication;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Application\ApplicationClosed;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Input\WebserviceInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Registry\Registry;
use Tobscure\JsonApi\ErrorHandler;
use Tobscure\JsonApi\Exception\Handler\FallbackExceptionHandler;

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
            return $this->createExceptionResult($exception, $parent);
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
     * The document property is deprecated, but form fields and HTML helpers of the core still read the document
     * from Factory. Until they stop, it has to be the one of the internal application, or they write into the
     * document of the outer MCP request.
     *
     * @return array{application: mixed, document: mixed}
     */
    private function replaceFactoryState(ApiApplication $application): array
    {
        // @phpstan-ignore staticProperty.deprecated
        $state = ['application' => Factory::$application, 'document' => Factory::$document];

        Factory::$application = $application;
        // @phpstan-ignore staticProperty.deprecated
        Factory::$document = $application->getDocument();

        return $state;
    }

    /**
     * @param array{application: mixed, document: mixed} $state
     */
    private function restoreFactoryState(array $state): void
    {
        Factory::$application = $state['application'];
        // @phpstan-ignore staticProperty.deprecated
        Factory::$document = $state['document'];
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

    /**
     * Reports an exception with the status a REST request would get, and with its reason.
     *
     * A caller can only correct a call when it is told what was wrong with it, so the message of the exception is
     * passed on for every failure the caller caused. A failure of the server stays without details, unless the site
     * is in debug mode.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createExceptionResult(\Throwable $exception, CMSApplication $parent): OperationResult
    {
        $status = $this->getExceptionStatus($exception, (bool) $parent->get('debug'));
        $detail = $status >= 500 && !(bool) $parent->get('debug')
            ? 'The internal Joomla API request failed.'
            : $exception->getMessage();

        // Controllers of the API throw some refusals with a language key as their message. The web services answer
        // these with a fixed title; a tool passes the reason on, so it has to be readable.
        if (preg_match('/^[A-Z][A-Z0-9_]+$/', $detail) === 1 && $parent->getLanguage()->hasKey($detail)) {
            $detail = $parent->getLanguage()->_($detail);
        }

        return new OperationResult(
            $status,
            [
                'errors' => [
                    [
                        'status' => (string) $status,
                        'title'  => $this->getStatusTitle($status),
                        'detail' => $detail,
                    ],
                ],
            ],
        );
    }

    /**
     * Finds the status the web services answer an exception with.
     *
     * The handlers are the ones of the JSON:API error renderer: a record that cannot be saved is a 400 even when the
     * exception carries no code. An exception they do not know keeps its own code when that is a client error.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getExceptionStatus(\Throwable $exception, bool $debug): int
    {
        $status = 500;

        if ($exception instanceof \Exception) {
            $handler = new ErrorHandler();
            $handler->registerHandler(new InvalidRouteExceptionHandler());
            $handler->registerHandler(new AuthenticationFailedExceptionHandler());
            $handler->registerHandler(new NotAcceptableExceptionHandler());
            $handler->registerHandler(new NotAllowedExceptionHandler());
            $handler->registerHandler(new InvalidParameterExceptionHandler());
            $handler->registerHandler(new ResourceNotFoundExceptionHandler());
            $handler->registerHandler(new SaveExceptionHandler());
            $handler->registerHandler(new CheckinCheckoutExceptionHandler());
            $handler->registerHandler(new SendEmailExceptionHandler());
            $handler->registerHandler(new FallbackExceptionHandler($debug));

            $status = (int) $handler->handle($exception)->getStatus();
        }

        $code = (int) $exception->getCode();

        if ($status >= 500 && $code >= 400 && $code <= 499) {
            return $code;
        }

        return $status >= 400 && $status <= 599 ? $status : 500;
    }

    private function getStatusTitle(int $status): string
    {
        return match ($status) {
            400     => 'Bad Request',
            401     => 'Unauthorised',
            403     => 'Forbidden',
            404     => 'Not Found',
            406     => 'Not Acceptable',
            409     => 'Conflict',
            422     => 'Unprocessable Content',
            default => $status >= 500 ? 'Internal Server Error' : 'API Error',
        };
    }
}
