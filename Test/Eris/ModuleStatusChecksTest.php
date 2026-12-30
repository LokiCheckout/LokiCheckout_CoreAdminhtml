<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Config\LokiCheckoutModules;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResult;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollection;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollectionFactory;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\DevModules;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\ModulesEnabled;
use Magento\Framework\App\State as AppState;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\Module\ModuleList;
use PHPUnit\Framework\TestCase;

class ModuleStatusChecksTest extends TestCase
{
    use TestTrait;
    use MagentoUnitBootstrap;

    public function testDevModulesAreOnlyInvalidWhenEnabledInProduction(): void
    {
        $this->forAll(
            Generators::elements([AppState::MODE_PRODUCTION, AppState::MODE_DEVELOPER, AppState::MODE_DEFAULT]),
            Generators::vector(5, Generators::bool())
        )->then(function (string $mode, array $states): void {
            $appState = $this->createStub(AppState::class);
            $appState->method('getMode')->willReturn($mode);

            $moduleManager = $this->createStub(ModuleManager::class);
            $moduleManager->method('isEnabled')->willReturnOnConsecutiveCalls(...$states);

            $devModules = new DevModules($moduleManager, $appState, $this->createCollectionFactory());
            $results = $devModules->getCheckResultCollection()->get();

            $this->assertCount(count($states), $results);
            foreach ($results as $index => $result) {
                $this->assertSame($states[$index] ? 'Enabled' : 'Disabled', $result->getValue());
                $this->assertSame(!($states[$index] && $mode === AppState::MODE_PRODUCTION), $result->isValid());
            }
        });
    }

    public function testEveryDependencyOfALokiModuleIsReportedOnce(): void
    {
        $dependencies = ['Vendor_Enabled', 'Vendor_Disabled', 'Vendor_Missing'];
        $modules = Generators::seq(Generators::tuple(
            Generators::elements(['Loki_', 'LokiCheckout_', 'Other_']),
            Generators::vector(3, Generators::bool())
        ));

        $this->forAll($modules)->then(function (array $generated) use ($dependencies): void {
            $moduleData = [];
            $expected = [];
            foreach ($generated as $index => [$prefix, $selected]) {
                $name = $prefix . 'Module' . $index;
                $sequence = array_values(array_intersect_key($dependencies, array_filter($selected)));
                $moduleData[$name] = ['name' => $name, 'sequence' => $sequence];
                if ($prefix !== 'Other_') {
                    foreach ($sequence as $dependency) {
                        $expected[$dependency][] = $name;
                    }
                }
            }

            $results = $this->getModulesEnabledResults($moduleData);

            $this->assertSame(
                array_keys($expected),
                array_map(static fn (CheckResult $result) => $result->getLabel(), $results)
            );
            $statuses = [
                'Vendor_Enabled' => 'Enabled',
                'Vendor_Disabled' => 'Disabled',
                'Vendor_Missing' => 'Not installed',
            ];
            foreach ($results as $result) {
                $this->assertSame($statuses[$result->getLabel()], $result->getValue());
                $this->assertSame($result->getLabel() === 'Vendor_Enabled', $result->isValid());
                $this->assertStringEndsWith(
                    ': ' . implode(', ', $expected[$result->getLabel()]),
                    $result->getRecommendation()
                );
            }
        });
    }

    /**
     * @return CheckResult[]
     */
    private function getModulesEnabledResults(array $modules): array
    {
        $moduleList = $this->createStub(ModuleList::class);
        $moduleList->method('getAll')->willReturn($modules);

        $moduleManager = $this->createStub(ModuleManager::class);
        $moduleManager->method('isEnabled')
            ->willReturnCallback(static fn (string $name) => $name === 'Vendor_Enabled');

        $componentRegistrar = $this->createStub(ComponentRegistrarInterface::class);
        $componentRegistrar->method('getPath')
            ->willReturnCallback(static fn (string $type, string $name) => $name === 'Vendor_Missing' ? null : '/path');

        $modulesEnabled = new ModulesEnabled(
            $moduleList,
            $moduleManager,
            $this->createStub(LokiCheckoutModules::class),
            $componentRegistrar,
            $this->createCollectionFactory()
        );

        return $modulesEnabled->getCheckResultCollection()->get();
    }

    private function createCollectionFactory(): CheckResultCollectionFactory
    {
        $factory = $this->createStub(CheckResultCollectionFactory::class);
        $factory->method('create')->willReturnCallback(static fn () => new CheckResultCollection());

        return $factory;
    }
}
