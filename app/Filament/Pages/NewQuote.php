<?php

namespace App\Filament\Pages;

use App\Actions\Customers\CreateCustomer as CreateCustomerAction;
use App\Actions\Customers\SaveBillingProfile;
use App\Actions\Quotes\ChangeQuoteStatus;
use App\Actions\Quotes\CreateQuote;
use App\Actions\Quotes\UpdateQuote;
use App\Enums\Access\PermissionName;
use App\Enums\Customers\CustomerType;
use App\Enums\Passengers\PassengerDocumentType;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\AircraftHourlyRate;
use App\Models\AircraftRouteEstimate;
use App\Models\BillingProfile;
use App\Models\Customer;
use App\Models\FlightType;
use App\Models\Quote;
use App\Models\QuoteCostConcept;
use App\Models\Route;
use App\Models\Student;
use App\Models\TariffPaymentMethod;
use App\Models\TariffVersion;
use App\Models\User;
use App\Services\Pricing\QuotePricingService;
use App\Services\Scheduling\FlightDateTimeConverter;
use App\ValueObjects\Pricing\QuotePrice;
use App\ValueObjects\Quotes\QuoteAssociatedCostData;
use App\ValueObjects\Quotes\QuoteData;
use App\ValueObjects\Quotes\QuotePassengerData;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

