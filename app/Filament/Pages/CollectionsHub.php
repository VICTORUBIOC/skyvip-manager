<?php

namespace App\Filament\Pages;

use App\Actions\Finance\RegisterCollectionPayment;
use App\Actions\Finance\VoidCollectionPayment;
use App\Enums\Access\PermissionName;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\CollectionPayment;
use App\Models\Customer;
use App\Models\Flight;
use App\Models\Quote;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use UnitEnum;

class CollectionsHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Cobros';
    protected static string|UnitEnum|null $navigationGroup = 'Comercial';
    protected static ?int $navigationSort = 25;
    protected string $view = 'filament.pages.collections-hub';

    public ?int $customerId = null;
    public ?int $quoteId = null;
    public ?int $flightId = null;
    public string $paidOn = '';
    public string $amount = '0.00';
    public string $paymentMethod = 'transferencia';
    public ?string $referenceNumber = null;
    public ?string $notes = null;
    public ?string $voidNotes = null;

    public function mount(): void { $this->paidOn = now('America/Guayaquil')->toDateString(); }
    protected static function requiredPermission(): string { return PermissionName::ViewCollections->value; }
    public function getTitle(): string { return 'Cobros y abonos'; }
    public function customers(): Collection { return Customer::query()->orderBy('name')->get(); }
    public function quotes(): Collection { return Quote::query()->latest()->limit(100)->get(); }
    public function flights(): Collection { return Flight::query()->with('aircraft')->latest('scheduled_departure_at')->limit(100)->get(); }
    public function payments(): Collection { return CollectionPayment::query()->with(['customer', 'quote', 'flight', 'createdBy'])->latest('paid_on')->latest('id')->limit(80)->get(); }

    public function save(): void
    {
        $data = $this->validate(['customerId' => ['required', 'integer', 'exists:customers,id'], 'quoteId' => ['nullable', 'integer', 'exists:quotes,id'], 'flightId' => ['nullable', 'integer', 'exists:flights,id'], 'paidOn' => ['required', 'date_format:Y-m-d'], 'amount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'], 'paymentMethod' => ['required', 'string', 'max:64'], 'referenceNumber' => ['nullable', 'string', 'max:128'], 'notes' => ['nullable', 'string', 'max:1000']]);
        try {
            app(RegisterCollectionPayment::class)->handle($this->actor(), ['customer_id' => $data['customerId'], 'quote_id' => $data['quoteId'] ?? null, 'flight_id' => $data['flightId'] ?? null, 'paid_on' => $data['paidOn'], 'amount' => $data['amount'], 'payment_method' => $data['paymentMethod'], 'reference_number' => $data['referenceNumber'] ?? null, 'notes' => $data['notes'] ?? null]);
        } catch (InvalidArgumentException $exception) { Notification::make()->title('No se pudo registrar el cobro.')->body($exception->getMessage())->danger()->send(); return; }
        $this->reset(['customerId', 'quoteId', 'flightId', 'referenceNumber', 'notes']); $this->amount = '0.00'; Notification::make()->title('Cobro registrado.')->success()->send();
    }

    public function void(int $paymentId): void
    {
        $data = $this->validate(['voidNotes' => ['required', 'string', 'max:1000']]);
        try { app(VoidCollectionPayment::class)->handle($this->actor(), CollectionPayment::query()->findOrFail($paymentId), $data['voidNotes']); } catch (InvalidArgumentException $exception) { Notification::make()->title('No se pudo anular el cobro.')->body($exception->getMessage())->danger()->send(); return; }
        $this->voidNotes = null; Notification::make()->title('Cobro anulado.')->success()->send();
    }

    private function actor(): User { $user = auth()->user(); abort_unless($user instanceof User, 403); return $user; }
}
