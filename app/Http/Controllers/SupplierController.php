<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\FormToken;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The party khata tab of the Purchases page. */
class SupplierController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        return $this->save($request, new Supplier, 'Added a party');
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        return $this->save($request, $supplier, 'Updated a party');
    }

    public function destroy(Request $request, Supplier $supplier): JsonResponse
    {
        if ($supplier->purchases()->exists() || $supplier->payments()->exists()) {
            throw ValidationException::withMessages(['supplier' => "“{$supplier->name}” already has entries in its khata."]);
        }

        $supplier->delete();
        Activity::record($request->user(), 'purchase', 'Deleted a party', $supplier->name);

        return PurchaseController::changed();
    }

    public function khata(Supplier $supplier): JsonResponse
    {
        return response()->json(['khata' => $supplier->khata()]);
    }

    /** Money paid to the party, or received from it. */
    public function pay(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['paid', 'received'])],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'account' => ['required', Rule::in(SupplierPayment::ACCOUNTS)],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['paid_on.before_or_equal' => 'The date can’t be in the future.']);

        FormToken::once($request, function () use ($request, $supplier, $data) {
            $received = $data['direction'] === 'received';
            $payment = $supplier->payments()->create([
                'user_id' => $request->user()->id,
                'amount' => $received ? -$data['amount'] : $data['amount'],
                'account' => $data['account'],
                'paid_on' => $data['paid_on'],
                'note' => $data['note'] ?? null,
            ]);
            Activity::record($request->user(), 'purchase', $received ? 'Received money from a party' : 'Paid a party', "{$payment->reference()}: {$supplier->name}, ".rs($data['amount'])." ({$data['account']})");

            return $payment->id;
        });

        return PurchaseController::changed();
    }

    /** Undo a payment that was entered by mistake. */
    public function cancelPayment(Request $request, SupplierPayment $payment): JsonResponse
    {
        if ($payment->supplier_return_id) {
            throw ValidationException::withMessages(['payment' => 'This refund belongs to a return. Cancel the return instead.']);
        }

        DB::transaction(function () use ($request, $payment) {
            if (SupplierPayment::whereKey($payment->id)->whereNull('cancelled_at')->update(['cancelled_at' => now()])) {
                Activity::record($request->user(), 'purchase', 'Cancelled a party payment', "{$payment->reference()}: {$payment->supplier->name}, ".rs(abs($payment->amount)));
            }
        });

        return PurchaseController::changed();
    }

    private function save(Request $request, Supplier $supplier, string $action): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('suppliers', 'name')->ignore($supplier)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:150'],
            'opening_balance' => ['required', 'integer', 'between:-999999999,999999999'],
        ], ['name.unique' => 'There is already a party with this name.']);

        $before = $supplier->opening_balance;
        $supplier->fill($data)->save();
        $changed = $supplier->opening_balance !== $before ? ', old balance '.rs($supplier->opening_balance) : '';
        Activity::record($request->user(), 'purchase', $action, $supplier->name.$changed);

        return PurchaseController::changed();
    }
}
