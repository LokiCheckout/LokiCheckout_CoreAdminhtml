<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Cron;

use LokiCheckout\Core\Util\Composer\ComposerApi;
use LokiCheckout\Core\Util\Composer\ComposerLock;
use LokiCheckout\CoreAdminhtml\Cron\MajorVersionCheck;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\ComposerApiStub;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\ComposerLockStub;
use Magento\Cron\Model\ConfigInterface as CronConfig;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager as TestObjectManager;
use PHPUnit\Framework\TestCase;

class MajorVersionCheckTest extends TestCase
{
    private const NOTIFICATION_TITLE = 'New major versions available for installed Yireo/Loki packages';

    protected function setUp(): void
    {
        /** @var TestObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->addSharedInstance(new ComposerApiStub(), ComposerApi::class);
        $objectManager->addSharedInstance(new ComposerLockStub(), ComposerLock::class);
    }

    protected function tearDown(): void
    {
        /** @var TestObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->removeSharedInstance(ComposerApi::class);
        $objectManager->removeSharedInstance(ComposerLock::class);
    }

    public function testCronJobIsRegistered(): void
    {
        $jobs = ObjectManager::getInstance()->get(CronConfig::class)->getJobs();
        $job = $jobs['default']['loki_checkout_major_version_check'] ?? null;
        $this->assertIsArray($job);
        $this->assertSame(MajorVersionCheck::class, ltrim($job['instance'], '\\'));
        $this->assertSame('execute', $job['method']);
        $this->assertSame('0 4 * * 1', $job['schedule']);
    }

    public function testCheckIsEnabledByDefault(): void
    {
        $scopeConfig = ObjectManager::getInstance()->get(ScopeConfigInterface::class);
        $this->assertSame('1', (string)$scopeConfig->getValue(MajorVersionCheck::CONFIG_PATH, ScopeInterface::SCOPE_STORE));
    }

    #[DbIsolation(true)]
    #[ConfigFixture(MajorVersionCheck::CONFIG_PATH, '1', 'default')]
    #[ConfigFixture(MajorVersionCheck::CONFIG_PATH, '1', 'store', 'default')]
    public function testExecuteAddsAdminNotificationAndSavesFlag(): void
    {
        $this->createCron()->execute();

        $notifications = $this->getNotifications();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString(
            ComposerApiStub::COMPOSER_NAME . ': ' . ComposerLockStub::INSTALLED_VERSION
            . ' → ' . ComposerApiStub::LATEST_VERSION,
            (string)$notifications[0]['description']
        );

        $flagData = Bootstrap::getObjectManager()->get(FlagManager::class)
            ->getFlagData(MajorVersionCheck::FLAG_CODE);
        $this->assertSame(sha1(ComposerApiStub::COMPOSER_NAME . ':99'), $flagData);
    }

    #[DbIsolation(true)]
    #[ConfigFixture(MajorVersionCheck::CONFIG_PATH, '1', 'default')]
    #[ConfigFixture(MajorVersionCheck::CONFIG_PATH, '1', 'store', 'default')]
    public function testSecondRunDoesNotDuplicateNotification(): void
    {
        $this->createCron()->execute();
        $this->createCron()->execute();

        $this->assertCount(1, $this->getNotifications());
    }

    #[DbIsolation(true)]
    #[ConfigFixture(MajorVersionCheck::CONFIG_PATH, '0', 'default')]
    #[ConfigFixture(MajorVersionCheck::CONFIG_PATH, '0', 'store', 'default')]
    public function testDisabledConfigDoesNothing(): void
    {
        $this->createCron()->execute();

        $this->assertCount(0, $this->getNotifications());
        $this->assertNull(
            Bootstrap::getObjectManager()->get(FlagManager::class)->getFlagData(MajorVersionCheck::FLAG_CODE)
        );
    }

    private function createCron(): MajorVersionCheck
    {
        return Bootstrap::getObjectManager()->create(MajorVersionCheck::class);
    }

    private function getNotifications(): array
    {
        $resourceConnection = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resourceConnection->getConnection();
        $select = $connection->select()
            ->from($resourceConnection->getTableName('adminnotification_inbox'))
            ->where('title = ?', self::NOTIFICATION_TITLE);

        return $connection->fetchAll($select);
    }
}
