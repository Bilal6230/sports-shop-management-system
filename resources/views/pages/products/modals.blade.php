{{-- Add / edit product --}}
<x-ui.modal show="formOpen" title="Product" title-text="form.id ? 'Edit product' : 'Add product'" width="max-w-2xl">
    <form x-on:submit.prevent="save()" novalidate>
        <div class="scrollbar-thin max-h-[70dvh] space-y-6 overflow-y-auto p-6">
            <p class="-mt-2 text-sm text-zinc-500 dark:text-zinc-400" x-text="form.id ? 'Editing ' + form.code + '. Changes apply to new sales only.' : 'Add a new item to the catalogue.'"></p>

            {{-- Basics --}}
            <section class="space-y-4">
                <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">Details</h3>
                <div class="space-y-1.5">
                    <label for="pf-name" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Product name</label>
                    <input id="pf-name" x-model="form.name" x-on:blur="touched.name = true" class="field" placeholder="e.g. English Willow Cricket Bat" x-bind:class="error('name') && 'border-red-400'">
                    <p x-show="error('name')" x-text="error('name')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="pf-category" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Category</label>
                        <div class="relative">
                            <select id="pf-category" x-model="form.category_id" x-effect="const v = form.category_id; categories.length; $nextTick(() => $el.value = v)" x-on:change="touched.category_id = true" class="field appearance-none pr-9" x-bind:class="error('category_id') && 'border-red-400'">
                                <option value="">Choose…</option>
                                <template x-for="c in categories" :key="c.id"><option x-bind:value="c.id" x-text="c.name"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                        <p x-show="error('category_id')" x-text="error('category_id')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="pf-brand" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Brand <span class="font-normal text-zinc-400">(optional)</span></label>
                        <div class="relative">
                            <select id="pf-brand" x-model="form.brand_id" x-effect="const v = form.brand_id; brands.length; $nextTick(() => $el.value = v)" class="field appearance-none pr-9">
                                <option value="">No brand</option>
                                <template x-for="b in brands" :key="b.id"><option x-bind:value="b.id" x-text="b.name"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label for="pf-code" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Product code</label>
                        <input id="pf-code" x-model="form.code" x-on:blur="touched.code = true" class="field tabular uppercase" placeholder="BAT-001" x-bind:class="error('code') && 'border-red-400'">
                        <p x-show="error('code')" x-text="error('code')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        <p x-show="! error('code')" class="text-xs text-zinc-500">Short code staff can type at the POS.</p>
                    </div>
                </div>
            </section>

            {{-- Pricing --}}
            <section class="space-y-4">
                <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">Pricing</h3>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach (['purchase_price' => 'Purchase cost', 'retail_price' => 'Retail price', 'wholesale_price' => 'Wholesale price'] as $field => $label)
                        <div class="space-y-1.5">
                            <label for="pf-{{ $field }}" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-zinc-400">Rs.</span>
                                <input id="pf-{{ $field }}" type="number" min="0" step="any" x-model="form.{{ $field }}" x-on:blur="touched.{{ $field }} = true" @if ($field === 'purchase_price') x-bind:disabled="form.has_purchases" @endif class="field tabular pl-10 disabled:cursor-not-allowed disabled:opacity-60" placeholder="0" x-bind:class="error('{{ $field }}') && 'border-red-400'">
                            </div>
                            <p x-show="error('{{ $field }}')" x-text="error('{{ $field }}')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        </div>
                    @endforeach
                </div>
                <p x-show="form.has_purchases" class="text-xs text-zinc-500">The cost is the average of your purchases, with bilti. It updates when you record a purchase.</p>
                <p class="text-xs text-zinc-500">All sizes share these prices. Leave wholesale empty to use the retail price.</p>
                <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-4 py-3 text-sm dark:bg-zinc-800/60">
                    <span class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><x-icon name="trending-up" class="text-zinc-400" /> Retail margin</span>
                    <span x-show="formMargin" class="tabular font-semibold" x-bind:class="! formMargin ? '' : formMargin.percent < 0 ? 'text-red-600 dark:text-red-400' : formMargin.percent < 20 ? 'text-amber-600 dark:text-amber-400' : 'text-brand-700 dark:text-brand-400'">
                        <span x-text="formMargin && rs(formMargin.amount)"></span> · <span x-text="formMargin && formMargin.percent.toFixed(1) + '%'"></span>
                    </span>
                    <span x-show="! formMargin" class="text-zinc-400">Enter cost and retail price</span>
                </div>
            </section>

            {{-- Sizes and stock --}}
            <section class="space-y-4">
                <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">Sizes and stock</h3>
                <div class="flex items-center justify-between gap-4 rounded-xl border border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    <div>
                        <p class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Comes in different sizes</p>
                        <p class="text-xs text-zinc-500" x-text="canToggleSizes ? 'For shoes, shirts and trousers. Each size has its own stock and barcode.' : 'Remove the other sizes and save to turn this off.'"></p>
                    </div>
                    <button type="button" role="switch" aria-label="Comes in different sizes" x-bind:aria-checked="form.has_sizes" x-bind:disabled="! canToggleSizes" x-on:click="toggleSizes()" x-bind:class="form.has_sizes ? 'bg-brand-600' : 'bg-zinc-300 dark:bg-zinc-600'" class="relative h-6 w-11 shrink-0 rounded-full transition disabled:cursor-not-allowed disabled:opacity-60">
                        <span x-bind:class="form.has_sizes ? 'translate-x-5' : 'translate-x-0.5'" class="absolute top-0.5 left-0 size-5 rounded-full bg-white shadow transition"></span>
                    </button>
                </div>

                <div x-show="form.has_sizes" class="space-y-1.5">
                    <label for="pf-sizes" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Add sizes</label>
                    <div class="flex gap-2">
                        <input id="pf-sizes" x-model="sizeInput" x-on:keydown.enter.prevent="addSizes()" class="field" placeholder="39-45 or S, M, L, XL" autocomplete="off">
                        <x-ui.button variant="secondary" icon="plus" x-on:click="addSizes()" x-bind:disabled="! sizeInput.trim()">Add</x-ui.button>
                    </div>
                    <p class="text-xs text-zinc-500">Separate sizes with commas, or type a range. For colours, write both, such as 42 Black, 42 White.</p>
                </div>

                <div x-show="form.sizes.length" class="space-y-3">
                    <div class="hidden gap-3 text-xs font-medium text-zinc-500 sm:flex" aria-hidden="true">
                        <span class="flex-1" x-show="form.has_sizes">Size</span>
                        <span class="w-28" x-text="form.id ? 'Stock' : 'Opening stock'"></span>
                        <span class="flex-[1.6]">Barcode</span>
                        <span class="w-9" x-show="form.has_sizes"></span>
                    </div>
                    <template x-for="(size, index) in form.sizes" :key="size.key">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap sm:gap-3">
                                <div x-show="form.has_sizes" class="min-w-0 flex-1">
                                    <input x-model="size.name" class="field" maxlength="30" placeholder="Size" aria-label="Size" x-bind:class="sizeError(size, index)?.includes('size') && 'border-red-400'">
                                </div>
                                <div class="w-28 shrink-0">
                                    <input x-show="! size.id" type="number" min="0" step="1" inputmode="numeric" x-model="size.opening_stock" class="field tabular" placeholder="0" x-bind:aria-label="'Opening stock ' + size.name">
                                    <p x-show="size.id" class="tabular flex h-10 items-center text-sm text-zinc-600 dark:text-zinc-300"><span class="mr-1 font-semibold" x-text="size.stock"></span> in stock</p>
                                </div>
                                <div class="min-w-0 max-sm:order-last max-sm:basis-full sm:flex-[1.6]">
                                    <input x-model="size.barcode" class="field tabular font-mono" maxlength="30" placeholder="Made automatically" x-bind:class="sizeError(size, index)?.includes('barcode') && 'border-red-400'" x-bind:aria-label="'Barcode ' + size.name" x-on:keydown.enter.prevent>
                                </div>
                                <button type="button" x-show="form.has_sizes" x-on:click="removeSize(size.key)" x-bind:disabled="size.id && size.stock !== 0" x-bind:title="size.id && size.stock !== 0 ? 'Set its stock to zero in Inventory first' : 'Remove this size'" x-bind:aria-label="'Remove size ' + size.name" class="grid size-9 shrink-0 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-zinc-400 dark:hover:bg-red-500/10"><x-icon name="trash-2" /></button>
                            </div>
                            <p x-show="sizeError(size, index)" x-text="sizeError(size, index)" class="mt-1 text-xs font-medium text-red-600 dark:text-red-400"></p>
                        </div>
                    </template>
                    <p class="text-xs text-zinc-500"><span x-show="form.has_sizes"><span class="tabular font-medium text-zinc-700 dark:text-zinc-300" x-text="formStock"></span> units in all. </span><span x-text="form.id ? 'Change the stock of a saved item in Inventory.' : 'Opening stock is what is on your shelves now.'"></span></p>
                </div>
                <p x-show="error('sizes')" x-text="error('sizes')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>

                <div class="space-y-1.5 sm:max-w-[50%]">
                    <label for="pf-min" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Minimum stock <span class="font-normal text-zinc-400" x-show="form.has_sizes">for each size</span></label>
                    <input id="pf-min" type="number" min="0" x-model="form.min_stock" x-on:blur="touched.min_stock = true" class="field tabular" x-bind:class="error('min_stock') && 'border-red-400'">
                    <p x-show="error('min_stock')" x-text="error('min_stock')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    <p x-show="! error('min_stock')" class="text-xs text-zinc-500">You'll get a low-stock alert at or below this.</p>
                </div>
                <label class="flex items-center justify-between gap-4 rounded-xl border border-zinc-200 px-4 py-3 dark:border-zinc-700">
                    <span>
                        <span class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Active</span>
                        <span class="block text-xs text-zinc-500">Inactive products are hidden from the POS but kept in reports.</span>
                    </span>
                    <button type="button" role="switch" x-bind:aria-checked="form.is_active" x-on:click="form.is_active = ! form.is_active" x-bind:class="form.is_active ? 'bg-brand-600' : 'bg-zinc-300 dark:bg-zinc-600'" class="relative h-6 w-11 shrink-0 rounded-full transition">
                        <span x-bind:class="form.is_active ? 'translate-x-5' : 'translate-x-0.5'" class="absolute top-0.5 left-0 size-5 rounded-full bg-white shadow transition"></span>
                    </button>
                </label>
            </section>
        </div>

        <div class="flex items-center justify-between gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
            <p x-show="touched._submit && Object.keys(formErrors).length" class="text-sm font-medium text-red-600 dark:text-red-400">Fix the highlighted fields.</p>
            <div class="ml-auto flex gap-2">
                <x-ui.button variant="secondary" x-on:click="formOpen = false">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving"><span x-text="form.id ? 'Save changes' : 'Add product'"></span></x-ui.button>
            </div>
        </div>
    </form>
