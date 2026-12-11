<?php declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Test\Integration\Controller\Adminhtml\Check;

use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\FailingSystemCheckStub;
use LokiCheckout\CoreAdminhtml\Test\Integration\Stub\SystemCheckCollectionWithFailingCheck;
use LokiCheckout\CoreAdminhtml\ViewModel\SystemCheckCollection;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
class IndexTest extends AbstractBackendController
{
    protected $resource = 'LokiCheckout_CoreAdminhtml::check';

    protected $uri = 'backend/loki_checkout/check/index';

    public function testPageRenders(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertSame(200, $response->getHttpResponseCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString('LokiCheckout - System Check', $body);
        $this->assertStringContainsString('loki-system-check', $body);
        $this->assertStringContainsString('Recommendation', $body);
        $this->assertStringContainsString('customer/address/street_lines', $body);
        $this->assertStringContainsString('general/store_information/country_id', $body);
        $this->assertStringContainsString('LokiCheckout_DevTools', $body);
    }

    #[ConfigFixture('customer/address/street_lines', '2', 'store', 'default')]
    #[ConfigFixture('general/store_information/merchant_vat_number', 'NL123456789B01', 'store', 'default')]
    #[ConfigFixture('general/store_information/country_id', 'NL', 'store', 'default')]
    public function testInvalidValueIsMarkedAsError(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertMatchesRegularExpression(
            '/system-check-error">\s*2\s*</',
            (string)$response->getBody()
        );
    }

    #[ConfigFixture('customer/address/street_lines', '3', 'store', 'default')]
    public function testValidValueIsMarkedAsNotice(): void
    {
        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertMatchesRegularExpression(
            '/system-check-notice">\s*3\s*</',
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

    #[AppIsolation(true)]
    public function testFailingSystemCheckIsShownAsError(): void
    {
        $this->_objectManager->configure([
            'preferences' => [SystemCheckCollection::class => SystemCheckCollectionWithFailingCheck::class],
        ]);

        $this->dispatch($this->uri);

        /** @var HttpResponse $response */
        $response = $this->getResponse();
        $this->assertSame(200, $response->getHttpResponseCode());
        $body = (string)$response->getBody();
        $this->assertMatchesRegularExpression('/failing_check\s*<\/div>/', $body);
        $this->assertMatchesRegularExpression('/system-check-error">\s*Error\s*</', $body);
        $this->assertStringNotContainsString(FailingSystemCheckStub::MESSAGE, $body);
        $this->assertStringContainsString('see the logs for details', $body);
        $this->assertStringContainsString('customer/address/street_lines', $body);
    }
}
