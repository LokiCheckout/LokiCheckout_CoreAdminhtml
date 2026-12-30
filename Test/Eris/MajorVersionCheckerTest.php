<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Util\Composer\ComposerApi;
use LokiCheckout\Core\Util\Composer\ComposerLock;
use LokiCheckout\CoreAdminhtml\Util\MajorVersion;
use LokiCheckout\CoreAdminhtml\Util\MajorVersionChecker;
use PHPUnit\Framework\TestCase;

class MajorVersionCheckerTest extends TestCase
{
    use TestTrait;
    use VersionGenerators;

    public function testOnlyTheLatestStableReleaseWithANewerMajorIsReported(): void
    {
        $this->forAll(
            $this->releaseVersion(),
            Generators::seq($this->releaseVersion()),
            Generators::seq($this->unstableVersion())
        )->then(function (string $installed, array $stable, array $unstable): void {
            $updates = $this->getUpdates($installed, [...$unstable, ...$stable]);

            $latest = null;
            foreach ($stable as $version) {
                if ($latest === null || version_compare($version, $latest, '>')) {
                    $latest = $version;
                }
            }

            if ($latest === null || !(new MajorVersion())->isNewer($latest, $installed)) {
                $this->assertSame([], $updates);
                return;
            }

            $this->assertCount(1, $updates);
            $this->assertSame($installed, $updates[0]->getInstalledVersion());
            $this->assertSame(0, version_compare($latest, $updates[0]->getLatestVersion()));
            $this->assertContains($updates[0]->getLatestVersion(), $stable);
        });
    }

    public function testReleaseOrderDoesNotMatter(): void
    {
        $this->forAll($this->releaseVersion(), Generators::seq($this->releaseVersion()))
            ->then(function (string $installed, array $releases): void {
                $forward = $this->getUpdates($installed, $releases);
                $backward = $this->getUpdates($installed, array_reverse($releases));

                $this->assertCount(count($forward), $backward);
                if ($forward !== []) {
                    $this->assertSame(
                        0,
                        version_compare($forward[0]->getLatestVersion(), $backward[0]->getLatestVersion())
                    );
                }
            });
    }

    public function testDevelopmentInstallationsAreSkipped(): void
    {
        $devVersion = Generators::elements(['dev-main', 'dev-master', '1.x-dev', '2.0.x-dev']);

        $this->forAll($devVersion, Generators::seq($this->releaseVersion()))
            ->then(function (string $installed, array $releases): void {
                $this->assertSame([], $this->getUpdates($installed, $releases));
            });
    }

    private function getUpdates(string $installed, array $versions): array
    {
        $composerLock = $this->createStub(ComposerLock::class);
        $composerLock->method('getComposerLockData')->willReturn([
            'packages' => [['name' => 'loki/foo', 'version' => $installed]],
        ]);

        $composerApi = $this->createStub(ComposerApi::class);
        $composerApi->method('getPackages')->willReturn([
            'loki/foo' => array_map(static fn (string $version): array => ['version' => $version], $versions),
        ]);

        return (new MajorVersionChecker($composerLock, $composerApi, new MajorVersion()))->getMajorUpdates();
    }
}
