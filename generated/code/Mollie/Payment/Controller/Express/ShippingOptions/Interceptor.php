<?php
namespace Mollie\Payment\Controller\Express\ShippingOptions;

/**
 * Interceptor class for @see \Mollie\Payment\Controller\Express\ShippingOptions
 */
class Interceptor extends \Mollie\Payment\Controller\Express\ShippingOptions implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Framework\App\RequestInterface $request, \Magento\Framework\Controller\Result\JsonFactory $jsonFactory, \Magento\Quote\Api\CartRepositoryInterface $cartRepository, \Mollie\Payment\Service\Mollie\Express\ShippingOptionsForAddress $shippingOptionsForAddress, \Mollie\Payment\Config $config, \Mollie\Payment\Service\Mollie\MollieApiClient $mollieApiClient, \Mollie\Payment\Service\Mollie\Express\ProductQuote $productQuote, \Magento\Store\Model\StoreManagerInterface $storeManager)
    {
        $this->___init();
        parent::__construct($request, $jsonFactory, $cartRepository, $shippingOptionsForAddress, $config, $mollieApiClient, $productQuote, $storeManager);
    }

    /**
     * {@inheritdoc}
     */
    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'execute');
        return $pluginInfo ? $this->___callPlugins('execute', func_get_args(), $pluginInfo) : parent::execute();
    }
}
