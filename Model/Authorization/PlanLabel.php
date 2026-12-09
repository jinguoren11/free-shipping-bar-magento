<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Model\Authorization;

/**
 * The plan name a merchant sees. The website's internal plan codes (starter, growth, grant ...) are never shown: they map
 * to the public names Free / Basic / Grow / Advanced / Plus (same table as the other GetDropFlow plugins). A code that is
 * not in the table gives '' and the card shows no plan line.
 */
class PlanLabel
{
    private const MAP = [
        'free' => 'Free',
        'grant' => 'Free',
        'starter' => 'Basic',
        'marketplace_starter' => 'Basic',
        'basic' => 'Basic',
        'growth' => 'Grow',
        'grow' => 'Grow',
        'pro' => 'Advanced',
        'advanced' => 'Advanced',
        'business' => 'Plus',
        'plus' => 'Plus',
    ];

    /**
     * English public name of a plan code, or '' when the code is not known.
     *
     * @param string $code
     * @return string
     */
    public static function of(string $code): string
    {
        return self::MAP[strtolower(trim($code))] ?? '';
    }

    /**
     * The name in the admin's language (the texts are in the i18n files), '' when the code is not known.
     *
     * @param string $code
     * @return string
     */
    public static function shown(string $code): string
    {
        switch (self::of($code)) {
            case 'Free':
                return (string) __('Free');
            case 'Basic':
                return (string) __('Basic');
            case 'Grow':
                return (string) __('Grow');
            case 'Advanced':
                return (string) __('Advanced');
            case 'Plus':
                return (string) __('Plus');
            default:
                return '';
        }
    }
}
