<?php
declare(strict_types=1);

namespace Mindzer\GiftMessagePlus\Plugin\Checkout\Cart;

use Magento\Checkout\Block\Cart\Item\Renderer;

class ItemRendererPlugin
{
    public function afterGetProductAdditionalInformationBlock(Renderer $subject, $result)
    {
        return $result ?: $subject->getLayout()->getBlock('mindzer.gift.item.price.breakdown');
    }
}
