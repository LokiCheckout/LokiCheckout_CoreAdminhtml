<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Stub;

use LokiCheckout\CoreAdminhtml\ValueObject\GitInfo;
use LokiCheckout\CoreAdminhtml\ValueObject\Module;

/**
 * A disabled release-version module with a newer major version available
 */
class OutdatedDisabledModuleStub extends Module
{
    public const MODULE_NAME = 'LokiCheckout_OutdatedExample';
    public const COMPOSER_NAME = 'loki-checkout/magento2-outdated-example';
    public const INSTALLED_VERSION = '1.0.0';
    public const LATEST_VERSION = '2.0.0';

    public function __construct()
    {
    }

    public function getName(): string
    {
        return self::MODULE_NAME;
    }

    public function isEnabled(): bool
    {
        return false;
    }

    public function isLokiCheckoutRegistered(): bool
    {
        return false;
    }

    public function getComposerName(): string
    {
        return self::COMPOSER_NAME;
    }

    public function getComposerVersion(): string
    {
        return self::INSTALLED_VERSION;
    }

    public function getLatestCommit(): string
    {
        return '';
    }

    public function getLatestComposerVersion(): string
    {
        return self::LATEST_VERSION;
    }

    public function getModulePath(): string
    {
        return '';
    }

    public function isDevVersion(): bool
    {
        return false;
    }

    public function getGitInfo(): GitInfo
    {
        return new GitInfo('');
    }

    public function getDate(): string
    {
        return '';
    }

    public function getLatestModuleDate(): string
    {
        return '';
    }
}
