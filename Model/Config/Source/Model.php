<?php
/**
 * Copyright © Orangecat. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types=1);

namespace Orangecat\TranslateAiDeepSeek\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Source model for DeepSeek models dropdown
 */
class Model implements OptionSourceInterface
{
    /**
     * Get options for model dropdown
     *
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'deepseek-chat', 'label' => __('DeepSeek Chat (Recommended)')],
            ['value' => 'deepseek-reasoner', 'label' => __('DeepSeek Reasoner')],
        ];
    }
}
