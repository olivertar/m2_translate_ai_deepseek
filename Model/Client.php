<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\TranslateAiDeepSeek\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;
use Orangecat\TranslateAi\Exception\TranslationException;
use Psr\Log\LoggerInterface;

/**
 * HTTP Client for DeepSeek API
 */
class Client
{
    private const API_ENDPOINT = 'https://api.deepseek.com/v1/chat/completions';
    private const CONFIG_PATH_API_KEY = 'orangecat_translateai/deepseek/api_key';
    private const CONFIG_PATH_MODEL = 'orangecat_translateai/deepseek/model';
    private const CONFIG_PATH_TIMEOUT = 'orangecat_translateai/deepseek/timeout';

    /**
     * @var Curl
     */
    private $curl;

    /**
     * @var Json
     */
    private $json;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var EncryptorInterface
     */
    private $encryptor;

    /**
     * @param Curl $curl
     * @param Json $json
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        Curl $curl,
        Json $json,
        ScopeConfigInterface $scopeConfig,
        LoggerInterface $logger,
        EncryptorInterface $encryptor
    ) {
        $this->curl = $curl;
        $this->json = $json;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $logger;
        $this->encryptor = $encryptor;
    }

    /**
     * Send translation request to DeepSeek API
     *
     * @param string $text
     * @param string $sourceLocale
     * @param string $targetLocale
     * @return string
     * @throws TranslationException
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        $apiKey = $this->scopeConfig->getValue(
            self::CONFIG_PATH_API_KEY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
        
        // Decrypt API key if it's encrypted
        if (!empty($apiKey)) {
            $apiKey = $this->encryptor->decrypt($apiKey);
        }
        
        $model = $this->scopeConfig->getValue(
            self::CONFIG_PATH_MODEL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ) ?: 'deepseek-chat';
        $timeout = (int)($this->scopeConfig->getValue(
            self::CONFIG_PATH_TIMEOUT,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ) ?: 30);

        if (empty($apiKey)) {
            throw new TranslationException(__('DeepSeek API key is not configured.'));
        }

        // Convert locale codes to language names
        $sourceLang = $this->getLanguageName($sourceLocale);
        $targetLang = $this->getLanguageName($targetLocale);

        $prompt = sprintf(
            'Translate the following text from %s to %s. Return only the translation without any explanation:\n\n%s',
            $sourceLang,
            $targetLang,
            $text
        );

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a professional translator. Translate accurately and preserve formatting.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => 0.3,
            'max_tokens' => 2000
        ];

        try {
            $this->curl->setOption(CURLOPT_TIMEOUT, $timeout);
            $this->curl->addHeader('Authorization', 'Bearer ' . $apiKey);
            $this->curl->addHeader('Content-Type', 'application/json');

            // Debug logging
            $this->logger->info('DeepSeek API Request', [
                'endpoint' => self::API_ENDPOINT,
                'model' => $model,
                'api_key_length' => strlen($apiKey),
                'api_key_prefix' => substr($apiKey, 0, 10) . '...'
            ]);

            $this->curl->post(self::API_ENDPOINT, $this->json->serialize($payload));

            $response = $this->curl->getBody();
            $statusCode = $this->curl->getStatus();

            if ($statusCode !== 200) {
                $this->logger->error('DeepSeek API error', [
                    'status' => $statusCode,
                    'response' => $response,
                    'endpoint' => self::API_ENDPOINT,
                    'headers' => $this->curl->getHeaders()
                ]);
                throw new TranslationException(
                    __('DeepSeek API returned error: %1 - %2', $statusCode, $response)
                );
            }

            $result = $this->json->unserialize($response);

            if (!isset($result['choices'][0]['message']['content'])) {
                throw new TranslationException(__('Invalid response from DeepSeek API.'));
            }

            return trim($result['choices'][0]['message']['content']);

        } catch (\Exception $e) {
            $this->logger->error('DeepSeek translation failed', [
                'exception' => $e->getMessage()
            ]);

            if ($e instanceof TranslationException) {
                throw $e;
            }

            throw new TranslationException(
                __('Failed to translate text: %1', $e->getMessage())
            );
        }
    }

    /**
     * Convert locale code to language name
     *
     * @param string $locale
     * @return string
     */
    private function getLanguageName(string $locale): string
    {
        $map = [
            'en_US' => 'English',
            'es_ES' => 'Spanish',
            'fr_FR' => 'French',
            'de_DE' => 'German',
            'it_IT' => 'Italian',
            'pt_BR' => 'Portuguese',
            'pt_PT' => 'Portuguese',
            'nl_NL' => 'Dutch',
            'ru_RU' => 'Russian',
            'zh_CN' => 'Chinese',
            'ja_JP' => 'Japanese',
            'ko_KR' => 'Korean',
            'ar_SA' => 'Arabic',
        ];

        // Try exact match first
        if (isset($map[$locale])) {
            return $map[$locale];
        }

        // Try language part only
        $parts = explode('_', $locale);
        $langCode = $parts[0];

        foreach ($map as $key => $value) {
            if (strpos($key, $langCode . '_') === 0) {
                return $value;
            }
        }

        // Fallback to locale code itself
        return $locale;
    }
}
