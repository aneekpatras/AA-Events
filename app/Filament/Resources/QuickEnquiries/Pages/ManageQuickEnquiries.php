<?php

namespace App\Filament\Resources\QuickEnquiries\Pages;

use App\Filament\Resources\QuickEnquiries\QuickEnquiryResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageQuickEnquiries extends ManageRecords
{
    protected static string $resource = QuickEnquiryResource::class;

    protected ?string $subheading = 'People who left their number in the "Quick enquiry" box. New ones are shown in bold. Call them, then press "Mark as contacted".';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')->label('Download Excel file')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->tooltip('Downloads the enquiries you are looking at (including filters). Opens in Excel.')
                ->action(fn () => $this->downloadCsv()),
        ];
    }

    public function downloadCsv(): StreamedResponse
    {
        $query = $this->getFilteredSortedTableQuery();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Phone', 'Email', 'Event type', 'Status', 'Page', 'Notes', 'Received on']);
            $query->chunkById(200, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, array_map([\App\Filament\Resources\Bookings\Pages\ListBookings::class, 'safeCell'], [
                        $r->name, $r->phone, $r->email ?? '', $r->event_type ? $r->eventTypeLabel() : '', $r->status === 'new' ? 'New' : 'Contacted',
                        $r->page_url ?? '', $r->notes ?? '', $r->created_at->format('Y-m-d H:i'),
                    ]));
                }
            });
            fclose($out);
        }, 'aa-events-quick-enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
