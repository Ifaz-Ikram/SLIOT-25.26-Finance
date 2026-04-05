<?php

namespace App\Models\Traits;

/**
 * Trait for formatting money amounts stored as cents.
 *
 * Money is stored as integer cents in LKR (e.g., Rs 1,234.56 => 123456).
 * This trait provides helper methods for formatting.
 */
trait HasMoneyAccessors
{
    /**
     * Format cents to LKR string (e.g., 123456 => "Rs1,234.56").
     */
    public function formatMoney(?int $cents): string
    {
        if ($cents === null) {
            return 'Rs0.00';
        }

        $rupees = $cents / 100;

        return 'Rs'.number_format($rupees, 2, '.', ',');
    }

    /**
     * Format cents to plain decimal (e.g., 123456 => "1234.56").
     */
    public function formatMoneyDecimal(?int $cents): string
    {
        if ($cents === null) {
            return '0.00';
        }

        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Parse a rupee string to cents (e.g., "1234.56" => 123456).
     */
    public static function parseToCents(string|float|int $amount): int
    {
        if (is_string($amount)) {
            // Remove Rs prefix and commas
            $amount = preg_replace('/[Rs,\s]/', '', $amount);
        }

        return (int) round((float) $amount * 100);
    }
}
