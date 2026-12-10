<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Controller\Adminhtml\Modules;

use LokiCheckout\Core\Util\Composer\ComposerApi;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\ComposerApiStub;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\FailingComposerApiStub;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\ModulesWithOutdatedDisabledModule;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\OutdatedDisabledModuleStub;
use LokiCheckout\CoreAdminhtml\ViewModel\Modules;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
class IndexTest extends AbstractBackendController
{
    protected $resource = 'LokiCheckout_CoreAdminhtml::modules';

    protected $uri = 'backend/loki_checkout/modules/index';

    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->addSharedInstance(new ComposerApiStub(), ComposerApi::class);
    }

    protected function tearDown(): void
    {
        $this->_objectManager->removeSharedInstance(ComposerApi::class);
        parent::tearDown();
    }

    #[ConfigFixture('loki_checkout/module_overview/show_registered', '0', 'default')]
    #[ConfigFixture('loki_checkout/module_overview/show_registered', '0', 'store', 'default')]
    public function testPageRenders(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertSame(200, $response->getHttpResponseCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('LokiCheckout - Module Overview', $body);
        $this->assertMatchesRegularExpression('/\d+ modules found/', $body);
        $this->assertStringContainsString('LokiCheckout_CoreAdminhtml', $body);
        $this->assertStringContainsString(ComposerApiStub::COMPOSER_NAME, $body);
        $this->assertStringNotContainsString('LokiCheckout registered', $body);
    }

    #[ConfigFixture('loki_checkout/module_overview/show_registered', '1', 'default')]
    #[ConfigFixture('loki_checkout/module_overview/show_registered', '1', 'store', 'default')]
    public function testRegisteredColumnIsShownWhenEnabled(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertStringContainsString('LokiCheckout registered', (string)$response->getBody());
    }

    public function testDocsLinkDoesNotExposeTheAdminWindow(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertMatchesRegularExpression(
            '#<a target="_blank" rel="noopener noreferrer" href="https://loki-checkout.com/docs/04-modules/LokiCheckout_CoreAdminhtml">#',
            (string)$response->getBody()
        );
    }

    public function testPageRendersWhenComposerApiIsUnreachable(): void
    {
        $this->_objectManager->addSharedInstance(new FailingComposerApiStub(), ComposerApi::class);
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertSame(200, $response->getHttpResponseCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('LokiCheckout_CoreAdminhtml', $body);
        $this->assertStringContainsString('unknown', $body);
    }

    #[AppIsolation(true)]
    public function testMajorVersionMismatchIsShown(): void
    {
        $this->useModulesWithOutdatedDisabledModule();
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $body = (string)$response->getBody();
        $this->assertStringContainsString('loki-checkout-modules__major-version-warning', $body);
        $this->assertMatchesRegularExpression(
            '/1 module\(s\) have a different major version[^<]*' . OutdatedDisabledModuleStub::MODULE_NAME . '/',
            $body
        );
        $this->assertStringContainsString('loki-checkout-modules__major-warning', $body);
        $this->assertStringContainsString('Major version differs from latest (1.0.0 → 2.0.0)', $body);
        $this->assertMatchesRegularExpression('/module-status-error"[^>]*>\s*2\.0\.0\s*</', $body);
    }

    #[AppIsolation(true)]
    public function testDisabledStatusUsesErrorScope(): void
    {
        $this->useModulesWithOutdatedDisabledModule();
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertMatchesRegularExpression(
            '/class="(?=[^"]*\bmodule-status-error\b)(?=[^"]*__status-error\b)[^"]*">Disabled</',
            (string)$response->getBody()
        );
    }

    public function testPostIsRejected(): void
    {
        /** @var HttpRequest $request */
        $request = $this->getRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertSame(404, $response->getHttpResponseCode());
    }

    public function testCssScopesAreMeaningful(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $body = (string)$response->getBody();
        $this->assertStringNotContainsString('@todo', $body);
        foreach (['table', 'th', 'th-span'] as $scope) {
            $this->assertMatchesRegularExpression(
                '/class="loki-checkout-modules__' . preg_quote($scope, '/') . ' scope-' . preg_quote($scope, '/') . '[ "]/',
                $body,
                'Missing CSS scope "' . $scope . '"'
            );
        }
    }

    private function useModulesWithOutdatedDisabledModule(): void
    {
        $this->_objectManager->configure([
            'preferences' => [Modules::class => ModulesWithOutdatedDisabledModule::class],
        ]);
    }
}
