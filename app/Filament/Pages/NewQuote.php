<?php

namespace App\Filament\Pages;

use App\Actions\Quotes\ChangeQuoteStatus;
use App\Actions\Quotes\CreateQuote;
use App\Actions\Quotes\UpdateQuote;
use App\Actions\Customers\CreateCustomer as CreateCustomerAction;
use App\Actions\Customers\SaveBillingProfile;
use App\Enums\Access\PermissionName;
use App\Enums\Customers\CustomerType;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\Aircraft;
use App\Models\BillingProfile;
use App\Models\Customer;
use App\Models\FlightType;
use App\Models\Quote;
use App\Models\Route;
use App\Models\Student;
use App\Models\TariffPaymentMethod;
use App\Models\TariffVersion;
use App\Models\User;
use App\Services\Pricing\QuotePricingService;
use App\ValueObjects\Pricing\QuotePrice;
use App\ValueObjects\Quotes\QuoteData;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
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

    public int $passengerCount = 0;

    public ?string $notes = null;

    public ?int $routeId = null;

    public ?int $aircraftId = null;

    public string $paymentMethod = 'transfer';

    public ?int $flightMinutes = null;

    public ?string $discountAmount = '0.00';

    public ?string $taxPercentage = null;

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
        if ($this->aircraftId === null || $this->routeId === null) {
            return null;
        }

        try {
            return app(QuotePricingService::class)->calculate($this->quoteData()->pricingInput());
        } catch (Throwable) {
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
        return match ($this->step) {
            1 => $this->customerId !== null
                && $this->flightTypeId !== null
                && (! $this->selectedFlightTypeIsTraining() || $this->studentId !== null),
            2 => $this->routeId !== null && $this->aircraftId !== null,
            3 => $this->currentPrice() instanceof QuotePrice,
            default => true,
        };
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
        return Route::query()
            ->with(['originAirport', 'destinationAirport'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Aircraft>
     */
    public function aircraftOptions(): Collection
    {
        return Aircraft::query()
            ->with('aircraftModel')
            ->where('is_active', true)
            ->orderBy('registration')
            ->get();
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
            notes: $this->notes,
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
    }

    private function validateAll(): void
    {
        $this->validate([
            ...$this->stepOneRules(),
            ...$this->stepTwoRules(),
            ...$this->stepThreeRules(),
        ]);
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
            'passengerCount' => ['required', 'integer', 'min:0', 'max:20'],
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
        ];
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