class NewQuote extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationLabel = 'Nueva cotizacion';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 31;

    protected static ?string $slug = 'quotes/new';

    protected string $view = 'filament.pages.new-quote';

    public int $step = 1;

    public ?int $quoteId = null;

    public ?int $customerId = null;

    public bool $billToSameCustomer = true;

    public ?int $billingProfileId = null;

    public bool $showQuickCustomerForm = false;

    public string $quickCustomerType = 'person';

    public ?string $quickIdentificationType = null;

    public ?string $quickIdentificationNumber = null;

    public ?string $quickFirstName = null;

    public ?string $quickLastName = null;

    public ?string $quickLegalName = null;

    public ?string $quickTradeName = null;

    public ?string $quickEmail = null;

    public ?string $quickPhone = null;

    public ?string $quickAddress = null;

    public ?int $flightTypeId = null;

    public ?int $studentId = null;

    public int $passengerCount = 1;

    /** @var list<array{documentType: string, documentNumber: string, names: string}> */
    public array $passengers = [
        ['documentType' => 'national_id', 'documentNumber' => '', 'names' => ''],
    ];

    public bool $isRoundTrip = false;

    public string $commercialDepartureAt = '';

    public string $commercialReturnAt = '';

    public ?string $notes = null;

    public ?int $routeId = null;

    public ?int $aircraftId = null;

    public string $paymentMethod = 'transfer';

    public ?int $flightMinutes = null;

    public ?string $discountAmount = '0.00';

    public ?string $taxPercentage = null;

    public ?string $quotePreviewMessage = null;

    /** @var list<array<string, mixed>> */
    public array $associatedCosts = [];

    public bool $showAssociatedCosts = false;

    public function mount(): void
    {
        $this->taxPercentage ??= $this->defaultTaxPercentage();
        $this->normalizeBillingState();
        $this->recalculateQuotePreview();
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::CreateQuotes->value;
    }

    public function getTitle(): string
    {
        return 'Nueva cotizacion';
    }

    public function nextStep(): void
    {
        $this->validateStep($this->step);
        $this->step = min(4, $this->step + 1);
    }

    public function previousStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function saveDraft(): void
    {
        $this->persistQuote();

        Notification::make()
            ->title('Cotizacion guardada como borrador')
            ->success()
            ->send();

        $this->redirect(QuotesHub::getUrl(panel: 'admin', isAbsolute: false), navigate: true);
    }

    public function saveSent(): void
    {
        $quote = $this->persistQuote();

        if ($quote->status === QuoteStatus::Draft) {
            app(ChangeQuoteStatus::class)->handle(
                actor: $this->actor(),
                quote: $quote,
                toStatus: QuoteStatus::Sent,
                notes: 'Guardada y marcada como enviada desde Wizard.',
            );
        }

        Notification::make()
            ->title('Cotizacion guardada como enviada')
            ->success()
            ->send();

        $this->redirect(QuotesHub::getUrl(panel: 'admin', isAbsolute: false), navigate: true);
    }

    public function cancel(): void
    {
        $this->redirect(QuotesHub::getUrl(panel: 'admin', isAbsolute: false), navigate: true);
    }

    public function currentPrice(): ?QuotePrice
    {
        return $this->recalculateQuotePreview();
    }

    public function recalculateQuotePreview(): ?QuotePrice
    {
        $this->quotePreviewMessage = null;

        if ($this->aircraftId === null) {
            $this->quotePreviewMessage = 'Selecciona una aeronave para calcular la tarifa.';

            return null;
        }

        if ($this->routeId === null) {
            $this->quotePreviewMessage = 'Selecciona una ruta para completar la cotización.';

            return null;
        }

        if (! $this->aircraftHasHourlyRate()) {
            $this->quotePreviewMessage = 'La aeronave seleccionada no tiene una tarifa base vigente configurada.';

            return null;
        }

        if (! $this->selectedFlightTypeIsTraining() && ! $this->routeEstimateExists()) {
            $this->quotePreviewMessage = $this->missingRouteEstimateMessage();

            return null;
        }

        if ($this->selectedFlightTypeIsTraining() && $this->flightMinutes === null) {
            $this->quotePreviewMessage = 'Ingresa las horas estimadas manuales para cotizar entrenamiento o venta de horas.';

            return null;
        }

        try {
            return app(QuotePricingService::class)->calculate($this->quoteData()->pricingInput());
        } catch (Throwable $exception) {
            $this->quotePreviewMessage = $this->pricingExceptionMessage($exception);

            return null;
        }
    }

    public function selectedFlightTypeIsTraining(): bool
    {
        if ($this->flightTypeId === null) {
            return false;
        }

        return FlightType::query()
            ->whereKey($this->flightTypeId)
            ->where('is_training', true)
            ->exists();
    }

    public function selectedRoute(): ?Route
    {
        if ($this->routeId === null) {
            return null;
        }

        return Route::query()
            ->with(['originAirport', 'destinationAirport'])
            ->find($this->routeId);
    }

    public function selectedAircraft(): ?Aircraft
    {
        if ($this->aircraftId === null) {
            return null;
        }

        return Aircraft::query()
            ->with('aircraftModel')
            ->find($this->aircraftId);
    }

    public function selectedCustomer(): ?Customer
    {
        if ($this->customerId === null) {
            return null;
        }

        return Customer::query()->find($this->customerId);
    }

    public function selectedBillingProfile(): ?BillingProfile
    {
        if ($this->billingProfileId === null) {
            return null;
        }

        return BillingProfile::query()->find($this->billingProfileId);
    }

    public function selectedFlightType(): ?FlightType
    {
        if ($this->flightTypeId === null) {
            return null;
        }

        return FlightType::query()->find($this->flightTypeId);
    }

    public function canContinueCurrentStep(): bool
    {
        return $this->missingCurrentStepRequirements() === [];
    }

    /**
     * @return list<string>
     */
    public function missingCurrentStepRequirements(): array
    {
        return match ($this->step) {
            1 => $this->missingStepOneRequirements(),
            2 => $this->missingStepTwoRequirements(),
            3 => $this->missingStepThreeRequirements(),
            default => [],
        };
    }

    public function missingCurrentStepMessage(): ?string
    {
        $missing = $this->missingCurrentStepRequirements();

        if ($missing === []) {
            return null;
        }

        return 'Falta: '.implode(', ', $missing).'.';
    }

    /**
     * @return Collection<int, Customer>
     */
    public function customers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, BillingProfile>
     */
    public function billingProfileOptions(): Collection
    {
        if ($this->customerId === null) {
            return collect();
        }

        return BillingProfile::query()
            ->where('customer_id', $this->customerId)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('billing_name')
            ->get();
    }

    public function updatedCustomerId(): void
    {
        $this->billingProfileId = null;
        $this->billToSameCustomer = true;
        $this->normalizeBillingState();
        $this->resetValidation(['customerId', 'billingProfileId', 'billToSameCustomer']);
    }

    public function updatedBillToSameCustomer(): void
    {
        $this->normalizeBillingState();
        $this->resetValidation(['billToSameCustomer', 'billingProfileId']);
    }

    public function updatedBillingProfileId(): void
    {
        $this->resetValidation('billingProfileId');
    }

    public function updatedFlightTypeId(): void
    {
        if ($this->selectedFlightTypeIsTraining()) {
            $this->flightMinutes = null;
        } else {
            $this->studentId = null;
            $this->syncAutomaticRouteEstimate();
        }

        $this->resetValidation(['flightTypeId', 'studentId', 'flightMinutes']);
        $this->recalculateQuotePreview();
    }

    public function updatedStudentId(): void
    {
        $this->resetValidation('studentId');
    }

    public function updatedPassengerCount(): void
    {
        $this->resetValidation('passengerCount');
    }

    public function addPassenger(): void
    {
        $this->passengers[] = [
            'documentType' => PassengerDocumentType::NationalId->value,
            'documentNumber' => '',
            'names' => '',
        ];
        $this->passengerCount = count($this->passengers);
        $this->resetValidation('passengers');
    }

    public function removePassenger(int $index): void
    {
        unset($this->passengers[$index]);
        $this->passengers = array_values($this->passengers);
        $this->passengerCount = count($this->passengers);
        $this->resetValidation('passengers');
    }

    public function updatedIsRoundTrip(): void
    {
        if (! $this->isRoundTrip) {
            $this->commercialReturnAt = '';
        }

        $this->resetValidation(['isRoundTrip', 'commercialReturnAt']);
    }

    public function updatedCommercialDepartureAt(): void
    {
        $this->resetValidation(['commercialDepartureAt', 'commercialReturnAt']);
    }

    public function updatedCommercialReturnAt(): void
    {
        $this->resetValidation('commercialReturnAt');
    }

    public function updatedRouteId(): void
    {
        $this->syncAutomaticRouteEstimate();
        $this->resetValidation(['routeId', 'flightMinutes']);
        $this->recalculateQuotePreview();
    }

    public function updatedAircraftId(): void
    {
        $this->syncAutomaticRouteEstimate();
        $this->resetValidation(['aircraftId', 'flightMinutes']);
        $this->recalculateQuotePreview();
    }

    public function updatedPaymentMethod(): void
    {
        $this->resetValidation('paymentMethod');
        $this->recalculateQuotePreview();
    }

    public function updatedFlightMinutes(): void
    {
        $this->resetValidation('flightMinutes');
        $this->recalculateQuotePreview();
    }

    public function updatedDiscountAmount(): void
    {
        $this->resetValidation('discountAmount');
        $this->recalculateQuotePreview();
    }

    public function updatedTaxPercentage(): void
    {
        $this->resetValidation('taxPercentage');
        $this->recalculateQuotePreview();
    }

    public function addAssociatedCost(): void
    {
        $this->associatedCosts[] = [
            'conceptId' => null,
            'description' => null,
            'quantity' => '1.00',
            'unitAmount' => '0.0000',
            'isBillable' => true,
            'isInternalCost' => false,
            'isTaxable' => false,
            'notes' => null,
        ];

        $this->recalculateQuotePreview();
    }

    public function removeAssociatedCost(int $index): void
    {
        unset($this->associatedCosts[$index]);
        $this->associatedCosts = array_values($this->associatedCosts);
        $this->recalculateQuotePreview();
    }

    public function updatedAssociatedCosts(mixed $value, string $key): void
    {
        if (preg_match('/^(\d+)\.conceptId$/', $key, $matches) === 1 && filled($value)) {
            $concept = QuoteCostConcept::query()->whereKey($value)->where('is_active', true)->first();

            if ($concept instanceof QuoteCostConcept) {
                $index = (int) $matches[1];
                $this->associatedCosts[$index]['description'] ??= $concept->name;
                $this->associatedCosts[$index]['isBillable'] = $concept->is_billable_by_default;
                $this->associatedCosts[$index]['isInternalCost'] = $concept->is_internal_cost_by_default;
                $this->associatedCosts[$index]['isTaxable'] = $concept->is_taxable_by_default;
            }
        }

        $this->resetValidation('associatedCosts');
        $this->recalculateQuotePreview();
    }

    public function createQuickCustomer(CreateCustomerAction $createCustomer, SaveBillingProfile $saveBillingProfile): void
    {
        $data = $this->validateQuickCustomerForm();
        $customer = $createCustomer->handle($this->actor(), $data);
        $saveBillingProfile->sameAsCustomer($this->actor(), $customer);

        $this->customerId = $customer->id;
        $this->billToSameCustomer = true;
        $this->billingProfileId = null;
        $this->resetQuickCustomerForm();
        $this->normalizeBillingState();
        $this->resetValidation(['customerId', 'billingProfileId', 'billToSameCustomer']);

        Notification::make()
            ->title('Cliente creado y seleccionado.')
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, FlightType>
     */
    public function flightTypes(): Collection
    {
        return FlightType::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Student>
     */
    public function students(): Collection
    {
        return Student::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Route>
     */
    public function routeOptions(): Collection
    {
        $query = Route::query()
            ->with(['originAirport', 'destinationAirport'])
            ->where('is_active', true)
            ->orderBy('name');

        if ($this->aircraftId !== null && ! $this->selectedFlightTypeIsTraining()) {
            $tariff = $this->activeTariff();

            if ($tariff instanceof TariffVersion) {
                $query->whereIn('id', AircraftRouteEstimate::query()
                    ->where('tariff_version_id', $tariff->id)
                    ->where('aircraft_id', $this->aircraftId)
                    ->pluck('route_id'));
            }
        }

        return $query->get();
    }

    /**
     * @return Collection<int, Aircraft>
     */
    public function aircraftOptions(): Collection
    {
        $query = Aircraft::query()
            ->with('aircraftModel')
            ->where('is_active', true)
            ->orderBy('registration');

        if ($this->routeId !== null && ! $this->selectedFlightTypeIsTraining()) {
            $tariff = $this->activeTariff();

            if ($tariff instanceof TariffVersion) {
                $query->whereIn('id', AircraftRouteEstimate::query()
                    ->where('tariff_version_id', $tariff->id)
                    ->where('route_id', $this->routeId)
                    ->pluck('aircraft_id'));
            }
        }

        return $query->get();
    }

    /**
     * @return Collection<int, array{code: string, name: string}>
     */
    public function paymentMethodOptions(): Collection
    {
        $tariff = $this->activeTariff();

        if ($tariff instanceof TariffVersion) {
            $methods = TariffPaymentMethod::query()
                ->where('tariff_version_id', $tariff->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['code', 'name'])
                ->map(fn (TariffPaymentMethod $method): array => [
                    'code' => $method->code,
                    'name' => $method->name,
                ]);

            if ($methods->isNotEmpty()) {
                return $methods;
            }
        }

        return collect(config('skyvip.pricing.payment_methods', []))
            ->map(fn (array $method, string $code): array => [
                'code' => $code,
                'name' => $method['label'] ?? $code,
            ])
            ->values();
    }

    /**
     * @return Collection<int, QuoteCostConcept>
     */
    public function associatedCostConceptOptions(): Collection
    {
        return QuoteCostConcept::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();
    }

    private function activeTariff(): ?TariffVersion
    {
        return TariffVersion::query()
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', now()->toDateString()))
            ->orderByDesc('starts_on')
            ->first();
    }

    public function defaultTaxPercentage(): string
    {
        $tariff = $this->activeTariff();

        return $tariff?->tax_percentage ?? (string) config('skyvip.pricing.tax_percentage', '0.000');
    }

    protected function persistQuote()
    {
        $this->validateAll();

        if ($this->quoteId !== null) {
            return app(UpdateQuote::class)->handle(
                $this->actor(),
                Quote::query()->findOrFail($this->quoteId),
                $this->quoteData(),
            );
        }

        return app(CreateQuote::class)->handle($this->actor(), $this->quoteData());
    }

    protected function quoteData(): QuoteData
    {
        return new QuoteData(
            customerId: (int) $this->customerId,
            aircraftId: (int) $this->aircraftId,
            routeId: (int) $this->routeId,
            billingProfileId: $this->billToSameCustomer ? null : $this->billingProfileId,
            studentId: $this->studentId,
            flightTypeId: $this->flightTypeId,
            flightMinutes: $this->flightMinutes,
            paymentMethod: $this->paymentMethod,
            discountAmount: (string) $this->discountAmount,
            taxPercentage: $this->taxPercentage ?? $this->defaultTaxPercentage(),
            commercialDepartureAt: $this->filledLocalInputToUtc($this->commercialDepartureAt),
            commercialReturnAt: $this->isRoundTrip ? $this->filledLocalInputToUtc($this->commercialReturnAt) : null,
            notes: $this->notes,
            passengerCount: count($this->passengers),
            isRoundTrip: $this->isRoundTrip,
            associatedCosts: array_map(
                fn (array $cost, int $index): QuoteAssociatedCostData => new QuoteAssociatedCostData(
                    conceptId: (int) ($cost['conceptId'] ?? 0),
                    description: filled($cost['description'] ?? null) ? (string) $cost['description'] : null,
                    quantity: (string) ($cost['quantity'] ?? '0'),
                    unitAmount: (string) ($cost['unitAmount'] ?? '0'),
                    isBillable: (bool) ($cost['isBillable'] ?? false),
                    isInternalCost: (bool) ($cost['isInternalCost'] ?? false),
                    isTaxable: (bool) ($cost['isTaxable'] ?? false),
                    notes: filled($cost['notes'] ?? null) ? (string) $cost['notes'] : null,
                    sortOrder: $index + 1,
                ),
                $this->associatedCosts,
                array_keys($this->associatedCosts),
            ),
            passengers: array_map(
                fn (array $passenger): QuotePassengerData => new QuotePassengerData(
                    documentType: (string) ($passenger['documentType'] ?? ''),
                    documentNumber: (string) ($passenger['documentNumber'] ?? ''),
                    names: (string) ($passenger['names'] ?? ''),
                ),
                $this->passengers,
            ),
        );
    }

    private function validateStep(int $step): void
    {
        match ($step) {
            1 => $this->validate($this->stepOneRules()),
            2 => $this->validate($this->stepTwoRules()),
            3 => $this->validate($this->stepThreeRules()),
            default => $this->validateAll(),
        };

        $missing = $this->missingCurrentStepRequirements();

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'step' => $this->missingCurrentStepMessage() ?? 'Completa los requisitos pendientes.',
            ]);
        }
    }

    private function validateAll(): void
    {
        $this->validate([
            ...$this->stepOneRules(),
            ...$this->stepTwoRules(),
            ...$this->stepThreeRules(),
        ]);

        foreach ($this->associatedCosts as $index => $cost) {
            if (! (bool) ($cost['isBillable'] ?? false) && ! (bool) ($cost['isInternalCost'] ?? false)) {
                throw ValidationException::withMessages([
                    "associatedCosts.{$index}.isBillable" => 'El rubro debe cobrarse al cliente o registrarse como costo interno.',
                ]);
            }
        }

        if (! $this->currentPrice() instanceof QuotePrice) {
            throw ValidationException::withMessages([
                'associatedCosts' => $this->quotePreviewMessage ?? 'No se pudo calcular el resumen financiero.',
            ]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    private function stepOneRules(): array
    {
        $rules = [
            'customerId' => ['required', 'integer', 'exists:customers,id'],
            'billToSameCustomer' => ['boolean'],
            'billingProfileId' => [$this->billToSameCustomer ? 'nullable' : 'required', 'nullable', 'integer', 'exists:billing_profiles,id'],
            'flightTypeId' => ['required', 'integer', 'exists:flight_types,id'],
            'passengers' => ['required', 'array', 'min:1', 'max:20'],
            'passengers.*.documentType' => ['required', 'in:'.implode(',', PassengerDocumentType::values())],
            'passengers.*.documentNumber' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/'],
            'passengers.*.names' => ['required', 'string', 'max:255'],
            'passengerCount' => ['required', 'integer', 'min:1', 'max:20'],
            'isRoundTrip' => ['boolean'],
            'commercialDepartureAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'commercialReturnAt' => [$this->isRoundTrip ? 'required' : 'nullable', 'nullable', 'date_format:Y-m-d\TH:i', 'after:commercialDepartureAt'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->selectedFlightTypeIsTraining()) {
            $rules['studentId'] = ['required', 'integer', 'exists:students,id'];
        } else {
            $rules['studentId'] = ['nullable', 'integer', 'exists:students,id'];
        }

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    private function stepTwoRules(): array
    {
        return [
            'routeId' => ['required', 'integer', 'exists:routes,id'],
            'aircraftId' => ['required', 'integer', 'exists:aircraft,id'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function stepThreeRules(): array
    {
        return [
            'paymentMethod' => ['required', 'string'],
            'flightMinutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'discountAmount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'taxPercentage' => ['nullable', 'regex:/^\d+(\.\d{1,3})?$/'],
            'associatedCosts' => ['array'],
            'associatedCosts.*.conceptId' => ['required', 'integer', 'exists:quote_cost_concepts,id'],
            'associatedCosts.*.description' => ['nullable', 'string', 'max:255'],
            'associatedCosts.*.quantity' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'associatedCosts.*.unitAmount' => ['required', 'regex:/^\d{1,8}(\.\d{1,4})?$/'],
            'associatedCosts.*.isBillable' => ['boolean'],
            'associatedCosts.*.isInternalCost' => ['boolean'],
            'associatedCosts.*.isTaxable' => ['boolean'],
            'associatedCosts.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return list<string>
     */
    private function missingStepOneRequirements(): array
    {
        $missing = [];

        if ($this->customerId === null) {
            $missing[] = 'cliente';
        }

        if ($this->flightTypeId === null) {
            $missing[] = 'tipo de vuelo';
        }

        if ($this->selectedFlightTypeIsTraining() && $this->studentId === null) {
            $missing[] = 'estudiante';
        }

        if ($this->passengers === [] || collect($this->passengers)->contains(fn (array $passenger): bool => blank($passenger['documentType'] ?? null) || blank($passenger['documentNumber'] ?? null) || blank($passenger['names'] ?? null))) {
            $missing[] = 'manifiesto de pasajeros';
        }

        if (blank($this->commercialDepartureAt)) {
            $missing[] = 'fecha y hora de salida';
        }

        if ($this->isRoundTrip && blank($this->commercialReturnAt)) {
            $missing[] = 'fecha y hora de regreso';
        }

        if ($this->passengerCount < 1 || $this->passengerCount > 20) {
            $missing[] = 'pasajeros válidos';
        }

        if (! $this->billToSameCustomer && $this->billingProfileId === null) {
            $missing[] = 'perfil de facturación';
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    private function missingStepTwoRequirements(): array
    {
        $missing = [];

        if ($this->routeId === null) {
            $missing[] = 'ruta';
        }

        if ($this->aircraftId === null) {
            $missing[] = 'aeronave';
        }

        if ($this->routeId !== null && $this->aircraftId !== null && ! $this->selectedFlightTypeIsTraining() && ! $this->routeEstimateExists()) {
            $missing[] = $this->missingRouteEstimateMessage();
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    private function missingStepThreeRequirements(): array
    {
        $missing = [];

        if ($this->selectedFlightTypeIsTraining() && $this->flightMinutes === null) {
            $missing[] = 'horas estimadas manuales';
        }

        if (! $this->currentPrice() instanceof QuotePrice) {
            $missing[] = $this->quotePreviewMessage ?? 'precio calculado';
        }

        return array_values(array_unique($missing));
    }

    private function normalizeBillingState(): void
    {
        if ($this->billToSameCustomer) {
            $this->billingProfileId = null;
        }
    }

    private function syncAutomaticRouteEstimate(): void
    {
        if ($this->selectedFlightTypeIsTraining()) {
            return;
        }

        $estimate = $this->routeEstimate();

        if ($estimate instanceof AircraftRouteEstimate) {
            $this->flightMinutes = $estimate->estimated_flight_minutes;
        }
    }

    private function aircraftHasHourlyRate(): bool
    {
        if ($this->aircraftId === null) {
            return false;
        }

        $tariff = $this->activeTariff();

        return $tariff instanceof TariffVersion
            && AircraftHourlyRate::query()
                ->where('tariff_version_id', $tariff->id)
                ->where('aircraft_id', $this->aircraftId)
                ->exists();
    }

    private function routeEstimateExists(): bool
    {
        return $this->routeEstimate() instanceof AircraftRouteEstimate;
    }

    private function routeEstimate(): ?AircraftRouteEstimate
    {
        if ($this->aircraftId === null || $this->routeId === null) {
            return null;
        }

        $tariff = $this->activeTariff();

        if (! $tariff instanceof TariffVersion) {
            return null;
        }

        return AircraftRouteEstimate::query()
            ->where('tariff_version_id', $tariff->id)
            ->where('aircraft_id', $this->aircraftId)
            ->where('route_id', $this->routeId)
            ->first();
    }

    private function missingRouteEstimateMessage(): string
    {
        $aircraft = $this->selectedAircraft();
        $route = $this->selectedRoute();

        if ($aircraft instanceof Aircraft && $route instanceof Route) {
            return "La aeronave {$aircraft->registration} no tiene una tarifa configurada para la ruta {$route->name}.";
        }

        return 'La aeronave seleccionada no tiene una tarifa configurada para esta ruta.';
    }

    private function pricingExceptionMessage(Throwable $exception): string
    {
        return match ($exception->getMessage()) {
            'No route estimate is configured for the selected aircraft and route.' => $this->missingRouteEstimateMessage(),
            'No hourly rate is configured for the selected aircraft.' => 'La aeronave seleccionada no tiene una tarifa base vigente configurada.',
            default => $exception->getMessage(),
        };
    }

    protected function localInputFromQuote(Quote $quote, string $attribute): string
    {
        return app(FlightDateTimeConverter::class)->rawUtcAttributeToLocalInput($quote, $attribute);
    }

    private function filledLocalInputToUtc(string $value)
    {
        if (blank($value)) {
            return null;
        }

        return app(FlightDateTimeConverter::class)->localInputToUtc($value);
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuickCustomerForm(): array
    {
        $rules = [
            'quickCustomerType' => ['required', 'string', 'in:person,company'],
            'quickIdentificationType' => ['nullable', 'string', 'max:32'],
            'quickIdentificationNumber' => ['nullable', 'string', 'max:64'],
            'quickEmail' => ['nullable', 'email', 'max:255'],
            'quickPhone' => ['nullable', 'string', 'max:255'],
            'quickAddress' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->quickCustomerType === CustomerType::Company->value) {
            $rules['quickLegalName'] = ['required', 'string', 'max:255'];
            $rules['quickTradeName'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['quickFirstName'] = ['required', 'string', 'max:255'];
            $rules['quickLastName'] = ['required', 'string', 'max:255'];
        }

        $data = $this->validate($rules);

        return [
            'customer_type' => $data['quickCustomerType'],
            'identification_type' => $data['quickIdentificationType'],
            'identification_number' => $data['quickIdentificationNumber'],
            'first_name' => $data['quickFirstName'] ?? null,
            'last_name' => $data['quickLastName'] ?? null,
            'legal_name' => $data['quickLegalName'] ?? null,
            'trade_name' => $data['quickTradeName'] ?? null,
            'email' => $data['quickEmail'],
            'phone' => $data['quickPhone'],
            'address' => $data['quickAddress'],
            'is_active' => true,
        ];
    }

    private function resetQuickCustomerForm(): void
    {
        $this->showQuickCustomerForm = false;
        $this->quickCustomerType = CustomerType::Person->value;
        $this->quickIdentificationType = null;
        $this->quickIdentificationNumber = null;
        $this->quickFirstName = null;
        $this->quickLastName = null;
        $this->quickLegalName = null;
        $this->quickTradeName = null;
        $this->quickEmail = null;
        $this->quickPhone = null;
        $this->quickAddress = null;
    }
}
