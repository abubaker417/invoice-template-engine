<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\InvoiceTemplate;

class InvoiceTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        InvoiceTemplate::create([
            'name' => 'Simple Invoice',
            'is_active' => true,
            'html_content' => $this->getTemplate()
        ]);
    }

    private function getTemplate()
    {
        return <<<'HTML'
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 40px;
                    color: #333;
                }
                .header {
                    text-align: center;
                    margin-bottom: 30px;
                    border-bottom: 2px solid #007bff;
                    padding-bottom: 20px;
                }
                .company-name {
                    font-size: 24px;
                    color: #007bff;
                    font-weight: bold;
                }
                .invoice-info {
                    display: table;
                    width: 100%;
                    margin-bottom: 30px;
                }
                .invoice-info > div {
                    display: table-cell;
                    width: 50%;
                }
                .invoice-number {
                    font-size: 20px;
                    font-weight: bold;
                }
                .customer-box {
                    background: #f8f9fa;
                    padding: 15px;
                    margin-bottom: 30px;
                    border-radius: 5px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 30px;
                }
                th {
                    background: #007bff;
                    color: white;
                    padding: 12px;
                    text-align: left;
                }
                td {
                    padding: 12px;
                    border-bottom: 1px solid #ddd;
                }
                .total-box {
                    float: right;
                    width: 300px;
                }
                .total-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 10px 0;
                    border-bottom: 1px solid #ddd;
                }
                .grand-total {
                    font-size: 20px;
                    font-weight: bold;
                    color: #007bff;
                    border-bottom: 3px solid #007bff;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="company-name">{{company.name}}</div>
                <div>{{company.email}} | {{company.phone}}</div>
                <div>{{company.address}}</div>
            </div>

            <div class="invoice-info">
                <div>
                    <div class="invoice-number">INVOICE #{{invoice.number}}</div>
                    <div>Status: {{invoice.status}}</div>
                </div>
                <div style="text-align: right;">
                    <div><strong>Issue Date:</strong> {{invoice.issue_date}}</div>
                    <div><strong>Due Date:</strong> {{invoice.due_date}}</div>
                </div>
            </div>

            <div class="customer-box">
                <strong>Bill To:</strong><br>
                {{customer.name}}<br>
                {{customer.email}}
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th style="text-align: center;">Quantity</th>
                        <th style="text-align: right;">Price</th>
                        <th style="text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    {{#items}}
                    <tr>
                        <td>
                            <strong>{{title}}</strong><br>
                            <small>{{description}}</small>
                        </td>
                        <td style="text-align: center;">{{quantity}}</td>
                        <td style="text-align: right;">{{price}}</td>
                        <td style="text-align: right;">{{total}}</td>
                    </tr>
                    {{/items}}
                </tbody>
            </table>

            <div class="total-box">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>{{totals.subtotal}} {{totals.currency}}</span>
                </div>
                <div class="total-row">
                    <span>Tax:</span>
                    <span>{{totals.tax}} {{totals.currency}}</span>
                </div>
                <div class="total-row grand-total">
                    <span>Total:</span>
                    <span>{{totals.total}} {{totals.currency}}</span>
                </div>
            </div>

            {{#invoice.notes}}
            <div style="clear: both; margin-top: 50px; padding: 20px; background: #fff3cd; border-left: 4px solid #ffc107;">
                <strong>Notes:</strong><br>
                {{invoice.notes}}
            </div>
            {{/invoice.notes}}

            <div style="clear: both; text-align: center; margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; color: #666;">
                Thank you for your business!
            </div>
        </body>
        </html>
        HTML;
    }
}
