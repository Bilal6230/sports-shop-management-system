<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;

/** The days a report or the dashboard is about, from midnight to the end of the last day. */
final readonly class Period
{
    public const LABELS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'week' => 'This week',
        '7d' => 'Last 7 days',
        'month' => 'This month',
        'lastMonth' => 'Last month',
        '30d' => 'Last 30 days',
        'year' => 'This year',
        'custom' => 'Custom dates',
    ];

    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    /** `$from` and `$to` are only used for custom dates, as YYYY-MM-DD. */
    public static function named(string $name, ?string $from = null, ?string $to = null): self
    {
        $today = CarbonImmutable::today();

        [$start, $end] = match ($name) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'week' => [self::monday($today), $today],
            '7d' => [$today->subDays(6), $today],
            'month' => [$today->startOfMonth(), $today],
            'lastMonth' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()->subDay()],
            '30d' => [$today->subDays(29), $today],
            'year' => [$today->startOfYear(), $today],
            // Nothing has happened after today yet, and it doesn't matter which date was typed first.
            'custom' => collect([$from, $to])->map(fn (string $day) => CarbonImmutable::parse($day)->startOfDay()->min($today))->sort()->values()->all(),
        };

        return new self($start, $end->endOfDay());
    }

    /**
     * The same stretch of the day, week or month before, up to this same moment,
     * so half a day is never compared with a whole one.
     *
     * @param  'today'|'week'|'month'  $name
     */
    public static function before(string $name): self
    {
        $now = CarbonImmutable::now();

        return match ($name) {
            'today' => new self($now->subDay()->startOfDay(), $now->subDay()),
            'week' => new self(self::monday($now)->subWeek(), $now->subWeek()),
            'month' => new self($now->startOfMonth()->subMonth(), $now->subMonthNoOverflow()),
        };
    }

    public static function monday(CarbonImmutable $day): CarbonImmutable
    {
        return $day->startOfDay()->subDays($day->dayOfWeekIso - 1);
    }

    /** @return array{CarbonImmutable, CarbonImmutable} For whereBetween on a time. */
    public function times(): array
    {
        return [$this->from, $this->to];
    }

    /**
     * Only the rows with a date in this period, for columns without a time.
     *
     * @template T of Builder|EloquentBuilder
     *
     * @param  T  $query
     * @return T
     */
    public function onDate(Builder|EloquentBuilder $query, string $column): Builder|EloquentBuilder
    {
        return $query->where($column, '>=', $this->from->toDateString())->where($column, '<', $this->to->addDay()->toDateString());
    }

    /** @return array{string, string} The first and last day. */
    public function dates(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        $days = [];
        for ($day = $this->from; $day <= $this->to; $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    public function label(): string
    {
        if ($this->from->isSameDay($this->to)) {
            return $this->from->format('D, j M Y');
        }

        return $this->from->format($this->from->year === $this->to->year ? 'j M' : 'j M Y').' – '.$this->to->format('j M Y');
    }
}
