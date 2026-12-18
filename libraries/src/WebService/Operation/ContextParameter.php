<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Operation;

/**
 * A value every operation of a controller needs to know which data it works on.
 *
 * Some API controllers serve several kinds of data and learn which one from the route they are reached through:
 * the categories controller is mounted once per extension, the fields controller once per context. The value is
 * a default of the route rather than part of the request.
 *
 * A controller only names the value it expects. Which values exist is decided by the routes: every web services
 * plugin that mounts the controller contributes one, so a third-party extension adds its own without touching the
 * controller. The compiler is handed the registered routes and makes the parameter a required one.
 *
 * @since  __DEPLOY_VERSION__
 */
final readonly class ContextParameter
{
    /**
     * @param string $name        The route default the controller reads, such as `extension`.
     * @param string $description What the value selects, for the consumer of the operation.
     * @param bool   $authorises  Whether the value names the component permissions are checked against. A value such
     *                            as `com_content.article` stands for the component before the dot.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(
        public string $name,
        public string $description,
        public bool $authorises = false,
    ) {
    }

    /**
     * Returns the schema of the parameter for the values the routes provide.
     *
     * @param list<string|int> $values
     *
     * @return array<string, mixed>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getSchema(array $values): array
    {
        return [
            'type'        => \is_int($values[0] ?? '') ? 'integer' : 'string',
            'enum'        => $values,
            'description' => $this->description,
        ];
    }

    /**
     * Returns the components the values stand for, when the parameter decides about permissions.
     *
     * @param list<string|int> $values
     *
     * @return list<string>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getComponents(array $values): array
    {
        if (!$this->authorises) {
            return [];
        }

        return array_values(array_unique(array_map(
            static fn ($value): string => explode('.', (string) $value, 2)[0],
            $values,
        )));
    }
}
