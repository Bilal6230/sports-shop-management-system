{{-- The bottom of a printed receipt, as set in Settings. --}}
@php $accounts = app(App\Support\ShopSettings::class)->accountDetails(); @endphp

@if ($accounts)
    <div class="my-2 border-t border-dashed border-black"></div>
    @foreach ($accounts as $name => $details)
        <p>{{ $name }}: {{ $details }}</p>
    @endforeach
@endif
@if (setting('receipt.footer'))
    <div class="my-2 border-t border-dashed border-black"></div>
    <p class="text-center whitespace-pre-line">{{ setting('receipt.footer') }}</p>
@endif
