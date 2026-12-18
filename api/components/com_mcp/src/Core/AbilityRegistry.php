<?php

/**
 * @package         Joomla.MCP
 * @subpackage      com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Component\MCP\Api\Core;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\MCP\Prompt\PromptInterface;
use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Resource\ResourceTemplateInterface;
use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\CMS\User\User;
use Joomla\Component\MCP\Api\Exception\AbilityNotFoundException;
use Mcp\Shared\UriTemplate;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Registry for MCP abilities (tools, resources, resource templates and prompts)
 *
 * @since  __DEPLOY_VERSION__
 */
class AbilityRegistry
{
    /**
     * @var ToolInterface[] Registered tools
     *
     * @since  __DEPLOY_VERSION__
     */
    protected array $tools = [];

    /**
     * @var ResourceInterface[] Registered resources
     *
     * @since  __DEPLOY_VERSION__
     */
    protected array $resources = [];

    /**
     * @var ResourceTemplateInterface[] Registered resource templates
     *
     * @since  __DEPLOY_VERSION__
     */
    protected array $resourceTemplates = [];

    /**
     * @var PromptInterface[] Registered prompts
     *
     * @since  __DEPLOY_VERSION__
     */
    protected array $prompts = [];

    /**
     * Constructor.
     *
     * @param LoggerInterface $logger  Logger for registration diagnostics
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(private readonly LoggerInterface $logger = new NullLogger())
    {
    }

    /**
     * Register an ability under its name or URI.
     *
     * The first registration for a key wins; a duplicate is logged and ignored so one misconfigured plugin cannot
     * displace another ability or abort registration.
     *
     * @param PromptInterface|ResourceInterface|ResourceTemplateInterface|ToolInterface $ability  The ability to register
     *
     * @return void
     *
     * @since  __DEPLOY_VERSION__
     */
    public function addAbility(PromptInterface|ResourceInterface|ResourceTemplateInterface|ToolInterface $ability): void
    {
        [$store, $key, $label] = match (true) {
            $ability instanceof PromptInterface           => ['prompts', $ability->getName(), 'Prompt'],
            $ability instanceof ResourceInterface         => ['resources', $ability->getUri(), 'Resource'],
            $ability instanceof ResourceTemplateInterface => ['resourceTemplates', $ability->getName(), 'Resource template'],
            $ability instanceof ToolInterface             => ['tools', $ability->getName(), 'Tool'],
        };

        if (isset($this->{$store}[$key])) {
            $this->logger->warning(\sprintf('MCP: %s already registered, ignoring duplicate: %s', $label, $key));

            return;
        }

        // A template the read path cannot match would be advertised but unreadable.
        if ($ability instanceof ResourceTemplateInterface) {
            try {
                new UriTemplate($ability->getUriTemplate());
            } catch (\InvalidArgumentException $e) {
                $this->logger->warning(\sprintf('MCP: Ignoring resource template %s: %s', $key, $e->getMessage()));

                return;
            }
        }

        $this->{$store}[$key] = $ability;
    }

    /**
     * Returns a registry that holds only the abilities the user is authorised for.
     *
     * Listing and lookup both go through the result, so an ability the user may not use is neither advertised nor
     * callable, and is reported as unknown rather than as forbidden.
     *
     * @param   User  $user  The user the request is made for
     *
     * @return  static
     *
     * @since   __DEPLOY_VERSION__
     */
    public function forUser(User $user): static
    {
        $registry = clone $this;

        foreach (['tools', 'resources', 'resourceTemplates', 'prompts'] as $store) {
            $registry->{$store} = array_filter(
                $this->{$store},
                static fn ($ability) => $ability->isAuthorised($user),
            );
        }

        return $registry;
    }

    /**
     * Get all registered tools
     *
     * @return ToolInterface[]
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getTools(): array
    {
        return $this->tools;
    }

    /**
     * Get a registered tool by name
     *
     * @param string $name  The tool name
     *
     * @return ToolInterface
     *
     * @throws AbilityNotFoundException  If no tool is registered under the given name
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getTool(string $name): ToolInterface
    {
        return $this->tools[$name]
            ?? throw new AbilityNotFoundException('Tool not found: ' . $name);
    }

    /**
     * Get all registered resources
     *
     * @return ResourceInterface[]
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getResources(): array
    {
        return $this->resources;
    }

    /**
     * Get a registered resource by URI
     *
     * @param string $uri  The resource URI
     *
     * @return ResourceInterface
     *
     * @throws AbilityNotFoundException  If no resource is registered under the given URI
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getResource(string $uri): ResourceInterface
    {
        return $this->resources[$uri]
            ?? throw new AbilityNotFoundException('Resource not found: ' . $uri);
    }

    /**
     * Get all registered resource templates
     *
     * @return ResourceTemplateInterface[]
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getResourceTemplates(): array
    {
        return $this->resourceTemplates;
    }

    /**
     * Get a registered resource template by name
     *
     * @param string $name  The resource template name
     *
     * @return ResourceTemplateInterface
     *
     * @throws AbilityNotFoundException  If no resource template is registered under the given name
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getResourceTemplate(string $name): ResourceTemplateInterface
    {
        return $this->resourceTemplates[$name]
            ?? throw new AbilityNotFoundException('Resource template not found: ' . $name);
    }

    /**
     * Get all registered prompts
     *
     * @return PromptInterface[]
     *
     * @since  __DEPLOY_VERSION__
     */
    /**
     * Find the resource template a concrete URI belongs to
     *
     * Templates are tried in the order they were registered; the first match wins.
     *
     * @param   string  $uri  The requested URI
     *
     * @return  array{0: ResourceTemplateInterface, 1: array<string, string>}  The template and its variable values
     *
     * @throws  AbilityNotFoundException  If no template matches
     *
     * @since   __DEPLOY_VERSION__
     */
    public function matchResourceTemplate(string $uri): array
    {
        foreach ($this->resourceTemplates as $template) {
            $variables = (new UriTemplate($template->getUriTemplate()))->extract($uri);

            if ($variables !== null) {
                return [$template, $variables];
            }
        }

        throw new AbilityNotFoundException('Resource not found: ' . $uri);
    }

    public function getPrompts(): array
    {
        return $this->prompts;
    }

    /**
     * Get a registered prompt by name
     *
     * @param string $name  The prompt name
     *
     * @return PromptInterface
     *
     * @throws AbilityNotFoundException  If no prompt is registered under the given name
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getPrompt(string $name): PromptInterface
    {
        return $this->prompts[$name]
            ?? throw new AbilityNotFoundException('Prompt not found: ' . $name);
    }
}
