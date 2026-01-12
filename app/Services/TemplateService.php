<?php

namespace App\Services;

use App\Models\InvoiceTemplate;
use Mustache_Engine;
use Barryvdh\DomPDF\Facade\Pdf;

class TemplateService
{
    private $mustache;
    private $invoiceService;

    public function __construct(InvoiceService $invoiceService)
    {
        $this->mustache = new Mustache_Engine();
        $this->invoiceService = $invoiceService;
    }

    public function renderInvoice($invoice, $templateId = null)
    {
        // Get template
        if ($templateId) {
            $template = InvoiceTemplate::find($templateId);
        } else {
            $template = InvoiceTemplate::where('is_active', true)->first();
        }

        if (!$template) {
            throw new \Exception('No template found');
        }

        // Get invoice data
        // $invoiceService = new InvoiceService();
        // $data = $invoiceService->getInvoiceData($invoice);
        $data = $this->invoiceService->getInvoiceData($invoice);

        // Render
        return $this->mustache->render($template->html_content, $data);
    }

    public function generatePDF($invoice, $templateId = null)
    {
        $html = $this->renderInvoice($invoice, $templateId);
        
        return Pdf::loadHTML($html)->setPaper('a4');
    }
}