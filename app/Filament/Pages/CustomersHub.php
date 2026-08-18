<?php

namespace App\Filament\Pages;

use App\Actions\Customers\CreateCustomer;
use App\Actions\Customers\SaveBillingProfile;
use App\Actions\Customers\UpdateCustomer;
use App\Enums\Access\PermissionName;
use App\Enums\Customers\CustomerType;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\BillingProfile;
use App\Models\Customer;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use UnitEnum;

class CustomersHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Clientes';

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.customers-hub';

    public string $search = '';

    public string $typeFilter = 'all';

    public string $statusFilter = 'active';

    public bool $showCustomerForm = false;

    public ?int $editingCustomerId = null;

    public ?int $selectedCustomerId = null;

    public string $customerType = 'person';

    public ?string $identificationType = null;

    public ?string $identificationNumber = null;

    public ?string $firstName = null;

    public ?string $lastName = null;

    public ?string $legalName = null;

    public ?string $tradeName = null;

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $address = null;

    public ?string $notes = null;

    public bool $isActive = true;

    public bool $showBillingForm = false;

    public ?int $editingBillingProfileId = null;

    public string $billingProfileType = 'person';

    public ?string $billingIdentificationType = null;

    public ?string $billingIdentificationNumber = null;

    public string $billingName = '';

    public ?string $billingEmail = null;

    public ?string $billingPhone = null;

    public ?string $billingAddress = null;

    public bool $billingIsActive = true;

    public bool $billingIsDefault = false;

    public ?string $billingNotes = null;

    protected static function requiredPermission(): string
    {
        return PermissionName::ViewCustomers->value;
    }

    public function getTitle(): string
    {
        return 'Clientes';
    }

    /**
     * @return Collection<int, Customer>
     */
    public function customers(): Collection
    {
        return Customer::query()
            ->withCount(['quotes', 'flights', 'students'])
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($nested): void {
                    $nested->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%')
                        ->orWhere('identification_number', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->typeFilter !== 'all', fn ($query) => $query->where('customer_type', $this->typeFilter))
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->limit(40)
            ->get();
    }

    public function selectedCustomer(): ?Customer
    {
        if ($this->selectedCustomerId === null) {
            return null;
        }

        $customer = Customer::query()
            ->with(['billingProfiles', 'quotes', 'flights', 'students'])
            ->find($this->selectedCustomerId);

        if ($customer instanceof Customer) {
            abort_unless($this->actor()->can('view', $customer), 403);
        }

        return $customer;
    }

    public function openCreateForm(): void
    {
        abort_unless($this->canCreateCustomers(), 403);

        $this->resetCustomerForm();
        $this->showCustomerForm = true;
    }

    public function editCustomer(int $customerId): void
    {
        $customer = Customer::query()->findOrFail($customerId);

        abort_unless($this->actor()->can('update', $customer), 403);

        $this->editingCustomerId = $customer->id;
        $this->selectedCustomerId = $customer->id;
        $this->customerType = $customer->customer_type?->value ?? CustomerType::Person->value;
        $this->identificationType = $customer->identification_type;
        $this->identificationNumber = $customer->identification_number;
        $this->firstName = $customer->first_name;
        $this->lastName = $customer->last_name;
        $this->legalName = $customer->legal_name;
        $this->tradeName = $customer->trade_name;
        $this->email = $customer->email;
        $this->phone = $customer->phone;
        $this->address = $customer->address;
        $this->notes = $customer->notes;
        $this->isActive = $customer->is_active;
        $this->showCustomerForm = true;
    }

    public function selectCustomer(int $customerId): void
    {
        $customer = Customer::query()->findOrFail($customerId);

        abort_unless($this->actor()->can('view', $customer), 403);

        $this->selectedCustomerId = $customerId;
        $this->showCustomerForm = false;
        $this->showBillingForm = false;
    }

    public function saveCustomer(CreateCustomer $createCustomer, UpdateCustomer $updateCustomer): void
    {
        $data = $this->validateCustomerForm();
        $actor = $this->actor();

        if ($this->editingCustomerId === null) {
            abort_unless($actor->can('create', Customer::class), 403);
            $customer = $createCustomer->handle($actor, $data);
            $message = 'Cliente creado.';
        } else {
            $customer = Customer::query()->findOrFail($this->editingCustomerId);
            abort_unless($actor->can('update', $customer), 403);
            $customer = $updateCustomer->handle($actor, $customer, $data);
            $message = 'Cliente actualizado.';
        }

        $this->selectedCustomerId = $customer->id;
        $this->resetCustomerForm();

        Notification::make()->title($message)->success()->send();
    }

    public function openBillingForm(?int $profileId = null): void
    {
        abort_unless($this->canManageBillingProfiles(), 403);

        $this->resetBillingForm();
        $customer = $this->selectedCustomer();
        $profile = $profileId === null || ! $customer instanceof Customer
            ? null
            : BillingProfile::query()->where('customer_id', $customer->id)->findOrFail($profileId);

        if ($profile instanceof BillingProfile) {
            $this->editingBillingProfileId = $profile->id;
            $this->billingProfileType = $profile->profile_type?->value ?? CustomerType::Person->value;
            $this->billingIdentificationType = $profile->identification_type;
            $this->billingIdentificationNumber = $profile->identification_number;
            $this->billingName = $profile->billing_name;
            $this->billingEmail = $profile->email;
            $this->billingPhone = $profile->phone;
            $this->billingAddress = $profile->address;
            $this->billingIsActive = $profile->is_active;
            $this->billingIsDefault = $profile->is_default;
            $this->billingNotes = $profile->notes;
        }

        $this->showBillingForm = true;
    }

    public function saveBillingProfile(SaveBillingProfile $saveBillingProfile): void
    {
        abort_unless($this->canManageBillingProfiles(), 403);

        $customer = $this->selectedCustomer();

        if (! $customer instanceof Customer) {
            return;
        }

        $profile = $this->editingBillingProfileId === null
            ? null
            : BillingProfile::query()->where('customer_id', $customer->id)->findOrFail($this->editingBillingProfileId);

        $saveBillingProfile->handle($this->actor(), $customer, $this->validateBillingForm(), $profile);
        $this->resetBillingForm();

        Notification::make()->title('Perfil de facturacion guardado.')->success()->send();
    }

    public function useCustomerAsBilling(SaveBillingProfile $saveBillingProfile): void
    {
        abort_unless($this->canManageBillingProfiles(), 403);

        $customer = $this->selectedCustomer();

        if (! $customer instanceof Customer) {
            return;
        }

        $saveBillingProfile->sameAsCustomer($this->actor(), $customer);

        Notification::make()->title('Perfil predeterminado actualizado desde cliente.')->success()->send();
    }

    public function canCreateCustomers(): bool
    {
        return auth()->user()?->can('create', Customer::class) ?? false;
    }

    public function canUpdateCustomer(Customer $customer): bool
    {
        return auth()->user()?->can('update', $customer) ?? false;
    }

    public function canManageBillingProfiles(): bool
    {
        return auth()->user()?->can(PermissionName::ManageBillingProfiles->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomerForm(): array
    {
        $rules = [
            'customerType' => ['required', Rule::in(CustomerType::values())],
            'identificationType' => ['nullable', 'string', 'max:32'],
            'identificationNumber' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'isActive' => ['boolean'],
        ];

        if ($this->customerType === CustomerType::Company->value) {
            $rules['legalName'] = ['required', 'string', 'max:255'];
            $rules['tradeName'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['firstName'] = ['required', 'string', 'max:255'];
            $rules['lastName'] = ['required', 'string', 'max:255'];
        }

        $data = $this->validate($rules);

        return [
            'customer_type' => $data['customerType'],
            'identification_type' => $data['identificationType'],
            'identification_number' => $data['identificationNumber'],
            'first_name' => $data['firstName'] ?? null,
            'last_name' => $data['lastName'] ?? null,
            'legal_name' => $data['legalName'] ?? null,
            'trade_name' => $data['tradeName'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'notes' => $data['notes'],
            'is_active' => (bool) $data['isActive'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBillingForm(): array
    {
        $data = $this->validate([
            'billingProfileType' => ['required', Rule::in(CustomerType::values())],
            'billingIdentificationType' => ['nullable', 'string', 'max:32'],
            'billingIdentificationNumber' => ['nullable', 'string', 'max:64'],
            'billingName' => ['required', 'string', 'max:255'],
            'billingEmail' => ['nullable', 'email', 'max:255'],
            'billingPhone' => ['nullable', 'string', 'max:255'],
            'billingAddress' => ['nullable', 'string', 'max:1000'],
            'billingIsActive' => ['boolean'],
            'billingIsDefault' => ['boolean'],
            'billingNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        return [
            'profile_type' => $data['billingProfileType'],
            'identification_type' => $data['billingIdentificationType'],
            'identification_number' => $data['billingIdentificationNumber'],
            'billing_name' => $data['billingName'],
            'email' => $data['billingEmail'],
            'phone' => $data['billingPhone'],
            'address' => $data['billingAddress'],
            'is_active' => (bool) $data['billingIsActive'],
            'is_default' => (bool) $data['billingIsDefault'],
            'notes' => $data['billingNotes'],
        ];
    }

    private function resetCustomerForm(): void
    {
        $this->editingCustomerId = null;
        $this->customerType = CustomerType::Person->value;
        $this->identificationType = null;
        $this->identificationNumber = null;
        $this->firstName = null;
        $this->lastName = null;
        $this->legalName = null;
        $this->tradeName = null;
        $this->email = null;
        $this->phone = null;
        $this->address = null;
        $this->notes = null;
        $this->isActive = true;
        $this->showCustomerForm = false;
    }

    private function resetBillingForm(): void
    {
        $this->editingBillingProfileId = null;
        $this->billingProfileType = CustomerType::Person->value;
        $this->billingIdentificationType = null;
        $this->billingIdentificationNumber = null;
        $this->billingName = '';
        $this->billingEmail = null;
        $this->billingPhone = null;
        $this->billingAddress = null;
        $this->billingIsActive = true;
        $this->billingIsDefault = false;
        $this->billingNotes = null;
        $this->showBillingForm = false;
    }

    private function actor(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
