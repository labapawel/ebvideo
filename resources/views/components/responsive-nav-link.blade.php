@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-signal-blue/50 text-start text-body-sm font-medium text-frosted-lilac bg-cobalt focus:outline-none focus:text-frosted-lilac focus:bg-cobalt focus:border-signal-blue/50 transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-body-sm font-medium text-ash hover:text-quartz hover:bg-deep-sea hover:border-obsidian-edge focus:outline-none focus:text-quartz focus:bg-deep-sea focus:border-obsidian-edge transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
