<?php

use App\Models\Discount;
use App\Models\Order;
use App\Models\Revenue;
use App\Models\Ticket;
use App\Models\User;
use App\Services\MidtransService;

test('admin dapat mencatat, mengedit, dan menghapus pendapatan non-tiket', function () {
    $admin = User::create([
        'name' => 'Admin Keuangan',
        'email' => 'finance@nicepark.id',
        'role' => 'admin',
        'password' => bcrypt('password123'),
    ]);

    // 1. Simpan pendapatan baru oleh admin
    $response = $this->actingAs($admin)->post(route('admin.revenues.store'), [
        'source' => 'sewa_booth',
        'title' => 'Sewa Tenant Minuman Boba',
        'amount' => 1500000,
        'transaction_date' => now()->toDateString(),
        'notes' => 'Pembayaran sewa bulan ini',
    ]);

    $response->assertRedirect(route('admin.revenues.index'));

    $revenue = Revenue::where('title', 'Sewa Tenant Minuman Boba')->first();
    expect($revenue)->not->toBeNull();
    expect($revenue->amount)->toBe(1500000);
    expect($revenue->user_id)->toBe($admin->id);

    // 2. Edit pendapatan
    $updateResponse = $this->actingAs($admin)->put(route('admin.revenues.update', $revenue->id), [
        'source' => 'sewa_booth',
        'title' => 'Sewa Tenant Minuman Boba (Revisi)',
        'amount' => 1750000,
        'transaction_date' => now()->toDateString(),
        'notes' => 'Revisi tambahan biaya kebersihan',
    ]);

    $updateResponse->assertRedirect(route('admin.revenues.index'));
    $revenue->refresh();
    expect($revenue->title)->toBe('Sewa Tenant Minuman Boba (Revisi)');
    expect($revenue->amount)->toBe(1750000);

    // 3. Hapus pendapatan
    $deleteResponse = $this->actingAs($admin)->delete(route('admin.revenues.destroy', $revenue->id));
    $deleteResponse->assertRedirect(route('admin.revenues.index'));
    expect(Revenue::find($revenue->id))->toBeNull();
});

test('admin dapat mengekspor laporan pendapatan ke format csv', function () {
    $admin = User::create([
        'name' => 'Admin Export',
        'email' => 'export@nicepark.id',
        'role' => 'admin',
        'password' => bcrypt('password123'),
    ]);

    Revenue::create([
        'source' => 'parkir',
        'title' => 'Retribusi Parkir Bus',
        'amount' => 750000,
        'transaction_date' => now()->toDateString(),
        'user_id' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.revenues.export'));
    $response->assertStatus(200);
    $response->assertHeader('content-type', 'text/csv; charset=utf-8');
});

test('pembayaran order lunas otomatis mencatat pendapatan tiket', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Masuk Utama',
        'price' => 50000,
        'description' => 'Tiket wisata alam',
        'is_active' => true,
    ]);

    $order = Order::create([
        'order_number' => 'TRX-TEST-AUTO-REV',
        'type' => 'general',
        'ticket_id' => $ticket->id,
        'visit_date' => now()->toDateString(),
        'quantity' => 2,
        'unit_price' => 50000,
        'subtotal' => 100000,
        'discount_amount' => 0,
        'total_price' => 100000,
        'status' => 'unpaid',
        'customer_name' => 'Doni',
        'customer_email' => 'doni@example.com',
        'customer_phone' => '08123456789',
    ]);

    // Simulasi pelunasan
    $midtransService = app(MidtransService::class);
    $midtransService->handlePaymentSuccess($order, 'midtrans_sandbox');

    $revenue = Revenue::where('order_id', $order->id)->first();
    expect($revenue)->not->toBeNull();
    expect($revenue->source)->toBe('tiket');
    expect($revenue->amount)->toBe(100000);
});

test('pembeli mendapatkan diskon voucher jika pembelian lebih dari 60rb', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Dewasa Promo',
        'price' => 55000,
        'description' => 'Tiket dewasa reguler',
        'is_active' => true,
    ]);

    Discount::create([
        'name' => 'Voucher Hemat 10Rb (Min 60Rb)',
        'code' => 'HEMAT60',
        'type' => 'fixed',
        'value' => 10000,
        'min_purchase' => 60000,
        'is_active' => true,
        'is_automatic' => false,
    ]);

    // Beli 2 tiket (subtotal: 2 * 55.000 = 110.000 > 60.000) dengan voucher HEMAT60
    $response = $this->post(route('tickets.order', $ticket->id), [
        'visit_date' => now()->addDays(2)->toDateString(),
        'quantity' => 2,
        'customer_name' => 'Alwi Test',
        'customer_email' => 'alwi@test.com',
        'customer_phone' => '081298765432',
        'voucher_code' => 'HEMAT60',
    ]);

    $order = Order::where('customer_email', 'alwi@test.com')->latest()->first();
    expect($order)->not->toBeNull();
    expect($order->subtotal)->toBe(110000);
    expect($order->discount_amount)->toBe(10000);
    expect($order->voucher_code)->toBe('HEMAT60');
    expect($order->total_price)->toBe(100000); // 110.000 - 10.000 = 100.000

    $response->assertRedirect(route('orders.checkout', $order->id));
});

