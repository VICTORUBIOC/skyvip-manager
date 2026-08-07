<?php

namespace App\Filament\Pages;

use App\Actions\Finance\RegisterCollectionPayment;
use App\Actions\Finance\VoidCollectionPayment;
use App\Enums\Access\PermissionName;
use App\Enums\Quotes\QuoteStatus;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\CollectionPayment;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\FlightType;
use App\Models\Quote;
use App\Models\TariffPaymentMethod;
use App\Models\User;
use App\Services\Finance\QuoteCollectionAccountQuery;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection as SupportCollection;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use UnitEnum;

class CollectionsHub extends Page
{
    use RequiresPanelPermission;
    use WithFileUploads;
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Cobros';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 25;

    protected string $view = 'filament.pages.collections-hub';

    public string $accountState = 'balance';

    public string $search = '';

    public ?int $filterCustomerId = null;

    public ?int $filterServiceId = null;

    public ?string $quotedFrom = null;

    public ?string $quotedTo = null;

    public ?string $flightFrom = null;

    public ?string $flightTo = null;

    public ?string $lastPaymentMethod = null;

    public ?int $paymentQuoteId = null;

    public string $paidOn = '';

    public string $amount = '0.00';

    public string $paymentMethod = '';

    public ?string $referenceNumber = null;

    public ?TemporaryUploadedFile $receipt = null;

    public ?string $notes = null;

    public ?int $historyQuoteId = null;

    public ?int $voidPaymentId = null;

    public ?string $voidNotes = null;

