<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Internal;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Language;
use Joomla\CMS\MVC\Controller\Exception\CheckinCheckout;
use Joomla\CMS\MVC\Controller\Exception\ResourceNotFound;
use Joomla\CMS\MVC\Controller\Exception\Save;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Router\Route;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

final class ComponentApiDispatcherTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function sourceFor(int $operationIndex, OperationInput $input): array
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[$operationIndex];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'requestSource');

        return $method->invoke(
            new WebserviceDispatcher(),
            $operation,
            $input,
            'com_content',
        );
    }

    public function testTheTaskReachesTheControllerUnprefixed(): void
    {
        $source = $this->sourceFor(0, new OperationInput([], [], []));

        // BaseController::execute() matches against its task map. A "articles.displayList" task misses it and falls
        // back to __default, which is display(), rather than running the operation.
        self::assertSame('articles', $source['controller']);
        self::assertSame('displayList', $source['task']);
    }

    public function testTheUpdateTaskIsAlsoUnprefixed(): void
    {
        $source = $this->sourceFor(3, new OperationInput(['id' => 7], [], ['title' => 'Changed']));

        self::assertSame('articles', $source['controller']);
        self::assertSame('edit', $source['task']);
        self::assertSame(7, $source['id']);
        self::assertSame(['title' => 'Changed'], $source['data']);
    }

    public function testTheComponentAndFormatAreDeclared(): void
    {
        $source = $this->sourceFor(0, new OperationInput([], [], []));

        self::assertSame('com_content', $source['option']);
        self::assertSame('jsonapi', $source['format']);
    }

    public function testTheDispatchersAreToldTheRouteOfTheOperation(): void
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[1];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'createActiveRoute');
        $route     = $method->invoke(
            new WebserviceDispatcher(),
            $operation,
            new OperationInput(['id' => 7, 'extension' => 'com_contact'], [], []),
            'com_categories',
        );

        // The dispatchers of the web services decide on access by these values.
        self::assertSame('com_categories', $route->get('vars.component'));
        self::assertSame('com_contact', $route->get('vars.extension'));
        self::assertSame($operation->public, $route->get('vars.public'));
        self::assertSame(7, $route->get('vars.id'));
    }

    public function testAPathValueCannotMakeARoutePublic(): void
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[3];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'createActiveRoute');
        $route     = $method->invoke(
            new WebserviceDispatcher(),
            $operation,
            new OperationInput(['id' => 7, 'public' => true, 'component' => 'com_other'], [], []),
            'com_content',
        );

        self::assertFalse($route->get('vars.public'));
        self::assertSame('com_content', $route->get('vars.component'));
    }

    public function testTheContextOfAnOperationIsPartOfItsRoute(): void
    {
        // An operation of one route carries its context itself; a merged one gets it from the caller.
        $routes    = [new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact'])];
        $operation = (new OperationCompiler())->compile(CategoriesController::class, $routes)[0];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'createActiveRoute');
        $route     = $method->invoke(new WebserviceDispatcher(), $operation, new OperationInput([], [], []), 'com_categories');

        self::assertSame('com_contact', $route->get('vars.extension'));
    }

    /**
     * @return array{0: int, 1: string} The status and the reason a failed call is reported with.
     */
    public function testAReasonGivenAsALanguageKeyIsTranslated(): void
    {
        $language = $this->createStub(Language::class);
        $language->method('_')->willReturnCallback(
            static fn ($key) => $key === 'JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED' ? 'Edit not permitted.' : $key
        );

        self::assertSame(
            [403, 'Edit not permitted.'],
            $this->failureFor(new NotAllowed('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED', 403), false, $language),
        );
        // A message the language does not know stays as it is.
        self::assertSame([403, 'Not yours'], $this->failureFor(new NotAllowed('Not yours', 403), false, $language));
    }

    private function failureFor(\Throwable $exception, bool $debug = false, ?Language $language = null): array
    {
        $application = $this->createStub(CMSApplication::class);
        if ($language === null) {
            $language = $this->createStub(Language::class);
            $language->method('_')->willReturnArgument(0);
        }

        $application->method('getLanguage')->willReturn($language);
        $application->method('get')->willReturnCallback(static fn ($key, $default = null) => $key === 'debug' ? $debug : $default);

        $method = new \ReflectionMethod(WebserviceDispatcher::class, 'createExceptionResult');
        $result = $method->invoke(new WebserviceDispatcher(), $exception, $application);

        self::assertSame((string) $result->statusCode, $result->body['errors'][0]['status']);

        return [$result->statusCode, $result->body['errors'][0]['detail']];
    }

    public function testARecordThatCannotBeSavedIsTheCallersFaultAndSaysWhy(): void
    {
        // The web services answer 400 here even though the exception carries no code.
        self::assertSame(
            [400, 'Save failed with the following error: Field required: Category'],
            $this->failureFor(new Save('Save failed with the following error: Field required: Category')),
        );
    }

    public function testFailuresTheWebServicesKnowKeepTheirStatusAndReason(): void
    {
        self::assertSame([403, 'Delete not permitted'], $this->failureFor(new NotAllowed('Delete not permitted', 403)));
        self::assertSame([404, 'Item does not exist'], $this->failureFor(new ResourceNotFound('Item does not exist', 404)));
        self::assertSame([400, 'Check-in failed'], $this->failureFor(new CheckinCheckout('Check-in failed')));
    }

    public function testAnUnknownExceptionKeepsItsClientErrorCode(): void
    {
        self::assertSame([409, 'Alias already in use'], $this->failureFor(new \RuntimeException('Alias already in use', 409)));
    }

    public function testAFailureOfTheServerIsReportedWithoutDetails(): void
    {
        $generic = 'The internal Joomla API request failed.';

        self::assertSame([500, $generic], $this->failureFor(new \RuntimeException('SQLSTATE[42S22]: Unknown column')));
        self::assertSame([500, $generic], $this->failureFor(new \RuntimeException('Upstream failed', 500)));
        self::assertSame([500, $generic], $this->failureFor(new \TypeError('Argument #1 must be of type int')));
        // A code that is no HTTP status says nothing about whose fault it was.
        self::assertSame([500, $generic], $this->failureFor(new \RuntimeException('Duplicate entry', 1062)));
    }

    public function testDebugModeShowsTheReasonOfAServerFailure(): void
    {
        self::assertSame([500, 'Unknown column'], $this->failureFor(new \RuntimeException('Unknown column'), true));
    }
}
