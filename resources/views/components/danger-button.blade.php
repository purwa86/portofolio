<!--<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 active:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>-->

<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-invest-red border border-transparent rounded-full font-semibold text-xs text-invest-text uppercase tracking-widest hover:bg-invest-red-dim focus:bg-invest-red-dim active:bg-invest-red-dim focus:outline-none focus:ring-2 focus:ring-invest-red focus:ring-offset-2 focus:ring-offset-invest-bg transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
