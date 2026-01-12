<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'status',
        'subtotal',
        'tax',
        'total',
        'amount_paid',
        'currency',
        'exchange_rate',
        'subtotal_base',
        'tax_base',
        'total_base',
        'base_currency',
        'issue_date',
        'due_date',
        'sent_at',
        'paid_at',
        'cancelled_at',
        'refunded_at',
        'payment_method',
        'payment_reference',
        'notes'
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'exchange_rate' => 'decimal:6',
        'subtotal_base' => 'decimal:2',
        'tax_base' => 'decimal:2',
        'total_base' => 'decimal:2',
    ];

    // Relationships
    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function currencyModel()
    {
        return $this->belongsTo(Currency::class, 'currency', 'code');
    }

    // Calculate totals (with currency conversion)
    public function calculateTotals()
    {
        $this->subtotal = $this->items->sum('total');
        $this->total = $this->subtotal + $this->tax;
        
        // Convert to base currency
        $this->subtotal_base = $this->subtotal / $this->exchange_rate;
        $this->tax_base = $this->tax / $this->exchange_rate;
        $this->total_base = $this->total / $this->exchange_rate;
        
        $this->save();
    }

    // Get formatted amount in invoice currency
    public function getFormattedTotal()
    {
        $currency = Currency::where('code', $this->currency)->first();
        return $currency ? $currency->format($this->total) : $this->total;
    }

    // Get formatted amount in base currency
    public function getFormattedTotalBase()
    {
        $currency = Currency::getBase();
        return $currency ? $currency->format($this->total_base) : $this->total_base;
    }

    // ==========================================
    // STATUS CHECK METHODS
    // ==========================================

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'overdue';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }

    // ==========================================
    // PERMISSION CHECK METHODS
    // ==========================================

    public function canBeEdited(): bool
    {
        return $this->isDraft();
    }

    public function canBeDeleted(): bool
    {
        return $this->isDraft();
    }

    public function canBeSent(): bool
    {
        return $this->isDraft();
    }

    public function canBePaid(): bool
    {
        return in_array($this->status, ['sent', 'overdue']);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'sent', 'overdue']);
    }

    public function canBeRefunded(): bool
    {
        return $this->isPaid();
    }

    // ==========================================
    // STATUS TRANSITION METHODS
    // ==========================================

    public function markAsSent(): void
    {
        if (!$this->canBeSent()) {
            throw new \Exception("Invoice cannot be sent from {$this->status} status");
        }

        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
            'issue_date' => $this->issue_date ?? now(),
        ]);
    }

    public function markAsPaid(
        float $amount = null, 
        string $paymentMethod = null,
        string $paymentReference = null
    ): void {
        if (!$this->canBePaid()) {
            throw new \Exception("Invoice cannot be marked as paid from {$this->status} status");
        }

        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
            'amount_paid' => $amount ?? $this->total,
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentReference,
        ]);
    }

    public function markAsCancelled(string $reason = null): void
    {
        if (!$this->canBeCancelled()) {
            throw new \Exception("Invoice cannot be cancelled from {$this->status} status");
        }

        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'notes' => $this->notes . "\n\nCancelled: " . ($reason ?? 'No reason provided'),
        ]);
    }

    public function markAsRefunded(
        float $amount = null,
        string $reason = null
    ): void {
        if (!$this->canBeRefunded()) {
            throw new \Exception("Invoice cannot be refunded from {$this->status} status");
        }

        $this->update([
            'status' => 'refunded',
            'refunded_at' => now(),
            'amount_paid' => 0,
            'notes' => $this->notes . "\n\nRefunded: " . ($reason ?? 'No reason provided'),
        ]);
    }

    public function checkAndMarkOverdue(): void
    {
        if ($this->isSent() && $this->due_date && $this->due_date->isPast()) {
            $this->update(['status' => 'overdue']);
        }
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', ['sent', 'overdue']);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', ['cancelled', 'refunded']);
    }
}
