{{-- The top of a printed receipt, as set in Settings. The slot goes under the shop's details. --}}
<div class="text-center">
    @if (setting('receipt.show_logo'))
        {{-- Uploaded logos have colours, which print better as greys. --}}
        <img src="{{ app(App\Support\ShopSettings::class)->receiptLogoUrl() }}" alt="" class="mx-auto mb-1 h-auto max-h-[28mm] w-[28mm] object-contain grayscale">
    @endif
    <p class="text-[1.4em] font-bold">{{ setting('shop.name') }}</p>
    @if (setting('shop.tagline'))<p>{{ setting('shop.tagline') }}</p>@endif
    @if (setting('receipt.show_address'))
        <x-receipt.contact />
    @endif
    @if (setting('shop.ntn'))<p>NTN: {{ setting('shop.ntn') }}</p>@endif
    {{ $slot }}
</div>
