<?php
declare(strict_types=1);

namespace Mindzer\SupplierCatalog\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class Config
{
    public const XML_PATH_ENABLED = 'mindzer_suppliercatalog/general/enabled';
    public const XML_PATH_API_URL = 'mindzer_suppliercatalog/general/api_url';
    public const XML_PATH_TOKEN = 'mindzer_suppliercatalog/general/token';
    public const XML_PATH_PRIVATE_KEY = 'mindzer_suppliercatalog/general/private_key';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            ScopeInterface::SCOPE_STORE,
            (int) $this->storeManager->getStore()->getId()
        );
    }

    public function getApiUrl(): string
    {
        return trim((string) $this->getValue(self::XML_PATH_API_URL));
    }

    public function getToken(): string
    {
        return trim((string) $this->getValue(self::XML_PATH_TOKEN));
    }

    public function getPrivateKey(): string
    {
        return trim((string) $this->getValue(self::XML_PATH_PRIVATE_KEY));
    }

    private function getValue(string $path): mixed
    {
        return $this->scopeConfig->getValue(
            $path,
            ScopeInterface::SCOPE_STORE,
            (int) $this->storeManager->getStore()->getId()
        );
    }
}
