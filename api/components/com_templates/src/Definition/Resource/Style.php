<?php

/**
 * @package     Joomla.API
 * @subpackage  com_templates
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Templates\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A template style as the API reports and accepts it: a template with one set of options.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Style extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Required([OperationType::CREATE])]
    #[Example('Cassiopeia - Landing pages')]
    public string $title;

    #[Description('The technical name of the template. It cannot be changed afterwards.')]
    #[Required([OperationType::CREATE])]
    #[Example('cassiopeia')]
    public string $template;

    #[Description('Whether the style is the default: 1 for all languages, 0 not, or a language code for the default of that language.')]
    #[Example('0')]
    public string $home = '0';

    #[Description('The application the style belongs to: 0 site, 1 administrator. It follows from the client_id argument of the tool.')]
    #[Guarded]
    public int $client_id;

    // The following are reported for a single style only.
    #[Description(
        'The options of the style. Which ones apply depends on the template. An update that names options replaces'
        . ' all of them, so send the complete set as the style reports it.'
    )]
    #[Hidden([OperationType::LIST])]
    public array|object $params = [];

    #[Description('The manifest of the template.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public array|object $xml = [];

    // The list joins these in for display. A single style does not report them.
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $image = null;

    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_sef = null;

    #[Description('The number of menu items that use the style.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $assigned = null;

    #[Description('The identifier of the template extension.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $e_id = null;
}
