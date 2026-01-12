<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Currency;

class InvoiceService
{
    private $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        $this->currencyService = $currencyService;
    }

    public function createInvoice(array $data)
    {
        // Generate invoice number
        $invoiceNumber = 'INV-' . date('Y-m') . '-' . str_pad(
            Invoice::whereYear('created_at', date('Y'))->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        // Get exchange rate at creation time (FROZEN)
        $currency = $data['currency'] ?? 'USD';
        $exchangeRate = $this->currencyService->getExchangeRate($currency);
        $baseCurrency = $this->currencyService->getBaseCurrency();

        // Create invoice
        $invoice = Invoice::create([
            'invoice_number' => $invoiceNumber,
            'user_id' => $data['user_id'],
            'status' => 'draft',
            'tax' => $data['tax'] ?? 0,
            'currency' => $data['currency'] ?? 'USD',
            'exchange_rate' => $exchangeRate, // FROZEN at creation
            'base_currency' => $baseCurrency->code,
            'issue_date' => $data['issue_date'] ?? now(),
            'due_date' => $data['due_date'] ?? now()->addDays(30),
            'notes' => $data['notes'] ?? null,
        ]);

        // Add items
        foreach ($data['items'] as $item) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'title' => $item['title'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'price' => $item['price'],
            ]);
        }

        // Totals calculated automatically by model

        return $invoice->fresh(['items']);
    }

    public function getInvoiceData(Invoice $invoice)
    {
        return [
            'company' => [
                'name' => config('app.name'),
                'email' => 'billing@company.com',
                'phone' => '+1234567890',
                'address' => '123 Business St, City',
            ],
            'customer' => [
                'name' => $invoice->user->name,
                'email' => $invoice->user->email,
            ],
            'invoice' => [
                'number' => $invoice->invoice_number,
                'issue_date' => $invoice->issue_date,
                'due_date' => $invoice->due_date,
                'status' => $invoice->status,
                'notes' => $invoice->notes,
                'currency' => [
                    'code' => $invoice->currency,
                    'symbol' => $currency->symbol ?? '$',
                    'exchange_rate' => $invoice->exchange_rate,
                ],
                'base_currency' => [
                    'code' => $invoice->base_currency,
                    'symbol' => $baseCurrency->symbol ?? '$',
                ],
            ],
            'items' => $invoice->items->map(function ($item) {
                return [
                    'title' => $item->title,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'price' => number_format($item->price, 2),
                    'total' => number_format($item->total, 2),
                ];
            })->toArray(),
            'totals' => [
                'subtotal' => number_format($invoice->subtotal, 2),
                'tax' => number_format($invoice->tax, 2),
                'total' => number_format($invoice->total, 2),
                'currency' => $invoice->currency,
                'currency_symbol' => $currency->symbol ?? '$',
                // Base currency amounts (for reference)
                'subtotal_base' => number_format($invoice->subtotal_base, 2),
                'tax_base' => number_format($invoice->tax_base, 2),
                'total_base' => number_format($invoice->total_base, 2),
                'base_currency' => $invoice->base_currency,
                'base_currency_symbol' => $baseCurrency->symbol ?? '$',
                'exchange_rate' => $invoice->exchange_rate,
            ],
        ];
    }
} 