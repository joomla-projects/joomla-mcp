<?php

/**
 * @package     Joomla.API
 * @subpackage  com_plugins
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Plugins\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A plugin as the API reports it. Only its status, access level and position can be changed.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Plugin extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The name of the plugin. The list reports the translated name, a single plugin its language key.')]
    #[Guarded]
    public string $name;

    #[Description('The technical name of the plugin within its group.')]
    #[Guarded]
    public string $element;

    #[Description('The group of the plugin, such as content or system.')]
    #[Guarded]
    public string $folder;

    #[Description('Whether the plugin is enabled: 1 enabled, 0 disabled.')]
    public int $enabled;

    #[Description('The identifier of the view access level the plugin runs for.')]
    public int $access;

    #[Description('The position of the plugin within its group.')]
    public int $ordering;

    #[Description('The identifier of the user who has the plugin checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    // The following are reported for a single plugin only.
    #[Description('The extension type, always plugin.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $type;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $client_id;

    #[Description('Whether the plugin is protected from being disabled or uninstalled: 1 yes, 0 no.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $protected;

    #[Description('The installation state of the extension.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $state;

    #[Description('The address of the changelog of the plugin.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?string $changelogurl = null;

    // The list joins these in for display. A single plugin does not report them.
    #[Description('The name of the user who has the plugin checked out. Null when it is not checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;
}
