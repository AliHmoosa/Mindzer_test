<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\ViewModel;

use Hyva\Theme\ViewModel\ProductPrice;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Framework\Registry;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mindzer\GiftMessagePlus\Model\Config;

class ProductGiftForm implements ArgumentInterface
{

    public $config;
    public $storeManager;
    public $priceCurrency;
    public $registry;
    public $productPrice;

    public function __construct(
        Config $config,
        StoreManagerInterface $storeManager,
        PriceCurrencyInterface $priceCurrency,
        Registry $registry,
        ProductPrice $productPrice
    ) {
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->priceCurrency = $priceCurrency;
        $this->registry = $registry;
        $this->productPrice = $productPrice;
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled($this->getStoreId());
    }

    public function getMaxLength(): int
    {
        return Config::MAX_MESSAGE_LENGTH;
    }

    public function getFormattedWrapFee(): string
    {
        return (string) $this->priceCurrency->convertAndFormat(
            $this->config->getWrapFee($this->getStoreId()),
            false
        );
    }

    public function getWrapFeeAmount(): float
    {
        return $this->priceCurrency->convert(
            $this->config->getWrapFee($this->getStoreId()),
            $this->storeManager->getStore()
        );
    }

    public function getProductId(): int
    {
        return (int) $this->getProduct()->getId();
    }

    public function getProductPrice(): float
    {
        return $this->productPrice->getPriceValue(FinalPrice::PRICE_CODE, $this->getProduct());
    }

    private function getProduct(): Product
    {
        $product = $this->registry->registry('current_product');
        if (!$product instanceof Product) {
            throw new \LogicException('The current product is not available.');
        }

        return $product;
    }

    private function getStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
