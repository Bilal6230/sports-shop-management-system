{{-- Address, phone and email, for anything that's printed. --}}
@if (setting('shop.address'))<p class="whitespace-pre-line">{{ setting('shop.address') }}</p>@endif
<p>Tel: {{ setting('shop.phone') }}</p>
@if (setting('shop.email'))<p>{{ setting('shop.email') }}</p>@endif
