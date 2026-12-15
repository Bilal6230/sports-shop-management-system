<x-settings.card title="Payment accounts" description="Where money is received and paid from. Turned-off accounts are hidden at the POS, but their history stays.">
    @foreach ($settings['payments'] as $key => $account)
        <div class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-start">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300" x-bind:class="! s.payments['{{ $key }}'].enabled && 'grayscale opacity-60'"><x-icon :name="$account['icon']" class="size-5" /></span>
            <div class="min-w-0 flex-1 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-medium text-zinc-900 dark:text-white">{{ $account['label'] }}</p>
                        <p class="tabular text-xs text-zinc-500">Starting balance {{ rs($account['opening']) }}</p>
                    </div>
                    @if ($account['locked'])
                        <span class="flex items-center gap-1.5 text-xs text-zinc-500"><x-icon name="lock" class="size-3.5" /> Always on</span>
                    @else
                        <x-ui.switch model="s.payments['{{ $key }}'].enabled" label="{{ $account['label'] }} enabled" />
                    @endif
                </div>
                @unless ($account['locked'])
                    <div x-show="s.payments['{{ $key }}'].enabled" x-collapse>
                        <label for="pay-{{ $key }}" class="text-xs text-zinc-500">{{ $key === 'Bank' ? 'Bank name and account number' : 'Account number' }}</label>
                        <input id="pay-{{ $key }}" x-model="s.payments['{{ $key }}'].details" class="field tabular mt-1 sm:max-w-sm" placeholder="{{ $key === 'Bank' ? 'e.g. Meezan Bank · 0123 4567 8901' : 'e.g. 0300 1234567' }}">
                        <p class="mt-1 text-xs text-zinc-500">Printed on the receipt so customers know where to send money.</p>
                    </div>
                @endunless
            </div>
        </div>
    @endforeach
    <p class="flex items-start gap-2 px-6 py-4 text-xs text-zinc-500 dark:text-zinc-400">
        <x-icon name="info" class="mt-px size-3.5 shrink-0 text-zinc-400" />
        <span>Starting balances were set when the shop started using the system and can't be changed here. <span class="tabular" x-text="enabledAccounts"></span> of {{ count($settings['payments']) }} accounts are on.</span>
    </p>
</x-settings.card>
