@props([
    'name' => 'dashboard-modal',
    'title' => null,
    'description' => null,
    'confirmLabel' => 'Confirm',
    'cancelLabel' => 'Cancel',
    'variant' => 'default',
    'formAction' => null,
    'method' => 'POST',
    'maxWidth' => 'md',
    'showActions' => true,
])

<x-ui.modal
    :name="$name"
    :title="$title"
    :description="$description"
    :confirm-label="$confirmLabel"
    :cancel-label="$cancelLabel"
    :variant="$variant"
    :form-action="$formAction"
    :method="$method"
    :max-width="$maxWidth"
    :show-actions="$showActions"
    :attributes="$attributes"
>
    {{ $slot }}
    @isset($form)
        <x-slot:form>{{ $form }}</x-slot:form>
    @endisset
    @isset($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endisset
</x-ui.modal>
