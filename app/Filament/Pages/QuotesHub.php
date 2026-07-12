<?php

namespace App\Filament\Pages;

use App\Actions\Quotes\ChangeQuoteStatus;
use App\Actions\Quotes\ConvertQuoteToFlight;
use App\Actions\Quotes\CreateQuote;
use App\Actions\Quotes\DuplicateQuote;
use App\Enums\Access\PermissionName;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\Customer;
use App\Models\FlightType;
use App\Models\Pilot;
use App\Models\Quote;
use App\Models\Route;
use App\Models\Student;
use App\ValueObjects\Quotes\QuoteConversionData;
use App\ValueObjects\Quotes\QuoteData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class QuotesHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationLabel = 'Cotizaciones';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 30;

    public ?int $customerId = null;

    public ?int $aircraftId = null;

    public ?int $routeId = null;

    public ?int $flightTypeId = null;

    public string $paymentMethod = 'transfer';

    public string $discountAmount = '0.00';

    public string $taxPercentage = '0.000';

    public ?string $notes = null;

    public string $scheduledDepartureAt = '';

    public string $scheduledArrivalAt = '';

    public ?int $studentId = null;

    public ?int $pilotId = null;

    public ?int $instructorId = null;

    public int $passengerCount = 0;

    protected string $view = 'filament.pages.quotes-hub';

    public function mount(): void
    {
        $this->scheduledDepartureAt = CarbonImmutable::now('America/Guayaquil')
            ->addDay()
            ->setTime(9, 0)
            ->format('Y-m-d\TH:i');
        $this->scheduledArrivalAt = CarbonImmutable::now('America/Guayaquil')
            ->addDay()
            ->setTime(10, 0)
            ->format('Y-m-d\TH:i');
    }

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

    public function createQuote(): void
    {
        $validated = $this->validate([
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'aircraftId' => ['required', 'integer', 'exists:aircraft,id'],
            'routeId' => ['required', 'integer', 'exists:routes,id'],
            'flightTypeId' => ['required', 'integer', 'exists:flight_types,id'],
            'paymentMethod' => ['required', 'string'],
            'discountAmount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'taxPercentage' => ['required', 'regex:/^\d+(\.\d{1,3})?$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        app(CreateQuote::class)->handle(auth()->user(), new QuoteData(
            customerId: $validated['customerId'],
            aircraftId: $validated['aircraftId'],
            routeId: $validated['routeId'],
            flightTypeId: $validated['flightTypeId'],
            paymentMethod: $validated['paymentMethod'],
            discountAmount: $validated['discountAmount'],
            taxPercentage: $validated['taxPercentage'],
            notes: $validated['notes'] ?? null,
        ));

        $this->resetQuoteForm();
    }

    public function sendQuote(int $quoteId): void
    {
        app(ChangeQuoteStatus::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
            toStatus: QuoteStatus::Sent,
            notes: 'Enviada desde pantalla de cotizaciones.',
        );
    }

    public function dismissQuote(int $quoteId, string $reason = 'Desestimada desde pantalla de cotizaciones.'): void
    {
        app(ChangeQuoteStatus::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
            toStatus: QuoteStatus::Dismissed,
            notes: $reason,
        );
    }

    public function duplicateQuote(int $quoteId): void
    {
        app(DuplicateQuote::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
        );
    }

    public function convertQuote(int $quoteId): void
    {
        $validated = $this->validate([
            'scheduledDepartureAt' => ['required', 'date'],
            'scheduledArrivalAt' => ['nullable', 'date'],
            'studentId' => ['nullable', 'integer', 'exists:students,id'],
            'pilotId' => ['nullable', 'integer', 'exists:pilots,id'],
            'instructorId' => ['nullable', 'integer', 'exists:pilots,id', 'different:pilotId'],
            'passengerCount' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        $scheduledDepartureAt = CarbonImmutable::parse($validated['scheduledDepartureAt'], 'America/Guayaquil');
        $scheduledArrivalAt = filled($validated['scheduledArrivalAt'] ?? null)
            ? CarbonImmutable::parse($validated['scheduledArrivalAt'], 'America/Guayaquil')
            : null;

        app(ConvertQuoteToFlight::class)->handle(
            actor: auth()->user(),
            quote: Quote::query()->findOrFail($quoteId),
            data: new QuoteConversionData(
                scheduledDepartureAt: $scheduledDepartureAt,
                scheduledArrivalAt: $scheduledArrivalAt?->greaterThanOrEqualTo($scheduledDepartureAt) === true
                    ? $scheduledArrivalAt
                    : null,
                studentId: $validated['studentId'] ?? null,
                pilotId: $validated['pilotId'] ?? null,
                instructorId: $validated['instructorId'] ?? null,
                passengerCount: $validated['passengerCount'],
                dispatchNotes: 'Vuelo creado desde pantalla de cotizaciones.',
            ),
        );
    }

    /**
     * @return Collection<int, Quote>
     */
    public function quotes(): Collection
    {
        return Quote::query()
            ->with(['customer', 'aircraft', 'route', 'flightType'])
            ->latest()
            ->limit(20)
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
    public function routeOptions(): Collection
    {
        return Route::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, FlightType>
     */
    public function flightTypeOptions(): Collection
    {
        return FlightType::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Student>
     */
    public function studentOptions(): Collection
    {
        return Student::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Pilot>
     */
    public function pilotOptions(): Collection
    {
        return Pilot::query()->where('is_active', true)->orderBy('name')->get();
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
        return auth()->user()?->can('convert', $quote) ?? false;
    }

    private function resetQuoteForm(): void
    {
        $this->reset([
            'customerId',
            'aircraftId',
            'routeId',
            'flightTypeId',
            'notes',
        ]);

        $this->paymentMethod = 'transfer';
        $this->discountAmount = '0.00';
        $this->taxPercentage = '0.000';
    }
}
