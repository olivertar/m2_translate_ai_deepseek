<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\TranslateAiDeepSeek\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Orangecat\TranslateAi\Api\TranslatorInterface;

/**
 * DeepSeek Translator Implementation
 */
class Translator implements TranslatorInterface
{
    private const CONFIG_PATH_API_KEY = 'orangecat_translateai/deepseek/api_key';
    private const CONFIG_PATH_ENABLED = 'orangecat_translateai/deepseek/enabled';

    /**
     * @var Client
     */
    private $client;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param Client $client
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Client $client,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->client = $client;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @inheritDoc
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        return $this->client->translate($text, $sourceLocale, $targetLocale);
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'deepseek';
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'DeepSeek';
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        if (!$this->scopeConfig->getValue(
            self::CONFIG_PATH_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        )) {
            return false;
        }

        $apiKey = $this->scopeConfig->getValue(
            self::CONFIG_PATH_API_KEY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
        return !empty($apiKey);
    }

    /**
     * @inheritDoc
     */
    public function validateConfiguration(): array
    {
        $errors = [];

        if (!$this->scopeConfig->getValue(
            self::CONFIG_PATH_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        )) {
            $errors[] = __('DeepSeek translator is not enabled.');
        }

        $apiKey = $this->scopeConfig->getValue(
            self::CONFIG_PATH_API_KEY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
        if (empty($apiKey)) {
            $errors[] = __('DeepSeek API key is not configured.');
        }

        return $errors;
    }
}
