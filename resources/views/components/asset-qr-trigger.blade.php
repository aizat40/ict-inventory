@props(['device', 'compact' => false])

<button type="button" class="{{ $compact ? 'icon-action asset-qr-trigger' : 'secondary-action' }}"
    aria-haspopup="dialog" aria-controls="asset-qr-dialog" title="View QR"
    aria-label="View QR for device {{ $device->running_number }}"
    data-asset-qr-url="{{ route('assets.qr', $device->qr_uuid, false) }}"
    data-type="{{ $device->model->type->name }}" data-brand="{{ $device->model->brand }}"
    data-model="{{ $device->model->model_name }}" data-running="{{ $device->running_number }}"
    data-serial="{{ $device->serial_number }}" data-project="{{ $device->project->project_title }}"
    data-company="{{ $device->project->contractor->company_name }}">
    <flux:icon.qr-code />
    @unless ($compact) View QR @endunless
</button>
