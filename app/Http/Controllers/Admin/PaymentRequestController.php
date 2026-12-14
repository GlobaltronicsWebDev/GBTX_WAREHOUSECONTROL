<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use App\Models\PurchaseOrder;
use App\Support\ProcurementWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentRequestController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        return view('admin.procurement.payment-requests.index', [
            'payments' => PaymentRequest::query()
                ->with('purchaseOrder')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('number', 'like', "%{$search}%")
                            ->orWhere('payee', 'like', "%{$search}%")
                            ->orWhere('purpose', 'like', "%{$search}%")
                            ->orWhereHas('purchaseOrder', fn ($query) => $query->where('number', 'like', "%{$search}%"));
                    });
                })
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $orders = $this->payableOrders();
        $selected = $orders->firstWhere('id', (int) $request->query('purchase_order'));
        $document = new PaymentRequest([
            'purchase_order_id' => $selected?->id,
            'payee' => $selected?->supplier_name,
            'amount' => $selected ? number_format($selected->balance(), 2, '.', '') : null,
            'due_date' => now()->toDateString(),
            'purpose' => $selected ? 'Payment for '.$selected->number : null,
        ]);

        return view('admin.procurement.payment-requests.form', [
            'document' => $document,
            'orders' => $orders,
        ]);
    }

    public function store(Request $request, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->createPaymentRequest($this->validated($request), $request->user());

        return redirect()->route('admin.procurement.payment-requests.show', $document)
            ->with('status', "Payment request {$document->number} saved as a draft.");
    }

    public function show(PaymentRequest $paymentRequest): View
    {
        return view('admin.procurement.payment-requests.show', [
            'document' => $paymentRequest->load(['purchaseOrder.lines', 'requester', 'decider']),
        ]);
    }

    public function edit(PaymentRequest $paymentRequest): View
    {
        abort_unless($paymentRequest->isDraft(), 403);

        return view('admin.procurement.payment-requests.form', [
            'document' => $paymentRequest,
            'orders' => $this->payableOrders($paymentRequest->purchase_order_id),
        ]);
    }

    public function update(Request $request, PaymentRequest $paymentRequest, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->updatePaymentRequest($paymentRequest, $this->validated($request));

        return redirect()->route('admin.procurement.payment-requests.show', $document)
            ->with('status', "Payment request {$document->number} updated.");
    }

    public function submit(PaymentRequest $paymentRequest, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->submitPaymentRequest($paymentRequest);

        return redirect()->route('admin.procurement.payment-requests.show', $document)
            ->with('status', "Payment request {$document->number} submitted for approval.");
    }

    public function decide(Request $request, PaymentRequest $paymentRequest, ProcurementWriter $writer): RedirectResponse
    {
        $decision = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
        ])['decision'];
        $document = $writer->decidePaymentRequest($paymentRequest, $decision, $request->user());

        return redirect()->route('admin.procurement.payment-requests.show', $document)
            ->with('status', "Payment request {$document->number} {$decision}.");
    }

    public function pay(PaymentRequest $paymentRequest, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->payPaymentRequest($paymentRequest);

        return redirect()->route('admin.procurement.payment-requests.show', $document)
            ->with('status', "Payment request {$document->number} marked paid.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'purchase_order_id' => ['required', 'integer', Rule::exists('purchase_orders', 'id')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'payee' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }

    private function payableOrders(?int $includeId = null)
    {
        return PurchaseOrder::query()
            ->with('lines')
            ->where(function ($query) use ($includeId): void {
                $query->whereIn('status', ['issued', 'closed']);
                if ($includeId) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('number')
            ->get();
    }
}
