<?php
// database/seeders/InvoiceTemplateSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\InvoiceTemplate;

class InvoiceTemplateSeeder extends Seeder
{
    public function run()
    {
        InvoiceTemplate::updateOrCreate(
            ['name' => 'Simple Invoice'],
            [
                'is_active' => true,
                'html_content' => $this->getTemplate()
            ]
        );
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
                    width: 350px;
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
                .currency-note {
                    font-size: 12px;
                    color: #666;
                    font-style: italic;
                    margin-top: 5px;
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
                            {{#description}}
                            <small>{{description}}</small>
                            {{/description}}
                        </td>
                        <td style="text-align: center;">{{quantity}}</td>
                        <td style="text-align: right;">{{invoice.currency.symbol}} {{price}}</td>
                        <td style="text-align: right;">{{invoice.currency.symbol}} {{total}}</td>
                    </tr>
                    {{/items}}
                </tbody>
            </table>

            <div class="total-box">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>{{totals.currency_symbol}} {{totals.subtotal}}</span>
                </div>
                <div class="total-row">
                    <span>Tax:</span>
                    <span>{{totals.currency_symbol}} {{totals.tax}}</span>
                </div>
                <div class="total-row grand-total">
                    <span>Total ({{totals.currency}}):</span>
                    <span>{{totals.currency_symbol}} {{totals.total}}</span>
                </div>
                
                {{#totals.exchange_rate}}
                <div class="currency-note">
                    Exchange Rate: 1 {{totals.base_currency}} = {{totals.exchange_rate}} {{totals.currency}}<br>
                    Equivalent: {{totals.base_currency_symbol}} {{totals.total_base}} {{totals.base_currency}}
                </div>
                {{/totals.exchange_rate}}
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