<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResult;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollection;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollectionFactory;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\AddressLines;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\CspMode;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\MerchantVatNumber;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\StoreCountryId;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

class ScopeConfigValueTest extends TestCase
{
    use TestTrait;
    use MagentoUnitBootstrap;

    public function testStoresAreOnlyListedSeparatelyWhenTheirValuesDiffer(): void
    {
        $this->forAll(Generators::seq(Generators::elements([null, '', 'NL', 'DE'])))
            ->then(function (array $values): void {
                $results = $this->getResults(StoreCountryId::class, $values, 'BE');

                $identical = count(array_unique($values, SORT_REGULAR)) <= 1
                    && count(array_unique(array_map('gettype', $values))) <= 1;
                $expected = $identical ? [$values === [] ? 'BE' : $values[0]] : $values;

                $this->assertSame($expected, array_map(static fn (CheckResult $result) => $result->getValue(), $results));
                foreach ($results as $result) {
                    $this->assertSame(!empty($result->getValue()), $result->isValid());
                    $this->assertFalse($result->isWarning());
                }
            });
    }

    public function testAtLeastThreeAddressLinesAreValid(): void
    {
        $this->forAll(Generators::choose(0, 20))->then(function (int $lines): void {
            $results = $this->getResults(AddressLines::class, [(string)$lines], null);

            $this->assertSame($lines >= 3, $results[0]->isValid());
        });
    }

    public function testOnlyReportOnlyCspModeIsAWarning(): void
    {
        $this->forAll(Generators::elements([null, '', '0', '1', 0, 1]))->then(function ($value): void {
            $results = $this->getResults(CspMode::class, [$value], null);

            $reportOnly = (string)$value === '1';
            $this->assertSame(!$reportOnly, $results[0]->isValid());
            $this->assertSame($reportOnly, $results[0]->isWarning());
        });
    }

    public function testAnyNonEmptyVatNumberIsValid(): void
    {
        $this->forAll(Generators::string())->then(function (string $vatNumber): void {
            $results = $this->getResults(MerchantVatNumber::class, [$vatNumber], null);

            $this->assertSame(!in_array($vatNumber, ['', '0'], true), $results[0]->isValid());
        });
    }

    /**
     * @return CheckResult[]
     */
    private function getResults(string $className, array $storeValues, mixed $defaultValue): array
    {
        $stores = [];
        foreach (array_keys($storeValues) as $index) {
            $store = $this->createStub(StoreInterface::class);
            $store->method('getId')->willReturn($index + 1);
            $store->method('getCode')->willReturn('store' . $index);
            $stores[] = $store;
        }

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn($stores);

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            static fn (string $path, string $scope, $storeId = null) => $storeId === null
                ? $defaultValue
                : $storeValues[$storeId - 1]
        );

        $urlFactory = $this->createStub(UrlFactory::class);
        $urlFactory->method('create')->willReturn($this->createStub(UrlInterface::class));

        $checkResultCollectionFactory = $this->createStub(CheckResultCollectionFactory::class);
        $checkResultCollectionFactory->method('create')
            ->willReturnCallback(static fn () => new CheckResultCollection());

        $systemCheck = new $className($scopeConfig, $storeManager, $urlFactory, $checkResultCollectionFactory);

        return $systemCheck->getCheckResultCollection()->get();
    }
}
