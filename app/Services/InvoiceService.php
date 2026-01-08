<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;

class InvoiceService
{
    public function createInvoice(array $data)
    {
        // Generate invoice number
        $invoiceNumber = 'INV-' . date('Y-m') . '-' . str_pad(
            Invoice::whereYear('created_at', date('Y'))->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );

        // Create invoice
        $invoice = Invoice::create([
            'invoice_number' => $invoiceNumber,
            'user_id' => $data['user_id'],
            'status' => 'draft',
            'tax' => $data['tax'] ?? 0,
            'currency' => $data['currency'] ?? 'USD',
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
            ],
        ];
    }
} 