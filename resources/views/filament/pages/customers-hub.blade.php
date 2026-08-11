<x-filament-panels::page>
    @php
        $customers = $this->customers();
        $selectedCustomer = $this->selectedCustomer();
    @endphp

    <div class="space-y-6">
        <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-[var(--skyvip-text)]">Clientes</h2>
                    <p class="mt-1 text-sm text-[var(--skyvip-text-muted)]">Personas, empresas y perfiles de facturacion para cotizaciones.</p>
                </div>

                @if ($this->canCreateCustomers())
                <button type="button" wire:click="openCreateForm" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white shadow-sm md:w-auto">
                    <x-filament::icon icon="heroicon-o-plus" class="size-4" />
                    Nuevo cliente
                </button>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,1fr)_10rem_10rem]">
                <label class="min-w-0">
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Buscar</span>
                    <input type="search" wire:model.live.debounce.300ms="search" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" placeholder="Nombre, identificacion, email o telefono" />
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Tipo</span>
                    <select wire:model.live="typeFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                        <option value="all">Todos</option>
                        <option value="person">Persona</option>
                        <option value="company">Empresa</option>
                    </select>
                </label>

                <label>
                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Estado</span>
                    <select wire:model.live="statusFilter" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                        <option value="active">Activos</option>
                        <option value="inactive">Inactivos</option>
                        <option value="all">Todos</option>
                    </select>
                </label>
            </div>

            @if ($showCustomerForm)
                <form wire:submit="saveCustomer" class="mt-4 rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface-muted)] p-4">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <label>
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Tipo</span>
                            <select wire:model.live="customerType" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                                <option value="person">Persona natural</option>
                                <option value="company">Empresa</option>
                            </select>
                        </label>

                        <label>
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Tipo identificacion</span>
                            <input wire:model="identificationType" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                        </label>

                        <label>
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Identificacion</span>
                            <input wire:model="identificationNumber" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                            @error('identificationNumber') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                        </label>

                        @if ($customerType === 'company')
                            <label>
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Razon social</span>
                                <input wire:model="legalName" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                @error('legalName') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                            </label>
                            <label>
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Nombre comercial</span>
                                <input wire:model="tradeName" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                            </label>
                        @else
                            <label>
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Nombres</span>
                                <input wire:model="firstName" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                @error('firstName') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                            </label>
                            <label>
                                <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Apellidos</span>
                                <input wire:model="lastName" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                @error('lastName') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                            </label>
                        @endif

                        <label>
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Correo</span>
                            <input type="email" wire:model="email" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                        </label>
                        <label>
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Telefono</span>
                            <input wire:model="phone" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                        </label>
                        <label class="md:col-span-2">
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Direccion</span>
                            <textarea wire:model="address" rows="2" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm"></textarea>
                        </label>
                        <label class="md:col-span-2">
                            <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Observaciones</span>
                            <textarea wire:model="notes" rows="2" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm"></textarea>
                        </label>
                        <label class="flex items-center gap-2 text-sm text-[var(--skyvip-text)]">
                            <input type="checkbox" wire:model="isActive" class="rounded border-[var(--skyvip-border)]" />
                            Cliente activo
                        </label>
                    </div>

                    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="$set('showCustomerForm', false)" class="rounded-lg border border-[var(--skyvip-border)] px-4 py-2 text-sm font-medium">Cancelar</button>
                        <button type="submit" class="rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white">{{ $editingCustomerId ? 'Guardar cambios' : 'Crear cliente' }}</button>
                    </div>
                </form>
            @endif

            <div class="mt-4 overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                <div class="hidden grid-cols-[minmax(0,1.4fr)_8rem_minmax(0,1fr)_8rem_10rem] gap-3 bg-[var(--skyvip-surface-muted)] px-4 py-3 text-xs font-semibold uppercase text-[var(--skyvip-text-muted)] md:grid">
                    <div>Cliente</div>
                    <div>Tipo</div>
                    <div>Contacto</div>
                    <div>Operaciones</div>
                    <div class="text-right">Acciones</div>
                </div>

                <div class="divide-y divide-[var(--skyvip-border)]">
                    @forelse ($customers as $customer)
                        <article class="grid grid-cols-1 gap-3 bg-white px-4 py-4 md:grid-cols-[minmax(0,1.4fr)_8rem_minmax(0,1fr)_8rem_10rem] md:items-center">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-[var(--skyvip-text)]">{{ $customer->displayName() }}</div>
                                <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">{{ $customer->identification_number ?? 'Sin identificacion' }} · {{ $customer->is_active ? 'Activo' : 'Inactivo' }}</div>
                            </div>
                            <div class="text-sm text-[var(--skyvip-text)]">{{ $customer->customer_type === \App\Enums\Customers\CustomerType::Company ? 'Empresa' : 'Persona' }}</div>
                            <div class="min-w-0 text-sm text-[var(--skyvip-text-muted)]">
                                <div class="truncate">{{ $customer->email ?? 'Sin correo' }}</div>
                                <div class="truncate">{{ $customer->phone ?? 'Sin telefono' }}</div>
                            </div>
                            <div class="text-sm tabular-nums text-[var(--skyvip-text)]">{{ $customer->quotes_count + $customer->flights_count }}</div>
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                <button type="button" wire:click="selectCustomer({{ $customer->id }})" class="rounded-md border border-[var(--skyvip-border)] px-3 py-1.5 text-xs font-medium">Ver</button>
                                @if ($this->canUpdateCustomer($customer))
                                <button type="button" wire:click="editCustomer({{ $customer->id }})" class="rounded-md bg-[var(--skyvip-primary)] px-3 py-1.5 text-xs font-semibold text-white">Editar</button>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">No hay clientes con estos filtros.</div>
                    @endforelse
                </div>
            </div>
        </section>

        @if ($selectedCustomer)
            <section class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface)] p-4 shadow-sm">
                <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-[var(--skyvip-text)]">{{ $selectedCustomer->displayName() }}</h2>
                        <p class="mt-1 text-sm text-[var(--skyvip-text-muted)]">{{ $selectedCustomer->quotes->count() }} cotizaciones · {{ $selectedCustomer->flights->count() }} vuelos · {{ $selectedCustomer->students->count() }} estudiante(s).</p>
                    </div>
                    @if ($this->canManageBillingProfiles())
                    <button type="button" wire:click="useCustomerAsBilling" class="rounded-lg border border-[var(--skyvip-border)] px-4 py-2 text-sm font-medium">Facturar al mismo cliente</button>
                    @endif
                </div>

                <div class="mt-4 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_24rem]">
                    <div class="overflow-hidden rounded-lg border border-[var(--skyvip-border)]">
                        <div class="flex items-center justify-between bg-[var(--skyvip-surface-muted)] px-4 py-3">
                            <h3 class="text-sm font-semibold text-[var(--skyvip-text)]">Perfiles de facturacion</h3>
                            @if ($this->canManageBillingProfiles())
                            <button type="button" wire:click="openBillingForm" class="text-sm font-medium text-[var(--skyvip-primary)]">Nuevo perfil</button>
                            @endif
                        </div>
                        <div class="divide-y divide-[var(--skyvip-border)]">
                            @forelse ($selectedCustomer->billingProfiles as $profile)
                                <div class="grid grid-cols-1 gap-2 p-4 md:grid-cols-[minmax(0,1fr)_8rem_8rem] md:items-center">
                                    <div class="min-w-0">
                                        <div class="truncate text-sm font-semibold text-[var(--skyvip-text)]">{{ $profile->billing_name }}</div>
                                        <div class="mt-1 text-xs text-[var(--skyvip-text-muted)]">{{ $profile->identification_number ?? 'Sin identificacion' }} · {{ $profile->email ?? 'Sin correo' }}</div>
                                    </div>
                                    <div class="text-sm text-[var(--skyvip-text-muted)]">{{ $profile->is_default ? 'Predeterminado' : ($profile->is_active ? 'Activo' : 'Inactivo') }}</div>
                                    <div class="md:text-right">
                                        @if ($this->canManageBillingProfiles())
                                        <button type="button" wire:click="openBillingForm({{ $profile->id }})" class="rounded-md border border-[var(--skyvip-border)] px-3 py-1.5 text-xs font-medium">Editar</button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-sm text-[var(--skyvip-text-muted)]">No hay perfiles de facturacion.</div>
                            @endforelse
                        </div>
                    </div>

                    @if ($showBillingForm)
                        <form wire:submit="saveBillingProfile" class="rounded-lg border border-[var(--skyvip-border)] bg-[var(--skyvip-surface-muted)] p-4">
                            <h3 class="text-sm font-semibold text-[var(--skyvip-text)]">Perfil de facturacion</h3>
                            <div class="mt-3 space-y-3">
                                <label class="block">
                                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Tipo</span>
                                    <select wire:model="billingProfileType" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm">
                                        <option value="person">Persona</option>
                                        <option value="company">Empresa</option>
                                    </select>
                                </label>
                                <label class="block">
                                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Nombre / razon social</span>
                                    <input wire:model="billingName" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                    @error('billingName') <span class="mt-1 block text-xs text-[var(--skyvip-danger)]">{{ $message }}</span> @enderror
                                </label>
                                <label class="block">
                                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Identificacion</span>
                                    <input wire:model="billingIdentificationNumber" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                </label>
                                <label class="block">
                                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Correo</span>
                                    <input type="email" wire:model="billingEmail" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                </label>
                                <label class="block">
                                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Telefono</span>
                                    <input wire:model="billingPhone" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm" />
                                </label>
                                <label class="block">
                                    <span class="text-xs font-medium text-[var(--skyvip-text-muted)]">Direccion</span>
                                    <textarea wire:model="billingAddress" rows="2" class="mt-1 w-full rounded-lg border border-[var(--skyvip-border)] bg-white px-3 py-2 text-sm"></textarea>
                                </label>
                                <label class="flex items-center gap-2 text-sm text-[var(--skyvip-text)]">
                                    <input type="checkbox" wire:model="billingIsDefault" class="rounded border-[var(--skyvip-border)]" />
                                    Perfil predeterminado
                                </label>
                                <label class="flex items-center gap-2 text-sm text-[var(--skyvip-text)]">
                                    <input type="checkbox" wire:model="billingIsActive" class="rounded border-[var(--skyvip-border)]" />
                                    Activo
                                </label>
                            </div>
                            <button type="submit" class="mt-4 w-full rounded-lg bg-[var(--skyvip-primary)] px-4 py-2 text-sm font-semibold text-white">Guardar perfil</button>
                        </form>
                    @endif
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
