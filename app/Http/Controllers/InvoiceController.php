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
        \Log::info($invoice);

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
}
