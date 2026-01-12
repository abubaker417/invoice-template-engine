<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\TemplateService;
use App\Http\Requests\StoreInvoiceRequest;

class InvoiceController extends Controller
{
    private $invoiceService;
    private $templateService;

    public function __construct(InvoiceService $invoiceService, TemplateService $templateService)
    {
        $this->invoiceService = $invoiceService;
        $this->templateService = $templateService;
    }

    // GET /api/invoices - List all invoices
    public function index(Request $request)
    {
        $invoices = Invoice::with('items')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $invoices
        ]);
    }

    // POST /api/invoices - Create invoice
    public function store(StoreInvoiceRequest $request)
    {        
        $validated = $request->validated();

        $validated['user_id'] = $request->user()->id;

        $invoice = $this->invoiceService->createInvoice($validated);
        // \Log::info($invoice);

        return response()->json([
            'success' => true,
            'message' => 'Invoice created',
            'data' => $invoice
        ], 201);
    }

    // GET /api/invoices/{id} - Get single invoice
    public function show($id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);
        \Log::info($invoice);

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $invoice
        ]);
    }

    // GET /api/invoices/{id}/render - Render HTML
    public function render($id, Request $request)
    {
        $invoice = Invoice::with('items', 'user')->findOrFail($id);        

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $html = $this->templateService->renderInvoice(
            $invoice,
            $request->input('template_id')
        );

        return response()->json([
            'success' => true,
            'data' => [
                'html' => $html
            ]
        ]);
    }

    // GET /api/invoices/{id}/pdf - Generate PDF
    public function pdf($id, Request $request)
    {
        $invoice = Invoice::with('items', 'user')->findOrFail($id);

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $pdf = $this->templateService->generatePDF(
            $invoice,
            $request->input('template_id')
        );

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }

    /**
     * Download PDF directly (no storage)
     * GET /api/invoices/{id}/download
     */
    public function download($id)
    {
        $invoice = Invoice::with('items', 'user')->findOrFail($id);

        // // Check ownership
        // if ($invoice->user_id !== auth()->user()->id) {
        //     return response()->json(['error' => 'Unauthorized'], 403);
        // }

        // Generate PDF and download immediately
        $pdf = $this->templateService->generatePDF($invoice);
        
        return $pdf->download("invoice-{$invoice->invoice_number}.pdf");
    }

    /**
     * View PDF in browser (for web frontend)
     * GET /api/invoices/{id}/view-pdf
     */
    public function viewPdf($id)
    {
        $invoice = Invoice::with('items', 'user')->findOrFail($id);

        if ($invoice->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        // Stream PDF to browser (opens in browser instead of downloading)
        $pdf = $this->templateService->generatePDF($invoice);
        
        return $pdf->stream("invoice-{$invoice->invoice_number}.pdf");
    }

    /**
     * Send invoice (mark as sent)
     * POST /api/invoices/{id}/send
     */
    public function send($id)
    {
        $invoice = Invoice::findOrFail($id);

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $invoice->markAsSent();
      
            // TODO: Send email notification here
            // Mail::to($invoice->user->email)->send(new InvoiceSent($invoice));

            return response()->json([
                'success' => true,
                'message' => 'Invoice sent successfully',
                'data' => $invoice
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Mark invoice as paid
     * POST /api/invoices/{id}/mark-paid
     */
    public function markPaid($id, Request $request)
    {
        $invoice = Invoice::findOrFail($id);

        // Check ownership (in real app, only admin can mark as paid)
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:50',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        try {
            $invoice->markAsPaid(
                $validated['amount'] ?? null,
                $validated['payment_method'] ?? null,
                $validated['payment_reference'] ?? null
            );

            // TODO: Send payment confirmation email
            // Mail::to($invoice->user->email)->send(new PaymentReceived($invoice));

            return response()->json([
                'success' => true,
                'message' => 'Invoice marked as paid',
                'data' => $invoice
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cancel invoice
     * POST /api/invoices/{id}/cancel
     */
    public function cancel($id, Request $request)
    {
        $invoice = Invoice::findOrFail($id);

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $invoice->markAsCancelled($validated['reason'] ?? null);

            return response()->json([
                'success' => true,
                'message' => 'Invoice cancelled',
                'data' => $invoice
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Refund invoice
     * POST /api/invoices/{id}/refund
     */
    public function refund($id, Request $request)
    {
        $invoice = Invoice::findOrFail($id);

        // Check ownership (in real app, only admin can refund)
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $invoice->markAsRefunded(
                $validated['amount'] ?? null,
                $validated['reason'] ?? null
            );

            // TODO: Process refund and send email

            return response()->json([
                'success' => true,
                'message' => 'Invoice refunded',
                'data' => $invoice
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update invoice (only if draft)
     * PUT /api/invoices/{id}
     */
    public function update($id, Request $request)
    {
        $invoice = Invoice::with('items')->findOrFail($id);

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Check if can be edited
        if (!$invoice->canBeEdited()) {
            return response()->json([
                'success' => false,
                'message' => "Cannot edit invoice with status: {$invoice->status}"
            ], 400);
        }

        $validated = $request->validate([
            'tax' => 'nullable|numeric',
            'currency' => 'nullable|string|size:3',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'items' => 'sometimes|array|min:1',
            'items.*.title' => 'required_with:items|string',
            'items.*.description' => 'nullable|string',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.price' => 'required_with:items|numeric|min:0',
        ]);
        // $validated = $request->validated();

        try {
            // Update invoice fields
            $invoice->update([
                'tax' => $validated['tax'] ?? $invoice->tax,
                'currency' => $validated['currency'] ?? $invoice->currency,
                'due_date' => $validated['due_date'] ?? $invoice->due_date,
                'notes' => $validated['notes'] ?? $invoice->notes,
            ]);

            // Update items if provided
            if (isset($validated['items'])) {
                $invoice->items()->delete();
                
                foreach ($validated['items'] as $item) {
                    $invoice->items()->create([
                        'title' => $item['title'],
                        'description' => $item['description'] ?? null,
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Invoice updated',
                'data' => $invoice->fresh(['items'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Delete invoice (only if draft)
     * DELETE /api/invoices/{id}
     */
    public function destroy($id)
    {
        $invoice = Invoice::findOrFail($id);

        // Check ownership
        if ($invoice->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Check if can be deleted
        if (!$invoice->canBeDeleted()) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete invoice with status: {$invoice->status}"
            ], 400);
        }

        $invoice->delete();

        return response()->json([
            'success' => true,
            'message' => 'Invoice deleted'
        ]);
    }
}
