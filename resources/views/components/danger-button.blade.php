<button {{ $attributes->merge(['type' => 'submit', 'class' => 'pill-quiet !border-sapphire !text-mist hover:!border-signal-blue hover:!text-quartz !text-caption']) }}>
    {{ $slot }}
</button>
