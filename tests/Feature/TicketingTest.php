<?php

use App\Models\Order;
use App\Models\Package;
use App\Models\Ticket;
use App\Models\User;
use App\Services\MidtransService;

test('halaman utama dan katalog dapat diakses', function () {
    Ticket::create([
        'name' => 'Tiket Dewasa',
        'price' => 55000,
        'description' => 'Akses seluruh area',
        'is_active' => true,
    ]);

    Package::create([
        'name' => 'Paket Edukasi Satwa',
        'price_per_student' => 40000,
        'min_students' => 20,
        'duration' => '4 Jam',
        'description' => 'Edukasi satwa',
        'is_active' => true,
    ]);

    $this->get('/')->assertStatus(200);
    $this->get('/tickets')->assertStatus(200);
    $this->get('/school')->assertStatus(200);
});

test('perhitungan total harga tiket umum diproses di server', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Dewasa',
        'price' => 55000,
        'description' => 'Akses seluruh area',
        'is_active' => true,
    ]);

    $response = $this->post(route('tickets.order', $ticket->id), [
        'visit_date' => date('Y-m-d', strtotime('+2 days')),
        'quantity' => 3,
        'customer_name' => 'Budi Santoso',
        'customer_email' => 'budi@example.com',
        'customer_phone' => '081234567890',
    ]);

    $order = Order::first();
    expect($order)->not->toBeNull();
    expect($order->quantity)->toBe(3);
    expect($order->unit_price)->toBe(55000);
    expect($order->total_price)->toBe(165000); // 3 * 55.000 = 165.000
    expect($order->status)->toBe('unpaid');

    $response->assertRedirect(route('orders.checkout', $order->id));
});

test('pengajuan sekolah berstatus pending_approval dan tidak dapat dibayar sebelum disetujui', function () {
    $package = Package::create([
        'name' => 'Paket Field Trip',
        'price_per_student' => 75000,
        'min_students' => 20,
        'duration' => 'Full Day',
        'description' => 'Field trip lengkap',
        'is_active' => true,
    ]);

    $this->post(route('school.storeApply'), [
        'school_name' => 'SMA Negeri 1 Bogor',
        'school_address' => 'Jl. Ir H Juanda',
        'pic_name' => 'Hendra',
        'pic_position' => 'Guru',
        'pic_phone' => '08123456789',
        'pic_email' => 'hendra@sman1.sch.id',
        'package_id' => $package->id,
        'visit_date' => date('Y-m-d', strtotime('+10 days')),
        'student_count' => 30,
    ]);

    $order = Order::where('type', 'school')->first();
    expect($order)->not->toBeNull();
    expect($order->status)->toBe('pending_approval');
    expect($order->total_price)->toBe(2250000); // 30 * 75.000

    // Pembayaran ditolak jika belum disetujui admin
    $checkoutResponse = $this->get(route('orders.checkout', $order->id));
    $checkoutResponse->assertRedirect(route('orders.history'));
});

test('admin dapat menyetujui pengajuan sekolah lalu pesanan dapat dibayar via midtrans', function () {
    $admin = User::create([
        'name' => 'Admin Test',
        'email' => 'admin@test.com',
        'role' => 'admin',
        'password' => bcrypt('password'),
    ]);

    $package = Package::create([
        'name' => 'Paket Field Trip',
        'price_per_student' => 75000,
        'min_students' => 20,
        'duration' => 'Full Day',
        'description' => 'Field trip lengkap',
        'is_active' => true,
    ]);

    $order = Order::create([
        'order_number' => 'SCH-TEST-001',
        'type' => 'school',
        'package_id' => $package->id,
        'visit_date' => date('Y-m-d', strtotime('+10 days')),
        'quantity' => 25,
        'unit_price' => 75000,
        'total_price' => 1875000,
        'status' => 'pending_approval',
        'customer_name' => 'Hendra',
        'customer_email' => 'hendra@test.com',
        'customer_phone' => '0812345678',
        'school_name' => 'SMA 1',
    ]);

    // Admin approve
    $this->actingAs($admin)->post(route('admin.school.status', $order->id), [
        'action' => 'approve',
        'admin_notes' => 'Disetujui',
    ]);

    $order->refresh();
    expect($order->status)->toBe('approved');

    // Sekarang halaman checkout Midtrans dapat diakses
    $this->get(route('orders.checkout', $order->id))->assertStatus(200);

    // Simulasi pelunasan Midtrans Sandbox -> e-ticket terbit
    $this->get(route('orders.simulateSuccess', $order->id));
    $order->refresh();
    expect($order->status)->toBe('paid');
    expect($order->eTicket)->not->toBeNull();
    expect($order->eTicket->ticket_code)->toStartWith('ETK-');
});

