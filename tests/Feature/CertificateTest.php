<?php

namespace Tests\Feature;

use App\Filament\Resources\CertificateResource\Pages\CreateCertificate;
use App\Filament\Resources\CertificateResource\Pages\EditCertificate;
use App\Filament\Resources\CertificateResource\Pages\ListCertificates;
use App\Http\Resources\BugReportTrackingResource;
use App\Models\BugReport;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private const DRIVE = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOp/view?usp=sharing';

    private function report(): BugReport
    {
        return BugReport::create([
            'reference' => 'NGS-BB-ABCD1234', 'name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '0812999',
            'title' => 'JUDUL-RAHASIA', 'scope' => 'kemudi-lms', 'severity' => 'low', 'vulnerable_path' => 'x',
            'description' => 'ISI-RAHASIA', 'impact' => 'x', 'recommendation' => 'x', 'status' => 'rewarded',
        ]);
    }

    private function certificate(array $extra = []): Certificate
    {
        return Certificate::create($extra + [
            'number' => '001/ngs/XII/2026', 'recipient_name' => 'Budi', 'achievement' => 'Penemu celah',
            'drive_url' => self::DRIVE, 'issued_at' => '2026-12-25',
        ]);
    }

    public function test_verify_ignores_case_and_spaces(): void
    {
        $this->certificate();

        $this->postJson('/api/certificates/verify', ['number' => ' 001/NGS/xii / 2026 '])->assertOk()
            ->assertJsonPath('data.number', '001/NGS/XII/2026')
            ->assertJsonPath('data.issued_at', '2026-12-25')
            ->assertJsonPath('data.drive_file_id', '1AbCdEfGhIjKlMnOp')
            ->assertJsonPath('data.bug_bounty', null);
    }

    public function test_unknown_and_empty_numbers_are_rejected(): void
    {
        $this->certificate();
        $this->postJson('/api/certificates/verify', ['number' => '001'])->assertNotFound()->assertJsonPath('success', false);
        $this->postJson('/api/certificates/verify', [])->assertStatus(422);
    }

    public function test_bug_bounty_shows_only_public_fields_and_links_to_tracker(): void
    {
        $report = $this->report();
        $this->certificate(['bug_report_id' => $report->id]);

        $response = $this->postJson('/api/certificates/verify', ['number' => '001/NGS/XII/2026'])->assertOk()
            ->assertJsonPath('data.bug_bounty', [
                'reference' => 'NGS-BB-ABCD1234', 'scope_label' => 'KEMUDI LMS', 'severity_label' => 'Low',
            ]);
        foreach (['budi@example.com', '0812999', 'RAHASIA'] as $private) {
            $this->assertStringNotContainsString($private, $response->getContent());
        }

        $tracked = (new BugReportTrackingResource($report->fresh()))->resolve();
        $this->assertSame('001/NGS/XII/2026', $tracked['certificate_number']);
        $this->assertSame(self::DRIVE, $tracked['certificate_url']);

        $report->delete();
        $this->postJson('/api/certificates/verify', ['number' => '001/NGS/XII/2026'])->assertOk()
            ->assertJsonPath('data.bug_bounty', null);
    }

    public function test_verify_is_rate_limited(): void
    {
        foreach (range(1, 10) as $_) {
            $this->postJson('/api/certificates/verify', ['number' => 'X'])->assertNotFound();
        }
        $this->postJson('/api/certificates/verify', ['number' => 'X'])->assertStatus(429);
    }

    public function test_drive_links(): void
    {
        $id = '1AbCdEfGhIjKlMnOp';
        $this->assertSame($id, Certificate::driveFileId("https://drive.google.com/open?id=$id"));
        $this->assertNull(Certificate::driveFileId("https://drive.google.com/drive/folders/$id"));
        $this->assertNull(Certificate::driveFileId("https://evil.test/file/d/$id/view"));
        $this->assertNull(Certificate::driveFileId("javascript://drive.google.com/file/d/$id"));
    }

    public function test_admin_can_create_edit_and_gets_validation(): void
    {
        $this->actingAs(User::factory()->create());
        $report = $this->report();
        $form = ['number' => 'ngs-1', 'achievement' => 'Penemu celah', 'drive_url' => self::DRIVE, 'issued_at' => '2026-12-25'];

        Livewire::test(CreateCertificate::class)
            ->fillForm(['bug_report_id' => $report->id])
            ->assertFormSet(['recipient_name' => 'Budi'])
            ->fillForm($form)->call('create')->assertHasNoFormErrors();
        $certificate = Certificate::sole();
        $this->assertSame('NGS-1', $certificate->number);

        Livewire::test(CreateCertificate::class)
            ->fillForm(['number' => 'NGS -1', 'recipient_name' => 'A', 'drive_url' => 'https://drive.google.com/drive/folders/1AbCdEfGhIjKl', 'bug_report_id' => $report->id] + $form)
            ->call('create')->assertHasFormErrors(['number', 'drive_url', 'bug_report_id']);

        Livewire::test(EditCertificate::class, ['record' => $certificate->id])
            ->fillForm(['achievement' => 'Baru'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Baru', $certificate->fresh()->achievement);
        Livewire::test(ListCertificates::class)->assertCanSeeTableRecords([$certificate]);
    }
}
