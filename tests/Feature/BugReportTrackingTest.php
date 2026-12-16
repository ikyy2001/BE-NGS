<?php

namespace Tests\Feature;

use App\Mail\BugReportOtpMail;
use App\Models\BugReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BugReportTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Test dibatalkan: database bukan SQLite :memory:.');
        }
    }

    private function report(array $o = []): BugReport
    {
        return BugReport::create($o + [
            'reference' => BugReport::generateReference(),
            'name' => 'Peneliti', 'email' => 'peneliti@example.com', 'phone' => '+62 812-0000-0000',
            'title' => 'IDOR', 'scope' => 'kemudi-lms', 'severity' => 'high',
            'vulnerable_path' => '/x', 'description' => 'd', 'impact' => 'i', 'recommendation' => 'r',
            'status' => 'new', 'admin_notes' => 'RAHASIA',
        ]);
    }

    private function otpFor(BugReport $r): string
    {
        $code = null;
        $this->postJson('/api/bug-reports/otp', ['email' => $r->email, 'reference' => $r->reference])->assertOk();
        Mail::assertQueued(BugReportOtpMail::class, function ($m) use (&$code) {
            $code = $m->code;

            return true;
        });

        return $code;
    }

    private function lookup(BugReport $r, string $otp, ?string $email = null)
    {
        return $this->postJson('/api/bug-reports/lookup', [
            'email' => $email ?? $r->email, 'reference' => $r->reference, 'otp' => $otp,
        ]);
    }

    public function test_otp_goes_only_to_owner_and_response_is_generic(): void
    {
        Mail::fake();
        $r = $this->report();

        $ok = $this->postJson('/api/bug-reports/otp', ['email' => $r->email, 'reference' => $r->reference]);
        $bad = $this->postJson('/api/bug-reports/otp', ['email' => 'lain@example.com', 'reference' => $r->reference]);

        $this->assertSame($ok->json('message'), $bad->json('message'));
        Mail::assertQueuedCount(1);
        Mail::assertQueued(BugReportOtpMail::class, fn ($m) => $m->hasTo($r->email));
    }

    public function test_otp_reusable_within_20_minutes_then_expires(): void
    {
        Mail::fake();
        $r = $this->report();
        $code = $this->otpFor($r);

        $this->lookup($r, $code)->assertOk()->assertJsonPath('data.reference', $r->reference);
        $this->travel(19)->minutes();
        $this->lookup($r, $code)->assertOk();
        $this->travel(2)->minutes();
        $this->lookup($r, $code)->assertStatus(403);
    }

    public function test_new_otp_replaces_old_one(): void
    {
        Mail::fake();
        $r = $this->report();
        $old = $this->otpFor($r);
        $new = $this->otpFor($r);

        if ($old !== $new) {
            $this->lookup($r, $old)->assertStatus(403);
        }
        $this->lookup($r, $new)->assertOk();
    }

    public function test_locks_after_five_wrong_attempts(): void
    {
        Mail::fake();
        $r = $this->report();
        $code = $this->otpFor($r);
        $wrong = $code === '000000' ? '111111' : '000000';

        foreach (range(1, 5) as $_) {
            $this->lookup($r, $wrong)->assertStatus(403);
        }
        $this->lookup($r, $code)->assertStatus(403);
    }

    public function test_wrong_email_is_rejected_and_private_fields_hidden(): void
    {
        Mail::fake();
        $r = $this->report();
        $code = $this->otpFor($r);

        $this->lookup($r, $code, 'lain@example.com')->assertStatus(403);

        $body = $this->lookup($r, $code)->assertOk()->json('data');
        $this->assertArrayNotHasKey('admin_notes', $body);
        $this->assertArrayNotHasKey('phone', $body);
        $this->assertStringNotContainsString('RAHASIA', json_encode($body));
    }

    public function test_certificate_only_visible_when_rewarded_and_timeline_logged(): void
    {
        Mail::fake();
        $r = $this->report(['certificate_url' => 'https://drive.google.com/file/d/abc/view']);
        $code = $this->otpFor($r);

        $this->lookup($r, $code)->assertOk()->assertJsonPath('data.certificate_url', null);

        $r->update(['status' => 'rewarded']);
        $this->lookup($r, $code)->assertOk()
            ->assertJsonPath('data.certificate_url', 'https://drive.google.com/file/d/abc/view')
            ->assertJsonCount(2, 'data.timeline');
    }
}
