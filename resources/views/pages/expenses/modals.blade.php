{{-- Add / edit expense --}}
<x-ui.modal show="formOpen" title="Expense" title-text="form?.id ? 'Edit ' + form.reference : 'Add expense'" width="max-w-xl">
    <template x-if="form">
        <form x-on:submit.prevent="save()" novalidate>
            <div class="scrollbar-thin max-h-[72dvh] space-y-5 overflow-y-auto p-6">
                <div class="space-y-1.5">
                    <label for="ex-amount" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-lg font-medium text-zinc-400">Rs.</span>
                        <input id="ex-amount" type="number" min="1" step="1" inputmode="numeric" x-model="form.amount" data-autofocus class="field tabular h-14 pl-14 text-2xl font-semibold" placeholder="0" x-bind:class="error('amount') && 'border-red-400'">
                    </div>
                    <p x-show="error('amount')" x-text="error('amount')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </div>

                <fieldset class="space-y-1.5">
                    <legend class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Category</legend>
                    <div class="flex flex-wrap gap-2 pt-1.5">
                        <template x-for="c in categories" :key="c.id">
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border py-1.5 pr-3.5 pl-1.5 text-sm transition" x-bind:class="Number(form.category_id) === c.id ? 'border-brand-500 bg-brand-50 font-medium text-brand-800 ring-4 ring-brand-500/10 dark:bg-brand-500/10 dark:text-brand-200' : 'border-zinc-200 text-zinc-700 hover:border-zinc-300 dark:border-zinc-700 dark:text-zinc-300'">
                                <input type="radio" name="ex-category" x-bind:value="c.id" x-model.number="form.category_id" class="sr-only">
                                <span class="grid size-6 place-items-center rounded-full" x-bind:class="tone(c.tone)"><x-ui.dynamic-icon expr="c.icon" :names="$categoryIcons" class="size-3.5" /></span>
                                <span x-text="c.name"></span>
                            </label>
                        </template>
                    </div>
                    <p x-show="error('category_id')" x-text="error('category_id')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-[1fr_180px]">
                    <div class="space-y-1.5">
                        <label for="ex-desc" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Description</label>
                        <input id="ex-desc" x-model="form.description" maxlength="150" class="field" placeholder="e.g. Electricity bill, December" x-bind:class="error('description') && 'border-red-400'">
                        <p x-show="error('description')" x-text="error('description')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="ex-date" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Date</label>
                        <input id="ex-date" type="date" x-model="form.date" class="field tabular" x-bind:class="error('date') && 'border-red-400'">
                        <p x-show="error('date')" x-text="error('date')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                </div>

                <fieldset class="space-y-1.5">
                    <legend class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Paid from</legend>
                    <div class="grid grid-cols-2 gap-2 pt-1.5 sm:grid-cols-4">
                        @foreach ($accounts as $key => $meta)
                            <label class="cursor-pointer rounded-xl border p-3 transition has-focus-visible:ring-4 has-focus-visible:ring-brand-500/30" x-bind:class="form.account === '{{ $key }}' ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'">
                                <input type="radio" name="ex-account" value="{{ $key }}" x-model="form.account" class="sr-only">
                                <x-icon :name="$meta['icon']" class="size-4 text-zinc-500" />
                                <span class="mt-1.5 block text-sm font-medium">{{ $meta['label'] }}</span>
                                <template x-if="balances"><span class="tabular block text-xs" x-bind:class="available('{{ $key }}') < 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500'" x-text="rs(available('{{ $key }}'))"></span></template>
                            </label>
                        @endforeach
                    </div>
                    <p x-show="tooMuch" x-text="tooMuch" class="text-xs font-medium text-amber-700 dark:text-amber-400"></p>
                </fieldset>

                <div class="space-y-1.5">
                    <label for="ex-note" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Note <span class="font-normal text-zinc-400">(optional)</span></label>
                    <input id="ex-note" x-model="form.note" class="field" placeholder="e.g. Bill number or who was paid" maxlength="255">
                </div>
                <p x-show="serverError" x-text="serverError" role="alert" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="formOpen = false">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving">Save expense</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>

