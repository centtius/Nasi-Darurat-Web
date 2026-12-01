<?php
namespace Tests\Feature;

use App\Filament\Pages\ManageUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class DonorUserVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'visibility_test','database.connections.visibility_test'=>
            ['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        foreach([
            'CREATE TABLE users (id INTEGER PRIMARY KEY,email TEXT,password TEXT,staff_role TEXT,app_role TEXT,account_status TEXT,deleted_at TEXT,remember_token TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE profiles (user_id INTEGER PRIMARY KEY,full_name TEXT,phone TEXT,address TEXT,updated_at TEXT)',
            'CREATE TABLE identity_documents (id INTEGER PRIMARY KEY,user_id INTEGER,nik TEXT,ktp_path TEXT,ktp_disk TEXT,uploaded_at TEXT)',
            'CREATE TABLE donor_applications (id INTEGER PRIMARY KEY,user_id INTEGER,status TEXT,submitted_at TEXT)',
            'CREATE TABLE ranger_profiles (user_id INTEGER)',
            'CREATE TABLE assistance_requests (id INTEGER PRIMARY KEY,user_id INTEGER,assistance_type TEXT,need_description TEXT,status TEXT,delivery_address TEXT,deleted_at TEXT,created_at TEXT)',
        ]as$sql)DB::statement($sql);
        for($id=1;$id<=7;$id++) {
            DB::table('users')->insert(['id'=>$id,'email'=>'user'.$id.'@example.test',
                'staff_role'=>$id===4?'super_admin':null,'app_role'=>in_array($id,[1,6])?'donor':'recipient',
                'account_status'=>'active','deleted_at'=>$id===6?now():null,'created_at'=>now()]);
            DB::table('profiles')->insert(['user_id'=>$id,'full_name'=>$id===1?'Ohim Uji':'Pengguna '.$id,
                'phone'=>'0800000000','address'=>'Alamat uji']);
        }
        DB::table('donor_applications')->insert([
            ['id'=>1,'user_id'=>1,'status'=>'approved'],['id'=>2,'user_id'=>2,'status'=>'pending'],
            ['id'=>3,'user_id'=>6,'status'=>'approved'],['id'=>4,'user_id'=>7,'status'=>'rejected'],
        ]);
        DB::table('ranger_profiles')->insert(['user_id'=>5]);
        DB::table('assistance_requests')->insert(['id'=>99,'user_id'=>1,'assistance_type'=>'staples',
            'need_description'=>'Sembako Ohim','status'=>'pending','delivery_address'=>'Alamat Ohim','created_at'=>now()]);
        $this->actingAs(User::findOrFail(4));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_donors_pending_and_rejected_applicants_remain_in_user_list(): void
    {
        $page=new ManageUsers();$listing=$page->listing();
        $this->assertEqualsCanonicalizing([1,2,3,7],array_column($listing['rows'],'id'));
        $this->assertSame(4,$listing['total']);$this->assertSame(4,$page->stats()['total']);
        $donor=collect($listing['rows'])->firstWhere('id',1);
        $this->assertTrue($donor['donor_approved']);
        $this->assertSame('donor',User::findOrFail(1)->app_role);
    }

    public function test_donor_profile_keeps_request_history_and_link_to_review(): void
    {
        $page=new ManageUsers();$page->user=1;$detail=$page->detail();
        $this->assertFalse($detail['missing']);$this->assertSame('Ohim Uji',$detail['name']);
        $this->assertSame(1,$detail['count']);
        $this->assertStringContainsString('/admin/assistance-requests/99',$detail['requests'][0]['url']);
        Livewire::test(ManageUsers::class)->set('user',1)->assertSee('Ohim Uji')
            ->assertSee('Akses Donatur disetujui')->assertSee('Detail Pengajuan')
            ->assertSee('/admin/assistance-requests/99',false);
    }

    public function test_switching_back_to_recipient_does_not_hide_or_duplicate_approved_donor(): void
    {
        DB::table('users')->where('id',1)->update(['app_role'=>'recipient']);
        DB::table('donor_applications')->insert(['id'=>5,'user_id'=>1,'status'=>'approved']);
        $rows=(new ManageUsers())->listing()['rows'];
        $this->assertSame(1,collect($rows)->where('id',1)->count());
        $this->assertTrue(collect($rows)->firstWhere('id',1)['donor_approved']);
    }

    public function test_blocked_donor_follows_status_filter_and_staff_deleted_remain_excluded(): void
    {
        DB::table('users')->where('id',1)->update(['account_status'=>'blocked']);
        $page=new ManageUsers();$page->status='ditangguhkan';
        $this->assertSame([1],array_column($page->listing()['rows'],'id'));
        $page->user=4;$this->assertTrue($page->detail()['missing']);
        $page->user=6;$this->assertTrue($page->detail()['missing']);
    }

    public function test_recipient_cannot_access_admin_user_management(): void
    {
        $this->actingAs(User::findOrFail(3))->get(ManageUsers::getUrl())->assertForbidden();
    }
}