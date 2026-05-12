<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $now = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();

        // Outstanding = sum(total) of sent/partial invoices minus payments received against them.
        // Single subquery on the payments side avoids materializing an ID list per request.
        $outstandingTotal = (float) Invoice::query()
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Partial])
            ->sum('total');
        $outstandingPaid = (float) Payment::query()
            ->whereHas('invoice', fn ($q) => $q->whereIn(
                'status',
                [InvoiceStatus::Sent->value, InvoiceStatus::Partial->value],
            ))
            ->sum('amount');
        $outstandingBalance = max(0.0, $outstandingTotal - $outstandingPaid);

        $paidThisMonth = (float) Payment::query()
            ->where('paid_at', '>=', $monthStart)
            ->sum('amount');

        $kpis = [
            'outstanding_balance' => $outstandingBalance,
            'paid_this_month' => $paidThisMonth,
            'active_projects' => Project::query()->count(),
            'clients' => Client::query()->count(),
            'pending_contracts' => Contract::query()
                ->whereIn('status', [ContractStatus::Sent, ContractStatus::PartiallySigned])
                ->count(),
            'draft_invoices' => Invoice::query()
                ->where('status', InvoiceStatus::Draft)
                ->count(),
        ];

        $recentInvoices = Invoice::query()
            ->with('project:id,name')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'number', 'project_id', 'status', 'currency', 'total', 'issue_date']);

        $recentContracts = Contract::query()
            ->with('project:id,name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'title', 'project_id', 'status', 'version', 'created_at']);

        return Inertia::render('dashboard', [
            'kpis' => $kpis,
            'recent_invoices' => $recentInvoices,
            'recent_contracts' => $recentContracts,
        ]);
    }
}
