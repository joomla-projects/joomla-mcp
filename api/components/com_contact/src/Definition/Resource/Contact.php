<?php

/**
 * @package     Joomla.API
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Contact\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\CustomFields;
use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Property\Items;
use Joomla\CMS\WebService\Definition\Attribute\Property\Optional;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A contact as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Contact extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The name of the contact.')]
    #[Required([OperationType::CREATE])]
    public string $name;

    #[Description('The alias used as part of the URL. Left empty, Joomla derives it from the name.')]
    public string $alias = '';

    #[Description('The identifier of the user account the contact is linked to. 0 stands for none.')]
    public int $user_id = 0;

    #[Description('The creation date and time. Defaults to the current time when omitted.')]
    #[Optional([OperationType::CREATE])]
    public \DateTimeImmutable $created;

    #[Description('The creating user identifier. A value of 0 uses the current user.')]
    public int $created_by = 0;

    #[Guarded]
    public int $modified_by;

    // The sentence on updates goes once joomla/joomla-cms#49132 is in the project: until then a PATCH without
    // tags removes them.
    #[Description(
        'The tags of the contact. Write a list of tag identifiers. Reading returns an object that maps each tag'
        . ' identifier to its title, or an empty list when there are no tags. Name them on every update: until the'
        . ' fault in the web services is fixed, an update without them removes all tags.'
    )]
    #[Items('integer', [OperationType::CREATE, OperationType::UPDATE])]
    public array|object $tags = [];

    #[Description(
        'The display options of the contact, such as show_links and the names and addresses of its links (linka_name,'
        . ' linka). An update that names them replaces all of them. They are stored but not reported.'
    )]
    #[Optional([OperationType::CREATE])]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public object $params;

    #[Description('The category of the contact, as a reference with type and id.')]
    #[Guarded]
    #[Hidden([OperationType::CREATE, OperationType::UPDATE])]
    public object $category;

    #[Guarded]
    public ?array $schemaorg = null;

    // The API takes these on write but never reports them.
    #[Description('The identifier of the category, a category of the extension com_contact.')]
    #[Required([OperationType::CREATE])]
    #[Hidden([OperationType::LIST, OperationType::READ])]
    #[Example(4)]
    public int $catid;

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Hidden([OperationType::LIST, OperationType::READ])]
    #[Example(1)]
    public int $published = 1;

    #[Description('The language code. Use * for all languages.')]
    #[Hidden([OperationType::LIST, OperationType::READ])]
    #[Example('*')]
    public string $language = '*';

    // The list selects a subset of the columns, so the following are reported for a single contact only.
    #[Description('The position of the contact, such as a job title.')]
    #[Hidden([OperationType::LIST])]
    public string $con_position = '';

    #[Description('The street address.')]
    #[Hidden([OperationType::LIST])]
    public string $address = '';

    #[Description('The city or suburb.')]
    #[Hidden([OperationType::LIST])]
    public string $suburb = '';

    #[Description('The state or province of the address. This is not the publication state.')]
    #[Hidden([OperationType::LIST])]
    public string $state = '';

    #[Hidden([OperationType::LIST])]
    public string $country = '';

    #[Hidden([OperationType::LIST])]
    public string $postcode = '';

    #[Hidden([OperationType::LIST])]
    public string $telephone = '';

    #[Hidden([OperationType::LIST])]
    public string $mobile = '';

    #[Hidden([OperationType::LIST])]
    public string $fax = '';

    #[Description('The email address of the contact.')]
    #[Hidden([OperationType::LIST])]
    #[Example('contact@example.org')]
    public string $email_to = '';

    #[Description('The address of the website of the contact.')]
    #[Hidden([OperationType::LIST])]
    public string $webpage = '';

    #[Description('Further information about the contact, as HTML.')]
    #[Hidden([OperationType::LIST])]
    public string $misc = '';

    #[Description(
        'The image of the contact. Write a path relative to the site root, such as images/portrait.jpg. Reading'
        . ' returns the absolute address.'
    )]
    #[Hidden([OperationType::LIST])]
    public string $image = '';

    #[Description('The first of three fields the contact lists can be sorted by, usually the last name.')]
    #[Hidden([OperationType::LIST])]
    public string $sortname1 = '';

    #[Description('The second sort field, usually the first name.')]
    #[Hidden([OperationType::LIST])]
    public string $sortname2 = '';

    #[Description('The third sort field, usually the middle name.')]
    #[Hidden([OperationType::LIST])]
    public string $sortname3 = '';

    #[Description('Whether this is the default contact: 1 yes, 0 no.')]
    #[Hidden([OperationType::LIST])]
    public int $default_con = 0;

    #[Description('Whether the contact is featured: 1 yes, 0 no.')]
    #[Hidden([OperationType::LIST])]
    public int $featured = 0;

    #[Description('The identifier of the view access level that is allowed to see this contact.')]
    #[Hidden([OperationType::LIST])]
    public int $access = 1;

    #[Description('When the contact starts being published. Null publishes it immediately.')]
    #[Hidden([OperationType::LIST])]
    public ?\DateTimeImmutable $publish_up = null;

    #[Description('When the contact stops being published. Null never expires it.')]
    #[Hidden([OperationType::LIST])]
    public ?\DateTimeImmutable $publish_down = null;

    #[Description('A display name shown instead of the author name.')]
    #[Hidden([OperationType::LIST])]
    public string $created_by_alias = '';

    #[Description('The meta keywords, as a comma separated list.')]
    #[Hidden([OperationType::LIST])]
    public string $metakey = '';

    #[Description('The meta description conveyed in the description meta tag.')]
    #[Hidden([OperationType::LIST])]
    public string $metadesc = '';

    #[Description('The metadata of the contact. An update that names it sets all of its properties: those it leaves out become empty.')]
    #[Hidden([OperationType::LIST])]
    #[Optional([OperationType::CREATE])]
    public ContactMetadata $metadata;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public \DateTimeImmutable $modified;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $version;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $hits;

    #[Description(
        'The values of the custom fields of the contact, by the name of the field. The tool that lists the fields names'
        . ' them with their types for the context com_contact.contact. An update changes the fields it names and keeps'
        . ' the others. Values are reported as the fields store them, which may differ from what is written: a list'
        . ' reports the chosen options with their labels.'
    )]
    #[CustomFields('com_contact.contact')]
    public array $com_fields = [];
}
