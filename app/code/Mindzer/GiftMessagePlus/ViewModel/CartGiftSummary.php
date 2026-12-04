<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\ViewModel;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Mindzer\GiftMessagePlus\Model\Config;

class CartGiftSummary implements ArgumentInterface
{
    public $checkoutSession;
    public $config;
    public $priceCurrency;

    public function __construct(
        CheckoutSession $checkoutSession,
        Config $config,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->config = $config;
        $this->priceCurrency = $priceCurrency;
    }

    public function getGiftItems(): array
    {
        $quote = $this->checkoutSession->getQuote();
        if (!$this->config->isEnabled((int) $quote->getStoreId())) {
            return [];
        }

        $rows = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $message = (string) $item->getData('mindzer_gift_message');
            $wrap = (int) $item->getData('mindzer_gift_wrap') === 1;
            if ($message === '' && !$wrap) {
                continue;
            }
            $rows[] = [
                'name' => (string) $item->getName(),
                'message' => $message,
                'wrap' => $wrap,
            ];
        }

        return $rows;
    }

    public function getWrappedItemPriceBreakdown(AbstractItem $item): ?array
    {
        $quote = $item->getQuote();
        if (!$quote
            || !$this->config->isEnabled((int) $quote->getStoreId())
            || (int) $item->getData('mindzer_gift_wrap') !== 1
        ) {
            return null;
        }

        $qty = (float) $item->getQty();
        $productUnitPrice = (float) $item->getCalculationPrice();
        $wrapUnitPrice = $this->priceCurrency->convert(
            $this->config->getWrapFee((int) $quote->getStoreId()),
            $quote->getStore()
        );
        $productRowTotal = (float) $item->getRowTotal();

        return [
            'qty' => $qty,
            'product_unit' => $productUnitPrice,
            'wrap_unit' => $wrapUnitPrice,
            'unit_total' => $productUnitPrice + $wrapUnitPrice,
            'row_total' => $productRowTotal + ($wrapUnitPrice * $qty),
        ];
    }
}
