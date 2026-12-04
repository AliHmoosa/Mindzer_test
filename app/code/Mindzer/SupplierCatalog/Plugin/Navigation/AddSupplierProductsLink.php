<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Plugin\Navigation;

use Hyva\Theme\Service\Navigation;
use Magento\Framework\Data\Tree\Node;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;

class AddSupplierProductsLink
{
    private const NODE_ID = 'supplier-products-0';

    public function __construct(
        private readonly RequestInterface $request,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    public function afterGetMenuTree(Navigation $subject, Node $menu): Node
    {
        if ($menu->getChildren()->offsetExists(self::NODE_ID)) {
            return $menu;
        }

        $menu->addChild(new Node(
            [
                'id' => self::NODE_ID,
                'name' => __('Supplier Products'),
                'url' => $this->urlBuilder->getUrl('supplier-products'),
                'is_active' => $this->request->getRouteName() === 'mindzer_suppliercatalog',
                'is_parent_active' => true,
                'is_category' => false,
            ],
            'id',
            $menu->getTree(),
            $menu
        ));

        return $menu;
    }
}
