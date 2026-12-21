<?php

namespace Tests\Feature\Admin;

use App\Models\PaymentRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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

    public function test_payment_allocation_migration_recovers_an_existing_table_without_its_unique_index(): void
    {
        Schema::table('payment_request_lines', function (Blueprint $table): void {
            $table->dropUnique('pr_lines_payment_po_line_unique');
        });

        $migration = require base_path('database/migrations/2026_12_21_032557_create_payment_request_lines_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasIndex(
            'payment_request_lines',
            ['payment_request_id', 'purchase_order_line_id'],
            'unique',
        ));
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
            ->assertSee('predates item-level allocations')
            ->assertSee('Submit');
    }

    public function test_only_executives_and_it_admins_can_decide_payment_requests(): void
    {
        $order = $this->payableOrder();
        $requester = User::factory()->create();
        $payment = new PaymentRequest([
            'purchase_order_id' => $order->id,
            'amount' => 50,
            'payee' => 'Example Supplier',
            'purpose' => 'Approval authorization test',
        ]);
        $payment->number = 'PAY-TEST-001';
        $payment->status = 'submitted';
        $payment->requested_by = $requester->id;
        $payment->saveOrFail();

        $requestUrl = route('admin.procurement.payment-requests.decide', $payment);
        $unauthorized = User::factory()->create();

        $this->actingAs($unauthorized)
            ->post(route('admin.procurement.payment-requests.decide', $payment), ['decision' => 'approved'])
            ->assertForbidden();
        $this->get(route('admin.procurement.payment-requests.show', $payment))
            ->assertDontSee($requestUrl, false);

        $this->assertDatabaseHas('payment_requests', [
            'id' => $payment->id,
            'status' => 'submitted',
        ]);

        $this->seed(RoleSeeder::class);
        $executive = User::factory()->create();
        $executive->roles()->attach(Role::where('slug', 'executive')->firstOrFail());

        $this->actingAs($executive)
            ->get(route('admin.procurement.payment-requests.show', $payment))
            ->assertSee($requestUrl, false);

        $this->actingAs($executive)
            ->post(route('admin.procurement.payment-requests.decide', $payment), ['decision' => 'approved'])
            ->assertRedirect(route('admin.procurement.payment-requests.show', $payment));

        $this->assertDatabaseHas('payment_requests', [
            'id' => $payment->id,
            'status' => 'approved',
            'decided_by' => $executive->id,
        ]);
    }

    public function test_payment_request_form_displays_purchase_order_items_for_allocation(): void
    {
        $user = User::factory()->create();
        $order = $this->payableOrder();

        $this->actingAs($user)
            ->get(route('admin.procurement.payment-requests.create', ['purchase_order' => $order->id]))
            ->assertSee('Allocate payment to PO items')
            ->assertSee('LED panel')
            ->assertSee('Mounting frame')
            ->assertSee('Available to pay');
    }

    public function test_payment_request_saves_item_allocations_when_they_match_the_total(): void
    {
        $user = User::factory()->create();
        $order = $this->payableOrder();
        $firstLine = $order->lines[0];
        $secondLine = $order->lines[1];

        $response = $this->actingAs($user)->post(route('admin.procurement.payment-requests.store'), [
            'purchase_order_id' => $order->id,
            'amount' => '75.00',
            'payee' => 'Example Supplier',
            'purpose' => 'Payment for selected items',
            'lines' => [
                ['purchase_order_line_id' => $firstLine->id, 'amount' => '50.00'],
                ['purchase_order_line_id' => $secondLine->id, 'amount' => '25.00'],
            ],
        ]);
        $payment = PaymentRequest::query()->firstOrFail();

        $response->assertRedirect(route('admin.procurement.payment-requests.show', $payment));
        $this->assertDatabaseHas('payment_requests', [
            'id' => $payment->id,
            'amount' => '75.00',
        ]);
        $this->assertDatabaseHas('payment_request_lines', [
            'payment_request_id' => $payment->id,
            'purchase_order_line_id' => $firstLine->id,
            'amount' => '50.00',
        ]);
        $this->assertDatabaseHas('payment_request_lines', [
            'payment_request_id' => $payment->id,
            'purchase_order_line_id' => $secondLine->id,
            'amount' => '25.00',
        ]);

        $this->get(route('admin.procurement.payment-requests.show', $payment))
            ->assertSee('Item allocations')
            ->assertSee('LED panel')
            ->assertSee('50.00');
    }

    public function test_draft_payment_request_can_replace_its_item_allocations(): void
    {
        $user = User::factory()->create();
        $order = $this->payableOrder();
        $firstLine = $order->lines[0];
        $secondLine = $order->lines[1];
        $payment = new PaymentRequest([
            'purchase_order_id' => $order->id,
            'amount' => 40,
            'payee' => 'Example Supplier',
            'purpose' => 'Previous allocation',
        ]);
        $payment->number = 'PAY-000002';
        $payment->status = 'draft';
        $payment->requested_by = $user->id;
        $payment->save();
        $payment->lines()->create([
            'purchase_order_line_id' => $firstLine->id,
            'amount' => 40,
        ]);

        $this->actingAs($user)
            ->get(route('admin.procurement.payment-requests.edit', $payment))
            ->assertSee('Allocate payment to PO items')
            ->assertSee('LED panel');

        $this->put(route('admin.procurement.payment-requests.update', $payment), [
            'purchase_order_id' => $order->id,
            'amount' => '30.00',
            'payee' => 'Example Supplier',
            'purpose' => 'Updated allocation',
            'lines' => [
                ['purchase_order_line_id' => $firstLine->id, 'amount' => '20.00'],
                ['purchase_order_line_id' => $secondLine->id, 'amount' => '10.00'],
            ],
        ])->assertRedirect(route('admin.procurement.payment-requests.show', $payment));

        $this->assertDatabaseCount('payment_request_lines', 2);
        $this->assertDatabaseHas('payment_request_lines', [
            'payment_request_id' => $payment->id,
            'purchase_order_line_id' => $firstLine->id,
            'amount' => '20.00',
        ]);
        $this->assertDatabaseHas('payment_request_lines', [
            'payment_request_id' => $payment->id,
            'purchase_order_line_id' => $secondLine->id,
            'amount' => '10.00',
        ]);
    }

    public function test_payment_request_rejects_allocations_that_do_not_equal_the_total(): void
    {
        $user = User::factory()->create();
        $order = $this->payableOrder();
        $firstLine = $order->lines[0];

        $this->from(route('admin.procurement.payment-requests.create'))
            ->actingAs($user)
            ->post(route('admin.procurement.payment-requests.store'), [
                'purchase_order_id' => $order->id,
                'amount' => '75.00',
                'payee' => 'Example Supplier',
                'lines' => [
                    ['purchase_order_line_id' => $firstLine->id, 'amount' => '50.00'],
                ],
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payment_requests', 0);
        $this->assertDatabaseCount('payment_request_lines', 0);
    }

    public function test_payment_request_rejects_items_from_another_order(): void
    {
        $user = User::factory()->create();
        $order = $this->payableOrder();
        $otherOrder = $this->payableOrder('PO-000009');
        $foreignLine = $otherOrder->lines->first();

        $this->from(route('admin.procurement.payment-requests.create'))
            ->actingAs($user)
            ->post(route('admin.procurement.payment-requests.store'), [
                'purchase_order_id' => $order->id,
                'amount' => '10.00',
                'payee' => 'Example Supplier',
                'lines' => [
                    ['purchase_order_line_id' => $foreignLine->id, 'amount' => '10.00'],
                ],
            ])
            ->assertSessionHasErrors('lines');

        $this->assertDatabaseCount('payment_requests', 0);
        $this->assertDatabaseCount('payment_request_lines', 0);
    }

    public function test_payment_request_cannot_allocate_more_than_the_unpaid_amount_of_an_item(): void
    {
        $user = User::factory()->create();
        $order = $this->payableOrder();
        $firstLine = $order->lines[0];
        $base = [
            'purchase_order_id' => $order->id,
            'payee' => 'Example Supplier',
        ];

        $this->actingAs($user)->post(route('admin.procurement.payment-requests.store'), array_merge($base, [
            'amount' => '150.00',
            'lines' => [
                ['purchase_order_line_id' => $firstLine->id, 'amount' => '150.00'],
            ],
        ]))->assertRedirect();

        $this->from(route('admin.procurement.payment-requests.create'))
            ->post(route('admin.procurement.payment-requests.store'), array_merge($base, [
                'amount' => '60.00',
                'lines' => [
                    ['purchase_order_line_id' => $firstLine->id, 'amount' => '60.00'],
                ],
            ]))
            ->assertSessionHasErrors('lines');

        $this->assertDatabaseCount('payment_requests', 1);
        $this->assertDatabaseCount('payment_request_lines', 1);
    }

    private function payableOrder(string $number = 'PO-000008'): PurchaseOrder
    {
        $order = new PurchaseOrder([
            'supplier_name' => 'Example Supplier',
            'order_date' => '2026-12-21',
        ]);
        $order->number = $number;
        $order->status = 'issued';
        $order->save();
        $order->lines()->saveMany([
            new PurchaseOrderLine([
                'description' => 'LED panel',
                'quantity' => 2,
                'uom' => 'PCS',
                'unit_cost' => 100,
            ]),
            new PurchaseOrderLine([
                'description' => 'Mounting frame',
                'quantity' => 1,
                'uom' => 'PCS',
                'unit_cost' => 50,
            ]),
        ]);

        return $order->load('lines');
    }
}
