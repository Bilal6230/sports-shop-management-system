<div class="grid gap-6 2xl:grid-cols-[minmax(0,1fr)_340px]">
    <x-settings.card title="Invoice & receipt" description="How receipts look and how invoices are numbered.">
        <x-settings.row label="Paper size" hint="Match your receipt printer.">
            <div class="grid grid-cols-3 gap-2 sm:max-w-md" role="radiogroup" aria-label="Paper size">
                @foreach (['58mm' => 'Small roll', '80mm' => 'Standard roll', 'A4' => 'Full page'] as $paper => $hint)
                    <label class="cursor-pointer rounded-xl border p-3 text-center transition" x-bind:class="s.receipt.paper === '{{ $paper }}' ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'">
                        <input type="radio" value="{{ $paper }}" x-model="s.receipt.paper" class="sr-only">
                        <span class="block text-sm font-semibold">{{ $paper }}</span>
                        <span class="block text-xs text-zinc-500">{{ $hint }}</span>
                    </label>
                @endforeach
            </div>
        </x-settings.row>
        <x-settings.row label="Invoice numbers" hint="The next sale gets this number." error="next_number">
            <div class="flex flex-wrap items-start gap-3">
                <div class="space-y-1">
                    <label for="set-prefix" class="text-xs text-zinc-500">Prefix</label>
                    <input id="set-prefix" x-model="s.receipt.prefix" class="field w-28 font-mono uppercase" x-bind:class="errors.prefix && 'border-red-400'">
                </div>
                <div class="space-y-1">
                    <label for="set-next" class="text-xs text-zinc-500">Next number</label>
                    <input id="set-next" x-model.number="s.receipt.next_number" type="number" min="1" class="field tabular w-32" x-bind:class="errors.next_number && 'border-red-400'">
                </div>
                <div class="space-y-1">
                    <span class="text-xs text-zinc-500">Looks like</span>
                    <p class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 px-3 font-mono text-sm font-semibold dark:bg-zinc-800" x-text="previewInvoice"></p>
                </div>
            </div>
            <p x-show="errors.prefix" x-text="errors.prefix" x-cloak class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400"></p>
        </x-settings.row>
        @foreach ([
            'show_logo' => ['Print logo', 'Show the shop logo at the top.'],
            'show_address' => ['Print address and phone', 'Under the shop name.'],
            'show_cashier' => ['Print cashier name', 'Helps when a customer comes back with a question.'],
            'auto_print' => ['Print automatically', 'Open the print window as soon as a sale is complete.'],
        ] as $key => [$label, $hint])
            <x-settings.row :label="$label" :hint="$hint">
                <x-ui.switch model="s.receipt.{{ $key }}" :label="$label" />
            </x-settings.row>
        @endforeach
        <x-settings.row label="Footer message" for="set-footer" hint="Return policy or a thank-you note.">
            <textarea id="set-footer" x-model="s.receipt.footer" rows="3" maxlength="200" class="field h-auto resize-none py-2.5"></textarea>
            <p class="tabular mt-1 text-right text-xs text-zinc-400"><span x-text="s.receipt.footer.length"></span> / 200</p>
        </x-settings.row>
    </x-settings.card>

    {{-- Live preview --}}
    <div class="2xl:sticky 2xl:top-24 2xl:self-start">
        <p class="mb-3 flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"><x-icon name="eye" class="text-zinc-400" /> Preview</p>
        <div class="rounded-2xl bg-zinc-100 p-6 dark:bg-zinc-800/60">
            <div class="mx-auto bg-white px-5 py-6 font-mono text-[11px] leading-relaxed text-zinc-800 shadow-md transition-all" x-bind:class="previewWidth">
                <div class="text-center">
                    <img x-show="s.receipt.show_logo && s.shop.logo_receipt" x-bind:src="s.shop.logo_receipt" alt="" class="mx-auto mb-2 w-24">
                    <span x-show="s.receipt.show_logo && ! s.shop.logo_receipt" class="mx-auto mb-2 grid size-10 place-items-center overflow-hidden rounded-lg bg-zinc-900 font-sans text-sm font-bold text-white">
                        <img x-show="s.shop.logo" x-bind:src="s.shop.logo" alt="" class="size-full object-cover grayscale">
                        <span x-show="! s.shop.logo" x-text="shopInitials"></span>
                    </span>
                    <p class="font-sans text-sm font-bold" x-text="s.shop.name || 'Shop name'"></p>
                    <p x-show="s.shop.tagline" x-text="s.shop.tagline"></p>
                    <template x-if="s.receipt.show_address">
                        <div><p x-text="s.shop.address"></p><p x-text="'Tel: ' + s.shop.phone"></p></div>
                    </template>
                    <p x-show="s.shop.ntn" x-text="'NTN: ' + s.shop.ntn"></p>
                </div>
                <div class="my-3 border-t border-dashed border-zinc-400"></div>
                <div class="flex justify-between"><span x-text="previewInvoice"></span><span x-text="previewDate"></span></div>
                <p x-show="s.receipt.show_cashier">Cashier: Ali R.</p>
                <div class="my-3 border-t border-dashed border-zinc-400"></div>
                <template x-for="l in lines" :key="l.name">
                    <div class="mb-1.5">
                        <p class="truncate" x-text="l.name"></p>
                        <div class="flex justify-between text-zinc-600"><span x-text="l.qty + ' × ' + l.price.toLocaleString('en-PK')"></span><span x-text="(l.qty * l.price).toLocaleString('en-PK')"></span></div>
                    </div>
                </template>
                <div class="my-3 border-t border-dashed border-zinc-400"></div>
                <div class="flex justify-between font-sans text-sm font-bold"><span>Total</span><span x-text="rs(previewTotal)"></span></div>
                <div class="flex justify-between"><span>Paid (Cash)</span><span x-text="rs(6000)"></span></div>
                <div class="flex justify-between"><span>Change</span><span x-text="rs(6000 - previewTotal)"></span></div>
                <div class="my-3 border-t border-dashed border-zinc-400"></div>
                <p class="text-center whitespace-pre-line" x-text="s.receipt.footer"></p>
            </div>
        </div>
    </div>
</div>
