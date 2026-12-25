<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CertificateResource\Pages;
use App\Models\BugReport;
use App\Models\Certificate;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns;
use Filament\Tables\Filters;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|\UnitEnum|null $navigationGroup = 'Keamanan';

    protected static ?string $navigationLabel = 'Sertifikat';

    protected static ?string $modelLabel = 'Sertifikat';

    protected static ?string $pluralModelLabel = 'Sertifikat';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Components\Section::make('Data Sertifikat')
                    ->description('Data ini tampil ke publik di halaman /sertifikat setelah nomornya dimasukkan.')
                    ->components([
                        Forms\Components\Select::make('bug_report_id')
                            ->label('Laporan Bug Bounty (opsional)')
                            ->helperText('Kosongkan untuk sertifikat umum. Kode laporan, produk, dan tingkat risiko ikut tampil di halaman validasi.')
                            ->relationship(
                                'bugReport',
                                'reference',
                                fn (Builder $query) => $query->where(fn (Builder $q) => $q
                                    ->whereIn('status', ['valid', 'fixed', 'rewarded'])
                                    ->orWhereHas('certificate')),
                            )
                            ->getOptionLabelFromRecordUsing(fn (BugReport $record) => "{$record->reference} - {$record->name}")
                            ->searchable(['reference', 'name'])
                            ->preload()
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'Laporan ini sudah punya sertifikat.'])
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($report = BugReport::find($state)) {
                                    $set('recipient_name', $report->name);
                                }
                            })
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('number')
                            ->label('Nomor Sertifikat')
                            ->helperText('Samakan dengan nomor di sertifikat. Otomatis menjadi huruf besar tanpa spasi.')
                            ->required()
                            ->maxLength(100)
                            ->rule(fn (?Certificate $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                                $exists = Certificate::where('number', Certificate::normalizeNumber((string) $value))
                                    ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($exists) {
                                    $fail('Nomor sertifikat sudah dipakai.');
                                }
                            }),
                        Forms\Components\DatePicker::make('issued_at')
                            ->label('Tanggal Terbit')
                            ->default(now())
                            ->required(),
                        Forms\Components\TextInput::make('recipient_name')
                            ->label('Nama Penerima')
                            ->required()
                            ->maxLength(150),
                        Forms\Components\TextInput::make('achievement')
                            ->label('Pencapaian')
                            ->placeholder('Menemukan celah keamanan pada KEMUDI LMS')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('drive_url')
                            ->label('Link File Sertifikat (Google Drive)')
                            ->helperText('Link file gambar atau PDF, bukan folder. Atur akses Drive ke "Siapa saja yang memiliki link".')
                            ->placeholder('https://drive.google.com/file/d/.../view')
                            ->required()
                            ->maxLength(500)
                            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                if (! Certificate::driveFileId($value)) {
                                    $fail('Gunakan link file dari drive.google.com, bukan link folder.');
                                }
                            })
                            ->columnSpanFull(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->columns([
                Columns\TextColumn::make('number')->label('Nomor')->searchable()->copyable()->weight('bold'),
                Columns\TextColumn::make('recipient_name')->label('Penerima')->searchable(),
                Columns\TextColumn::make('achievement')->label('Pencapaian')->searchable()->limit(40),
                Columns\TextColumn::make('bugReport.reference')->label('Laporan Bug')->placeholder('Umum'),
                Columns\TextColumn::make('issued_at')->label('Terbit')->date()->sortable(),
            ])
            ->filters([
                Filters\TernaryFilter::make('bug_report_id')
                    ->label('Jenis')
                    ->nullable()
                    ->trueLabel('Bug bounty')
                    ->falseLabel('Umum'),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCertificates::route('/'),
            'create' => Pages\CreateCertificate::route('/create'),
            'edit' => Pages\EditCertificate::route('/{record}/edit'),
        ];
    }
}
