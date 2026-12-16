<?php

namespace Tests\Feature;

use App\Filament\Resources\BugReportResource\Pages\EditBugReport;
use App\Filament\Resources\BugReportResource\Pages\ListBugReports;
use App\Filament\Widgets\LatestBugReportsWidget;
use App\Models\BugReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BugReportTest extends TestCase
{
    use RefreshDatabase;

    /** Pengaman: RefreshDatabase mengosongkan DB, jadi hanya boleh jalan di SQLite memori. */
    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Test dibatalkan: database bukan SQLite :memory:.');
        }
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Peneliti',
            'email' => 'peneliti@example.com',
            'phone' => '+62 812-0000-0000',
            'title' => 'IDOR pada profil',
            'scope' => 'kemudi-lms',
            'severity' => 'high',
            'vulnerable_path' => '/api/users/{id}',
            'description' => 'Langkah reproduksi',
            'impact' => 'Data pengguna lain terbaca',
            'recommendation' => 'Cek kepemilikan data',
            'consent' => '1',
        ], $overrides);
    }

    public function test_valid_report_is_stored_with_private_attachments(): void
    {
        Storage::fake('local');

        $response = $this->post('/api/bug-reports', $this->payload([
            'attachments' => [
                UploadedFile::fake()->image('bukti.png'),
                UploadedFile::fake()->create('poc.pdf', 100, 'application/pdf'),
            ],
        ]), ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonStructure(['data' => ['reference']]);

        $report = BugReport::sole();
        $this->assertSame('new', $report->status);
        $this->assertCount(2, $report->attachments);
        foreach ($report->attachments as $file) {
            Storage::disk('local')->assertExists($file['path']);
        }

        $report->delete();
        Storage::disk('local')->assertDirectoryEmpty('bug-reports');
    }

    public function test_dangerous_files_and_invalid_input_are_rejected(): void
    {
        Storage::fake('local');

        foreach (['shell.php' => 'application/x-php', 'x.svg' => 'image/svg+xml', 'x.html' => 'text/html'] as $name => $mime) {
            $this->postJson('/api/bug-reports', $this->payload([
                'attachments' => [UploadedFile::fake()->create($name, 1, $mime)],
            ]))->assertUnprocessable()->assertJsonValidationErrors('attachments.0');
        }

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $this->postJson('/api/bug-reports', $this->payload(['severity' => 'urgent']))->assertJsonValidationErrors('severity');
        $this->postJson('/api/bug-reports', $this->payload(['scope' => 'lain']))->assertJsonValidationErrors('scope');
        $this->postJson('/api/bug-reports', $this->payload(['consent' => '0']))->assertJsonValidationErrors('consent');
        $this->postJson('/api/bug-reports', $this->payload(['_hp' => 'bot']))->assertJsonValidationErrors('_hp');
        $this->postJson('/api/bug-reports', $this->payload(['status' => 'rewarded']))->assertCreated();

        $this->assertSame('new', BugReport::sole()->status);
    }

    public function test_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/bug-reports', [])->assertUnprocessable();
        }

        $this->postJson('/api/bug-reports', [])->assertTooManyRequests();
    }

    public function test_one_email_cannot_flood_even_from_many_ips(): void
    {
        $send = fn (int $ip, array $data) => $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$ip"])
            ->postJson('/api/bug-reports', $this->payload($data));

        // Kiriman gagal validasi tidak mengurangi jatah email.
        $send(1, ['title' => ''])->assertUnprocessable();

        for ($i = 1; $i <= 5; $i++) {
            $send($i, [])->assertCreated();
        }

        $send(6, ['email' => 'PENELITI@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('success', false);
        $this->assertSame(5, BugReport::count());
    }

    public function test_total_saved_reports_per_hour_is_capped(): void
    {
        $send = fn (int $i) => $this->withServerVariables(['REMOTE_ADDR' => "10.0.1.$i"])
            ->postJson('/api/bug-reports', $this->payload(['email' => "u$i@example.com"]));

        for ($i = 1; $i <= 30; $i++) {
            $send($i)->assertCreated();
        }

        $send(31)->assertTooManyRequests();
        $this->assertSame(30, BugReport::count());
    }

    public function test_admin_can_review_report_in_dashboard(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bug-reports/a.pdf', 'isi');

        $report = BugReport::create(collect($this->payload())->except('consent')->all() + [
            'reference' => BugReport::generateReference(),
            'attachments' => [['path' => 'bug-reports/a.pdf', 'name' => 'a.pdf', 'size' => 3]],
        ]);

        $this->actingAs(User::factory()->create());

        Livewire::test(ListBugReports::class)->assertCanSeeTableRecords([$report]);
        Livewire::test(LatestBugReportsWidget::class)->assertCanSeeTableRecords([$report]);
        Livewire::test(EditBugReport::class, ['record' => $report->getKey()])
            ->assertSee('IDOR pada profil')
            ->fillForm(['status' => 'valid'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->callAction('download_attachment_0')
            ->assertFileDownloaded($report->reference.'-lampiran-1.pdf');

        $this->assertSame('valid', $report->fresh()->status);
    }
}
