<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Unit\ValueObject;

use LokiCheckout\CoreAdminhtml\ValueObject\MajorVersionUpdate;
use PHPUnit\Framework\TestCase;

class MajorVersionUpdateTest extends TestCase
{
    public function testGetters(): void
    {
        $update = new MajorVersionUpdate('loki-checkout/magento2-core', '1.2.3', '2.0.0');

        $this->assertSame('loki-checkout/magento2-core', $update->getComposerName());
        $this->assertSame('1.2.3', $update->getInstalledVersion());
        $this->assertSame('2.0.0', $update->getLatestVersion());
    }
}
