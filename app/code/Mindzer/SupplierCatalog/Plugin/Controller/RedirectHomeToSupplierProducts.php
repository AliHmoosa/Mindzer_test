<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Plugin\Controller;

use Magento\Cms\Controller\Index\Index;
use Magento\Framework\Controller\Result\RedirectFactory;

class RedirectHomeToSupplierProducts
{
    public function __construct(
        private readonly RedirectFactory $redirectFactory
    ) {
    }

    public function aroundExecute(Index $subject, callable $proceed)
    {
        return $this->redirectFactory->create()->setPath('supplier-products');
    }
}
