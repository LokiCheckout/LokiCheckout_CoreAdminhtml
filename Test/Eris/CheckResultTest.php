<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResult;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollection;
use PHPUnit\Framework\TestCase;

class CheckResultTest extends TestCase
{
    use TestTrait;

    public function testOnlyInvalidFlaggedResultsAreWarnings(): void
    {
        $this->forAll(Generators::bool(), Generators::bool())->then(function (bool $valid, bool $warning): void {
            $result = new CheckResult('label', null, $valid, '', null, $warning);

            $this->assertSame(!$valid && $warning, $result->isWarning());
        });
    }

    public function testCollectionKeepsInsertionOrder(): void
    {
        $this->forAll(Generators::seq(Generators::string()), Generators::choose(0, 10))
            ->then(function (array $labels, int $split): void {
                $results = array_map(static fn (string $label) => new CheckResult($label, '', true, ''), $labels);

                $collection = new CheckResultCollection(array_slice($results, 0, $split));
                foreach (array_slice($results, $split) as $result) {
                    $collection->add($result);
                }

                $this->assertSame($results, $collection->get());
            });
    }
}
