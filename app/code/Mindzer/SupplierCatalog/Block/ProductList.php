<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Block;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Mindzer\SupplierCatalog\Model\Api\ProductProvider;
use Mindzer\SupplierCatalog\Model\Config;
use Psr\Log\LoggerInterface;

class ProductList extends Template
{
    private ?array $products = null;
    private bool $hasLoadError = false;

    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly ProductProvider $productProvider,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    public function getProducts(): array
    {
        if ($this->products !== null) {
            return $this->products;
        }

        if (!$this->isEnabled()) {
            return $this->products = [];
        }

        try {
            return $this->products = $this->productProvider->getProducts();
        } catch (LocalizedException $exception) {
            $this->hasLoadError = true;
            $this->logger->error($exception->getLogMessage());

            return $this->products = [];
        }
    }

    public function hasLoadError(): bool
    {
        $this->getProducts();

        return $this->hasLoadError;
    }

    public function formatPrice(float $price): string
    {
        return (string) $this->priceCurrency->convertAndFormat($price, false);
    }

    public function getProductUrl(array $product): ?string
    {
        if (empty($product['id'])) {
            return null;
        }

        return $this->getUrl('supplier-products/view', ['id' => $product['id']]);
    }
}
