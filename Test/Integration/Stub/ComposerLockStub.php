<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Stub;

use LokiCheckout\Core\Util\Composer\ComposerLock;

/**
 * Locks the package of ComposerApiStub to an older major version
 */
class ComposerLockStub extends ComposerLock
{
    public const INSTALLED_VERSION = '1.0.0';

    public function __construct()
    {
    }

    public function getComposerLockData(): array
    {
        return [
            'packages' => [
                ['name' => ComposerApiStub::COMPOSER_NAME, 'version' => self::INSTALLED_VERSION],
            ],
        ];
    }
}
