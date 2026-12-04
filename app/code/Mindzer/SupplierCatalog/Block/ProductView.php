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

class ProductView extends Template
{
    private bool $loaded = false;
    private bool $hasLoadError = false;
    private ?array $product = null;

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

    public function getProduct(): ?array
    {
        if ($this->loaded) {
            return $this->product;
        }

        $this->loaded = true;
        $requestedId = $this->getRequest()->getParam('id');
        if (!$this->isEnabled() || !is_scalar($requestedId) || trim((string) $requestedId) === '') {
            return null;
        }

        try {
            foreach ($this->productProvider->getProducts() as $product) {
                if ((string) ($product['id'] ?? '') === (string) $requestedId) {
                    $this->product = $product;
                    break;
                }
            }
        } catch (LocalizedException $exception) {
            $this->hasLoadError = true;
            $this->logger->error($exception->getLogMessage());
        }

        return $this->product;
    }

    public function hasLoadError(): bool
    {
        $this->getProduct();

        return $this->hasLoadError;
    }

    public function formatPrice(float $price): string
    {
        return (string) $this->priceCurrency->convertAndFormat($price, false);
    }

    public function getListingUrl(): string
    {
        return $this->getUrl('supplier-products');
    }
}
