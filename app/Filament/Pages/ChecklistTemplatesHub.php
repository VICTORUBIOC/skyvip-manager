<?php

namespace App\Filament\Pages;

use App\Actions\Checklists\CreateChecklistTemplate;
use App\Actions\Checklists\UpdateChecklistTemplate;
use App\Enums\Access\PermissionName;
use App\Enums\Access\RoleName;
use App\Enums\Checklists\ChecklistDataType;
use App\Filament\Pages\Concerns\RequiresPanelPermission;
use App\Models\AircraftModel;
use App\Models\ChecklistTemplate;
use App\Models\FlightType;
use App\ValueObjects\Checklists\ChecklistTemplateData;
use App\ValueObjects\Checklists\ChecklistTemplateItemData;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use UnitEnum;

class ChecklistTemplatesHub extends Page
{
    use RequiresPanelPermission;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Plantillas de checklist';

    protected static string|UnitEnum|null $navigationGroup = 'Configuracion';

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.checklist-templates-hub';

    public string $search = '';

    public string $statusFilter = 'active';

    public bool $showForm = false;

    public ?int $editingTemplateId = null;

    public ?int $selectedTemplateId = null;

    public string $name = '';

    public string $phase = 'preflight';

    public int $version = 1;

    public ?int $aircraftModelId = null;

    public ?int $flightTypeId = null;

    public ?string $responsibleRole = null;

    public bool $isActive = true;

    public ?string $notes = null;

    /**
     * @var list<array{section: ?string, label: string, description: ?string, responsible_role: ?string, data_type: string, is_required: bool, is_critical: bool}>
     */
    public array $items = [];

    protected static function requiredPermission(): string
    {
        return PermissionName::ManageChecklistTemplates->value;
    }

    public function getTitle(): string
    {
        return 'Plantillas de checklist';
    }

