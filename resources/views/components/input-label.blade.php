@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-caption font-medium uppercase text-ash']) }}>
    {{ $value ?? $slot }}
</label>
