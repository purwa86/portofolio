@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-invest-surface-2 border-invest-border text-invest-text placeholder-invest-muted focus:border-invest-green focus:ring-invest-green rounded-md shadow-sm']) }}>