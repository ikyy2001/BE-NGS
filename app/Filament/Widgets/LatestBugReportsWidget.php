<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BugReportResource;
use App\Models\BugReport;
use Filament\Actions;
use Filament\Tables\Columns;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Schema;

class LatestBugReportsWidget extends BaseWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    /** Dashboard tetap jalan walau kode sudah di-deploy sebelum migration dijalankan. */
    public static function canView(): bool
    {
        return Schema::hasTable('bug_reports');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(BugReport::query()->latest()->limit(5))
            ->heading('Laporan Bug Terbaru')
            ->paginated(false)
            ->columns([
                Columns\TextColumn::make('reference')->label('Kode'),
                Columns\TextColumn::make('title')->label('Bug Case')->limit(40),
                Columns\TextColumn::make('scope')
                    ->label('Scope')
                    ->formatStateUsing(fn (string $state) => BugReport::SCOPES[$state] ?? $state),
                Columns\TextColumn::make('severity')
                    ->label('Risk')
                    ->badge()
                    ->color(fn (string $state) => BugReportResource::SEVERITY_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state) => BugReport::SEVERITIES[$state] ?? $state),
                Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => BugReport::STATUSES[$state] ?? $state),
                Columns\TextColumn::make('created_at')->label('Dikirim')->dateTime(),
            ])
            ->actions([
                Actions\Action::make('review')
                    ->label('Tinjau')
                    ->url(fn (BugReport $record) => BugReportResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
