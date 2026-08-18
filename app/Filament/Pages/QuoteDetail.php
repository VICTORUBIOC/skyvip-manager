<?php

namespace App\Filament\Pages;

use App\Actions\Quotes\GenerateQuotePdf;
use App\Enums\Access\PermissionName;
use App\Enums\Quotes\QuoteDocumentType;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Quote;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class QuoteDetail extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $slug = 'quotes/{record}';

    protected string $view = 'filament.pages.quote-detail';

    public Quote $quote;

    public function mount(int|string $record): void
    {
        $this->quote = Quote::query()
            ->with(['customer', 'student', 'aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport', 'flightType', 'charges', 'associatedCosts', 'passengers', 'documents.generatedBy', 'flights.route.originAirport', 'flights.route.destinationAirport', 'operation.flights'])
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->quote), 403);
    }

    public function getTitle(): string
    {
        return 'Cotizacion #'.$this->quote->id;
    }

    public function generatePdf(string $type)
    {
        try {
            $document = app(GenerateQuotePdf::class)->handle(
                auth()->user(),
                $this->quote,
                QuoteDocumentType::from($type),
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo generar el PDF.')->body($exception->getMessage())->danger()->send();

            return null;
        } catch (Throwable) {
            Notification::make()->title('No se pudo generar el PDF.')->body('Revisa los datos de la cotización e inténtalo nuevamente.')->danger()->send();

            return null;
        }

        $this->quote->load('documents.generatedBy');

        return Storage::disk('local')->download($document->path, $document->filename, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function canGenerateDocuments(): bool
    {
        return auth()->user()?->can('generateDocument', $this->quote) ?? false;
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewQuotes->value;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
