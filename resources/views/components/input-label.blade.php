@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-invest-muted']) }}>
    {{ $value ?? $slot }}
</label>