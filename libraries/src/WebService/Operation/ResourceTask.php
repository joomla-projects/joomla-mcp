<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Operation;

/**
 * The tasks every API controller inherits, and what each of them means for the resource of the controller.
 *
 * A route names the task it leads to. This is the one place that says what such a task takes and returns, so an
 * operation can be described from its route.
 *
 * @since  __DEPLOY_VERSION__
 */
enum ResourceTask: string
{
    case LIST   = 'displayList';
    case READ   = 'displayItem';
    case CREATE = 'add';
    case UPDATE = 'edit';
    case DELETE = 'delete';

    /**
     * The last part of the name of the operation.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getVerb(): string
    {
        return match ($this) {
            self::LIST   => 'list',
            self::READ   => 'get',
            self::CREATE => 'create',
            self::UPDATE => 'update',
            self::DELETE => 'delete',
        };
    }

    /**
     * The permission the task asks for beyond access to the component.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getAclAction(): ?string
    {
        return match ($this) {
            self::CREATE => 'core.create',
            self::UPDATE => 'core.edit',
            self::DELETE => 'core.delete',
            default      => null,
        };
    }

    /**
     * The projection of the resource the task takes as its body, if it takes one.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getRequestType(): ?OperationType
    {
        return match ($this) {
            self::CREATE => OperationType::CREATE,
            self::UPDATE => OperationType::UPDATE,
            default      => null,
        };
    }

    /**
     * The projection of the resource the task answers with, if it answers with one.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getResponseType(): ?OperationType
    {
        return match ($this) {
            self::LIST   => OperationType::LIST,
            self::DELETE => null,
            default      => OperationType::READ,
        };
    }

    /**
     * The HTTP status the task answers with when it succeeds.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getSuccessStatus(): int
    {
        return match ($this) {
            self::CREATE => 201,
            self::DELETE => 204,
            default      => 200,
        };
    }

    /**
     * Whether the task leaves the data of the site as it is.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function isReadOnly(): bool
    {
        return $this === self::LIST || $this === self::READ;
    }

    /**
     * Whether the task removes or replaces existing data.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function isDestructive(): bool
    {
        return $this === self::UPDATE || $this === self::DELETE;
    }

    /**
     * Whether repeating the task with the same input changes nothing further.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function isIdempotent(): bool
    {
        return $this->isReadOnly() || $this === self::DELETE;
    }
}
