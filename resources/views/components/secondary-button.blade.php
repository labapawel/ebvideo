<button {{ $attributes->merge(['type' => 'button', 'class' => 'pill-quiet !text-caption']) }}>
    {{ $slot }}
</button>
