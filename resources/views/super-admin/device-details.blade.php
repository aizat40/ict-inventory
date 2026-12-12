@php
    $detailGroups = [
        'Hardware Classification' => ['Device Type' => $selected->model->type->name, 'Brand' => $selected->model->brand, 'Model' => $selected->model->model_name],
        'Technical Specification' => $selected->model->type->requires_computer_specs ? ['Processor' => $selected->processor, 'RAM' => $selected->ram, 'Hard Disk' => $selected->hard_disk] : [],
        'Device Identification' => ['Serial Number' => $selected->serial_number, 'Running Number' => $selected->running_number],
        'Recipient Information' => ['Department' => $selected->department, 'Recipient Name' => $selected->recipient_name, 'Contact Number' => $selected->contact_number],
        'Project Information' => ['Contractor' => $selected->project->contractor->company_name, 'Project Title' => $selected->project->project_title, 'Contract Number' => $selected->project->contract_number, 'Agency' => $selected->project->agency],
        'Record Information' => ['Registered By' => $selected->creator->name, 'Created' => $selected->created_at->format('j M Y, H:i'), 'Updated' => $selected->updated_at->format('j M Y, H:i')],
    ];
@endphp
@foreach ($detailGroups as $heading => $fields)
    @if ($fields)
        <section class="device-detail-group">
            <h3>{{ $heading }}</h3>
            <dl class="contractor-details">
                @foreach ($fields as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value ?? 'Not recorded' }}</dd></div>
                @endforeach
            </dl>
        </section>
    @endif
@endforeach
