<?php
declare(strict_types=1);

namespace LokiCheckout\CoreAdminhtml\Controller\Adminhtml\Modules;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory as ResultPageFactory;

class Index extends Action implements HttpGetActionInterface
{
    const ADMIN_RESOURCE = 'LokiCheckout_CoreAdminhtml::modules';

    public function __construct(
        private readonly ResultPageFactory $resultPageFactory,
        Context $context
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__('LokiCheckout - Module Overview'));
        return $resultPage;
    }
}
