<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        return view('pages.expenses.index', [
            'config' => [
                'tab' => $request->query('tab') === 'categories' ? 'categories' : 'expenses',
                'categories' => ExpenseCategory::rows(),
            ],
            'accounts' => CashAccount::ALL,
        ]);
    }

    /** One page of expenses, with the figures around the list. */
    public function list(Request $request): JsonResponse
    {
        $query = $this->filtered($request);
        $sum = (int) $query->clone()->sum('amount');
        $page = $query->with('user')->latest('spent_on')->latest('id')->paginate(self::PER_PAGE);

        return response()->json([
            'rows' => $page->getCollection()->map(self::row(...))->all(),
            'total' => $page->total(),
            'pages' => $page->lastPage(),
            'sum' => $sum,
            'summary' => $this->summary(),
            'by_category' => $this->month($request)->groupBy('expense_category_id')->selectRaw('expense_category_id, SUM(amount) as total')
                ->pluck('total', 'expense_category_id')->map(fn ($total) => (int) $total),
            'categories' => ExpenseCategory::rows(),
            // What's in the accounts is only for staff who may see it.
            'balances' => $request->user()->hasPermission('cash.view') ? CashAccount::balances() : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $token = $request->validate(['token' => ['required', 'string', 'size:32', 'alpha_num:ascii']]);

        return response()->json(['saved' => self::row(Expense::record($request->user(), [...$token, ...$this->fields($request)]))]);
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        $expense->change($request->user(), $this->fields($request));

        return response()->json(['saved' => self::row($expense->refresh())]);
    }

    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        $expense->remove($request->user());

        return response()->json(['saved' => self::row($expense)]);
    }

    /** Every expense that matches the filters, for Excel. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['user', 'category'])->latest('spent_on')->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $line = fn (array $cells) => fputcsv($out, $cells, escape: '');
            $line(['Reference', 'Date', 'Category', 'Description', 'Amount', 'Paid from', 'By', 'Note']);

            foreach ($query->lazy(500) as $expense) {
                $line([$expense->reference(), $expense->spent_on->toDateString(), $expense->category?->name, $expense->description, $expense->amount, $expense->account, $expense->user->name, $expense->note]);
            }
        }, 'expenses.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function fields(Request $request): array
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')],
            'description' => ['required', 'string', 'max:150'],
            'account' => ['required', Rule::in(CashAccount::names())],
            'spent_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'category_id.exists' => 'This category was deleted. Choose another one.',
            'spent_on.before_or_equal' => 'The date can’t be in the future.',
        ]);

        return [
            'amount' => (int) $data['amount'],
            'expense_category_id' => (int) $data['category_id'],
            'description' => $data['description'],
            'account' => $data['account'],
            'spent_on' => $data['spent_on'],
            'note' => $data['note'] ?? null,
        ];
    }

    /** @return Builder<Expense> */
    private function month(Request $request): Builder
    {
        $month = $request->validate(['month' => ['nullable', Rule::in(['0', '1', '2', 'all'])]])['month'] ?? 'all';

        return Expense::live()->when($month !== 'all', fn (Builder $query) => $query->inMonth((int) $month));
    }

    /** @return Builder<Expense> */
    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'account' => ['nullable', Rule::in(CashAccount::names())],
        ]);

        $query = $this->month($request)
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query->where('expense_category_id', $category))
            ->when($filters['account'] ?? null, fn (Builder $query, string $account) => $query->where('account', $account));

        foreach (preg_split('/[\s,]+/', $filters['search'] ?? '', flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(fn (Builder $query) => $query
                ->where('id', preg_match('/^(?:EXP-?)?0*(\d{1,12})$/i', $word, $match) ? (int) $match[1] : 0)
                ->orWhereLike('description', "%{$word}%")
                ->orWhereLike('note', "%{$word}%")
                ->orWhereHas('category', fn (Builder $query) => $query->whereLike('name', "%{$word}%")));
        }

        return $query;
    }

    /** @return array<string, int> */
    private function summary(): array
    {
        $today = Expense::live()->where('spent_on', '>=', today()->toDateString());

        return [
            'this_month' => (int) Expense::live()->inMonth(0)->sum('amount'),
            'month_count' => Expense::live()->inMonth(0)->count(),
            'last_month' => (int) Expense::live()->inMonth(1)->sum('amount'),
            // The same days of last month, so the start of a month doesn't look cheap.
            'last_to_date' => (int) Expense::live()->inMonth(1)->where('spent_on', '<', $this->sameDayLastMonth()->addDay()->toDateString())->sum('amount'),
            'today' => (int) $today->clone()->sum('amount'),
            'today_count' => $today->count(),
        ];
    }

    private function sameDayLastMonth(): Carbon
    {
        return today()->subMonthNoOverflow();
    }

    /** @return array<string, mixed> */
    private static function row(Expense $expense): array
    {
        return [
            'id' => $expense->id,
            'reference' => $expense->reference(),
            'category_id' => $expense->expense_category_id,
            'description' => $expense->description,
            'amount' => $expense->amount,
            'account' => $expense->account,
            'date' => $expense->spent_on->toDateString(),
            'user' => $expense->user->name,
            'note' => $expense->note,
        ];
    }
}