</x-ui.modal>

{{-- Activate / deactivate --}}
<x-ui.modal show="confirm.open" title="Change product status" width="max-w-sm">
    <div class="p-6">
        <p class="text-sm text-zinc-600 dark:text-zinc-400">
            <span x-show="! confirm.activate">Deactivated products disappear from the POS and product search. Their sales history and stock stay as they are.</span>
            <span x-show="confirm.activate">Activated products can be sold again at the POS.</span>
        </p>
        <p class="mt-3 text-sm font-medium text-zinc-900 dark:text-white" x-text="confirm.ids.length === 1 ? product(confirm.ids[0])?.name : confirm.ids.length + ' products selected'"></p>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="secondary" x-on:click="confirm.open = false">Cancel</x-ui.button>
            <x-ui.button variant="danger" icon="power-off" x-show="! confirm.activate" x-bind:disabled="saving" x-on:click="applyStatus()">Deactivate</x-ui.button>
            <x-ui.button icon="power" x-show="confirm.activate" x-bind:disabled="saving" x-on:click="applyStatus()">Activate</x-ui.button>
        </div>
    </div>
</x-ui.modal>

{{-- Category --}}
<x-ui.modal show="catOpen" title="Category" title-text="catForm.id ? 'Edit category' : 'Add category'" width="max-w-md">
    <form x-on:submit.prevent="saveCategory()" class="space-y-5 p-6">
        <div class="space-y-1.5">
            <label for="cf-name" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
            <input id="cf-name" x-model="catForm.name" class="field" placeholder="e.g. Table Tennis" x-bind:class="categoryExists && 'border-red-400'">
            <p x-show="categoryExists" class="text-xs font-medium text-red-600 dark:text-red-400">A category with this name already exists.</p>
        </div>
        <div>
            <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Icon and colour</p>
            <div class="mt-2 grid grid-cols-6 gap-2">
                @foreach ($icons as $icon => $tone)
                    <button type="button" x-on:click="catForm.icon = '{{ $icon }}'" x-bind:class="[tone('{{ $tone }}'), catForm.icon === '{{ $icon }}' ? 'ring-2 ring-brand-500 ring-offset-2 dark:ring-offset-zinc-900' : '']" class="grid aspect-square place-items-center rounded-xl transition" aria-label="{{ $icon }}">
                        <x-icon :name="$icon" class="size-5" />
                    </button>
                @endforeach
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
            <x-ui.button variant="secondary" x-on:click="catOpen = false">Cancel</x-ui.button>
            <x-ui.button type="submit" x-bind:disabled="saving || ! catForm.name.trim() || categoryExists">Save category</x-ui.button>
        </div>
    </form>
