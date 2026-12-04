<?php

declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\Block;

use Magento\Catalog\Block\Product\ProductList\Related;
use Magento\Catalog\Model\Product;

/**
 * Provides addable related products for the Frequently Bought Together block.
 */
class ProductList extends Related
{
    /**
     * @var Product[]|null
     */
    private ?array $frequentlyBoughtProducts = null;

    /**
     * Return a random selection of up to three addable related products.
     *
     * @return Product[]
     */
    public function getFrequentlyBoughtProducts(): array
    {
        if ($this->frequentlyBoughtProducts !== null) {
            return $this->frequentlyBoughtProducts;
        }

        $products = array_values(array_filter(
            $this->getItems()->getItems(),
            static fn (Product $product): bool =>
                !$product->isComposite() && $product->isSalable() && !$product->getRequiredOptions()
        ));

        shuffle($products);
        $this->frequentlyBoughtProducts = array_slice($products, 0, 3);

        return $this->frequentlyBoughtProducts;
    }
}
