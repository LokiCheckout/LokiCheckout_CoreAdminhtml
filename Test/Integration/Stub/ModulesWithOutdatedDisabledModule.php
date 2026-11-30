<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Stub;

use LokiCheckout\CoreAdminhtml\ViewModel\Modules;

class ModulesWithOutdatedDisabledModule extends Modules
{
    public function getModules(): array
    {
        return [new OutdatedDisabledModuleStub()];
    }
}
