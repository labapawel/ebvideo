@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-signal-blue/50 text-body-sm font-medium text-quartz focus:outline-none focus:border-signal-blue/50 transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-body-sm font-medium text-ash hover:text-quartz hover:border-obsidian-edge focus:outline-none focus:text-quartz focus:border-obsidian-edge transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