{{-- Delete expense --}}
<x-ui.modal show="deleteTarget" title="Delete expense" width="max-w-sm">
    <template x-if="deleteTarget">
        <div class="p-6">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Delete “<span class="font-medium text-zinc-900 dark:text-white" x-text="deleteTarget.description"></span>”? <span class="tabular" x-text="rs(deleteTarget.amount)"></span> goes back to <span x-text="deleteTarget.account"></span>.</p>
            <p x-show="serverError" x-text="serverError" role="alert" class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="deleteTarget = null">Cancel</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2" x-bind:disabled="saving" x-on:click="confirmDelete()">Delete</x-ui.button>
            </div>
        </div>
    </template>
</x-ui.modal>

{{-- Category --}}
<x-ui.modal show="catOpen" title="Category" title-text="catForm.id ? 'Edit category' : 'Add category'" width="max-w-md">
    <form x-on:submit.prevent="saveCategory()" class="space-y-5 p-6">
        <div class="space-y-1.5">
            <label for="ec-name" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
            <input id="ec-name" x-model="catForm.name" maxlength="50" class="field" placeholder="e.g. Advertising" x-bind:class="categoryExists && 'border-red-400'">
            <p x-show="categoryExists" class="text-xs font-medium text-red-600 dark:text-red-400">This category already exists.</p>
        </div>
        <div class="space-y-1.5">
            <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Icon</p>
            <div class="grid grid-cols-5 gap-2">
                @foreach ($categoryIcons as $icon)
                    <button type="button" x-on:click="catForm.icon = '{{ $icon }}'" class="grid h-11 place-items-center rounded-xl border transition" x-bind:class="catForm.icon === '{{ $icon }}' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'border-zinc-200 text-zinc-500 hover:border-zinc-300 dark:border-zinc-700'" aria-label="{{ $icon }}">
                        <x-icon :name="$icon" class="size-5" />
                    </button>
                @endforeach
            </div>
        </div>
        <p x-show="serverError" x-text="serverError" role="alert" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
            <x-ui.button variant="secondary" x-on:click="catOpen = false">Cancel</x-ui.button>
            <x-ui.button type="submit" x-bind:disabled="saving || ! catForm.name.trim() || categoryExists">Save category</x-ui.button>
        </div>
    </form>
</x-ui.modal>

{{-- Delete category --}}
<x-ui.modal show="catDelete" title="Delete category" width="max-w-sm">
    <template x-if="catDelete">
        <div class="p-6">
            <template x-if="catDelete.count > 0">
                <div>
                    <p class="flex gap-2 text-sm text-zinc-600 dark:text-zinc-400"><x-icon name="triangle-alert" class="mt-0.5 text-amber-500" /><span>“<span x-text="catDelete.name"></span>” has <span class="font-semibold" x-text="catDelete.count"></span> expenses. Move them to another category first.</span></p>
                    <div class="mt-6 flex justify-end"><x-ui.button variant="secondary" x-on:click="catDelete = null">OK</x-ui.button></div>
                </div>
            </template>
            <template x-if="catDelete.count === 0">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Delete “<span x-text="catDelete.name"></span>”? No expenses use it.</p>
                    <p x-show="serverError" x-text="serverError" role="alert" class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
                    <div class="mt-6 flex justify-end gap-2">
                        <x-ui.button variant="secondary" x-on:click="catDelete = null">Cancel</x-ui.button>
                        <x-ui.button variant="danger" icon="trash-2" x-bind:disabled="saving" x-on:click="deleteCategory()">Delete</x-ui.button>
                    </div>
                </div>
            </template>
        </div>
    </template>
</x-ui.modal>
