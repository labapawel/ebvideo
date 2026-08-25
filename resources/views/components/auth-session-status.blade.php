@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-body-sm font-medium text-success']) }}>
        {{ $status }}
    </div>
@endif
