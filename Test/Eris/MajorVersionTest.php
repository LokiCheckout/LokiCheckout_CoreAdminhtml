<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\CoreAdminhtml\Util\MajorVersion;
use PHPUnit\Framework\TestCase;

class MajorVersionTest extends TestCase
{
    use TestTrait;
    use VersionGenerators;

    public function testPrefixAndPatchSuffixDoNotChangeTheKey(): void
    {
        $this->forAll(
            Generators::choose(0, 999),
            Generators::choose(0, 999),
            Generators::elements(['', 'v', 'V']),
            Generators::elements(['', '-p1', '-patch3'])
        )->then(function (int $major, int $minor, string $prefix, string $suffix): void {
            $expected = $major === 0 ? '0.' . $minor : (string)$major;
            $this->assertSame($expected, (new MajorVersion())->getKey($prefix . $major . '.' . $minor . '.0' . $suffix));
        });
    }

    public function testComparisonsAreConsistent(): void
    {
        $this->forAll($this->releaseVersion(), $this->releaseVersion())
            ->then(function (string $first, string $second): void {
                $majorVersion = new MajorVersion();

                $this->assertFalse($majorVersion->isNewer($first, $first));
                $this->assertFalse($majorVersion->isDifferent($first, $first));
                $this->assertSame(
                    $majorVersion->isDifferent($first, $second),
                    $majorVersion->isDifferent($second, $first)
                );
                $this->assertSame(
                    $majorVersion->isDifferent($first, $second),
                    $majorVersion->isNewer($first, $second) xor $majorVersion->isNewer($second, $first)
                );
            });
    }
}
