<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Config;

use LokiCheckout\CoreAdminhtml\Cron\MajorVersionCheck;
use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config\Structure\Element\Field;
use Magento\Framework\App\ObjectManager;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AppArea('adminhtml')]
class SystemConfigTest extends TestCase
{
    #[DataProvider('getDefaultScopeOnlyPaths')]
    public function testFieldIsOnlyConfigurableOnDefaultScope(string $path): void
    {
        /** @var Field $field */
        $field = ObjectManager::getInstance()->get(Structure::class)->getElement($path);

        $this->assertInstanceOf(Field::class, $field);
        $this->assertTrue($field->showInDefault());
        $this->assertFalse($field->showInWebsite(), 'Value is only read from the default scope');
        $this->assertFalse($field->showInStore(), 'Value is only read from the default scope');
    }

    public static function getDefaultScopeOnlyPaths(): array
    {
        return [
            'show registered' => ['loki_checkout/module_overview/show_registered'],
            'major version check' => [MajorVersionCheck::CONFIG_PATH],
        ];
    }
}
