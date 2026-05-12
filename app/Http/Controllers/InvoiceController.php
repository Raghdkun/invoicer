<?php

namespace App\Http\Controllers;

use App\Enums\AdjustmentStatus;
use App\Enums\DiscountType;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Http\Requests\StoreAdjustmentInvoiceRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Adjustment;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\Project;
use App\Services\InvoicePdfRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(\Illuminate\Http\Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $statuses = array_map(fn ($c) => $c->value, InvoiceStatus::cases());

        $invoices = Invoice::query()
            ->with(['project:id,name'])
            ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereHas('project', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            }))
            ->when(in_array($status, $statuses, true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('invoices/index', [
            'invoices' => $invoices,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => InvoiceStatus::options(),
        ]);
    }

    public function create(Project $project): Response
    {
        $this->authorize('create', [Invoice::class, $project]);

        $project->load('categories.features', 'clients:id,name');

        return Inertia::render('invoices/create', [
            'project' => $project,
        ]);
    }

    public function store(StoreInvoiceRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();

        $invoice = DB::transaction(function () use ($data, $project, $request): Invoice {
            $features = Feature::query()
                ->whereIn('id', $data['feature_ids'])
                ->orderBy('category_id')
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            $subtotal = (float) $features->sum('price');

            [$discountAmount, $discountType, $discountValue, $discountLabel] = $this->computeDiscount(
                $data['discount_type'] ?? null,
                $data['discount_value'] ?? null,
                $data['discount_label'] ?? null,
                $subtotal,
            );

            $total = max(0, $subtotal - $discountAmount);
            $year = Carbon::parse($data['issue_date'])->year;

            $invoice = Invoice::create([
                'team_id' => $request->user()->team_id,
                'project_id' => $project->id,
                'number' => Invoice::nextNumberFor($request->user()->team_id, $year),
                'type' => InvoiceType::Initial,
                'status' => InvoiceStatus::Draft,
                'currency' => $project->currency,
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_label' => $discountLabel,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($features->values() as $i => $feature) {
                $invoice->items()->create([
                    'feature_id' => $feature->id,
                    'name_en' => $feature->name_en,
                    'name_ar' => $feature->name_ar,
                    'description_en' => $feature->description_en,
                    'description_ar' => $feature->description_ar,
                    'price' => $feature->price,
                    'quantity' => 1,
                    'position' => $i,
                ]);
            }

            foreach ($data['milestones'] ?? [] as $i => $m) {
                $invoice->milestones()->create([
                    'name' => $m['name'],
                    'amount' => $m['amount'],
                    'due_date' => $m['due_date'] ?? null,
                    'position' => $i,
                ]);
            }

            return $invoice;
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->number} created.");
    }

    /**
     * Bundle one or more proposed adjustments into an immutable adjustment-type
     * invoice. Same line-item snapshot pattern as initial invoices — original
     * features are never mutated.
     */
    public function storeAdjustmentInvoice(
        StoreAdjustmentInvoiceRequest $request,
        Project $project,
    ): RedirectResponse {
        $data = $request->validated();

        $invoice = DB::transaction(function () use ($data, $project, $request): Invoice {
            $adjustments = Adjustment::query()
                ->whereIn('id', $data['adjustment_ids'])
                ->orderBy('created_at')
                ->get();

            $subtotal = (float) $adjustments->sum('price');
            $total = max(0, $subtotal); // negative subtotals are not billable; clamp at 0
            $year = Carbon::parse($data['issue_date'])->year;

            $invoice = Invoice::create([
                'team_id' => $request->user()->team_id,
                'project_id' => $project->id,
                'number' => Invoice::nextNumberFor($request->user()->team_id, $year),
                'type' => InvoiceType::Adjustment,
                'status' => InvoiceStatus::Draft,
                'currency' => $project->currency,
                'subtotal' => $subtotal,
                'discount_type' => null,
                'discount_value' => null,
                'discount_label' => null,
                'discount_amount' => 0,
                'total' => $total,
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($adjustments->values() as $i => $adjustment) {
                $invoice->items()->create([
                    'feature_id' => $adjustment->source_feature_id,
                    'name_en' => $adjustment->name_en,
                    'name_ar' => $adjustment->name_ar,
                    'description_en' => $adjustment->description_en,
                    'description_ar' => $adjustment->description_ar,
                    'price' => $adjustment->price,
                    'quantity' => 1,
                    'position' => $i,
                ]);

                $adjustment->update([
                    'status' => AdjustmentStatus::Invoiced->value,
                    'invoice_id' => $invoice->id,
                ]);
            }

            return $invoice;
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Adjustment invoice {$invoice->number} created.");
    }

    public function show(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $invoice->load(['project:id,name,currency', 'items', 'milestones', 'payments']);

        return Inertia::render('invoices/show', [
            'invoice' => $invoice,
            'paid_amount' => $invoice->paidAmount(),
            'balance' => $invoice->balance(),
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($invoice, $data): void {
            [$discountAmount, $discountType, $discountValue, $discountLabel] = $this->computeDiscount(
                $data['discount_type'] ?? null,
                $data['discount_value'] ?? null,
                $data['discount_label'] ?? null,
                (float) $invoice->subtotal,
            );

            $invoice->update([
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_label' => $discountLabel,
                'discount_amount' => $discountAmount,
                'total' => max(0, (float) $invoice->subtotal - $discountAmount),
            ]);
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice updated.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $this->authorize('delete', $invoice);

        $invoice->delete();

        return redirect()
            ->route('invoices.index')
            ->with('success', 'Draft invoice deleted.');
    }

    public function markSent(Invoice $invoice): RedirectResponse
    {
        $this->authorize('transition', $invoice);

        if ($invoice->status === InvoiceStatus::Draft) {
            $invoice->update(['status' => InvoiceStatus::Sent]);
        }

        return back()->with('success', "Invoice {$invoice->number} marked as sent.");
    }

    public function voidInvoice(Invoice $invoice): RedirectResponse
    {
        $this->authorize('transition', $invoice);

        $invoice->update(['status' => InvoiceStatus::Void]);

        return back()->with('success', "Invoice {$invoice->number} voided.");
    }

    public function pdf(Invoice $invoice, InvoicePdfRenderer $renderer): HttpResponse
    {
        $this->authorize('view', $invoice);

        $contents = $renderer->render($invoice);
        $filename = $renderer->filenameFor($invoice);
        $isPdf = ! config('services.pdf.fake');

        return response($contents, 200, [
            'Content-Type' => $isPdf ? 'application/pdf' : 'text/html; charset=UTF-8',
            'Content-Disposition' => $isPdf
                ? 'inline; filename="'.$filename.'"'
                : 'inline',
        ]);
    }

    /**
     * @return array{0: float, 1: string|null, 2: float|null, 3: string|null}
     */
    private function computeDiscount(?string $type, mixed $value, ?string $label, float $subtotal): array
    {
        if ($type === null || $value === null) {
            return [0.0, null, null, null];
        }

        $value = (float) $value;
        $amount = match ($type) {
            DiscountType::Amount->value => $value,
            DiscountType::Percent->value => round($subtotal * ($value / 100), 2),
            default => 0.0,
        };

        return [(float) $amount, $type, $value, $label];
    }
}
