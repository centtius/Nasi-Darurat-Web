<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('pgsql', DB::getDriverName());
        $this->assertTrue(app()->environment('testing'));
        $this->assertContains(config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost', '::1']);
    }

    public function test_all_designed_columns_and_foreign_keys_exist(): void
    {
        $tables = json_decode(file_get_contents(base_path('docs/schema.json')), true);
        $count = 0;
        foreach ($tables as $table) {
            $expected = array_column($table['columns'], 'name');
            $actual = Schema::getColumnListing($table['name']);
            sort($expected);
            sort($actual);
            $this->assertSame([], array_values(array_diff($expected, $actual)), $table['name'].' must retain every original column');
            $count += count($actual);
        }
        $this->assertSame(20, count($tables));
        $this->assertGreaterThanOrEqual(202, $count);
        $keys = DB::table('information_schema.table_constraints')
            ->where('constraint_schema', 'public')->where('constraint_type', 'FOREIGN KEY')
            ->whereIn('table_name', array_column($tables, 'name'))->count();
        $this->assertGreaterThanOrEqual(37, $keys);
    }

    public function test_policy_has_three_requests_and_thirty_thousand_total(): void
    {
        $policy = DB::table('assistance_policy')->sole();
        $this->assertSame(3, $policy->monthly_request_limit);
        $this->assertSame('30000.00', $policy->max_request_cost);
        $this->assertSame(2, $policy->sembako_monthly_request_limit);
        $this->assertSame('100000.00', $policy->sembako_max_request_cost);
        $this->rejects(fn () => DB::table('assistance_policy')->insert(['id'=>2, 'created_at'=>now(), 'updated_at'=>now()]));
    }

    public function test_invalid_staff_role_and_missing_profile_owner_are_rejected(): void
    {
        $this->rejects(fn () => DB::table('users')->insert(['email'=>'invalid@example.test', 'password'=>'hash', 'staff_role'=>'donor', 'created_at'=>now(), 'updated_at'=>now()]));
        $this->rejects(fn () => DB::table('profiles')->insert(['user_id'=>9223372036854775806, 'full_name'=>'Missing', 'phone'=>'0800', 'created_at'=>now(), 'updated_at'=>now()]));
    }

    public function test_only_one_pending_or_approved_donor_application_is_allowed(): void
    {
        $user = User::factory()->create();
        $data = ['user_id'=>$user->id, 'status'=>'pending', 'submitted_at'=>now(), 'created_at'=>now(), 'updated_at'=>now()];
        DB::table('donor_applications')->insert($data);
        $this->rejects(fn () => DB::table('donor_applications')->insert($data));
    }

    public function test_processing_month_uses_jakarta_time_and_cannot_be_moved(): void
    {
        $user = User::factory()->create();
        $id = DB::table('assistance_requests')->insertGetId($this->cashRequest($user->id));
        DB::table('assistance_requests')->where('id', $id)->update(['status'=>'processing', 'processing_started_at'=>'2026-10-31T17:00:00+00:00', 'quota_month'=>'2026-11-01']);
        $this->assertSame('2026-11-01', DB::table('assistance_requests')->where('id', $id)->value('quota_month'));
        $this->rejects(fn () => DB::table('assistance_requests')->where('id', $id)->update(['processing_started_at'=>'2026-10-31T16:59:59+00:00', 'quota_month'=>'2026-10-01']));
        $id2 = DB::table('assistance_requests')->insertGetId($this->cashRequest($user->id));
        $this->rejects(fn () => DB::table('assistance_requests')->where('id', $id2)->update(['processing_started_at'=>'2026-10-31T17:00:00+00:00', 'quota_month'=>'2026-10-01']));
        DB::table('assistance_requests')->where('id', $id2)->update(['processing_started_at'=>'2026-10-31T16:59:59.999999+00:00', 'quota_month'=>'2026-10-01']);
        $this->assertSame('2026-10-01', DB::table('assistance_requests')->where('id', $id2)->value('quota_month'));
    }

    public function test_reviews_keep_history_but_only_one_current_decision(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['staff_role' => 'super_admin']);
        $id = DB::table('assistance_requests')->insertGetId($this->cashRequest($user->id));
        $data = ['request_id'=>$id, 'review_type'=>'normal', 'decision'=>'approved', 'approved_budget'=>30000, 'reviewed_by'=>$admin->id, 'reviewed_at'=>now(), 'created_at'=>now(), 'updated_at'=>now()];
        DB::table('assistance_reviews')->insert($data + ['is_current'=>false]);
        DB::table('assistance_reviews')->insert($data);
        $this->assertSame(2, DB::table('assistance_reviews')->where('request_id', $id)->count());
        $this->rejects(fn () => DB::table('assistance_reviews')->insert($data));
    }

    public function test_donations_are_not_limited_to_the_assistance_cap(): void
    {
        $user = User::factory()->create();
        $destination = DB::table('payment_destinations')->insertGetId(['channel'=>'bank_transfer', 'provider_name'=>'Test Bank', 'account_name'=>'Test only', 'account_number'=>'000000', 'created_at'=>now(), 'updated_at'=>now()]);
        $id = DB::table('donations')->insertGetId(['donor_id'=>$user->id, 'payment_destination_id'=>$destination, 'amount'=>100000, 'created_at'=>now(), 'updated_at'=>now()]);
        $this->assertSame('100000.00', DB::table('donations')->where('id', $id)->value('amount'));
        $this->rejects(fn () => DB::table('donations')->where('id', $id)->update(['status'=>'confirmed']));
    }

    public function test_report_requires_exactly_one_target(): void
    {
        $user = User::factory()->create();
        $this->rejects(fn () => DB::table('abuse_reports')->insert(['reporter_id'=>$user->id, 'reason'=>'Test', 'created_at'=>now(), 'updated_at'=>now()]));
    }

    private function cashRequest(int $userId): array
    {
        return ['user_id'=>$userId, 'assistance_type'=>'money', 'need_description'=>'Test only', 'reason'=>'Test only', 'recipient_name'=>'Test', 'contact_phone'=>'080000', 'requested_amount'=>25000, 'fulfillment_method'=>'transfer', 'recipient_payment_channel'=>'bank_transfer', 'recipient_payment_provider'=>'Test Bank', 'recipient_account_number'=>'000000', 'recipient_account_name'=>'Test', 'created_at'=>now(), 'updated_at'=>now()];
    }

    private function rejects(callable $operation): void
    {
        try {
            DB::transaction($operation);
            $this->fail('Invalid data should have been rejected.');
        } catch (QueryException $exception) {
            $this->assertContains($exception->errorInfo[0], ['23503','23505','23514','P0001']);
        }
    }
}
