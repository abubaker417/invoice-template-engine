<?php

namespace App\Services;

use App\Models\Currency;

class CurrencyService
{
    /**
     * Get current exchange rate for a currency
     */
    public function getExchangeRate(string $currencyCode): float
    {
        $currency = Currency::where('code', $currencyCode)->first();
        
        if (!$currency) {
            throw new \Exception("Currency {$currencyCode} not found");
        }

        return $currency->exchange_rate;
    }

    /**
     * Get base currency
     */
    public function getBaseCurrency(): Currency
    {
        $base = Currency::getBase();
        
        if (!$base) {
            throw new \Exception("No base currency set");
        }

        return $base;
    }

    /**
     * Convert amount between currencies
     */
    public function convert(float $amount, string $from, string $to): float
    {
        if ($from === $to) {
            return $amount;
        }

        $fromCurrency = Currency::where('code', $from)->firstOrFail();
        $toCurrency = Currency::where('code', $to)->firstOrFail();

        // Convert to base first, then to target currency
        $baseAmount = $amount / $fromCurrency->exchange_rate;
        return $baseAmount * $toCurrency->exchange_rate;
    }

    /**
     * Get all active currencies
     */
    public function getActiveCurrencies()
    {
        return Currency::active()->orderBy('code')->get();
    }

    /**
     * Update exchange rate for a currency
     */
    public function updateExchangeRate(string $currencyCode, float $rate): Currency
    {
        $currency = Currency::where('code', $currencyCode)->firstOrFail();
        
        if ($currency->is_base) {
            throw new \Exception("Cannot change exchange rate of base currency");
        }

        $currency->update(['exchange_rate' => $rate]);
        
        return $currency;
    }
}