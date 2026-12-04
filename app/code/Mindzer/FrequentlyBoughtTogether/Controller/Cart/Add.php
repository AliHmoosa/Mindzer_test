<?php

declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\Controller\Cart;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Checkout\Model\AddProductToCart;
use Magento\Checkout\Model\Cart;
use Magento\Checkout\Model\Cart\RequestQuantityProcessor;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filter\LocalizedToNormalized;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class Add implements HttpPostActionInterface
{
    /**
     * @param \Magento\Framework\App\RequestInterface $request
     * @param FormKeyValidator $formKeyValidator
     * @param ProductRepositoryInterface $productRepository
     * @param StoreManagerInterface $storeManager
     * @param Cart $cart
     * @param AddProductToCart $addProductToCart
     * @param RequestQuantityProcessor $quantityProcessor
     * @param ResolverInterface $localeResolver
     * @param Visibility $productVisibility
     * @param JsonFactory $resultJsonFactory
     * @param ManagerInterface $eventManager
     * @param \Magento\Framework\App\ResponseInterface $response
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly \Magento\Framework\App\RequestInterface $request,
        private readonly FormKeyValidator $formKeyValidator,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly Cart $cart,
        private readonly AddProductToCart $addProductToCart,
        private readonly RequestQuantityProcessor $quantityProcessor,
        private readonly ResolverInterface $localeResolver,
        private readonly Visibility $productVisibility,
        private readonly JsonFactory $resultJsonFactory,
        private readonly ManagerInterface $eventManager,
        private readonly \Magento\Framework\App\ResponseInterface $response,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Add the product and validated related products to the current quote.
     *
     * @return Json
     */
    public function execute(): Json
    {
        if (!$this->formKeyValidator->validate($this->request)) {
            return $this->error(
                (string) __('Your session has expired. Please refresh the page and try again.'),
                400
            );
        }

        $params = $this->request->getParams();
        $productId = (int) ($params['product'] ?? 0);
        if ($productId < 1) {
            return $this->error((string) __('The product could not be added to your cart.'), 400);
        }

        try {
            if (isset($params['qty'])) {
                $filter = new LocalizedToNormalized(['locale' => $this->localeResolver->getLocale()]);
                $params['qty'] = $filter->filter($this->quantityProcessor->prepareQuantity($params['qty']));
            }

            $product = $this->productRepository->getById(
                $productId,
                false,
                (int) $this->storeManager->getStore()->getId()
            );
            $relatedIds = $this->getRelatedIds($params['related_product'] ?? '');
            if ($relatedIds === null
                || count($relatedIds) > 3
                || !$this->areRelatedProductsAllowed($product, $relatedIds)
            ) {
                return $this->error(
                    (string) __('One or more selected related products are unavailable.'),
                    400
                );
            }

            $this->addProductToCart->execute($this->cart, $product, $params, $relatedIds);
            $this->eventManager->dispatch(
                'checkout_cart_add_product_complete',
                ['product' => $product, 'request' => $this->request, 'response' => $this->response]
            );

            return $this->resultJsonFactory->create()->setData(['success' => true]);
        } catch (LocalizedException $exception) {
            return $this->error($exception->getMessage(), 400);
        } catch (Throwable $exception) {
            $this->logger->critical($exception->getMessage(), ['exception' => $exception]);
            return $this->error((string) __('We can\'t add this bundle to your shopping cart right now.'), 500);
        }
    }

    /**
     * Parse the comma-separated related product IDs from the form.
     *
     * @param mixed $value
     * @return int[]|null
     */
    private function getRelatedIds(mixed $value): ?array
    {
        if (is_string($value)) {
            $values = explode(',', $value);
        } elseif (is_array($value)) {
            $values = $value;
        } else {
            return null;
        }

        $ids = [];
        foreach ($values as $item) {
            if (!is_scalar($item)) {
                return null;
            }
            $item = trim((string) $item);
            if ($item === '') {
                continue;
            }
            if (!ctype_digit($item) || (int) $item < 1) {
                return null;
            }
            $ids[] = (int) $item;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Ensure selected products are eligible products linked to the main product.
     *
     * @param Product $product
     * @param int[] $relatedIds
     * @return bool
     */
    private function areRelatedProductsAllowed(Product $product, array $relatedIds): bool
    {
        if ($relatedIds === []) {
            return true;
        }

        $collection = $product->getRelatedProductCollection()
            ->addAttributeToSelect('required_options')
            ->addStoreFilter()
            ->setVisibility($this->productVisibility->getVisibleInCatalogIds());

        $allowedIds = [];
        foreach ($collection as $relatedProduct) {
            if (!$relatedProduct->isComposite()
                && $relatedProduct->isSalable()
                && !$relatedProduct->getRequiredOptions()
            ) {
                $allowedIds[] = (int) $relatedProduct->getId();
            }
        }

        return array_diff($relatedIds, $allowedIds) === [];
    }

    /**
     * Create an error response for the AJAX cart request.
     *
     * @param string $message
     * @param int $statusCode
     * @return Json
     */
    private function error(string $message, int $statusCode): Json
    {
        return $this->resultJsonFactory->create()
            ->setHttpResponseCode($statusCode)
            ->setData(['success' => false, 'error_message' => $message]);
    }
}
