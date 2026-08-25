<button {{ $attributes->merge(['type' => 'submit', 'class' => 'pill-solid !text-caption']) }}>
    {{ $slot }}
</button>
