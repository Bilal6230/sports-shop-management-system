<x-settings.card title="Shop profile" description="Shown at the top of receipts and in the sidebar.">
    <x-settings.row label="Logo" hint="PNG, JPG or WebP, under 1 MB. Square works best.">
        <div class="flex items-center gap-4">
            <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl shadow-sm ring-1 ring-zinc-200 dark:ring-zinc-700">
                <img x-bind:src="s.shop.logo" alt="Shop logo" class="size-full object-cover">
            </span>
            <div class="flex flex-wrap gap-2">
                <label class="inline-flex h-9 cursor-pointer items-center gap-2 rounded-(--radius-control) border border-zinc-300 bg-white px-3 text-sm font-medium text-zinc-800 shadow-xs hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800">
                    <x-icon name="upload" /> Upload logo
                    <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" x-on:change="pickLogo($event)">
                </label>
                <x-ui.button variant="ghost" size="sm" class="h-9" x-show="s.shop.logo_uploaded" x-cloak x-on:click="useOriginalLogo()">Use original logo</x-ui.button>
            </div>
        </div>
    </x-settings.row>
    <x-settings.row label="Shop name" for="set-name" error="name">
        <input id="set-name" maxlength="60" x-model="s.shop.name" class="field" x-bind:class="errors.name && 'border-red-400'">
    </x-settings.row>
    <x-settings.row label="Tagline" for="set-tagline" hint="A short line under the name. Optional.">
        <input id="set-tagline" maxlength="80" x-model="s.shop.tagline" class="field" placeholder="e.g. Everything for cricket and football">
    </x-settings.row>
    <x-settings.row label="Address" for="set-address">
        <textarea id="set-address" maxlength="200" x-model="s.shop.address" rows="2" class="field h-auto resize-none py-2.5"></textarea>
    </x-settings.row>
    <x-settings.row label="Phone" for="set-phone" error="phone">
        <input id="set-phone" maxlength="40" x-model="s.shop.phone" type="tel" class="field tabular sm:max-w-xs" x-bind:class="errors.phone && 'border-red-400'">
    </x-settings.row>
    <x-settings.row label="Email" for="set-email" hint="Optional. Printed under the phone number." error="email">
        <input id="set-email" maxlength="100" x-model="s.shop.email" type="email" class="field sm:max-w-sm" placeholder="shop@example.com" x-bind:class="errors.email && 'border-red-400'">
    </x-settings.row>
    <x-settings.row label="NTN / tax number" for="set-ntn" hint="Optional. Printed on receipts when filled in.">
        <input id="set-ntn" maxlength="30" x-model="s.shop.ntn" class="field tabular sm:max-w-xs" placeholder="e.g. 1234567-8">
    </x-settings.row>
</x-settings.card>
