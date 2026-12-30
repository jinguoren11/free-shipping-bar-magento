<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model;

/**
 * Builds the customer facing text. Admin overrides win, otherwise the translated built-in text is used.
 */
class MessageBuilder
{
    /**
     * Builds the text for one cart state, using the admin text when there is one.
     *
     * @param string $state One of ProgressCalculator::STATE_*
     * @param string $override Admin text for this state (may be empty)
     * @param string $amount Formatted amount still missing
     * @param string $threshold Formatted threshold
     * @param bool $neutralReached True when the threshold does not make shipping free in this store (the GetDropFlow
     *                             core carrier is on and "I pay the shipping" is not Yes): the built-in reached text
     *                             then does not promise free shipping. An admin text is never replaced.
     * @return string
     */
    public function build(
        string $state,
        string $override,
        string $amount,
        string $threshold,
        bool $neutralReached = false
    ): string
    {
        $override = trim($override);
        if ($override !== '') {
            return str_replace(['{{amount}}', '{{threshold}}'], [$amount, $threshold], $override);
        }
        switch ($state) {
            case ProgressCalculator::STATE_DONE:
                if ($neutralReached) {
                    return (string) __('You have reached the minimum order amount. Shipping is calculated at checkout.');
                }
                return (string) __('Congratulations! You have free shipping.');
            case ProgressCalculator::STATE_EMPTY:
                return (string) __('Free shipping on orders over %1', $threshold);
            default:
                return (string) __('Add %1 more to get free shipping!', $amount);
        }
    }
}
