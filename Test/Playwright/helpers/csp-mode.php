<?php declare(strict_types=1);

use Magento\Config\Model\ResourceModel\Config\Data\Collection;
use Magento\Framework\App\Bootstrap;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require 'app/bootstrap.php';

$objectManager = Bootstrap::create((string)getcwd(), $_SERVER)->getObjectManager();
$path = 'csp/mode/storefront_checkout_index_index/report_only';
$value = $_SERVER['argv'][1] ?? null;
if ($value === null) {
    $item = $objectManager->create(Collection::class)
        ->addFieldToFilter('scope', 'default')
        ->addFieldToFilter('scope_id', 0)
        ->addFieldToFilter('path', $path)
        ->getFirstItem();
    echo json_encode($item->getData('value'), JSON_THROW_ON_ERROR);
    exit;
}

$writer = $objectManager->get(WriterInterface::class);
if ($value === '--delete') {
    $writer->delete($path);
} else {
    $writer->save($path, $value);
}
$objectManager->get(TypeListInterface::class)->cleanType('config');