    /**
     * @return Collection<int, ChecklistTemplate>
     */
    public function templates(): Collection
    {
        return ChecklistTemplate::query()
            ->with(['aircraftModel', 'flightType', 'items'])
            ->when($this->search !== '', function ($query): void {
                $query->where(function ($nested): void {
                    $nested->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('phase', 'like', '%'.$this->search.'%')
                        ->orWhere('responsible_role', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->limit(30)
            ->get();
    }

    public function selectedTemplate(): ?ChecklistTemplate
    {
        if ($this->selectedTemplateId === null) {
            return null;
        }

        return ChecklistTemplate::query()
            ->with(['aircraftModel', 'flightType', 'items' => fn ($query) => $query->orderBy('sort_order')])
            ->find($this->selectedTemplateId);
    }

    /**
     * @return Collection<int, AircraftModel>
     */
    public function aircraftModels(): Collection
    {
        return AircraftModel::query()->orderBy('manufacturer')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, FlightType>
     */
    public function flightTypes(): Collection
    {
        return FlightType::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * @return array<string, string>
     */
    public function responsibleRoleOptions(): array
    {
        return [
            RoleName::Operations->value => 'Operaciones',
            RoleName::Pilot->value => 'Piloto',
            RoleName::Instructor->value => 'Instructor',
            RoleName::Maintenance->value => 'Mantenimiento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function dataTypeOptions(): array
    {
        return [
            ChecklistDataType::Confirmation->value => 'Confirmacion',
            ChecklistDataType::Text->value => 'Texto',
            ChecklistDataType::Number->value => 'Numero',
            ChecklistDataType::Date->value => 'Fecha',
        ];
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function editTemplate(int $templateId): void
    {
        $template = ChecklistTemplate::query()
            ->with(['items' => fn ($query) => $query->orderBy('sort_order')])
            ->findOrFail($templateId);

        $this->editingTemplateId = $template->id;
        $this->selectedTemplateId = $template->id;
        $this->name = $template->name;
        $this->phase = $template->phase;
        $this->version = $template->version;
        $this->aircraftModelId = $template->aircraft_model_id;
        $this->flightTypeId = $template->flight_type_id;
        $this->responsibleRole = $template->responsible_role;
        $this->isActive = $template->is_active;
        $this->notes = $template->notes;
        $this->items = $template->items
            ->map(fn ($item): array => [
                'section' => $item->section,
                'label' => $item->label,
                'description' => $item->description,
                'responsible_role' => $item->responsible_role,
                'data_type' => $item->data_type->value,
                'is_required' => $item->is_required,
                'is_critical' => $item->is_critical,
            ])
            ->values()
            ->all();
        $this->showForm = true;
    }

    public function selectTemplate(int $templateId): void
    {
        $this->selectedTemplateId = $templateId;
        $this->showForm = false;
    }

    public function addItem(): void
    {
        $this->items[] = $this->blankItem();
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function toggleActive(int $templateId, UpdateChecklistTemplate $updateTemplate): void
    {
        $template = ChecklistTemplate::query()->with(['items'])->findOrFail($templateId);
        $data = new ChecklistTemplateData(
            name: $template->name,
            phase: $template->phase,
            version: $template->version,
            items: $template->items->map(fn ($item): ChecklistTemplateItemData => new ChecklistTemplateItemData(
                label: $item->label,
                section: $item->section,
                description: $item->description,
                responsibleRole: $item->responsible_role,
                dataType: $item->data_type,
                isRequired: $item->is_required,
                isCritical: $item->is_critical,
                sortOrder: $item->sort_order,
            ))->all(),
            aircraftModelId: $template->aircraft_model_id,
            flightTypeId: $template->flight_type_id,
            responsibleRole: $template->responsible_role,
            isActive: ! $template->is_active,
            notes: $template->notes,
        );

        $updateTemplate->handle($template, $data);

        Notification::make()
            ->title('Estado de plantilla actualizado.')
            ->success()
            ->send();
    }

    public function saveTemplate(CreateChecklistTemplate $createTemplate, UpdateChecklistTemplate $updateTemplate): void
    {
        $validated = $this->validateTemplateForm();
        $data = $this->templateData($validated);

        $template = $this->editingTemplateId === null
            ? $createTemplate->handle($data)
            : $updateTemplate->handle(ChecklistTemplate::query()->findOrFail($this->editingTemplateId), $data);

        $this->selectedTemplateId = $template->id;
        $this->resetForm();

        Notification::make()
            ->title('Plantilla guardada.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTemplateForm(): array
    {
        return $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phase' => ['required', 'string', 'max:64'],
            'version' => ['required', 'integer', 'min:1'],
            'aircraftModelId' => ['nullable', 'integer', 'exists:aircraft_models,id'],
            'flightTypeId' => ['nullable', 'integer', 'exists:flight_types,id'],
            'responsibleRole' => ['nullable', 'string', Rule::in(array_keys($this->responsibleRoleOptions()))],
            'isActive' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.section' => ['nullable', 'string', 'max:255'],
            'items.*.label' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.responsible_role' => ['nullable', 'string', Rule::in(array_keys($this->responsibleRoleOptions()))],
            'items.*.data_type' => ['required', 'string', Rule::in(ChecklistDataType::values())],
            'items.*.is_required' => ['boolean'],
            'items.*.is_critical' => ['boolean'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function templateData(array $validated): ChecklistTemplateData
    {
        $items = collect($validated['items'])
            ->values()
            ->map(fn (array $item, int $index): ChecklistTemplateItemData => new ChecklistTemplateItemData(
                label: $item['label'],
                section: $item['section'] ?? null,
                description: $item['description'] ?? null,
                responsibleRole: $item['responsible_role'] ?? null,
                dataType: ChecklistDataType::from($item['data_type']),
                isRequired: (bool) ($item['is_required'] ?? false),
                isCritical: (bool) ($item['is_critical'] ?? false),
                sortOrder: $index + 1,
            ))
            ->all();

        return new ChecklistTemplateData(
            name: $validated['name'],
            phase: $validated['phase'],
            version: (int) $validated['version'],
            items: $items,
            aircraftModelId: $validated['aircraftModelId'] ?? null,
            flightTypeId: $validated['flightTypeId'] ?? null,
            responsibleRole: $validated['responsibleRole'] ?? null,
            isActive: (bool) ($validated['isActive'] ?? false),
            notes: $validated['notes'] ?? null,
        );
    }

    private function resetForm(): void
    {
        $this->editingTemplateId = null;
        $this->name = '';
        $this->phase = 'preflight';
        $this->version = 1;
        $this->aircraftModelId = null;
        $this->flightTypeId = null;
        $this->responsibleRole = null;
        $this->isActive = true;
        $this->notes = null;
        $this->items = [$this->blankItem()];
        $this->showForm = false;
    }

    /**
     * @return array{section: ?string, label: string, description: ?string, responsible_role: ?string, data_type: string, is_required: bool, is_critical: bool}
     */
    private function blankItem(): array
    {
        return [
            'section' => null,
            'label' => '',
            'description' => null,
            'responsible_role' => null,
            'data_type' => ChecklistDataType::Confirmation->value,
            'is_required' => true,
            'is_critical' => false,
        ];
    }
}
