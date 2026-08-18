<?php

namespace App\Filament\Pages;

use App\Actions\Quotes\GenerateQuotePdf;
use App\Actions\Quotes\ReprogramQuoteFlights;
use App\Enums\Access\PermissionName;
use App\Enums\Quotes\QuoteDocumentType;
use App\Enums\Quotes\QuoteStatus;
use App\Exceptions\FlightConflictException;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Quote;
use App\Models\QuoteReschedule;
use App\Models\User;
use App\Services\Scheduling\FlightDateTimeConverter;
use BackedEnum;
use Carbon\CarbonImmutable;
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

    public string $reprogramDepartureAt = '';

    public string $reprogramReturnAt = '';

    public string $reprogramReason = '';

    public ?string $reprogramNotes = null;

    public bool $showRescheduleHistory = false;

    public function mount(int|string $record): void
    {
        $this->quote = Quote::query()
            ->with(['customer', 'student', 'passengers', 'aircraft.aircraftModel', 'route.originAirport', 'route.destinationAirport', 'flightType', 'charges', 'associatedCosts', 'passengers', 'documents.generatedBy', 'flights.route.originAirport', 'flights.route.destinationAirport', 'operation.flights'])
            ->findOrFail($record);

        abort_unless(auth()->user()?->can('view', $this->quote), 403);

        $this->fillReprogramForm();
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

    public function canEditQuote(): bool
    {
        return $this->quote->status === QuoteStatus::Draft
            && (auth()->user()?->can('update', $this->quote) ?? false);
    }

    public function editQuoteUrl(): string
    {
        return EditQuote::getUrl(['record' => $this->quote->id], panel: 'admin', isAbsolute: false);
    }

    public function canReprogram(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $this->quote->status === QuoteStatus::Converted
            && $this->quote->flights->isNotEmpty()
            && $this->quote->flights->every(fn ($flight): bool => $user->can('update', $flight));
    }

    public function reprogramQuote(ReprogramQuoteFlights $reprogramQuoteFlights): void
    {
        $rules = [
            'reprogramDepartureAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'reprogramReason' => ['required', 'string', 'max:255'],
            'reprogramNotes' => ['nullable', 'string', 'max:1000'],
        ];

        $rules['reprogramReturnAt'] = [
            $this->quote->is_round_trip ? 'required' : 'nullable',
            'nullable',
            'date_format:Y-m-d\TH:i',
            'after:reprogramDepartureAt',
        ];

        $data = $this->validate($rules);
        $dates = app(FlightDateTimeConverter::class);

        try {
            $reprogramQuoteFlights->handle(
                actor: $this->actor(),
                quote: $this->quote,
                departureAt: $dates->localInputToUtc($data['reprogramDepartureAt']),
                returnAt: filled($data['reprogramReturnAt'] ?? null) ? $dates->localInputToUtc($data['reprogramReturnAt']) : null,
                reason: $data['reprogramReason'],
                notes: $data['reprogramNotes'] ?? null,
            );
        } catch (FlightConflictException $exception) {
            $this->notifyFlightConflict($exception);

            return;
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title('No se pudo reprogramar la cotización.')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->quote = $this->quoteQuery()->findOrFail($this->quote->id);
        $this->fillReprogramForm();

        Notification::make()
            ->title('Cotización reprogramada.')
            ->success()
            ->send();
    }

    public function latestReschedule()
    {
        return $this->quote->reschedules->first();
    }

    public function originalDepartureLabel(): ?string
    {
        return $this->formatRescheduleSnapshotDate(
            $this->firstReschedule(),
            'previous_schedule',
            'quote.commercial_departure_at',
        );
    }

    public function originalReturnLabel(): ?string
    {
        return $this->formatRescheduleSnapshotDate(
            $this->firstReschedule(),
            'previous_schedule',
            'quote.commercial_return_at',
        );
    }

    public function currentDepartureLabel(): ?string
    {
        return app(FlightDateTimeConverter::class)->formatRawUtcAttribute(
            $this->quote,
            'commercial_departure_at',
            'd/m/Y H:i',
            '',
        ) ?: null;
    }

    public function currentReturnLabel(): ?string
    {
        return app(FlightDateTimeConverter::class)->formatRawUtcAttribute(
            $this->quote,
            'commercial_return_at',
            'd/m/Y H:i',
            '',
        ) ?: null;
    }

    public function formatRescheduleSnapshotDate(
        ?QuoteReschedule $reschedule,
        string $schedule,
        string $path,
    ): ?string {
        if (! $reschedule instanceof QuoteReschedule) {
            return null;
        }

        $snapshot = $reschedule->{$schedule};
        $value = data_get($snapshot, $path);

        if ($value === null || $value === '') {
            return null;
        }

        $date = CarbonImmutable::parse($value);

        if ((int) data_get($snapshot, 'datetime_version', 1) < 2) {
            $localClock = $date
                ->setTimezone(FlightDateTimeConverter::VISIBLE_TIMEZONE)
                ->format('Y-m-d H:i:s');
            $date = CarbonImmutable::createFromFormat(
                'Y-m-d H:i:s',
                $localClock,
                FlightDateTimeConverter::STORAGE_TIMEZONE,
            );
        }

        return $date
            ->setTimezone(FlightDateTimeConverter::VISIBLE_TIMEZONE)
            ->format('d/m/Y H:i');
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewQuotes->value;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    private function fillReprogramForm(): void
    {
        $dates = app(FlightDateTimeConverter::class);

        $this->reprogramDepartureAt = $dates->rawUtcAttributeToLocalInput($this->quote, 'commercial_departure_at')
            ?: $dates->rawUtcAttributeToLocalInput($this->quote->flights->first() ?? $this->quote, 'scheduled_departure_at');
        $this->reprogramReturnAt = $dates->rawUtcAttributeToLocalInput($this->quote, 'commercial_return_at')
            ?: $dates->rawUtcAttributeToLocalInput($this->quote->flights->firstWhere('leg_number', 2) ?? $this->quote, 'scheduled_departure_at');
        $this->reprogramReason = '';
        $this->reprogramNotes = null;
    }

    private function quoteQuery()
    {
        return Quote::query()
            ->with([
                'customer',
                'student',
                'aircraft.aircraftModel',
                'route.originAirport',
                'route.destinationAirport',
                'flightType',
                'charges',
                'associatedCosts',
                'documents.generatedBy',
                'flights.route.originAirport',
                'flights.route.destinationAirport',
                'flights.pilot',
                'flights.instructor',
                'operation.flights',
                'reschedules.changedByUser',
            ]);
    }

    private function firstReschedule()
    {
        return $this->quote->reschedules->sortBy('rescheduled_at')->first();
    }

    private function notifyFlightConflict(FlightConflictException $exception): void
    {
        $message = match ($exception->conflictType) {
            'aircraft' => "La aeronave ya está asignada a un vuelo solapado (#{$exception->conflictingFlightId}).",
            'pilot' => "El piloto ya está asignado a un vuelo solapado (#{$exception->conflictingFlightId}).",
            'instructor' => "El instructor ya está asignado a un vuelo solapado (#{$exception->conflictingFlightId}).",
            default => $exception->getMessage(),
        };

        Notification::make()
            ->title('Conflicto de programación.')
            ->body($message)
            ->danger()
            ->send();
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
