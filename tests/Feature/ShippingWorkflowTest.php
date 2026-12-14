<?php
namespace Tests\Feature;

use App\Models\AssistanceRequest;
use App\Models\Distribution;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShippingWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_operator_quotes_books_once_and_recipient_tracks_and_sends_proof(): void
    {
        Http::preventStrayRequests();
        config(['services.biteship.key'=>'biteship_test.fixture']);
        Http::fake([
            '*/v1/rates/couriers' => Http::response(['success'=>true,'pricing'=>[['courier_code'=>'jne','courier_service_code'=>'reg','price'=>15000]]]),
            '*/v1/orders' => Http::response(['success'=>true,'id'=>'order-one','status'=>'confirmed','courier'=>['company'=>'jne','tracking_id'=>'track-one']]),
            '*/v1/trackings/track-one' => Http::response(['success'=>true,'status'=>'delivered','waybill_id'=>'waybill-one']),
        ]);
        Storage::fake('local');
        $owner=User::factory()->create();
        $admin=User::factory()->create(['staff_role'=>'super_admin']);
        $request=AssistanceRequest::forceCreate(['user_id'=>$owner->id,'assistance_type'=>'staples','aid_category'=>'staples','reason'=>'Uji pengiriman',
            'need_description'=>'Paket uji','recipient_name'=>'Penerima Uji','contact_phone'=>'0800000000','fulfillment_method'=>'external_delivery',
            'requested_provider'=>'Biteship','delivery_address'=>'Alamat tujuan uji','status'=>'approved']);
        $review=DB::table('assistance_reviews')->insertGetId(['request_id'=>$request->id,'review_type'=>'normal','decision'=>'approved','approved_budget'=>30000,
            'reviewed_by'=>$admin->id,'reviewed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $d=Distribution::create(['request_id'=>$request->id,'review_id'=>$review,'operator_id'=>$admin->id,'assistance_amount'=>30000,'status'=>'preparing']);
        $this->actingAs($admin,'web')->followingRedirects()->get(route('admin.shipping.show',$d))->assertOk()->assertSee('Cek ongkir');
        $this->post(route('admin.shipping.quote',$d),['origin_contact_name'=>'Pengirim Uji','origin_contact_phone'=>'0800000000',
            'origin_address'=>'Alamat penjemputan uji','origin_postal_code'=>'50111','destination_postal_code'=>'50112','weight'=>700])
            ->assertSessionHasNoErrors()->assertRedirect();
        $data=['service'=>0,'nonce'=>session('shipping_quote_'.$d->id)['nonce']];
        config(['services.biteship.key'=>'biteship_live.fixture']);
        $this->post(route('admin.shipping.book',$d), $data)->assertSessionHasErrors('shipping');
        Http::assertSentCount(1);
        config(['services.biteship.key'=>'biteship_test.fixture']);
        $this->post(route('admin.shipping.book',$d),$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('admin.shipping.book',$d),$data)->assertRedirect();
        $this->assertSame(15000,(int)$d->fresh()->shipping_fee);
        Sanctum::actingAs(User::factory()->create());
        $path='/api/assistance-requests/'.$request->id;
        $this->getJson($path.'/tracking')->assertNotFound();
        Sanctum::actingAs($owner);
        $this->getJson($path.'/tracking')->assertOk()->assertJsonPath('data.status','delivered');
        $this->assertDatabaseHas('deliveries', ['distribution_id' => $d->id,
            'biteship_status' => 'delivered', 'external_reference' => 'waybill-one']);
        $this->assertSame('preparing', $d->fresh()->status);
        Http::assertSentCount(3);
        $d->forceFill(['disbursed_at'=>now(),'operator_proof_path'=>'synthetic','status'=>'disbursed'])->save();
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=');
        $this->postJson($path.'/receipt',['photo'=>UploadedFile::fake()->createWithContent('test.png',$png)])->assertCreated();
        $this->getJson($path.'/receipt')->assertJsonPath('data.status','pending');
        $receipt=DB::table('receipt_submissions')->where('distribution_id',$d->id)->sole();
        $this->actingAs($admin,'web')->get(route('admin.receipts.photo',$receipt->id))->assertOk();
        $this->post(route('admin.receipts.review',[$d,$receipt->id]),['decision'=>'accepted'])->assertRedirect();
        $this->assertDatabaseHas('receipt_submissions',['id'=>$receipt->id,'status'=>'accepted']);
    }
}
