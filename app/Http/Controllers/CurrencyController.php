<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Currency;
use App\Services\CurrencyService;

class CurrencyController extends Controller
{
    private $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        $this->currencyService = $currencyService;
    }

    /**
     * Get all active currencies
     * GET /api/currencies
     */
    public function index()
    {
        $currencies = $this->currencyService->getActiveCurrencies();

        return response()->json([
            'success' => true,
            'data' => $currencies->map(function ($currency) {
                return [
                    'code' => $currency->code,
                    'name' => $currency->name,
                    'symbol' => $currency->symbol,
                    'exchange_rate' => $currency->exchange_rate,
                    'is_base' => $currency->is_base,
                ];
            })
        ]);
    }

    /**
     * Get base currency
     * GET /api/currencies/base
     */
    public function getBase()
    {
        $base = $this->currencyService->getBaseCurrency();

        return response()->json([
            'success' => true,
            'data' => $base
        ]);
    }

    /**
     * Convert amount between currencies
     * POST /api/currencies/convert
     */
    public function convert(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'from' => 'required|string|size:3',
            'to' => 'required|string|size:3',
        ]);

        try {
            $converted = $this->currencyService->convert(
                $validated['amount'],
                $validated['from'],
                $validated['to']
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'original_amount' => $validated['amount'],
                    'original_currency' => $validated['from'],
                    'converted_amount' => round($converted, 2),
                    'converted_currency' => $validated['to'],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update exchange rate (admin only)
     * PUT /api/currencies/{code}/rate
     */
    public function updateRate($code, Request $request)
    {
        $validated = $request->validate([
            'exchange_rate' => 'required|numeric|min:0.000001',
        ]);

        try {
            $currency = $this->currencyService->updateExchangeRate(
                $code,
                $validated['exchange_rate']
            );

            return response()->json([
                'success' => true,
                'message' => 'Exchange rate updated',
                'data' => $currency
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