test('voucher dengan syarat min 60rb ditolak jika subtotal belanja kurang dari 60rb', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Anak',
        'price' => 35000,
        'description' => 'Tiket anak reguler',
        'is_active' => true,
    ]);

    Discount::create([
        'name' => 'Voucher Hemat 10Rb (Min 60Rb)',
        'code' => 'HEMAT60',
        'type' => 'fixed',
        'value' => 10000,
        'min_purchase' => 60000,
        'is_active' => true,
        'is_automatic' => false,
    ]);

    // Beli 1 tiket anak (35.000 < 60.000)
    $response = $this->from(route('tickets.show', $ticket->id))->post(route('tickets.order', $ticket->id), [
        'visit_date' => now()->addDays(2)->toDateString(),
        'quantity' => 1,
        'customer_name' => 'Budi Kecil',
        'customer_email' => 'budi@test.com',
        'customer_phone' => '081234567890',
        'voucher_code' => 'HEMAT60',
    ]);

    $response->assertRedirect(route('tickets.show', $ticket->id));
    $response->assertSessionHas('error');

    // Pesanan tidak dibuat
    expect(Order::where('customer_email', 'budi@test.com')->count())->toBe(0);
});

test('aturan diskon otomatis diterapkan jika belanja lebih dari 60rb tanpa kode voucher', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Dewasa Reguler',
        'price' => 35000,
        'description' => 'Tiket wisata alam',
        'is_active' => true,
    ]);

    Discount::create([
        'name' => 'Diskon Otomatis 60Rb',
        'code' => null,
        'type' => 'fixed',
        'value' => 5000,
        'min_purchase' => 60000,
        'is_active' => true,
        'is_automatic' => true,
    ]);

    // Beli 2 tiket (subtotal: 70.000 > 60.000) tanpa ketik voucher code
    $response = $this->post(route('tickets.order', $ticket->id), [
        'visit_date' => now()->addDays(2)->toDateString(),
        'quantity' => 2,
        'customer_name' => 'Siti Otomatis',
        'customer_email' => 'siti@test.com',
        'customer_phone' => '081299998888',
    ]);

    $order = Order::where('customer_email', 'siti@test.com')->latest()->first();
    expect($order)->not->toBeNull();
    expect($order->subtotal)->toBe(70000);
    expect($order->discount_amount)->toBe(5000);
    expect($order->total_price)->toBe(65000); // 70.000 - 5.000 = 65.000
});

test('api ajax check voucher mengembalikan kalkulasi diskon real-time', function () {
    Discount::create([
        'name' => 'Voucher Promo Cek',
        'code' => 'PROMO60',
        'type' => 'percentage',
        'value' => 10,
        'min_purchase' => 60000,
        'max_discount' => 15000,
        'is_active' => true,
    ]);

    // 1. Valid saat subtotal >= 60.000
    $resValid = $this->postJson(route('tickets.checkVoucher'), [
        'code' => 'PROMO60',
        'subtotal' => 100000,
    ]);
    $resValid->assertStatus(200);
    $resValid->assertJson([
        'valid' => true,
        'discount_amount' => 10000, // 10% dari 100.000 = 10.000
        'final_price' => 90000,
    ]);

    // 2. Ditolak jika subtotal < 60.000
    $resInvalid = $this->postJson(route('tickets.checkVoucher'), [
        'code' => 'PROMO60',
        'subtotal' => 50000,
    ]);
    $resInvalid->assertStatus(422);
    $resInvalid->assertJson([
        'valid' => false,
    ]);
});

test('admin dapat mengelola aturan diskon dan mengubah status keaktifan', function () {
    $admin = User::create([
        'name' => 'Admin Promo',
        'email' => 'promo@nicepark.id',
        'role' => 'admin',
        'password' => bcrypt('password123'),
    ]);

    // 1. Buat aturan diskon baru
    $storeRes = $this->actingAs($admin)->post(route('admin.discounts.store'), [
        'name' => 'Promo Akhir Pekan',
        'code' => 'WEEKEND60',
        'type' => 'fixed',
        'value' => 15000,
        'min_purchase' => 60000,
        'is_active' => 1,
    ]);

    $storeRes->assertRedirect(route('admin.discounts.index'));
    $discount = Discount::where('code', 'WEEKEND60')->first();
    expect($discount)->not->toBeNull();
    expect($discount->is_active)->toBeTrue();

    // 2. Toggle status aktif / non-aktif
    $toggleRes = $this->actingAs($admin)->post(route('admin.discounts.toggle', $discount->id));
    $toggleRes->assertRedirect(route('admin.discounts.index'));
    $discount->refresh();
    expect($discount->is_active)->toBeFalse();

    // 3. Hapus aturan diskon
    $delRes = $this->actingAs($admin)->delete(route('admin.discounts.destroy', $discount->id));
    $delRes->assertRedirect(route('admin.discounts.index'));
    expect(Discount::find($discount->id))->toBeNull();
});
