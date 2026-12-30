<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\Core\Config\LokiCheckoutModules;
use LokiCheckout\Core\Util\Composer\ComposerPackageFactory;
use LokiCheckout\CoreAdminhtml\Util\MajorVersion;
use LokiCheckout\CoreAdminhtml\Util\MajorVersionChecker;
use LokiCheckout\CoreAdminhtml\ValueObject\GitInfo;
use LokiCheckout\CoreAdminhtml\ValueObject\Module;
use LokiCheckout\CoreAdminhtml\ValueObject\ModuleFactory;
use LokiCheckout\CoreAdminhtml\ViewModel\Modules;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\Module\ModuleList\Loader as ModuleListLoader;
use PHPUnit\Framework\TestCase;

class ModulesViewModelTest extends TestCase
{
    use TestTrait;
    use VersionGenerators;
    use MagentoUnitBootstrap;

    public function testShortenedCommitIsAShortPrefix(): void
    {
        $this->forAll(Generators::string())->then(function (string $commit): void {
            $short = $this->createViewModel()->shortenCommit($commit);

            $this->assertLessThanOrEqual(8, strlen($short));
            $this->assertSame(substr($commit, 0, strlen($short)), $short);
        });
    }

    public function testVersionStatusFollowsTheReleaseOrderRegardlessOfPrefix(): void
    {
        $this->forAll(
            $this->releaseVersion(),
            $this->releaseVersion(),
            Generators::elements(['', 'v', 'V'])
        )->then(function (string $installed, string $latest, string $prefix): void {
            $viewModel = $this->createViewModel();
            $module = $this->createReleasedModule($prefix . $installed, $latest);

            $this->assertSame(
                version_compare($installed, $latest, '>=') ? 'notice' : 'error',
                $viewModel->getLatestModuleVersionClass($module)
            );
            $this->assertSame(
                (new MajorVersion())->isDifferent($installed, $latest),
                $viewModel->hasMajorVersionMismatch($module)
            );
        });
    }

    public function testArbitraryVersionsNeverBreakTheStatus(): void
    {
        $this->forAll(Generators::string(), Generators::string())
            ->then(function (string $installed, string $latest): void {
                $viewModel = $this->createViewModel();
                $module = $this->createReleasedModule($installed, $latest);

                $this->assertContains(
                    $viewModel->getLatestModuleVersionClass($module),
                    ['notice', 'warning', 'error']
                );
                $this->assertNotSame('', $viewModel->getLatestModuleVersion($module));
            });
    }

    public function testMajorMismatchFilterKeepsAnOrderedSubset(): void
    {
        $this->forAll(Generators::seq(Generators::tuple($this->releaseVersion(), $this->releaseVersion())))
            ->then(function (array $pairs): void {
                $viewModel = $this->createViewModel();
                $modules = array_map(
                    fn (array $pair): Module => $this->createReleasedModule($pair[0], $pair[1]),
                    $pairs
                );

                $expected = [];
                foreach ($pairs as $index => [$installed, $latest]) {
                    if ((new MajorVersion())->isDifferent($installed, $latest)) {
                        $expected[] = $modules[$index];
                    }
                }

                $this->assertSame($expected, $viewModel->getMajorVersionMismatchModules($modules));
            });
    }

    private function createReleasedModule(string $installed, string $latest): Module
    {
        $module = $this->createStub(Module::class);
        $module->method('isDevVersion')->willReturn(false);
        $module->method('getComposerVersion')->willReturn($installed);
        $module->method('getLatestComposerVersion')->willReturn($latest);
        $module->method('getGitInfo')->willReturn(new GitInfo());

        return $module;
    }

    private function createViewModel(): Modules
    {
        return new Modules(
            $this->createStub(ModuleListLoader::class),
            $this->createStub(ComposerPackageFactory::class),
            $this->createStub(LokiCheckoutModules::class),
            $this->createStub(ModuleFactory::class),
            $this->createStub(ScopeConfigInterface::class),
            new MajorVersion(),
            $this->createStub(MajorVersionChecker::class),
            $this->createStub(ModuleManager::class)
        );
    }
}
