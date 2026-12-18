<?php

namespace Joomla\Plugin\MCP\Joomla\Resource;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Resource\ResourceResult;
use Joomla\CMS\User\User;
use Joomla\CMS\Version;

class SysInfo implements ResourceInterface
{
    public function isAuthorised(User $user): bool
    {
        // System information is restricted to super users in the backend.
        return $user->authorise('core.admin');
    }

    public function getName(): string
    {
        return "sysInfo";
    }

    public function getUri(): string
    {
        return "joomla://com_admin/sysinfo";
    }

    public function getDescription(): string
    {
        return Text::_('PLG_MCP_JOOMLA_SYSINFO_DESC');
    }

    public function getTitle(): string
    {
        return Text::_('PLG_MCP_JOOMLA_SYSINFO_TITLE');
    }

    public function getMimeType(): string
    {
        return "text/plain";
    }

    public function read(): ResourceResult
    {
        $info = [
            Text::sprintf('PLG_MCP_JOOMLA_SYSINFO_SERVER_TIME', date('Y-m-d H:i:s')),
            Text::sprintf('PLG_MCP_JOOMLA_SYSINFO_PHP_VERSION', PHP_VERSION),
            Text::sprintf('PLG_MCP_JOOMLA_SYSINFO_JOOMLA_VERSION', (new Version())->getLongVersion()),
        ];

        return ResourceResult::text($this->getUri(), implode("\n", $info), $this->getMimeType());
    }
}
