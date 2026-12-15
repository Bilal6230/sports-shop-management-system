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
                        <label for="pf-brand" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Brand</label>
                        <div class="relative">
                            <select id="pf-brand" x-model="form.brand" x-effect="const v = form.brand; brands.length; $nextTick(() => $el.value = v)" x-on:change="touched.brand = true" class="field appearance-none pr-9" x-bind:class="error('brand') && 'border-red-400'">
                                <option value="">Choose…</option>
                                <template x-for="b in brands" :key="b.id"><option x-bind:value="b.name" x-text="b.name"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                        <p x-show="error('brand')" x-text="error('brand')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="pf-code" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Product code</label>
                        <input id="pf-code" x-model="form.code" x-on:blur="touched.code = true" class="field tabular uppercase" placeholder="BAT-001" x-bind:class="error('code') && 'border-red-400'">
                        <p x-show="error('code')" x-text="error('code')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        <p x-show="! error('code')" class="text-xs text-zinc-500">Short code staff can type at the POS.</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="pf-barcode" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Barcode <span class="font-normal text-zinc-400">(optional)</span></label>
                        <div class="flex gap-2">
                            <input id="pf-barcode" x-model="form.barcode" x-on:blur="touched.barcode = true" inputmode="numeric" class="field tabular font-mono" placeholder="Scan or type" x-bind:class="error('barcode') && 'border-red-400'">
                            <x-ui.button variant="secondary" x-on:click="generateBarcode(); touched.barcode = true" title="Generate a new EAN-13 barcode">Generate</x-ui.button>
                        </div>
                        <p x-show="error('barcode')" x-text="error('barcode')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        <p x-show="! error('barcode')" class="text-xs text-zinc-500">Scan the barcode on the box, or generate one for your own labels.</p>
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
                                <input id="pf-{{ $field }}" type="number" min="0" x-model="form.{{ $field }}" x-on:blur="touched.{{ $field }} = true" class="field tabular pl-10" placeholder="0" x-bind:class="error('{{ $field }}') && 'border-red-400'">
                            </div>
                            <p x-show="error('{{ $field }}')" x-text="error('{{ $field }}')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-4 py-3 text-sm dark:bg-zinc-800/60">
                    <span class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><x-icon name="trending-up" class="text-zinc-400" /> Retail margin</span>
                    <span x-show="formMargin" class="tabular font-semibold" x-bind:class="! formMargin ? '' : formMargin.percent < 0 ? 'text-red-600 dark:text-red-400' : formMargin.percent < 20 ? 'text-amber-600 dark:text-amber-400' : 'text-brand-700 dark:text-brand-400'">
                        <span x-text="formMargin && rs(formMargin.amount)"></span> · <span x-text="formMargin && formMargin.percent.toFixed(1) + '%'"></span>
                    </span>
                    <span x-show="! formMargin" class="text-zinc-400">Enter cost and retail price</span>
                </div>
            </section>

            {{-- Stock --}}
            <section class="space-y-4">
                <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">Stock</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="pf-min" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Minimum stock</label>
                        <input id="pf-min" type="number" min="0" x-model="form.min_stock" class="field tabular">
                        <p class="text-xs text-zinc-500">You'll get a low-stock alert at or below this.</p>
                    </div>
                    <div class="space-y-1.5" x-show="! form.id">
                        <label for="pf-opening" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Opening stock</label>
                        <input id="pf-opening" type="number" min="0" x-model="form.opening_stock" class="field tabular">
                        <p class="text-xs text-zinc-500">Units already on the shelf. New stock comes in through Purchases.</p>
                    </div>
                    <div class="space-y-1.5" x-show="form.id">
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Current stock</p>
                        <p class="flex h-10 items-center text-sm text-zinc-600 dark:text-zinc-300"><span class="tabular mr-1 font-semibold" x-text="form.stock"></span> units · change it from Inventory or Purchases</p>
                    </div>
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
                <x-ui.button type="submit" icon="check"><span x-text="form.id ? 'Save changes' : 'Add product'"></span></x-ui.button>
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
            <x-ui.button variant="danger" icon="power-off" x-show="! confirm.activate" x-on:click="applyStatus()">Deactivate</x-ui.button>
            <x-ui.button icon="power" x-show="confirm.activate" x-on:click="applyStatus()">Activate</x-ui.button>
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
                @foreach ([['trophy', 'emerald'], ['volleyball', 'sky'], ['zap', 'violet'], ['dumbbell', 'rose'], ['shirt', 'amber'], ['tag', 'zinc']] as [$icon, $tone])
                    <button type="button" x-on:click="catForm.icon = '{{ $icon }}'; catForm.tone = '{{ $tone }}'" x-bind:class="[tone('{{ $tone }}'), catForm.icon === '{{ $icon }}' ? 'ring-2 ring-brand-500 ring-offset-2 dark:ring-offset-zinc-900' : '']" class="grid aspect-square place-items-center rounded-xl transition" aria-label="{{ $icon }}">
                        <x-icon :name="$icon" class="size-5" />
                    </button>
                @endforeach
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
            <x-ui.button variant="secondary" x-on:click="catOpen = false">Cancel</x-ui.button>
            <x-ui.button type="submit" x-bind:disabled="! catForm.name.trim() || categoryExists">Save category</x-ui.button>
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
            <x-ui.button type="submit" x-bind:disabled="! brandForm.name.trim() || brandExists">Save brand</x-ui.button>
        </div>
    </form>
</x-ui.modal>

{{-- Delete category / brand --}}
<x-ui.modal show="deleteTarget" title="Delete" title-text="deleteTarget ? 'Delete ' + deleteTarget.kind : 'Delete'" width="max-w-sm">
    <template x-if="deleteTarget">
        <div class="p-6">
            <template x-if="countIn(deleteTarget.kind === 'category' ? 'category_id' : 'brand', deleteTarget.kind === 'category' ? deleteTarget.item.id : deleteTarget.item.name) > 0">
                <div>
                    <p class="flex gap-2 text-sm text-zinc-600 dark:text-zinc-400"><x-icon name="triangle-alert" class="mt-0.5 text-amber-500" />
                        <span>“<span x-text="deleteTarget.item.name"></span>” is used by <span class="font-semibold" x-text="countIn(deleteTarget.kind === 'category' ? 'category_id' : 'brand', deleteTarget.kind === 'category' ? deleteTarget.item.id : deleteTarget.item.name)"></span> products. Move them to another <span x-text="deleteTarget.kind"></span> first.</span>
                    </p>
                    <div class="mt-6 flex justify-end"><x-ui.button variant="secondary" x-on:click="deleteTarget = null">OK</x-ui.button></div>
                </div>
            </template>
            <template x-if="countIn(deleteTarget.kind === 'category' ? 'category_id' : 'brand', deleteTarget.kind === 'category' ? deleteTarget.item.id : deleteTarget.item.name) === 0">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Delete “<span x-text="deleteTarget.item.name"></span>”? No products use it.</p>
                    <div class="mt-6 flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="deleteTarget = null">Cancel</x-ui.button>
                        <x-ui.button variant="danger" icon="trash-2" x-on:click="confirmDelete()">Delete</x-ui.button>
                    </div>
                </div>
            </template>
        </div>
    </template>
</x-ui.modal>