</x-ui.modal>

{{-- Brand --}}
<x-ui.modal show="brandOpen" title="Brand" title-text="brandForm.id ? 'Edit brand' : 'Add brand'" width="max-w-md">
    <form x-on:submit.prevent="saveBrand()" class="space-y-5 p-6">
        <div class="space-y-1.5">
            <label for="bf-name" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
            <input id="bf-name" x-model="brandForm.name" class="field" placeholder="e.g. Kookaburra" x-bind:class="brandExists && 'border-red-400'">
            <p x-show="brandExists" class="text-xs font-medium text-red-600 dark:text-red-400">This brand already exists.</p>
        </div>
        <div class="space-y-1.5">
            <label for="bf-country" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Origin <span class="font-normal text-zinc-400">(optional)</span></label>
            <input id="bf-country" x-model="brandForm.country" class="field" placeholder="e.g. Pakistan">
        </div>
        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
            <x-ui.button variant="secondary" x-on:click="brandOpen = false">Cancel</x-ui.button>
            <x-ui.button type="submit" x-bind:disabled="saving || ! brandForm.name.trim() || brandExists">Save brand</x-ui.button>
        </div>
    </form>
</x-ui.modal>

{{-- Delete category / brand --}}
<x-ui.modal show="deleteTarget" title="Delete" title-text="deleteTarget ? 'Delete ' + deleteTarget.kind : 'Delete'" width="max-w-sm">
    <template x-if="deleteTarget">
        <div class="p-6">
            <template x-if="countIn(deleteTarget.kind === 'category' ? 'category_id' : 'brand_id', deleteTarget.item.id) > 0">
                <div>
                    <p class="flex gap-2 text-sm text-zinc-600 dark:text-zinc-400"><x-icon name="triangle-alert" class="mt-0.5 text-amber-500" />
                        <span>“<span x-text="deleteTarget.item.name"></span>” is used by <span class="font-semibold" x-text="countIn(deleteTarget.kind === 'category' ? 'category_id' : 'brand_id', deleteTarget.item.id)"></span> products. Move them to another <span x-text="deleteTarget.kind"></span> first.</span>
                    </p>
                    <div class="mt-6 flex justify-end"><x-ui.button variant="secondary" x-on:click="deleteTarget = null">OK</x-ui.button></div>
                </div>
            </template>
            <template x-if="countIn(deleteTarget.kind === 'category' ? 'category_id' : 'brand_id', deleteTarget.item.id) === 0">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Delete “<span x-text="deleteTarget.item.name"></span>”? No products use it.</p>
                    <div class="mt-6 flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="deleteTarget = null">Cancel</x-ui.button>
                        <x-ui.button variant="danger" icon="trash-2" x-bind:disabled="saving" x-on:click="confirmDelete()">Delete</x-ui.button>
                    </div>
                </div>
            </template>
        </div>
    </template>
</x-ui.modal>
