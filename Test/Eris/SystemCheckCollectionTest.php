<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResult;
use LokiCheckout\CoreAdminhtml\ValueObject\CheckResultCollection;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheck\SystemCheckInterface;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheckCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;

class SystemCheckCollectionTest extends TestCase
{
    use TestTrait;

    public function testEveryFailureBecomesOneErrorResultInPlace(): void
    {
        $this->forAll(Generators::seq(Generators::elements(['empty', 'one', 'two', 'failing', 'invalid'])))
            ->then(function (array $types): void {
                $systemChecks = [];
                $expected = [];
                $errors = 0;
                foreach ($types as $index => $type) {
                    $name = 'check' . $index;
                    $systemChecks[$name] = $this->createSystemCheck($name, $type);
                    $labels = match ($type) {
                        'empty' => [],
                        'one' => [$name . '.0'],
                        'two' => [$name . '.0', $name . '.1'],
                        default => [$name],
                    };
                    array_push($expected, ...$labels);
                    $errors += in_array($type, ['failing', 'invalid'], true) ? 1 : 0;
                }

                $logged = 0;
                $logger = $this->createStub(LoggerInterface::class);
                $logger->method('error')->willReturnCallback(function () use (&$logged): void {
                    $logged++;
                });

                $results = (new SystemCheckCollection($logger, $systemChecks))->getCheckResults();

                $this->assertSame($expected, array_map(static fn (CheckResult $result) => $result->getLabel(), $results));
                $this->assertCount($errors, array_filter($results, static fn (CheckResult $result) => !$result->isValid()));
                $this->assertSame($errors, $logged);
            });
    }

    private function createSystemCheck(string $name, string $type): object
    {
        if ($type === 'invalid') {
            return new stdClass();
        }

        $systemCheck = $this->createStub(SystemCheckInterface::class);
        if ($type === 'failing') {
            $systemCheck->method('getCheckResultCollection')->willThrowException(new RuntimeException('Failure'));
            return $systemCheck;
        }

        $collection = new CheckResultCollection();
        $count = ['empty' => 0, 'one' => 1, 'two' => 2][$type];
        for ($i = 0; $i < $count; $i++) {
            $collection->add(new CheckResult($name . '.' . $i, '', true, ''));
        }

        $systemCheck->method('getCheckResultCollection')->willReturn($collection);

        return $systemCheck;
    }
}
