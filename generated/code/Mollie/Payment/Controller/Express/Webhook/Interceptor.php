<?php
namespace Mollie\Payment\Controller\Express\Webhook;

/**
 * Interceptor class for @see \Mollie\Payment\Controller\Express\Webhook
 */
class Interceptor extends \Mollie\Payment\Controller\Express\Webhook implements \Magento\Framework\Interception\InterceptorInterface
{
    use \Magento\Framework\Interception\Interceptor;

    public function __construct(\Magento\Framework\App\RequestInterface $request, \Magento\Framework\Controller\Result\Raw $response, \Magento\Quote\Api\CartRepositoryInterface $cartRepository, \Mollie\Payment\Config $config, \Mollie\Payment\Service\Mollie\Wrapper\GetExpressPayment $getExpressPayment, \Mollie\Payment\Model\Mollie $mollieModel, \Mollie\Payment\Service\LockService $lockService, \Mollie\Payment\Service\Mollie\Order\ConvertComponentsPaymentToOrder $convertComponentPaymentToOrder, \Mollie\Payment\Service\Mollie\Order\GetOrderByTransactionId $getOrderByTransactionId, \Mollie\Payment\Service\Mollie\Express\ProductQuote $productQuote, \Mollie\Payment\Service\Mollie\Express\ProductPaymentToken $productPaymentToken, \Magento\Store\Model\StoreManagerInterface $storeManager)
    {
        $this->___init();
        parent::__construct($request, $response, $cartRepository, $config, $getExpressPayment, $mollieModel, $lockService, $convertComponentPaymentToOrder, $getOrderByTransactionId, $productQuote, $productPaymentToken, $storeManager);
    }

    /**
     * {@inheritdoc}
     */
    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $pluginInfo = $this->pluginList->getNext($this->subjectType, 'execute');
        return $pluginInfo ? $this->___callPlugins('execute', func_get_args(), $pluginInfo) : parent::execute();
    }
}