    public function mount(): void
    {
        $this->paidOn = now('America/Guayaquil')->toDateString();
    }

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewCollections->value;
    }

    public function getTitle(): string
    {
        return 'Cobros y abonos';
    }

    /**
     * @return LengthAwarePaginator<int, Quote>
     */
    public function accounts(): LengthAwarePaginator
    {
        return app(QuoteCollectionAccountQuery::class)->paginate($this->filters());
    }

    /**
     * @return array{total_cents: int, paid_cents: int, balance_cents: int, debt_count: int, paid_count: int}
     */
    public function accountSummary(): array
    {
        return app(QuoteCollectionAccountQuery::class)->summary($this->filters());
    }

    /**
     * @return array{total: string, paid: string, balance: string, balance_cents: int, state: string, state_tone: string}
     */
    public function accountValues(Quote $quote): array
    {
        return app(QuoteCollectionAccountQuery::class)->accountValues($quote);
    }

    /**
     * @return Collection<int, Customer>
     */
    public function customers(): Collection
    {
        return Customer::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return Collection<int, FlightType>
     */
    public function services(): Collection
    {
        return FlightType::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, CollectionPayment>
     */
    public function paymentMethods(): Collection
    {
        return CollectionPayment::query()
            ->valid()
            ->select('payment_method')
            ->whereNotNull('payment_method')
            ->distinct()
            ->orderBy('payment_method')
            ->get();
    }

    public function openPayment(int $quoteId): void
    {
        $quote = $this->convertedQuote($quoteId);

        if (! $quote instanceof Quote) {
            Notification::make()->title('La cotización ya no está disponible para cobro.')->warning()->send();

            return;
        }

        $this->paymentQuoteId = $quote->id;
        $this->amount = '0.00';
        $this->paymentMethod = '';
        $this->reset(['referenceNumber', 'receipt', 'notes']);
        $this->resetValidation();
    }

    public function closePayment(): void
    {
        $this->reset(['paymentQuoteId', 'paymentMethod', 'referenceNumber', 'receipt', 'notes']);
        $this->amount = '0.00';
        $this->resetValidation();
    }

    public function paymentQuote(): ?Quote
    {
        return $this->paymentQuoteId === null ? null : $this->convertedQuote($this->paymentQuoteId);
    }

    /**
     * @return array{total: string, paid: string, balance: string, balance_cents: int, state: string, state_tone: string}|null
     */
    public function paymentQuoteValues(): ?array
    {
        $quote = $this->paymentQuote();

        return $quote instanceof Quote ? app(QuoteCollectionAccountQuery::class)->accountValues($quote) : null;
    }

    /**
     * @return SupportCollection<int, array{code: string, name: string}>
     */
    public function paymentMethodOptions(): SupportCollection
    {
        $tariffVersionId = $this->paymentQuote()?->tariff_version_id;

        if ($tariffVersionId !== null) {
            $methods = TariffPaymentMethod::query()
                ->where('tariff_version_id', $tariffVersionId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['code', 'name'])
                ->map(fn (TariffPaymentMethod $method): array => ['code' => $method->code, 'name' => $method->name]);

            if ($methods->isNotEmpty()) {
                return $methods;
            }
        }

        return collect(config('skyvip.pricing.payment_methods', []))
            ->map(fn (array $method, string $code): array => ['code' => $code, 'name' => $method['label'] ?? $code])
            ->values();
    }

    public function savePayment(): void
    {
        $data = $this->validate([
            'paymentQuoteId' => ['required', 'integer', 'exists:quotes,id'],
            'paidOn' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'paymentMethod' => ['required', 'string', 'max:64'],
            'referenceNumber' => ['nullable', 'string', 'max:128'],
            'receipt' => ['nullable', 'file', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $quote = $this->paymentQuote();

        if (! $quote instanceof Quote) {
            Notification::make()->title('La cotización no está disponible para cobro.')->danger()->send();

            return;
        }

        try {
            app(RegisterCollectionPayment::class)->handle($this->actor(), [
                'customer_id' => $quote->customer_id,
                'quote_id' => $quote->id,
                'paid_on' => $data['paidOn'],
                'amount' => $data['amount'],
                'payment_method' => $data['paymentMethod'],
                'reference_number' => $data['referenceNumber'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], $data['receipt'] ?? null);
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo registrar el pago.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->closePayment();
        Notification::make()->title('Pago registrado y saldo actualizado.')->success()->send();
    }

    public function openHistory(int $quoteId): void
    {
        $this->historyQuoteId = $this->convertedQuote($quoteId)?->id;
    }

    public function closeHistory(): void
    {
        $this->historyQuoteId = null;
        $this->cancelVoid();
    }

    /**
     * @return Collection<int, CollectionPayment>
     */
    public function historyPayments(): Collection
    {
        if ($this->historyQuoteId === null) {
            return new Collection;
        }

        return CollectionPayment::query()
            ->with('createdBy')
            ->where('quote_id', $this->historyQuoteId)
            ->latest('paid_on')
            ->latest('id')
            ->get();
    }

    public function openVoid(int $paymentId): void
    {
        $payment = $this->historyPayment($paymentId);
        abort_unless($this->actor()->can('void', $payment), 403);

        $this->voidPaymentId = $payment->id;
        $this->voidNotes = null;
        $this->resetValidation('voidNotes');
    }

    public function cancelVoid(): void
    {
        $this->reset(['voidPaymentId', 'voidNotes']);
        $this->resetValidation('voidNotes');
    }

    public function confirmVoid(): void
    {
        $data = $this->validate([
            'voidPaymentId' => ['required', 'integer', 'exists:collection_payments,id'],
            'voidNotes' => ['required', 'string', 'max:1000'],
        ]);

        try {
            app(VoidCollectionPayment::class)->handle(
                $this->actor(),
                $this->historyPayment((int) $data['voidPaymentId']),
                $data['voidNotes'],
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()->title('No se pudo anular el cobro.')->body($exception->getMessage())->danger()->send();

            return;
        }

        $this->cancelVoid();
        Notification::make()->title('Cobro anulado y saldo actualizado.')->success()->send();
    }

    public function routeLabel(Quote $quote): string
    {
        $origin = $quote->route?->originAirport?->code;
        $destination = $quote->route?->destinationAirport?->code;

        return $origin !== null && $destination !== null
            ? $origin.' – '.$destination.($quote->is_round_trip ? ' – '.$origin : '')
            : ($quote->route?->name ?? 'Ruta pendiente');
    }

    public function flightDateLabel(Quote $quote): string
    {
        if ($quote->first_flight_at === null) {
            return 'Pendiente de programación';
        }

        $date = CarbonImmutable::parse((string) $quote->first_flight_at)->timezone(config('app.timezone'));
        $flights = (int) $quote->flights_count;

        return $date->format('d/m/Y H:i').($flights > 1 ? ' · '.$flights.' vuelos' : '');
    }

    public function lastPaymentLabel(Quote $quote): string
    {
        return $quote->last_payment_on === null
            ? 'Sin pagos'
            : CarbonImmutable::parse((string) $quote->last_payment_on)->format('d/m/Y');
    }

    public function money(int $cents): string
    {
        return '$'.intdiv($cents, 100).','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['accountState', 'search', 'filterCustomerId', 'filterServiceId', 'quotedFrom', 'quotedTo', 'flightFrom', 'flightTo', 'lastPaymentMethod'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(): array
    {
        return [
            'account_state' => $this->accountState,
            'search' => $this->search,
            'customer_id' => $this->filterCustomerId,
            'service_id' => $this->filterServiceId,
            'quoted_from' => $this->quotedFrom,
            'quoted_to' => $this->quotedTo,
            'flight_from' => $this->flightFrom,
            'flight_to' => $this->flightTo,
            'last_payment_method' => $this->lastPaymentMethod,
        ];
    }

    private function historyPayment(int $paymentId): CollectionPayment
    {
        abort_unless($this->historyQuoteId !== null, 404);

        return CollectionPayment::query()
            ->where('quote_id', $this->historyQuoteId)
            ->findOrFail($paymentId);
    }

    private function convertedQuote(int $quoteId): ?Quote
    {
        return Quote::query()
            ->with(['customer', 'route.originAirport', 'route.destinationAirport', 'flightType', 'tariffVersion'])
            ->withCount('flights')
            ->addSelect([
                'valid_paid_amount' => CollectionPayment::query()
                    ->valid()
                    ->selectRaw('coalesce(sum(amount), 0)')
                    ->whereColumn('quote_id', 'quotes.id'),
                'first_flight_at' => Flight::query()
                    ->select('scheduled_departure_at')
                    ->whereColumn('quote_id', 'quotes.id')
                    ->orderBy('scheduled_departure_at')
                    ->limit(1),
            ])
            ->where('id', $quoteId)
            ->where('status', QuoteStatus::Converted->value)
            ->first();
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
