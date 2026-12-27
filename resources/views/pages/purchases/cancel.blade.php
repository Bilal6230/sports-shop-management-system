{{-- Undo a purchase, return or payment that was entered by mistake --}}
<x-ui.modal show="cancelOpen" title="Cancel" title-text="cancelling ? 'Cancel ' + cancelling.record.reference + '?' : ''" width="max-w-md">
    <template x-if="cancelling">
        <form x-on:submit.prevent="confirmCancel()" novalidate>
            <div class="space-y-4 p-6">
                <p class="text-sm text-zinc-600 dark:text-zinc-400" x-text="cancelling.text"></p>
                <div x-show="cancelling.kind === 'purchase'" class="space-y-1.5">
                    <label for="cancel-reason" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Reason</label>
                    <input id="cancel-reason" x-model="cancelling.reason" maxlength="255" class="field" placeholder="e.g. Wrong party chosen">
                </div>
                <p x-show="cancelError" x-text="cancelError" role="alert" class="text-sm font-medium text-red-600 dark:text-red-400"></p>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="cancelOpen = false">Keep it</x-ui.button>
                <x-ui.button type="submit" variant="danger" x-bind:disabled="saving">Yes, cancel it</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