test('fitur autentikasi registrasi dan login berjalan baik', function () {
    $this->post(route('register'), [
        'name' => 'User Baru',
        'email' => 'baru@example.com',
        'phone' => '081233445566',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertRedirect(route('orders.history'));

    $user = User::where('email', 'baru@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe('customer');

    // Logout
    $this->post(route('logout'))->assertRedirect(route('login'));

    // Login
    $this->post(route('login'), [
        'email' => 'baru@example.com',
        'password' => 'secret123',
    ])->assertRedirect(route('orders.history'));
});

test('hak akses admin terlindungi dari user customer', function () {
    $customer = User::create([
        'name' => 'Biasa',
        'email' => 'biasa@test.com',
        'role' => 'customer',
        'password' => bcrypt('password'),
    ]);

    // Akses dashboard admin dicegat middleware
    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));
});

test('admin dapat melakukan CRUD tiket umum', function () {
    $admin = User::create([
        'name' => 'Super Admin',
        'email' => 'super@test.com',
        'role' => 'admin',
        'password' => bcrypt('password'),
    ]);

    // Create
    $this->actingAs($admin)->post(route('admin.tickets.store'), [
        'name' => 'Tiket VIP',
        'price' => 100000,
        'description' => 'Akses VIP',
        'is_active' => 1,
    ])->assertRedirect(route('admin.tickets.index'));

    $ticket = Ticket::where('name', 'Tiket VIP')->first();
    expect($ticket)->not->toBeNull();

    // Update
    $this->actingAs($admin)->put(route('admin.tickets.update', $ticket->id), [
        'name' => 'Tiket VIP Gold',
        'price' => 120000,
        'description' => 'Akses VIP Gold',
        'is_active' => 1,
    ])->assertRedirect(route('admin.tickets.index'));

    $ticket->refresh();
    expect($ticket->name)->toBe('Tiket VIP Gold');
    expect($ticket->price)->toBe(120000);

    // Delete
    $this->actingAs($admin)->delete(route('admin.tickets.destroy', $ticket->id))
        ->assertRedirect(route('admin.tickets.index'));

    expect(Ticket::find($ticket->id))->toBeNull();
});

test('tiket paket keluarga dapat dipesan dengan komposisi dewasa, anak, dan lansia', function () {
    $tDewasa = Ticket::firstOrCreate(['name' => 'Tiket Dewasa'], ['price' => 55000, 'description' => 'Dewasa', 'is_active' => true]);
    $tAnak = Ticket::firstOrCreate(['name' => 'Tiket Anak'], ['price' => 35000, 'description' => 'Anak', 'is_active' => true]);
    $tLansia = Ticket::firstOrCreate(['name' => 'Tiket Lansia'], ['price' => 25000, 'description' => 'Lansia', 'is_active' => true]);
    $tKeluarga = Ticket::firstOrCreate(['name' => 'Tiket Paket Keluarga'], ['price' => 55000, 'description' => 'Keluarga', 'is_active' => true]);

    expect($tKeluarga->isFamily())->toBeTrue();

    // 1. Validasi: Gagal jika semua kuantitas 0
    $failResponse = $this->post(route('tickets.order', $tKeluarga->id), [
        'visit_date' => date('Y-m-d', strtotime('+3 days')),
        'adult_qty' => 0,
        'child_qty' => 0,
        'elderly_qty' => 0,
        'customer_name' => 'Keluarga Alwi',
        'customer_email' => 'alwi@keluarga.com',
        'customer_phone' => '081299998888',
    ]);
    $failResponse->assertSessionHas('error');

    // 2. Sukses: 2 Dewasa, 2 Anak, 1 Lansia
    $response = $this->post(route('tickets.order', $tKeluarga->id), [
        'visit_date' => date('Y-m-d', strtotime('+3 days')),
        'adult_qty' => 2,
        'child_qty' => 2,
        'elderly_qty' => 1,
        'customer_name' => 'Keluarga Alwi',
        'customer_email' => 'alwi@keluarga.com',
        'customer_phone' => '081299998888',
    ]);

    $order = Order::where('customer_email', 'alwi@keluarga.com')->first();
    expect($order)->not->toBeNull();
    expect($order->isFamily())->toBeTrue();
    expect($order->adult_qty)->toBe(2);
    expect($order->child_qty)->toBe(2);
    expect($order->elderly_qty)->toBe(1);
    expect($order->quantity)->toBe(5); // 2 + 2 + 1 = 5
    expect($order->total_price)->toBe(205000); // (2*55000) + (2*35000) + (1*25000) = 110000 + 70000 + 25000 = 205000
    expect($order->getFamilyBreakdown())->toContain('2 Dewasa');
    expect($order->getFamilyBreakdown())->toContain('2 Anak');
    expect($order->getFamilyBreakdown())->toContain('1 Lansia');

    $response->assertRedirect(route('orders.checkout', $order->id));
});

test('pelanggan hanya bisa menghapus riwayat pesanan yang sudah lunas (paid)', function () {
    $user = User::create([
        'name' => 'Pelanggan Hapus',
        'email' => 'hapus@test.com',
        'role' => 'customer',
        'password' => bcrypt('password'),
    ]);

    $unpaidOrder = Order::create([
        'order_number' => 'TRX-UNPAID-001',
        'user_id' => $user->id,
        'type' => 'general',
        'visit_date' => date('Y-m-d'),
        'quantity' => 1,
        'unit_price' => 50000,
        'total_price' => 50000,
        'status' => 'unpaid',
        'customer_name' => 'Pelanggan Hapus',
        'customer_email' => 'hapus@test.com',
        'customer_phone' => '08123',
    ]);

    $paidOrder = Order::create([
        'order_number' => 'TRX-PAID-001',
        'user_id' => $user->id,
        'type' => 'general',
        'visit_date' => date('Y-m-d'),
        'quantity' => 1,
        'unit_price' => 50000,
        'total_price' => 50000,
        'status' => 'paid',
        'customer_name' => 'Pelanggan Hapus',
        'customer_email' => 'hapus@test.com',
        'customer_phone' => '08123',
    ]);

    // 1. Coba hapus yang belum lunas -> DITOLAK
    $this->actingAs($user)->delete(route('orders.destroy', $unpaidOrder->id))
        ->assertRedirect(route('orders.history'))
        ->assertSessionHas('error');

    expect(Order::find($unpaidOrder->id))->not->toBeNull();

    // 2. Coba hapus yang sudah lunas -> DIIZINKAN & BERHASIL DIHAPUS
    $this->actingAs($user)->delete(route('orders.destroy', $paidOrder->id))
        ->assertRedirect(route('orders.history'))
        ->assertSessionHas('success');

    expect(Order::find($paidOrder->id))->toBeNull();
});

test('admin dapat menghapus pesanan dan pengajuan sekolah', function () {
    $admin = User::create([
        'name' => 'Admin Hapus',
        'email' => 'adminhapus@test.com',
        'role' => 'admin',
        'password' => bcrypt('password'),
    ]);

    $order = Order::create([
        'order_number' => 'TRX-ADM-DEL',
        'type' => 'general',
        'visit_date' => date('Y-m-d'),
        'quantity' => 2,
        'unit_price' => 50000,
        'total_price' => 100000,
        'status' => 'unpaid',
        'customer_name' => 'Admin Test Del',
        'customer_email' => 'adm@test.com',
        'customer_phone' => '081',
    ]);

    $schoolOrder = Order::create([
        'order_number' => 'SCH-ADM-DEL',
        'type' => 'school',
        'visit_date' => date('Y-m-d'),
        'quantity' => 20,
        'unit_price' => 40000,
        'total_price' => 800000,
        'status' => 'pending_approval',
        'customer_name' => 'Guru',
        'customer_email' => 'guru@test.com',
        'customer_phone' => '081',
        'school_name' => 'SMP Hapus',
    ]);

    // Admin hapus order
    $this->actingAs($admin)->delete(route('admin.orders.destroy', $order->id))
        ->assertRedirect(route('admin.orders.index'))
        ->assertSessionHas('success');

    expect(Order::find($order->id))->toBeNull();

    // Admin hapus pengajuan sekolah
    $this->actingAs($admin)->delete(route('admin.school.destroy', $schoolOrder->id))
        ->assertRedirect(route('admin.school.index'))
        ->assertSessionHas('success');

    expect(Order::find($schoolOrder->id))->toBeNull();
});

test('pencarian dan filter riwayat pemesanan pelanggan serta admin berfungsi', function () {
    $user = User::create([
        'name' => 'User Filter',
        'email' => 'filter@test.com',
        'role' => 'customer',
        'password' => bcrypt('password'),
    ]);

    $admin = User::create([
        'name' => 'Admin Filter',
        'email' => 'adminfilter@test.com',
        'role' => 'admin',
        'password' => bcrypt('password'),
    ]);

    Order::create([
        'order_number' => 'TRX-SEARCH-999',
        'user_id' => $user->id,
        'type' => 'general',
        'visit_date' => date('Y-m-d'),
        'quantity' => 2,
        'unit_price' => 50000,
        'total_price' => 100000,
        'status' => 'paid',
        'customer_name' => 'UnikSearchName',
        'customer_email' => 'filter@test.com',
        'customer_phone' => '081',
    ]);

    // Pelanggan cari dengan search keyword
    $this->actingAs($user)
        ->get(route('orders.history', ['search' => 'SEARCH-999']))
        ->assertStatus(200)
        ->assertSee('TRX-SEARCH-999');

    // Pelanggan filter status paid
    $this->actingAs($user)
        ->get(route('orders.history', ['status' => 'paid']))
        ->assertStatus(200)
        ->assertSee('TRX-SEARCH-999');

    // Admin cari order
    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['search' => 'UnikSearchName']))
        ->assertStatus(200)
        ->assertSee('TRX-SEARCH-999');
});

