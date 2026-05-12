<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use App\Enums\DiscountType;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'team_id',
    'project_id',
    'number',
    'type',
    'status',
    'currency',
    'subtotal',
    'discount_type',
    'discount_value',
    'discount_label',
    'discount_amount',
    'total',
    'issue_date',
    'due_date',
    'notes',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BelongsToTeam, HasFactory;

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'discount_type' => DiscountType::class,
            'subtotal' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'issue_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position')->orderBy('id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('position')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_at');
    }

    public function paidAmount(): float
    {
        return (float) $this->payments->sum('amount');
    }

    public function balance(): float
    {
        return (float) $this->total - $this->paidAmount();
    }

    public function isEditable(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    /**
     * Reserve the next per-team-per-year invoice number ("INV-YYYY-NNN").
     * Caller is responsible for wrapping the surrounding write in a
     * transaction; the lock here only protects this read.
     */
    public static function nextNumberFor(int $teamId, int $year): string
    {
        $prefix = sprintf('INV-%d-', $year);

        $last = DB::table('invoices')
            ->where('team_id', $teamId)
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $next = 1;
        if ($last !== null) {
            $tail = (int) substr($last, strlen($prefix));
            $next = $tail + 1;
        }

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Recompute payment-derived status. Call after a payment changes.
     * Void invoices stay void; Draft stays Draft until explicitly sent.
     */
    public function recomputeStatusFromPayments(): void
    {
        if (in_array($this->status, [InvoiceStatus::Draft, InvoiceStatus::Void], true)) {
            return;
        }

        $paid = $this->paidAmount();
        $total = (float) $this->total;

        $this->status = match (true) {
            $paid <= 0 => InvoiceStatus::Sent,
            $paid + 0.001 >= $total => InvoiceStatus::Paid,
            default => InvoiceStatus::Partial,
        };

        $this->save();
    }
}
