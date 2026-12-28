<?php

namespace App\Http\Requests;

use App\Support\CashLedger;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** The sections of the Settings page that changed. The others are left out. */
class SettingsRequest extends FormRequest
{
    private const LOGO_TYPES = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];

    private const LOGO_BYTES = 1024 * 1024;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('receipt.prefix'))) {
            $this->merge(['receipt' => [...$this->input('receipt'), 'prefix' => strtoupper($this->input('receipt.prefix'))]]);
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $switch = fn (string $section) => ["required_with:{$section}", 'boolean:strict'];
        $accounts = array_keys(config('shop.defaults.payments'));

        return [
            'shop' => ['sometimes', 'array'],
            'shop.name' => ['required_with:shop', 'string', 'max:60'],
            'shop.tagline' => ['nullable', 'string', 'max:80'],
            'shop.address' => ['nullable', 'string', 'max:200'],
            'shop.phone' => ['required_with:shop', 'string', 'max:40'],
            'shop.email' => ['nullable', 'email', 'max:100'],
            'shop.ntn' => ['nullable', 'string', 'max:30'],

            // An uploaded picture, or null to go back to the original logo. Left out when it didn't change.
            'logo' => ['sometimes', 'nullable', 'string', $this->checkLogo(...)],

            'receipt' => ['sometimes', 'array'],
            'receipt.paper' => ['required_with:receipt', Rule::in(['58mm', '80mm', 'A4'])],
            // Ends without a digit, so it's always clear where the number starts.
            'receipt.prefix' => ['required_with:receipt', 'string', 'max:8', 'regex:/^[A-Z0-9-]*[A-Z-]$/', $this->checkPrefix(...)],
            'receipt.next_number' => ['sometimes', 'integer:strict', 'min:1', 'max:99999999'],
            'receipt.show_logo' => $switch('receipt'),
            'receipt.show_address' => $switch('receipt'),
            'receipt.show_cashier' => $switch('receipt'),
            'receipt.auto_print' => $switch('receipt'),
            'receipt.footer' => ['nullable', 'string', 'max:200'],

            'sales' => ['sometimes', 'array'],
            'sales.max_discount' => ['required_with:sales', 'integer:strict', 'between:0,100'],
            'sales.allow_wholesale' => $switch('sales'),
            'sales.return_days' => ['required_with:sales', 'integer:strict', 'between:0,3650'],
            'sales.allow_negative_stock' => $switch('sales'),
            'sales.low_stock_default' => ['required_with:sales', 'integer:strict', 'between:0,100000'],

            'payments' => ['sometimes', 'array:'.implode(',', $accounts), 'required_array_keys:'.implode(',', $accounts)],
            'payments.*.enabled' => ['required', 'boolean:strict'],
            'payments.*.details' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'shop.name.required_with' => 'The shop name is printed on every receipt.',
            'shop.phone.required_with' => 'Add a phone number customers can call.',
            'shop.email.email' => 'This doesn’t look like an email address.',
            ...array_fill_keys(['receipt.prefix.required_with', 'receipt.prefix.max', 'receipt.prefix.regex'], 'Use up to 8 letters, numbers or dashes, ending with a letter or a dash.'),
            'receipt.next_number.*' => 'Enter a whole number, up to 99,999,999.',
            'sales.max_discount.*' => 'Enter a whole percentage from 0 to 100.',
            'sales.return_days.*' => 'Enter a whole number of days, 0 or more.',
            'sales.low_stock_default.*' => 'Enter a whole number, 0 or more.',
        ];
    }

    /**
     * What to save, by section.
     *
     * @return array<string, array<string, mixed>>
     */
    public function changes(): array
    {
        $changes = Arr::only($this->validated(), ['shop', 'receipt', 'sales', 'payments']);
        unset($changes['receipt']['next_number']);

        // Laravel turns empty text into null.
        array_walk_recursive($changes, fn (&$value) => $value ??= '');

        return array_filter($changes);
    }

    public function nextInvoice(): ?int
    {
        return $this->validated('receipt.next_number');
    }

    /** @return array{string, string} The picture itself, and its file extension. */
    public function logo(): array
    {
        $contents = self::decode($this->validated('logo'));

        return [$contents, self::LOGO_TYPES[getimagesizefromstring($contents)[2]]];
    }

    private function checkLogo(string $attribute, string $value, Closure $fail): void
    {
        $contents = self::decode($value);

        if (! isset(self::LOGO_TYPES[@getimagesizefromstring($contents)[2] ?? 0])) {
            $fail('Choose an image file (PNG, JPG or WebP).');
        } elseif (strlen($contents) > self::LOGO_BYTES) {
            $fail('The logo must be smaller than 1 MB.');
        }
    }

    /** These start the numbers of other papers, so a bill could be mistaken for one. */
    private function checkPrefix(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = ['ADJ', ...array_map(fn (string $format) => strstr($format, '-', true), array_filter(CashLedger::REFERENCES))];

        if (is_string($value) && in_array(trim($value, '-'), $taken, true)) {
            $fail("{$value} is already used for other records. Choose another prefix.");
        }
    }

    /** From the data: address the browser reads a file as. */
    private static function decode(string $dataUrl): string
    {
        return (string) base64_decode(preg_replace('/^data:[a-z\/+.-]+;base64,/i', '', $dataUrl), true);
    }
}
