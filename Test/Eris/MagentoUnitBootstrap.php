<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Composer\InstalledVersions;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollectionFactory;

trait MagentoUnitBootstrap
{
    public static function setUpBeforeClass(): void
    {
        if (!class_exists(CheckResultCollectionFactory::class)) {
            require_once InstalledVersions::getRootPackage()['install_path']
                . '/dev/tests/unit/framework/bootstrap.php';
        }
    }
}
