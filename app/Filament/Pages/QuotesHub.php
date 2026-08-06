<?php

namespace App\Filament\Pages;

use App\Actions\Quotes\ChangeQuoteStatus;
use App\Actions\Quotes\ConvertQuoteToFlight;
use App\Actions\Quotes\DuplicateQuote;
use App\Actions\Quotes\GenerateQuotePdf;
use App\Enums\Access\PermissionName;
use App\Enums\Quotes\QuoteStatus;
use App\Enums\Quotes\QuoteDocumentType;
use App\Exceptions\FlightConflictException;
use App\Filament\Pages\Concerns\NotifiesFlightConflicts;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\Route;
use App\ValueObjects\Quotes\QuoteConversionData;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;
use UnitEnum;

class QuotesHub extends Page
{
    use NotifiesFlightConflicts;
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationLabel = 'Cotizaciones';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 30;

    public string $search = '';

    public string $statusFilter = '';

    public ?int $customerFilter = null;

    public ?int $aircraftFilter = null;

    public string $createdDateFilter = '';

    protected string $view = 'filament.pages.quotes-hub';

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewQuotes->value;
    }

    public function getTitle(): string
    {
        return 'Cotizaciones';
    }

    /**
     * @return array<int, array{label: string, value: int|string}>
     */
    public function summaryItems(): array
    {
        return [
            ['label' => 'Total', 'value' => Quote::count()],
            ['label' => 'Borradores', 'value' => Quote::where('status', QuoteStatus::Draft->value)->count()],
            ['label' => 'Enviadas', 'value' => Quote::where('status', QuoteStatus::Sent->value)->count()],
            ['label' => 'Convertidas', 'value' => Quote::where('status', QuoteStatus::Converted->value)->count()],
            ['label' => 'Desestimadas', 'value' => Quote::where('status', QuoteStatus::Dismissed->value)->count()],
        ];
    }

    public function sendQuote(int $quoteId): void
    {
        app(ChangeQuoteStatus::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
            toStatus: QuoteStatus::Sent,
            notes: 'Enviada desde pantalla de cotizaciones.',
        );

        Notification::make()
            ->title('Cotizacion marcada como enviada.')
            ->success()
            ->send();
    }

    public function dismissQuote(int $quoteId, string $reason = 'Desestimada desde pantalla de cotizaciones.'): void
    {
        app(ChangeQuoteStatus::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
            toStatus: QuoteStatus::Dismissed,
            notes: $reason,
        );

        Notification::make()
            ->title('Cotizacion desestimada.')
            ->success()
            ->send();
    }

    public function duplicateQuote(int $quoteId): void
    {
        app(DuplicateQuote::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
        );

        Notification::make()
            ->title('Cotizacion duplicada como borrador.')
            ->success()
            ->send();
    }

    public function generateCommercialPdf(int $quoteId)
    {
        $quote = Quote::query()->findOrFail($quoteId);

        try {
            $document = app(GenerateQuotePdf::class)->handle(
                auth()->user(),
                $quote,
                QuoteDocumentType::Commercial,
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo generar el PDF comercial.')->body($exception->getMessage())->danger()->send();

            return null;
        } catch (Throwable) {
            Notification::make()->title('No se pudo generar el PDF comercial.')->body('Revisa los datos de la cotización e inténtalo nuevamente.')->danger()->send();

            return null;
        }

        return Storage::disk('local')->download($document->path, $document->filename, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function convertQuote(int $quoteId): void
    {
        $quote = Quote::query()
            ->with('flights')
            ->findOrFail($quoteId);
        $alreadyConverted = $quote->flights->isNotEmpty() || $quote->status === QuoteStatus::Converted;

        try {
            $flight = app(ConvertQuoteToFlight::class)->handle(
                actor: auth()->user(),
                quote: $quote,
                data: new QuoteConversionData(
                    dispatchNotes: 'Vuelo creado desde pantalla de cotizaciones.',
                ),
            );
        } catch (FlightConflictException $exception) {
            $this->notifyFlightConflict($exception);

            return;
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se pudo convertir la cotización.')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        if ($alreadyConverted) {
            Notification::make()
                ->title('Esta cotizacion ya fue convertida. Abriendo el vuelo existente.')
                ->info()
                ->send();
        }

        $this->redirect(FlightDetail::getUrl(['record' => $flight->id], panel: 'admin', isAbsolute: false), navigate: true);
    }

    /**
     * @return Collection<int, Quote>
     */
    public function quotes(): Collection
    {
        return Quote::query()
            ->with(['customer', 'aircraft', 'route', 'flightType', 'flights'])
            ->when($this->search !== '', function (Builder $query): void {
                $query->where(function (Builder $searchQuery): void {
                    $searchQuery->where('id', $this->search)
                        ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery->where('name', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('route', fn (Builder $routeQuery) => $routeQuery->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->statusFilter !== '', fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when($this->customerFilter !== null, fn (Builder $query) => $query->where('customer_id', $this->customerFilter))
            ->when($this->aircraftFilter !== null, fn (Builder $query) => $query->where('aircraft_id', $this->aircraftFilter))
            ->when($this->createdDateFilter !== '', fn (Builder $query) => $query->whereDate('created_at', $this->createdDateFilter))
            ->latest()
            ->limit(50)
            ->get();
    }

    /**
     * @return Collection<int, Customer>
     */
    public function customers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Aircraft>
     */
    public function aircraftOptions(): Collection
    {
        return Aircraft::query()->where('is_active', true)->orderBy('registration')->get();
    }

    /**
     * @return Collection<int, Route>
     */
    public function statusOptions(): array
    {
        return [
            QuoteStatus::Draft->value => 'Borrador',
            QuoteStatus::Sent->value => 'Enviada',
            QuoteStatus::Converted->value => 'Convertida',
            QuoteStatus::Dismissed->value => 'Desestimada',
        ];
    }

    public function routeLabel(?Route $route): string
    {
        return $route?->name ?? 'Sin ruta';
    }

    public function canCreateQuote(): bool
    {
        return auth()->user()?->can('create', Quote::class) ?? false;
    }

    public function canSendQuote(Quote $quote): bool
    {
        return $quote->status === QuoteStatus::Draft
            && (auth()->user()?->can('changeStatus', $quote) ?? false);
    }

    public function canDismissQuote(Quote $quote): bool
    {
        return in_array($quote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)
            && (auth()->user()?->can('changeStatus', $quote) ?? false);
    }

    public function canDuplicateQuote(Quote $quote): bool
    {
        return auth()->user()?->can('create', Quote::class) === true
            && (auth()->user()?->can('view', $quote) ?? false);
    }

    public function canConvertQuote(Quote $quote): bool
    {
        return in_array($quote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true)
            && (auth()->user()?->can('convert', $quote) ?? false);
    }

    public function canGenerateCommercialPdf(Quote $quote): bool
    {
        return auth()->user()?->can('generateDocument', $quote) ?? false;
    }

    /**
     * @return array<int, string>
     */
    public function visibleQuoteActions(Quote $quote): array
    {
        $actions = ['view'];

        if ($quote->status === QuoteStatus::Draft && (auth()->user()?->can('update', $quote) ?? false)) {
            $actions[] = 'edit';
        }

        if ($this->canDuplicateQuote($quote)) {
            $actions[] = 'duplicate';
        }

        if ($this->canSendQuote($quote)) {
            $actions[] = 'send';
        }

        if ($this->canDismissQuote($quote)) {
            $actions[] = 'dismiss';
        }

        if ($this->canConvertQuote($quote)) {
            $actions[] = 'convert';
        }

        if ($this->canGenerateCommercialPdf($quote)) {
            $actions[] = 'generate_commercial_pdf';
        }

        if ($quote->status === QuoteStatus::Converted && $this->manageFlightUrl($quote) !== null) {
            $actions[] = 'manage_flight';
        }

        return $actions;
    }

    public function newQuoteUrl(): string
    {
        return NewQuote::getUrl(panel: 'admin', isAbsolute: false);
    }

    public function manageFlightUrl(Quote $quote): ?string
    {
        if ($quote->flight === null) {
            return null;
        }

        return FlightDetail::getUrl(['record' => $quote->flight->id], panel: 'admin', isAbsolute: false);
    }

    public function quoteDetailUrl(Quote $quote): string
    {
        return QuoteDetail::getUrl(['record' => $quote->id], panel: 'admin', isAbsolute: false);
    }

    public function editQuoteUrl(Quote $quote): string
    {
        return EditQuote::getUrl(['record' => $quote->id], panel: 'admin', isAbsolute: false);
    }
}