test('halaman e-ticket menampilkan gambar qr code png asli', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Dewasa',
        'price' => 55000,
        'description' => 'Akses seluruh area',
        'is_active' => true,
    ]);

    $order = Order::create([
        'order_number' => 'TRX-ETK-QR-001',
        'type' => 'general',
        'ticket_id' => $ticket->id,
        'visit_date' => date('Y-m-d', strtotime('+2 days')),
        'quantity' => 1,
        'unit_price' => 55000,
        'total_price' => 55000,
        'status' => 'unpaid',
        'customer_name' => 'Ahmad Alwi',
        'customer_email' => 'alwi@example.com',
        'customer_phone' => '081234567890',
    ]);

    $this->get(route('orders.simulateSuccess', $order->id))
        ->assertRedirect(route('orders.eticket', $order->id));

    $this->get(route('orders.eticket', $order->id))
        ->assertStatus(200)
        ->assertSee('data:image/png;base64,')
        ->assertSee('Midtrans Gateway (QRIS/VA)');
});

test('midtrans snap menyertakan callbacks finish dan finish url mengarahkan ke e-ticket setelah lunas', function () {
    $ticket = Ticket::create([
        'name' => 'Tiket Dewasa',
        'price' => 55000,
        'description' => 'Akses seluruh area',
        'is_active' => true,
    ]);

    $order = Order::create([
        'order_number' => 'TRX-AKULAKU-001',
        'type' => 'general',
        'ticket_id' => $ticket->id,
        'visit_date' => date('Y-m-d', strtotime('+2 days')),
        'quantity' => 1,
        'unit_price' => 55000,
        'total_price' => 55000,
        'status' => 'unpaid',
        'customer_name' => 'Alwi',
        'customer_email' => 'alwi@example.com',
        'customer_phone' => '081234567890',
    ]);

    $params = app(MidtransService::class)->buildSnapParams($order);
    expect($params['callbacks']['finish'] ?? null)->toBe(route('midtrans.finish', ['orderNumber' => $order->order_number]));

    $this->get(route('midtrans.finish', [
        'orderNumber' => $order->order_number,
        'status_code' => '200',
        'transaction_status' => 'settlement',
    ]))->assertRedirect(route('orders.eticket', $order->id));

    $order->refresh();
    expect($order->status)->toBe('paid');
    expect($order->eTicket)->not->toBeNull();
});
