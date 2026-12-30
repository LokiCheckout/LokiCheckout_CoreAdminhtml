<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Eris;

use Eris\Generator;
use Eris\Generators;
use Eris\TestTrait;
use LokiCheckout\CoreAdminhtml\Cron\MajorVersionCheck;
use LokiCheckout\CoreAdminhtml\Util\MajorVersion;
use LokiCheckout\CoreAdminhtml\Util\MajorVersionChecker;
use LokiCheckout\CoreAdminhtml\ValueObject\MajorVersionUpdate;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\FlagManager;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\Notification\NotifierInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class MajorVersionCheckTest extends TestCase
{
    use TestTrait;

    public function testTheSameMajorVersionsNotifyOnlyOnce(): void
    {
        $this->forAll($this->packages(), Generators::choose(0, 100))
            ->when(static fn (array $packages): bool => $packages !== [])
            ->then(function (array $packages, int $minor): void {
                $flag = null;
                $notifications = 0;

                $this->createCron($this->createUpdates($packages, 0), $flag, $notifications)->execute();
                $firstFlag = $flag;
                $this->createCron(array_reverse($this->createUpdates($packages, $minor)), $flag, $notifications)->execute();

                $this->assertSame(1, $notifications);
                $this->assertSame($firstFlag, $flag);
            });
    }

    public function testANewerMajorNotifiesAgain(): void
    {
        $this->forAll($this->packages())
            ->when(static fn (array $packages): bool => $packages !== [])
            ->then(function (array $packages): void {
                $flag = null;
                $notifications = 0;

                $this->createCron($this->createUpdates($packages, 0), $flag, $notifications)->execute();
                $packages[array_key_first($packages)]++;
                $this->createCron($this->createUpdates($packages, 0), $flag, $notifications)->execute();

                $this->assertSame(2, $notifications);
            });
    }

    public function testNoUpdatesClearsTheFlag(): void
    {
        $this->forAll(Generators::string())->then(function (string $previousFlag): void {
            $flag = $previousFlag;
            $notifications = 0;

            $this->createCron([], $flag, $notifications)->execute();

            $this->assertNull($flag);
            $this->assertSame(0, $notifications);
        });
    }

    private function packages(): Generator
    {
        return Generators::map(
            static function (array $majors): array {
                $packages = [];
                foreach ($majors as $index => $major) {
                    $packages['loki/package-' . $index] = $major;
                }

                return $packages;
            },
            Generators::seq(Generators::choose(1, 50))
        );
    }

    private function createUpdates(array $packages, int $minor): array
    {
        $updates = [];
        foreach ($packages as $name => $major) {
            $updates[] = new MajorVersionUpdate($name, '0.1.0', $major . '.' . $minor . '.0');
        }

        return $updates;
    }

    private function createCron(array $updates, ?string &$flag, int &$notifications): MajorVersionCheck
    {
        $checker = $this->createStub(MajorVersionChecker::class);
        $checker->method('getMajorUpdates')->willReturn($updates);

        $notifier = $this->createStub(NotifierInterface::class);
        $notifier->method('addMajor')->willReturnCallback(function () use (&$notifications, $notifier) {
            $notifications++;
            return $notifier;
        });

        $flagManager = $this->createStub(FlagManager::class);
        $flagManager->method('getFlagData')->willReturnCallback(function () use (&$flag) {
            return $flag;
        });
        $flagManager->method('saveFlag')->willReturnCallback(function (string $code, string $value) use (&$flag) {
            $flag = $value;
            return true;
        });
        $flagManager->method('deleteFlag')->willReturnCallback(function () use (&$flag) {
            $flag = null;
            return true;
        });

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn(true);

        $moduleManager = $this->createStub(ModuleManager::class);
        $moduleManager->method('isEnabled')->willReturn(true);

        return new MajorVersionCheck(
            $checker,
            $notifier,
            $flagManager,
            $scopeConfig,
            $this->createStub(LoggerInterface::class),
            $moduleManager,
            new MajorVersion()
        );
    }
}
