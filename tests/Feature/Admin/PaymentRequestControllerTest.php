<?php

namespace Tests\Feature\Admin;

use App\Models\PaymentRequest;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_request_index_and_create_form_render(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.procurement.payment-requests.index'))
            ->assertSee('Payment Requests')
            ->assertSee('No payment requests yet.');

        $this->get(route('admin.procurement.payment-requests.create'))
            ->assertSee('New Payment Request')
            ->assertSee('There are no payable purchase orders yet.');
    }

    public function test_payment_request_show_renders_its_order_and_actions(): void
    {
        $user = User::factory()->create();
        $order = new PurchaseOrder([
            'supplier_name' => 'Example Supplier',
            'order_date' => '2026-12-21',
        ]);
        $order->number = 'PO-000003';
        $order->status = 'issued';
        $order->save();

        $payment = new PaymentRequest([
            'purchase_order_id' => $order->id,
            'amount' => 450,
            'payee' => 'Example Supplier',
            'purpose' => 'Payment for PO-000003',
        ]);
        $payment->number = 'PAY-000001';
        $payment->status = 'draft';
        $payment->requested_by = $user->id;
        $payment->save();

        $this->actingAs($user)
            ->get(route('admin.procurement.payment-requests.show', $payment))
            ->assertSee('PAY-000001')
            ->assertSee('PO-000003')
            ->assertSee('Example Supplier')
            ->assertSee('Submit');
    }
}
