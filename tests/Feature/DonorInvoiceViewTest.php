<?php

namespace Tests\Feature;

use App\Support\DonationInvoice;
use Tests\TestCase;

class DonorInvoiceViewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-30 10:00:00+07:00'));
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
    }

    private function donation(array $changes = []): object
    {
        return (object) array_merge([
            'type' => 'money', 'gateway' => 'xendit', 'status' => 'awaiting_payment',
            'order_id' => 'DON-TEST-42', 'gateway_transaction_id' => 'invoice-test-42',
            'amount' => 100000, 'payment_method' => null, 'paid_at' => null,
            'expires_at' => '2026-12-01 12:00:00+00',
            'invoice_url' => 'https://checkout-staging.xendit.co/web/test-42',
        ], $changes);
    }

    private function render(object $donation, string $label): string
    {
        return view('admin.donations.invoice', [
            'invoice' => DonationInvoice::from($donation, $label), 'donationId' => 42,
        ])->render();
    }

    public function test_pending_invoice_has_link_and_details_without_claiming_payment(): void
    {
        $donation = $this->donation();
        $html = $this->render($donation, 'Menunggu Pembayaran');
        $this->assertStringContainsString('Lihat Invoice', $html);
        $this->assertStringNotContainsStringIgnoringCase('xendit', strip_tags($html));
        $this->assertStringContainsString('Buka tagihan', $html);
        $this->assertStringContainsString('DON-TEST-42', $html);
        $this->assertStringContainsString('invoice-test-42', $html);
        $this->assertStringContainsString('Rp 100.000', $html);
        $this->assertStringContainsString('Menunggu Pembayaran', $html);
        $this->assertStringContainsString('Batas pembayaran', $html);
        $this->assertStringContainsString('href="https://checkout-staging.xendit.co/web/test-42"', $html);
        $this->assertStringNotContainsString('Lihat Bukti Pembayaran', $html);
        $this->assertSame('awaiting_payment', $donation->status);
    }

    public function test_confirmed_payment_shows_receipt_and_paid_date(): void
    {
        $html = $this->render($this->donation(['status' => 'confirmed',
            'paid_at' => '2026-11-30 13:00:00+00', 'payment_method' => 'QRIS']), 'Terverifikasi');
        $this->assertStringContainsString('Lihat Bukti Pembayaran', $html);
        $this->assertStringContainsString('Pembayaran telah terkonfirmasi', $html);
        $this->assertStringContainsString('QRIS', $html);
        $this->assertStringContainsString('<dt>Dibayar</dt>', $html);
        $this->assertStringNotContainsString('<dt>Batas pembayaran</dt>', $html);
    }

    public function test_expired_invoice_remains_viewable_and_not_a_receipt(): void
    {
        $html = $this->render($this->donation(['status' => 'expired']), 'Kedaluwarsa');
        $this->assertStringContainsString('Kedaluwarsa', $html);
        $this->assertStringContainsString('Lihat Invoice', $html);
        $this->assertStringNotContainsString('Lihat Bukti Pembayaran', $html);
    }

    public function test_missing_invoice_shows_honest_message_and_no_external_button(): void
    {
        $html = $this->render($this->donation(['invoice_url' => null]), 'Menunggu Pembayaran');
        $this->assertStringContainsString('Tautan invoice belum tersedia', $html);
        $this->assertStringNotContainsString('Buka Invoice Xendit', $html);
    }

    public function test_unsafe_urls_and_html_are_not_rendered_as_active_content(): void
    {
        foreach (['javascript:alert(1)', 'https://xendit.co.evil.test/invoice',
            'http://checkout.xendit.co/web/test', 'https://user:pass@checkout.xendit.co/test'] as $url) {
            $this->assertNull(DonationInvoice::from($this->donation(['invoice_url' => $url]), 'Pending')['url']);
        }
        $html = $this->render($this->donation(['order_id' => '<script>alert(1)</script>']), 'Pending');
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_goods_and_non_xendit_donations_do_not_get_xendit_invoice(): void
    {
        $this->assertNull(DonationInvoice::from($this->donation(['type' => 'goods']), 'Pending'));
        $this->assertNull(DonationInvoice::from($this->donation(['gateway' => null]), 'Pending'));
    }
}
