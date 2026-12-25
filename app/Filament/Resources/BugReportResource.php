<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BugReportResource\Pages;
use App\Models\BugReport;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Schema;
use Filament\Tables\Columns;
use Filament\Tables\Filters;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class BugReportResource extends Resource
{
    protected static ?string $model = BugReport::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bug-ant';

    protected static string|\UnitEnum|null $navigationGroup = 'Keamanan';

    protected static ?string $navigationLabel = 'Bug Bounty';

    protected static ?string $modelLabel = 'Laporan Bug';

    protected static ?string $pluralModelLabel = 'Laporan Bug';

    public const SEVERITY_COLORS = [
        'low' => 'gray',
        'medium' => 'info',
        'high' => 'warning',
        'critical' => 'danger',
    ];

    /** Laporan hanya masuk dari form publik. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = BugReport::where('status', 'new')->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Components\Section::make('Pelapor')
                    ->components([
                        TextEntry::make('reference')->label('Kode Laporan')->copyable(),
                        TextEntry::make('created_at')->label('Dikirim')->dateTime(),
                        TextEntry::make('name')->label('Nama'),
                        TextEntry::make('email')->label('Email')->copyable(),
                        TextEntry::make('phone')->label('Telepon')->copyable(),
                    ])->columns(2)->columnSpanFull(),

                Components\Section::make('Detail Celah')
                    ->components([
                        TextEntry::make('title')->label('Bug Case')->columnSpanFull(),
                        TextEntry::make('scope')
                            ->label('Scope')
                            ->formatStateUsing(fn (string $state) => BugReport::SCOPES[$state] ?? $state),
                        TextEntry::make('severity')
                            ->label('Risk Status')
                            ->badge()
                            ->color(fn (string $state) => self::SEVERITY_COLORS[$state] ?? 'gray')
                            ->formatStateUsing(fn (string $state) => BugReport::SEVERITIES[$state] ?? $state),
                        TextEntry::make('vulnerable_path')->label('Path Celah')->copyable()->columnSpanFull(),
                        TextEntry::make('description')->label('Description')->columnSpanFull()
                            ->extraAttributes(['style' => 'white-space: pre-wrap']),
                        TextEntry::make('impact')->label('Impact')->columnSpanFull()
                            ->extraAttributes(['style' => 'white-space: pre-wrap']),
                        TextEntry::make('recommendation')->label('Recommendation Solutions')->columnSpanFull()
                            ->extraAttributes(['style' => 'white-space: pre-wrap']),
                        TextEntry::make('attachment_names')
                            ->label('Lampiran (unduh lewat tombol di atas)')
                            ->state(fn (BugReport $record) => array_column($record->attachments ?? [], 'name'))
                            ->listWithLineBreaks()
                            ->placeholder('Tidak ada lampiran')
                            ->columnSpanFull(),
                    ])->columns(2)->columnSpanFull(),

                Components\Section::make('Sertifikat')
                    ->description('Untuk sertifikat yang bisa divalidasi di /sertifikat, buat lewat menu Sertifikat dan pilih laporan ini. Link di bawah hanya dipakai jika belum ada sertifikat bernomor. Tampil ke pelapor saat status "Sertifikat Terkirim".')
                    ->components([
                        Forms\Components\TextInput::make('certificate_url')
                            ->label('Link Sertifikat (Google Drive)')
                            ->url()
                            ->maxLength(500)
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                $host = parse_url((string) $value, PHP_URL_HOST);
                                if (! in_array($host, ['drive.google.com', 'docs.google.com'], true)) {
                                    $fail('Link harus dari drive.google.com atau docs.google.com.');
                                }
                            })
                            ->columnSpanFull(),
                        Forms\Components\DateTimePicker::make('certificate_issued_at')->label('Tanggal Terbit'),
                    ])->columns(2)->columnSpanFull(),

                Components\Section::make('Triase')
                    ->components([
                        Forms\Components\Select::make('status')
                            ->label('Status Laporan')
                            ->options(BugReport::STATUSES)
                            ->required(),
                        Forms\Components\Select::make('severity')
                            ->label('Risk Status (setelah verifikasi)')
                            ->options(BugReport::SEVERITIES)
                            ->required(),
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Catatan Internal')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Columns\TextColumn::make('reference')->label('Kode')->searchable(),
                Columns\TextColumn::make('title')->label('Bug Case')->searchable()->limit(40)->weight('bold'),
                Columns\TextColumn::make('scope')
                    ->label('Scope')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => BugReport::SCOPES[$state] ?? $state),
                Columns\TextColumn::make('severity')
                    ->label('Risk')
                    ->badge()
                    ->color(fn (string $state) => self::SEVERITY_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state) => BugReport::SEVERITIES[$state] ?? $state),
                Columns\TextColumn::make('name')->label('Pelapor')->searchable(),
                Columns\TextColumn::make('email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => BugReport::STATUSES[$state] ?? $state),
                Columns\TextColumn::make('created_at')->label('Dikirim')->dateTime()->sortable(),
            ])
            ->filters([
                Filters\SelectFilter::make('scope')->options(BugReport::SCOPES),
                Filters\SelectFilter::make('severity')->label('Risk Status')->options(BugReport::SEVERITIES),
                Filters\SelectFilter::make('status')->options(BugReport::STATUSES),
            ])
            ->actions([
                Actions\EditAction::make()->label('Tinjau'),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Unduhan lewat panel admin (perlu login); file tidak punya URL publik. */
    public static function downloadAttachment(BugReport $record, int $index): mixed
    {
        $file = $record->attachments[$index] ?? null;

        if (! $file || ! Storage::disk(BugReport::DISK)->exists($file['path'])) {
            \Filament\Notifications\Notification::make()->title('File tidak ditemukan.')->danger()->send();

            return null;
        }

        $extension = pathinfo($file['path'], PATHINFO_EXTENSION);
        $filename = $record->reference.'-lampiran-'.($index + 1).'.'.$extension;

        return Storage::disk(BugReport::DISK)->download($file['path'], $filename);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBugReports::route('/'),
            'edit' => Pages\EditBugReport::route('/{record}/edit'),
        ];
    }
}
