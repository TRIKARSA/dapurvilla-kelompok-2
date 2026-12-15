<?php

use App\Models\{Document,Order,Payment,User};
use App\Services\Store;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use App\Livewire\Customer\OrdersTable;

final class CustomerTest extends TestCase
{
    private User $customer;
    private User $admin;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $schema = 'test_'.bin2hex(random_bytes(8));
        DB::statement("CREATE SCHEMA $schema");
        DB::statement("SET LOCAL search_path TO $schema");
        DB::unprepared(file_get_contents(database_path('store.sql')));
        (require database_path('migrations/2026_12_15_000004_add_two_factor_authentication.php'))->up();
        (require database_path('migrations/2026_12_15_000005_add_midtrans_payments.php'))->up();
        (require database_path('migrations/2026_12_15_000006_add_order_public_ids.php'))->up();
        (require database_path('migrations/2026_12_16_000007_create_menus.php'))->up();
        Storage::fake('local');
        $this->customer = User::create(['name'=>'Ayu','email'=>'ayu@example.test','password'=>'a-test-passphrase','phone'=>'08123456789','primary_address'=>'Jl. Melati 1']);
        $this->admin = User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'admin-test-passphrase']);
        $this->admin->forceFill(['is_admin'=>true, 'two_factor_secret'=>app(\PragmaRX\Google2FA\Google2FA::class)->generateSecretKey()])->save();
        $this->actingAs($this->customer)->post('/orders', ['item'=>'Paket makan','quantity'=>2,'fulfillment'=>'pickup'])->assertRedirect();
        $this->order = Order::sole();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_order_urls_use_uuid_and_reject_sequential_ids(): void
    {
        $this->assertTrue(\Illuminate\Support\Str::isUuid($this->order->public_id));
        $this->get(route('customer.orders.show', $this->order))->assertOk()->assertSee($this->order->public_id);
        $this->get('/orders/'.$this->order->id)->assertNotFound();
        $this->get('/customer/notifications')->assertOk()
            ->assertSee(route('customer.orders.show', $this->order), false);
    }

    public function test_customer_can_track_and_confirm_pickup_and_read_notifications(): void
    {
        $store = app(Store::class);
        $path = '/orders/'.$this->order->public_id;
        $this->get($path)->assertOk()->assertSee('Menunggu Konfirmasi')->assertDontSee('Konfirmasi Pesanan Diterima')->assertSee('Belum dijadwalkan');
        foreach (['confirmed','processing','ready'] as $target) {
            $store->move($this->order,$this->admin,$target,$target==='confirmed' ? 10000 : null);
        }
        $this->get($path)->assertOk()->assertSeeInOrder(['Menunggu Konfirmasi','Pesanan Dikonfirmasi','Pesanan Diproses','Pesanan Siap Diambil','Konfirmasi Pesanan Diterima']);
        $this->post($path.'/receive')->assertRedirect();
        $this->assertSame('received',$this->order->fresh()->status);
        $this->get('/dashboard')->assertOk()->assertSee('Belum dibaca');
        $this->post('/notifications/read')->assertRedirect();
        $this->assertSame(0,$this->customer->unreadNotifications()->count());
    }

    public function test_cancelled_orders_show_whether_a_price_was_set(): void
    {
        $store = app(Store::class);
        $this->get(route('customer.orders.show', $this->order))->assertOk()->assertSee('Menunggu harga');
        $store->move($this->order, $this->admin, 'cancelled');

        $this->post('/orders', ['item' => 'Paket rapat', 'quantity' => 2, 'fulfillment' => 'pickup'])->assertRedirect();
        $priced = Order::where('item', 'Paket rapat')->sole();
        $store->move($priced, $this->admin, 'confirmed', 10000);
        $store->move($priced, $this->admin, 'cancelled');

        foreach (['customer.dashboard', 'customer.orders.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('Harga tidak ditetapkan')
                ->assertSee('Rp 20.000')->assertDontSee('Menunggu harga');
        }
        $this->get(route('customer.orders.show', $this->order))->assertOk()
            ->assertSee('Harga tidak ditetapkan')->assertDontSee('Menunggu harga');
        $this->get(route('customer.orders.show', $priced))->assertOk()
            ->assertSee('Rp 10.000')->assertSee('Rp 20.000');
    }

    public function test_document_downloads_and_reprints_leave_the_ledger_and_snapshots_unchanged(): void
    {
        $store = app(Store::class);
        $store->move($this->order,$this->admin,'confirmed',10000);
        $this->post('/orders/'.$this->order->public_id.'/payments',['amount'=>20000,'method'=>'Transfer','reference'=>'BANK-101','evidence'=>UploadedFile::fake()->createWithContent('proof.pdf',"%PDF-1.4\n%%EOF")])->assertRedirect();
        $store->verify(Payment::sole()->id,$this->admin);
        $payments = Payment::all()->toArray();
        $documents = Document::orderBy('id')->get();
        $this->assertCount(3,$documents);
        foreach ($documents as $doc) {
            $path = '/documents/'.$doc->id;
            $prefix = ['invoice' => 'INV', 'payment_receipt' => 'KWT', 'paid_receipt' => 'LNS'][$doc->kind];
            $reference = sprintf('DV-%s-%06d', $prefix, $doc->id);
            $heading = '<h1>'.Document::LABELS[$doc->kind].'</h1>';
            $this->get($path.'/preview')->assertOk()->assertSee($heading, false)->assertSee($reference);
            foreach (['58','80','58'] as $width) {
                $this->get($path.'/'.$width)->assertOk()->assertSee('Cetak '.$width.' mm')->assertSee('Ayu')
                    ->assertSee($heading, false)->assertSee($reference);
            }
            $pdf = $this->get($path.'/pdf')->assertOk()->assertHeader('Content-Type','application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
        $this->assertSame($payments,Payment::all()->toArray());
        $this->assertSame($documents->toArray(),Document::orderBy('id')->get()->toArray());
        $this->assertSame('confirmed', $this->order->fresh()->status, 'Payment receipt is available before order completion.');
        $this->actingAs($this->admin, 'admin')->withSession(['two_factor_verified' => app(\App\Services\AccountSignIn::class)->sessionProof($this->admin)])->get(route('admin.payments.evidence',Payment::sole()))->assertOk();
    }

    public function test_other_customers_cannot_access_an_order_its_documents_or_admin_panel(): void
    {
        app(Store::class)->move($this->order,$this->admin,'confirmed',100);
        $other = User::create(['name'=>'Other','email'=>'other@example.test','password'=>'another-test-pass']);
        $this->actingAs($other)->get('/orders/'.$this->order->public_id)->assertForbidden();
        $this->post('/orders/'.$this->order->public_id.'/receive')->assertForbidden();
        $this->post('/orders/'.$this->order->public_id.'/payments')->assertForbidden();
        $this->get('/documents/'.Document::sole()->id.'/pdf')->assertForbidden();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertTrue($this->admin->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_customer_address_is_private_and_historical_delivery_snapshot_is_preserved(): void
    {
        $this->post('/customer/addresses',[
            'label'=>'Kantor','recipient_name'=>'Ayu','recipient_phone'=>'08123456789','address'=>'Jl. Kenanga 10',
            'delivery_instructions'=>'Titip resepsionis','maps_url'=>'https://maps.app.goo.gl/example','is_primary'=>1,
        ])->assertRedirect();
        $address = $this->customer->addresses()->where('label','Kantor')->sole();

        $this->post('/customer/cart/items',['package'=>'01-1','quantity'=>4])->assertRedirect();
        $this->from('/customer/cart')->post('/customer/cart/checkout', [
            'fulfillment' => 'delivery',
            'address_id' => $address->id,
            'scheduled_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'customer_notes' => 'Mohon tanpa sendok plastik',
        ])->assertRedirect('/customer/cart')->assertSessionHasErrors('scheduled_at');
        $this->get('/customer/cart')->assertOk()
            ->assertSee('value="delivery" selected', false)
            ->assertSee('value="'.$address->id.'" selected', false)
            ->assertSee('Mohon tanpa sendok plastik');
        $this->post('/customer/cart/checkout',[
            'fulfillment'=>'delivery','address_id'=>$address->id,
            'scheduled_at'=>now()->addDays(3)->format('Y-m-d H:i:s'),'customer_notes'=>'Mohon tanpa sendok plastik',
        ])->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame('Jl. Kenanga 10',$order->address);
        $this->assertSame('Titip resepsionis',$order->delivery_instructions);
        $this->assertSame('Mohon tanpa sendok plastik',$order->customer_notes);

        $this->put('/customer/addresses/'.$address->id,[
            'label'=>'Kantor','recipient_name'=>'Ayu','recipient_phone'=>'08123456789','address'=>'Jl. Kenanga 99',
            'delivery_instructions'=>'Pintu samping','maps_url'=>'https://maps.app.goo.gl/example','is_primary'=>1,
        ])->assertRedirect();
        $this->assertSame('Jl. Kenanga 10',$order->fresh()->address);

        $other = User::create(['name'=>'Other','email'=>'other-address@example.test','password'=>'another-test-pass']);
        $this->actingAs($other)->get('/customer/addresses')->assertOk();
        $this->put('/customer/addresses/'.$address->id,[
            'label'=>'Takeover','recipient_name'=>'Other','recipient_phone'=>'1','address'=>'Other address',
        ])->assertForbidden();
    }

    public function test_livewire_order_search_and_status_filters_use_only_the_customers_orders(): void
    {
        Livewire::actingAs($this->customer)->test(OrdersTable::class)
            ->assertSee('Paket makan')
            ->set('search','does-not-match')
            ->assertDontSee('Paket makan')
            ->set('search','Paket')
            ->set('status','completed')
            ->assertDontSee('Paket makan');
    }
}
