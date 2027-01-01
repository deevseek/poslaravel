<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\CashSessionActiveState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CashSessionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::updateOrCreate(['key' => 'transaction_prefix'], ['value' => 'INV-']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $admin = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $user->roles()->syncWithoutDetaching([$admin->id]);
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);

        return $user;
    }

    private function openSession(float $opening = 0): array
    {
        return $this->postJson('/api/v1/cash-sessions', [
            'opening_balance' => $opening,
        ])->assertCreated()->json('data');
    }

    public function test_only_one_active_session_and_closed_session_cannot_reopen(): void
    {
        $this->admin();

        $first = $this->openSession(10000);

        $this->postJson('/api/v1/cash-sessions', ['opening_balance' => 0])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Masih ada kas yang belum ditutup.']);

        $this->putJson('/api/v1/cash-sessions/'.$first['id'], [
            'closed_at' => now()->toDateString().' 09:00:00',
            'counted_cash' => 10000,
        ])->assertOk();

        $this->putJson('/api/v1/cash-sessions/'.$first['id'], [
            'closed_at' => null,
        ])->assertStatus(422)
            ->assertJsonFragment(['message' => 'Session kas yang sudah ditutup tidak bisa dibuka kembali.']);

        $third = $this->openSession(20000);
        $this->assertNotSame($first['id'], $third['id']);
        $this->assertSame(1, CashSession::where('active', true)->count());
    }

    public function test_expense_requires_session_and_finance_cannot_change_cash_fields(): void
    {
        $this->admin();

        $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 10000,
            'recorded_at' => now()->toDateString(),
        ])->assertStatus(422)
            ->assertJsonFragment(['message' => 'Buka kas dahulu sebelum mencatat pengeluaran tunai.']);

        $session = $this->openSession(50000);

        $finance = $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 10000,
            'recorded_at' => now()->toDateString(),
        ])->assertCreated()->json('data');

        $this->assertSame((string) $session['id'], (string) $finance['cash_session_id']);
        $this->assertSame('1', (string) $finance['impact_cash']);

        $this->putJson('/api/v1/finances/'.$finance['id'], [
            'nominal' => 20000,
            'impact_cash' => false,
            'cash_session_id' => null,
        ])->assertOk();

        $fresh = Finance::find($finance['id']);
        $this->assertSame('20000.00', (string) $fresh->nominal);
        $this->assertSame('1', (string) $fresh->impact_cash);
        $this->assertSame((string) $session['id'], (string) $fresh->cash_session_id);
    }

    public function test_finance_delete_requires_permission(): void
    {
        $this->admin();

        $session = $this->openSession(0);
        $finance = $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 5000,
            'recorded_at' => now()->toDateString(),
        ])->assertCreated()->json('data');

        $user = User::factory()->create();
        $token = Str::random(60);
        $user->forceFill(['api_token' => hash('sha256', $token)])->save();
        $this->withHeader('Authorization', 'Bearer '.$token);

        $this->deleteJson('/api/v1/finances/'.$finance['id'])
            ->assertForbidden();
    }

    public function test_expense_photo_is_stored_privately_and_served_only_to_authenticated_user(): void
    {
        $this->admin();
        $this->openSession(0);
        Storage::fake('local');

        $upload = $this->post('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 10000,
            'recorded_at' => now()->toDateString(),
            'photo' => UploadedFile::fake()->image('bukti.jpg', 800, 600),
        ])->assertCreated();

        $finance = $upload->json('data');
        $this->assertNotNull($finance['photo_path']);
        $this->assertTrue(Storage::disk('local')->exists($finance['photo_path']));

        $this->get('/api/v1/finances/'.$finance['id'].'/photo')->assertOk();

        $this->post('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 10000,
            'recorded_at' => now()->toDateString(),
            'photo' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain'),
        ])->assertStatus(302)->assertSessionHasErrors('photo');
    }

    public function test_closed_session_expenses_remain_listed_per_session(): void
    {
        $this->admin();
        $session = $this->openSession(0);

        $this->postJson('/api/v1/finances', [
            'type' => 'expense',
            'category' => 'Beli Bahan',
            'nominal' => 10000,
            'recorded_at' => now()->toDateString(),
        ])->assertCreated();
        $this->assertDatabaseHas('finances', ['cash_session_id' => $session['id'], 'type' => 'expense']);

        $this->putJson('/api/v1/cash-sessions/'.$session['id'], [
            'closed_at' => now()->toDateString().' 10:00:00',
            'counted_cash' => 10000,
        ])->assertOk();

        $this->getJson('/api/v1/cash-sessions/'.$session['id'].'/expenses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'Beli Bahan')
            ->assertJsonPath('data.0.nominal', '10000.00');
    }

    public function test_active_normalization_allows_many_closed_and_one_open(): void
    {
        foreach (range(1, 5) as $index) {
            CashSession::create([
                'opening_balance' => 0,
                'opened_at' => now()->subDays(10)->addHours($index),
                'closed_at' => now()->subDays(9)->addHours($index),
                'active' => null,
            ]);
        }

        CashSession::create([
            'opening_balance' => 0,
            'opened_at' => now()->subDays(8),
            'closed_at' => null,
            'active' => null,
        ]);
        CashSession::create([
            'opening_balance' => 0,
            'opened_at' => now()->subDays(7)->addMinutes(1),
            'closed_at' => null,
            'active' => null,
        ]);

        CashSessionActiveState::normalize();

        $this->assertSame(1, CashSession::where('active', true)->count());
        $this->assertSame(0, CashSession::where('active', false)->count());
        $this->assertSame(5, CashSession::whereNotNull('closed_at')->whereNull('active')->count());
        $this->assertSame(1, CashSession::whereNull('closed_at')->where('active', true)->count());
    }

    public function test_product_category_exists_for_expense_mapping(): void
    {
        $this->assertInstanceOf(Category::class, Category::create(['name' => 'Test']));
        $this->assertInstanceOf(Product::class, Product::create([
            'category_id' => Category::first()->id,
            'name' => 'Produk Test',
            'sku' => 'SKU-TEST-1',
            'price' => 1000,
            'cost_price' => 500,
            'stock' => 1,
        ]));
    }
}