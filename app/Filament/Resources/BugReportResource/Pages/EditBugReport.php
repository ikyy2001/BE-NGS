<?php

namespace App\Filament\Resources\BugReportResource\Pages;

use App\Filament\Resources\BugReportResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBugReport extends EditRecord
{
    protected static string $resource = BugReportResource::class;

    protected function getHeaderActions(): array
    {
        $downloads = [];

        foreach (array_keys($this->getRecord()->attachments ?? []) as $index) {
            $downloads[] = Actions\Action::make('download_attachment_'.$index)
                ->label('Lampiran '.($index + 1))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->action(fn () => BugReportResource::downloadAttachment($this->getRecord(), $index));
        }

        return [...$downloads, Actions\DeleteAction::make()];
    }
}
