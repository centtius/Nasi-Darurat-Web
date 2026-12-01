<?php
namespace Tests\Feature;

use App\Filament\Resources\DonorApplicationResource\Pages\ListDonorApplications;
use App\Models\DonorApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DonorApplicantProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'applicant_test','database.connections.applicant_test'=>
            ['driver'=>'sqlite','database'=>':memory:','prefix'=>''],'firebase.enabled'=>false]);
        foreach([
            'CREATE TABLE users (id INTEGER PRIMARY KEY,email TEXT,password TEXT,staff_role TEXT,app_role TEXT,account_status TEXT,deleted_at TEXT,remember_token TEXT,created_at TEXT,updated_at TEXT)',
            'CREATE TABLE profiles (user_id INTEGER PRIMARY KEY,full_name TEXT,phone TEXT,address TEXT)',
            'CREATE TABLE identity_documents (id INTEGER PRIMARY KEY,user_id INTEGER,nik TEXT,ktp_path TEXT,ktp_disk TEXT,uploaded_at TEXT)',
            'CREATE TABLE donor_applications (id INTEGER PRIMARY KEY,user_id INTEGER,status TEXT,submitted_at TEXT,reviewed_by INTEGER,reviewed_at TEXT,review_note TEXT,created_at TEXT,updated_at TEXT)',
        ]as$sql) DB::statement($sql);
        DB::table('users')->insert([
            ['id'=>1,'email'=>'applicant@example.test','staff_role'=>null,'app_role'=>'recipient','account_status'=>'active'],
            ['id'=>2,'email'=>'admin@example.test','staff_role'=>'super_admin','app_role'=>'recipient','account_status'=>'active'],
        ]);
        DB::table('profiles')->insert(['user_id'=>1,'full_name'=>'Pendaftar Uji','phone'=>'081234567890','address'=>'Alamat pendaftar uji']);
        DB::table('identity_documents')->insert(['id'=>7,'user_id'=>1,'nik'=>'1234567890123456',
            'ktp_path'=>'identity-documents/applicant-test.png','ktp_disk'=>'local']);
        DB::table('donor_applications')->insert(['id'=>10,'user_id'=>1,'status'=>'pending','submitted_at'=>now()]);
        Storage::fake('local');
        Storage::disk('local')->put('identity-documents/applicant-test.png','fixture-image');
        $this->actingAs(User::findOrFail(2));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_review_modal_shows_profile_and_private_identity_before_decision(): void
    {
        Livewire::test(ListDonorApplications::class)
            ->mountTableAction('review',DonorApplication::findOrFail(10))
            ->assertSee('Profil Pendaftar')->assertSee('Pendaftar Uji')->assertSee('applicant@example.test')
            ->assertSee('081234567890')->assertSee('Alamat pendaftar uji')
            ->assertSee('Foto KTP Pendaftar')->assertSee('/admin/identity-documents/7/file',false)
            ->assertDontSee('1234567890123456')->assertDontSee('identity-documents/applicant-test.png')
            ->assertSeeInOrder(['Profil Pendaftar','Keputusan']);
        $this->assertDatabaseHas('donor_applications',['id'=>10,'status'=>'pending']);
    }

    public function test_admin_can_approve_after_opening_profile(): void
    {
        Livewire::test(ListDonorApplications::class)
            ->mountTableAction('review',DonorApplication::findOrFail(10))
            ->setTableActionData(['decision'=>'approved'])->callMountedTableAction()->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('donor_applications',['id'=>10,'status'=>'approved','reviewed_by'=>2]);
        $this->assertDatabaseHas('users',['id'=>1,'app_role'=>'donor']);
    }

    public function test_rejection_still_requires_reason(): void
    {
        Livewire::test(ListDonorApplications::class)
            ->callTableAction('review',DonorApplication::findOrFail(10),data:['decision'=>'rejected','review_note'=>''])
            ->assertHasTableActionErrors(['review_note'=>'required']);
        $this->assertDatabaseHas('donor_applications',['id'=>10,'status'=>'pending']);
    }

    public function test_missing_profile_and_identity_are_displayed_honestly(): void
    {
        DB::table('profiles')->delete();DB::table('identity_documents')->delete();
        Livewire::test(ListDonorApplications::class)->mountTableAction('review',DonorApplication::findOrFail(10))
            ->assertSee('Belum diisi')->assertSee('Belum ada foto KTP untuk akun ini.');
    }

    public function test_recipient_cannot_open_admin_applications(): void
    {
        $this->actingAs(User::findOrFail(1))->get(ListDonorApplications::getUrl())->assertForbidden();
    }
}