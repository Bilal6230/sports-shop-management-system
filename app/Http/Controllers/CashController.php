<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Models\Sale;
use App\Support\CashLedger;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What's in each account, and everything that moved it. */
class CashController extends Controller
{
    private const PER_PAGE = 15;

    /** Days before today that each range starts. */
    private const RANGES = ['today' => 0, '7d' => 6, '30d' => 29, 'all' => null];

    public function index(Request $request): View
    {
        return view('pages.cash.index', [
            'config' => [
                'account' => in_array($request->query('account'), CashAccount::names(), true) ? $request->query('account') : '',
                'accounts' => CashAccount::ALL,
                'types' => CashLedger::LABELS,
                ...$this->figures(),
            ],
            'accounts' => CashAccount::ALL,
        ]);
    }

    /** One page of transactions, with the balances and what went in and out. */
    public function list(Request $request): JsonResponse
    {
        // In one transaction, so a sale made meanwhile can't put the balances out of step with the rows.
        return response()->json(DB::transaction(fn () => $this->page($request)));
    }

    /** @return array<string, mixed> */
    private function page(Request $request): array
    {
        $query = $this->filtered($request);
        $page = CashLedger::newestFirst($query->clone())->paginate(self::PER_PAGE);
        $rows = $page->getCollection();
        CashLedger::describe($rows);

        // Moving money between accounts brings nothing into the shop as a whole.
        $counted = $query->when(! $request->filled('account') && ! $request->filled('type'), fn (Builder $query) => $query->where('type', '!=', 'transfer'));

        $figures = $this->figures();

        return [
            'rows' => $rows->isEmpty() ? [] : iterator_to_array(CashLedger::withBalances($rows, $figures['balances'], $rows->last()->day), false),
            'total' => $page->total(),
            'pages' => $page->lastPage(),
            'summary' => $this->flow($counted)->first(),
            'flows' => $this->flow($this->inRange($request))->groupBy('account')->addSelect('account')->get()->keyBy('account'),
            ...$figures,
        ];
    }

    /** Every transaction that matches the filters, for Excel. */
    public function export(Request $request): StreamedResponse
    {
        $query = CashLedger::newestFirst($this->filtered($request));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $line = fn (array $cells) => fputcsv($out, $cells, escape: '');
            $line(['Date', 'Activity', 'Reference', 'Description', 'Account', 'Amount', 'Balance after']);

            DB::transaction(function () use ($query, $line) {
                $rows = LazyCollection::make(fn () => CashLedger::withBalances($query->cursor(), CashAccount::balances()));
                foreach ($rows->chunk(500) as $chunk) {
                    CashLedger::describe($chunk = $chunk->collect());
                    foreach ($chunk as $row) {
                        $line([$row->day, CashLedger::LABELS[$row->type], $row->reference, $row->description, CashAccount::ALL[$row->account]['label'], $row->amount, $row->balance_after]);
                    }
                }
            });
        }, 'cash-transactions.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Move money from one account to another. */
    public function transfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:32', 'alpha_num:ascii'],
            'from_account' => ['required', Rule::in(CashAccount::names())],
            'to_account' => ['required', Rule::in(CashAccount::names()), 'different:from_account'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'moved_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'to_account.different' => 'Choose two different accounts.',
            'moved_on.before_or_equal' => 'The date can’t be in the future.',
        ]);

        CashTransfer::record($request->user(), [...$data, 'amount' => (int) $data['amount'], 'note' => $data['note'] ?? null]);

        return response()->json($this->figures());
    }

    public function cancelTransfer(Request $request, CashTransfer $transfer): JsonResponse
    {
        $transfer->cancel($request->user());

        return response()->json($this->figures());
    }

    /** What was in each account before the first record in the system. */
    public function updateOpening(Request $request): JsonResponse
    {
        $rules = array_fill_keys(CashAccount::names(), ['required', 'integer', 'between:-999999999,999999999']);
        $openings = $request->validate($rules);

        DB::transaction(function () use ($request, $openings) {
            $changes = [];
            foreach (CashAccount::orderBy('id')->lockForUpdate()->get() as $account) {
                $before = $account->opening_balance;
                $after = (int) $openings[$account->name];
                $account->update(['opening_balance' => $after, 'opening_set_at' => now()]);
                if ($before !== $after) {
                    $changes[] = "{$account->name} ".rs($before).' to '.rs($after);
                }
            }

            if ($changes) {
                Activity::record($request->user(), 'cash', 'Set the starting balances', implode(', ', $changes));
            }
        });

        return response()->json($this->figures());
    }

    /** @return array<string, mixed> */
    private function figures(): array
    {
        return [
            'balances' => CashAccount::balances(),
            'openings' => CashAccount::openings(),
            'opening_set' => CashAccount::whereNotNull('opening_set_at')->exists(),
            'since' => CashLedger::query()->min('day'),
        ];
    }

    private function flow(Builder $query): Builder
    {
        return $query->selectRaw('CAST(COALESCE(SUM(CASE WHEN amount > 0 THEN amount END), 0) AS SIGNED) as money_in, CAST(COALESCE(SUM(CASE WHEN amount < 0 THEN -amount END), 0) AS SIGNED) as money_out');
    }

    private function inRange(Request $request): Builder
    {
        $range = $request->validate(['range' => ['nullable', Rule::in(array_keys(self::RANGES))]])['range'] ?? 'all';
        $days = self::RANGES[$range];

        return CashLedger::query($days === null ? null : today()->subDays($days)->toDateString());
    }

    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'account' => ['nullable', Rule::in(CashAccount::names())],
            'type' => ['nullable', Rule::in(array_keys(CashLedger::REFERENCES))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = $this->inRange($request)
            ->when($filters['account'] ?? null, fn (Builder $query, string $account) => $query->where('account', $account))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type));

        foreach (preg_split('/[\s,]+/', $filters['search'] ?? '', flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(function (Builder $query) use ($word) {
                $query->whereLike('description', "%{$word}%");

                // "INV-00012" also finds the refunds and exchanges of that bill, "12" finds any number 12.
                if (preg_match('/^(?:([a-z]{3})-?)?0*(\d{1,12})$/i', $word, $match)) {
                    $prefix = strtoupper($match[1]);
                    $types = array_keys(array_filter(CashLedger::REFERENCES, fn (string $format) => ! $prefix || str_starts_with($format, $prefix)));
                    $query->orWhere(fn (Builder $query) => $query->whereIn('type', $types)->where('reference_id', (int) $match[2]));
                }
                if (! ctype_digit($word)) {
                    $query->orWhere(fn (Builder $query) => Sale::whereInvoice($query, $word, 'sale_number'));
                }
            });
        }

        return $query;
    }
}
