<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Subscription;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenancyTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $store, string $plan = 'pro'): User
    {
        $email = str($store)->slug().'@test.com';
        $this->post('/register', [
            'store_name' => $store, 'phone' => '0812345', 'plan' => $plan, 'name' => 'Pemilik '.$store,
            'email' => $email, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/home');
        auth('web')->logout();
        auth()->shouldUse('web');

        return User::where('email', $email)->firstOrFail();
    }

    private function inTenant(User $user, callable $callback): mixed
    {
        return app(CurrentTenant::class)->run($user->tenant, $callback);
    }

    private function product(User $user, string $name = 'Kopi'): Product
    {
        return $this->inTenant($user, fn () => Product::create([
            'name' => $name, 'price' => 10000, 'stock' => 10, 'category' => 'x', 'category_id' => Category::first()->id,
        ]));
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_super_admin' => true])->save();

        return $user;
    }

    public function test_pendaftaran_membuat_cafe_owner_dan_masa_coba(): void
    {
        $owner = $this->register('Kopi Satu');

        $this->assertSame('owner', $owner->roles);
        $this->assertFalse($owner->is_super_admin);
        $this->assertSame('trial', $owner->tenant->status());
        $this->assertSame(3, $this->inTenant($owner, fn () => Category::count()));
        $this->assertSame('free', $this->register('Kopi Gratis', 'gratis')->tenant->status());
    }

    public function test_input_tidak_bisa_memilih_tenant_atau_menjadi_super_admin(): void
    {
        $a = $this->register('Cafe A');
        $b = $this->register('Cafe B');

        $this->actingAs($a)->post('/user', [
            'name' => 'Kasir A', 'email' => 'kasir@test.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'roles' => 'kasir', 'tenant_id' => $b->tenant_id, 'is_super_admin' => 1,
        ])->assertRedirect('/user');

        $kasir = User::where('email', 'kasir@test.com')->firstOrFail();
        $this->assertSame($a->tenant_id, $kasir->tenant_id);
        $this->assertFalse($kasir->is_super_admin);
    }

    public function test_data_cafe_lain_tidak_terlihat_dan_tidak_bisa_diubah(): void
    {
        $a = $this->register('Cafe A');
        $b = $this->register('Cafe B');
        $milikB = $this->product($b, 'Rahasia Cafe B');
        $promoB = $this->inTenant($b, fn () => Promo::create(['name' => 'Promo B', 'type' => 'percent', 'value' => 10, 'code' => 'HEMAT']));

        $this->actingAs($a);
        $this->get('/product')->assertOk()->assertDontSee('Rahasia Cafe B');
        $this->get("/product/{$milikB->id}/edit")->assertNotFound();
        $this->delete("/product/{$milikB->id}")->assertNotFound();
        $this->get("/user/{$b->id}/edit")->assertNotFound();
        $this->get("/promo/{$promoB->id}/edit")->assertNotFound();

        $this->actingAs($a, 'sanctum');
        $this->getJson('/api/products')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/products/{$milikB->id}")->assertNotFound();
        $this->putJson("/api/products/{$milikB->id}", ['price' => 1])->assertNotFound();
        $this->postJson('/api/promos/apply', ['code' => 'HEMAT', 'subtotal' => 10000])->assertNotFound();
        $this->postJson('/api/orders', [
            'items' => [['product_id' => $milikB->id, 'quantity' => 1]], 'amount_paid' => 10000, 'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');
        $categoryB = $this->inTenant($b, fn () => Category::first()->id);
        $this->postJson('/api/products', ['name' => 'Teh', 'price' => 1, 'stock' => 1, 'category_id' => $categoryB])
            ->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_dua_cafe_boleh_memakai_nama_produk_dan_nomor_invoice_yang_sama(): void
    {
        $numbers = [];
        foreach (['Cafe A', 'Cafe B'] as $store) {
            $owner = $this->register($store);
            $product = $this->product($owner);
            $this->actingAs($owner, 'sanctum');
            $this->postJson('/api/cash-sessions/open', ['shift_label' => 'Pagi', 'opening_float' => 0])->assertCreated();
            $this->postJson('/api/orders', [
                'items' => [['product_id' => $product->id, 'quantity' => 2]], 'amount_paid' => 20000, 'payment_method' => 'cash',
            ])->assertCreated();
            $order = $this->inTenant($owner, fn () => Order::with('orderItems')->sole());
            $this->assertSame($owner->tenant_id, $order->orderItems->sole()->tenant_id);
            $numbers[] = $order->order_number;
        }

        $this->assertSame($numbers[0], $numbers[1]);
    }

    public function test_tanpa_tenant_query_kosong_dan_tidak_bisa_membuat_data(): void
    {
        $this->product($this->register('Cafe A'));

        $this->assertSame(0, Product::count());
        $this->expectException(\LogicException::class);
        CashSession::create(['user_id' => 1, 'shift_label' => 'Pagi', 'opened_at' => now()]);
    }

    public function test_batas_paket_gratis(): void
    {
        $owner = $this->register('Cafe Gratis', 'gratis');
        for ($i = 1; $i <= 20; $i++) {
            $this->product($owner, "Menu $i");
        }
        $category = $this->inTenant($owner, fn () => Category::first()->id);

        $this->actingAs($owner)->from('/product/create')
            ->post('/product', ['name' => 'Menu 21', 'price' => 1000, 'stock' => 1, 'category_id' => $category])
            ->assertSessionHasErrors('name');
        $this->get('/reports/summary?export=csv')->assertForbidden();
        $this->get('/reports/summary')->assertOk();
        $this->get('/order/export')->assertForbidden();
    }

    public function test_langganan_habis_hanya_bisa_membaca(): void
    {
        $owner = $this->register('Cafe Habis');
        $this->travel(15)->days();
        $this->assertSame('expired', $owner->tenant->status());

        $this->actingAs($owner);
        $this->get('/product')->assertOk()->assertSee('Masa langganan sudah berakhir');
        $this->post('/categories', ['name' => 'Baru'])->assertRedirect('/subscription');

        $this->actingAs($owner, 'sanctum');
        $this->getJson('/api/products')->assertOk();
        $this->postJson('/api/cash-sessions/open', ['shift_label' => 'Pagi', 'opening_float' => 0])
            ->assertForbidden()->assertJsonPath('code', 'SUBSCRIPTION_EXPIRED');
        $this->getJson('/api/subscription')->assertOk()->assertJsonPath('data.subscription_active', false);
    }

    public function test_pengajuan_dikonfirmasi_super_admin(): void
    {
        $owner = $this->register('Cafe Bayar');
        $basic = Plan::where('slug', 'basic')->first();
        $this->actingAs($owner)->post('/subscription', ['plan_id' => $basic->id, 'months' => 3, 'amount' => 1])->assertSessionHas('success');
        $sub = Subscription::sole();
        $this->assertSame(297000, $sub->amount);

        $this->post("/admin/subscriptions/{$sub->id}/confirm")->assertForbidden();

        $this->actingAs($this->superAdmin());
        $this->post("/admin/subscriptions/{$sub->id}/confirm")->assertSessionHas('success');
        $this->assertSame('active', $owner->tenant->fresh()->status());
        $this->assertSame($basic->id, $owner->tenant->fresh()->plan_id);
        $this->assertSame(99000, Subscription::monthlyRecurringRevenue());
        $this->post("/admin/subscriptions/{$sub->id}/confirm")->assertSessionHasErrors();
    }

    public function test_super_admin_dan_penangguhan(): void
    {
        $owner = $this->register('Cafe Nakal');
        $this->product($owner);
        $admin = $this->superAdmin();

        $this->actingAs($admin);
        $this->get('/home')->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Ringkasan SaaS');
        $this->get('/admin/tenants')->assertOk()->assertSee('Cafe Nakal');
        $this->get("/admin/tenants/{$owner->tenant_id}")->assertOk()->assertSee($owner->email);
        $this->post("/admin/tenants/{$owner->tenant_id}/toggle");

        $this->actingAs($owner)->get('/home')->assertForbidden()->assertSee('ditangguhkan');
        $this->get('/admin')->assertForbidden();
        $this->postJson('/api/login', ['email' => $owner->email, 'password' => 'rahasia123'])
            ->assertForbidden()->assertJsonPath('code', 'TENANT_SUSPENDED');
    }

    public function test_daftar_dan_login_lewat_api(): void
    {
        $this->getJson('/api/plans')->assertOk()->assertJsonCount(3, 'data');
        $this->postJson('/api/register', [
            'store_name' => 'Cafe Mobile', 'phone' => '0812', 'plan' => 'basic', 'name' => 'Budi',
            'email' => 'budi@test.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertCreated()->assertJsonPath('data.user.tenant.name', 'Cafe Mobile');
        $this->postJson('/api/login', ['email' => 'budi@test.com', 'password' => 'rahasia123'])
            ->assertOk()->assertJsonPath('data.user.roles', 'owner')->assertJsonPath('data.user.tenant.status', 'trial');
    }

    public function test_hanya_owner_yang_mengelola_langganan(): void
    {
        $owner = $this->register('Cafe A');
        $kasir = $this->inTenant($owner, fn () => User::factory()->create());

        $this->actingAs($kasir)->get('/subscription')->assertForbidden();
        $this->actingAs($owner)->get('/subscription')->assertOk();
        $this->put('/subscription/store', ['name' => 'Cafe Baru'])->assertSessionHas('success');
        $this->assertSame('Cafe Baru', $owner->tenant->fresh()->name);
    }
}
