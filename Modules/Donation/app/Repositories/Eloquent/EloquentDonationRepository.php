<?php

namespace Modules\Donation\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;
use Modules\Donation\Models\Donation;
use Modules\Donation\Repositories\DonationRepository;
use Modules\Donation\Services\FinancialYear;

class EloquentDonationRepository extends EloquentBaseRepository implements DonationRepository
{
    /**
     * Grid column code => database column it sorts by.
     *
     * @var array<string, string>
     */
    protected const SORTABLE = [
        'id' => 'id', 'created_at' => 'created_at', 'reference' => 'reference', 'donor_name' => 'donor_name',
        'donor_phone' => 'donor_phone', 'amount' => 'amount', 'payment_method' => 'payment_method',
        'upi_reference' => 'upi_reference', 'payment_date' => 'payment_date', 'status' => 'status',
        'receipt_no' => 'receipt_no', 'receipt_email_count' => 'receipt_email_count',
    ];

    /**
     * @var list<string>
     */
    protected const TEXT_FILTERS = ['reference', 'donor_name', 'donor_email', 'donor_phone', 'upi_reference', 'receipt_no'];

    private function filterValue($request, string $name): ?string
    {
        $value = $request->get($name, getSessionFilter(config('donation.donation.name'), $name));

        return $value === null || $value === '' ? null : trim((string) $value);
    }

    private function filterDate($request, string $name): ?Carbon
    {
        $value = $this->filterValue($request, $name);
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::createFromFormat(config('core.encrypt.php_datepicker_format'), $value, config('donation.timezone'))->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * The grid opens on what is waiting; "all" lifts the status filter.
     */
    public function statusFilter($request): string
    {
        return $this->filterValue($request, 'status') ?? (string) config('donation.status.pending');
    }

    public function getFilters($request): array
    {
        $labels = 'donation::donation.labels.';
        $text = fn (string $name, int $row) => [
            'type' => 'text',
            'name' => $name,
            'row' => $row,
            'value' => $this->filterValue($request, $name),
            'options' => ['placeholder' => trans($labels.$name), 'class' => 'form-control'],
        ];
        $range = fn (string $type, string $prefix, int $row) => [
            'type' => $type,
            'name' => [$prefix.'_from', $prefix.'_to'],
            'row' => $row,
            'value' => [
                $prefix.'_from' => $this->filterValue($request, $prefix.'_from'),
                $prefix.'_to' => $this->filterValue($request, $prefix.'_to'),
            ],
            'options' => [
                $prefix.'_from' => ['label' => trans($labels.'filter_'.$prefix), 'placeholder' => trans('core::core.labels.from'), 'class' => 'form-control'],
                $prefix.'_to' => ['placeholder' => trans('core::core.labels.to'), 'class' => 'form-control'],
            ],
        ];
        $select = fn (string $name, array $options, ?string $value, int $row) => [
            'type' => 'select',
            'row' => $row,
            'name' => $name,
            'value' => $value,
            'select_options' => $options,
            'options' => ['label' => trans($labels.$name), 'class' => 'custom-select'],
        ];

        $statuses = [];
        foreach (config('donation.status') as $key => $value) {
            $statuses[$value] = trans('donation::donation.status.'.$key);
        }
        $statuses['all'] = trans('donation::donation.labels.all');

        $methods = ['' => trans('donation::donation.labels.all')];
        foreach (config('donation.payment_methods') as $key => $value) {
            $methods[$value] = trans('donation::donation.methods.'.$key);
        }

        $hasStory = ['' => trans('donation::donation.labels.all'), config('core.yes') => trans('core::core.labels.yes'), config('core.no') => trans('core::core.labels.no')];

        $name = config('donation.donation.name');

        return [
            $select('status', $statuses, $this->statusFilter($request), 1),
            $range('date_range', 'payment', 1),
            $range('date_range', 'submitted', 1),
            $range('date_range', 'verified', 2),
            $range('number_range', 'amount', 1),
            $text('donor_name', 2),
            $text('donor_email', 2),
            $text('donor_phone', 2),
            $text('reference', 2),
            $text('upi_reference', 3),
            $text('receipt_no', 3),
            $select('payment_method', $methods, $this->filterValue($request, 'payment_method'), 3),
            $select('has_story', $hasStory, $this->filterValue($request, 'has_story'), 3),
            [
                'type' => 'action',
                'class' => 'col-action',
                'row' => 4,
                'buttons' => [
                    'submit' => [
                        'name' => 'search', 'type' => 'submit', 'onclick' => 'searchFilter(); return false;',
                        'class' => 'btn btn-primary btn-fw', 'title' => trans('core::core.buttons.search'),
                    ],
                    'reset' => [
                        'name' => 'reset', 'type' => 'button',
                        'onclick' => "window.location.href= '".route('admin.reset_filter', updateUrlParams([$name]))."'",
                        'class' => 'btn btn-secondary btn-fw', 'title' => trans('core::core.buttons.reset'),
                    ],
                ],
            ],
        ];
    }

    public function filter($request): Builder
    {
        $query = $this->filterWithoutStatus($request);

        $status = $this->statusFilter($request);
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        return $query;
    }

    private function filterWithoutStatus($request): Builder
    {
        $query = Donation::query();

        foreach (self::TEXT_FILTERS as $field) {
            $value = $this->filterValue($request, $field);
            if ($value !== null) {
                $query->where($field, 'like', '%'.addcslashes($value, '%_\\').'%');
            }
        }

        if ($method = $this->filterValue($request, 'payment_method')) {
            $query->where('payment_method', $method);
        }

        if ($from = $this->filterDate($request, 'payment_from')) {
            $query->whereDate('payment_date', '>=', $from->toDateString());
        }
        if ($to = $this->filterDate($request, 'payment_to')) {
            $query->whereDate('payment_date', '<=', $to->toDateString());
        }
        // The submission time is stored in the app timezone; the admin picks Indian dates.
        if ($from = $this->filterDate($request, 'submitted_from')) {
            $query->where('created_at', '>=', $from->setTimezone(config('app.timezone')));
        }
        if ($to = $this->filterDate($request, 'submitted_to')) {
            $query->where('created_at', '<=', $to->endOfDay()->setTimezone(config('app.timezone')));
        }

        if ($from = $this->filterDate($request, 'verified_from')) {
            $query->where('verified_at', '>=', $from->setTimezone(config('app.timezone')));
        }
        if ($to = $this->filterDate($request, 'verified_to')) {
            $query->where('verified_at', '<=', $to->endOfDay()->setTimezone(config('app.timezone')));
        }

        $amountFrom = $this->filterValue($request, 'amount_from');
        if (is_numeric($amountFrom)) {
            $query->where('amount', '>=', $amountFrom);
        }
        $amountTo = $this->filterValue($request, 'amount_to');
        if (is_numeric($amountTo)) {
            $query->where('amount', '<=', $amountTo);
        }

        $hasStory = $this->filterValue($request, 'has_story');
        if ($hasStory !== null) {
            (int) $hasStory === (int) config('core.yes') ? $query->whereHas('story') : $query->whereDoesntHave('story');
        }

        return $query;
    }

    public function pagination($request)
    {
        $name = config('donation.donation.name');
        $perPage = $request->get('per_page', settings('core', 'default_per_page')) ?: config('core.defaultPerPage');

        $orderBy = $request->get('order_by', getSessionFilter($name, 'order_by'));
        $dir = strtolower((string) $request->get('dir', getSessionFilter($name, 'dir')));
        if (! isset(self::SORTABLE[$orderBy]) || ! in_array($dir, ['asc', 'desc'], true)) {
            $orderBy = 'created_at';
            // Waiting donations are worked oldest first.
            $dir = $this->statusFilter($request) === (string) config('donation.status.pending') ? 'asc' : 'desc';
        }

        $query = $this->filter($request);
        updateSessionFilterPage($name, $query, $perPage);

        return $query
            ->select('donation.*')
            ->selectSub($this->duplicateCount(), 'duplicate_count')
            ->with('story')
            ->orderBy(self::SORTABLE[$orderBy], $dir)
            ->orderBy('id', $dir)
            ->paginate($perPage, ['donation.*'], 'page', getSessionFilter($name, 'page'));
    }

    /**
     * The same rule as Donation::duplicates(), as one column of the grid query.
     */
    private function duplicateCount(): Builder
    {
        return Donation::query()
            ->from('donation as other')
            ->selectRaw('count(*)')
            ->whereColumn('other.id', '!=', 'donation.id')
            ->where('other.status', '!=', config('donation.status.rejected'))
            ->where(function (Builder $query) {
                $query->where(fn (Builder $same) => $same
                    ->whereColumn('other.donor_phone', 'donation.donor_phone')
                    ->whereColumn('other.amount', 'donation.amount')
                    ->whereColumn('other.payment_date', 'donation.payment_date'))
                    ->orWhereColumn('other.upi_reference_normalized', 'donation.upi_reference_normalized');
            });
    }

    public function totalsFor($request): array
    {
        // Whatever status the grid shows, the money figure is the verified one.
        $verified = $this->filterWithoutStatus($request)
            ->where('status', config('donation.status.verified'))
            ->toBase()
            ->selectRaw('count(*) as total, coalesce(sum(amount), 0) as amount')
            ->first();

        return [
            'verified_count' => (int) $verified->total,
            'verified_amount' => (float) $verified->amount,
            'pending_count' => $this->countPending(),
        ];
    }

    public function exportRows($request): Collection
    {
        return $this->filter($request)->with(['verifier', 'story'])->orderByDesc('id')->get();
    }

    public function countPending(): int
    {
        return Donation::query()->pending()->count();
    }

    public function dashboardFigures(): array
    {
        return Cache::remember('dashboard.donations', now()->addMinutes(5), function () {
            $now = now(config('donation.timezone'));
            $firstYear = (int) substr(FinancialYear::for($now), 0, 4);

            $figures = [];
            $verified = fn () => DB::table('donation')->where('status', config('donation.status.verified'));
            $since = fn ($start) => $verified()->where('verified_at', '>=', $start->setTimezone(config('app.timezone')));

            $queries = [
                'today' => $since($now->copy()->startOfDay()),
                'month' => $since($now->copy()->startOfMonth()),
                // By payment date, the same year the receipt is numbered in.
                'year' => $verified()->whereDate('payment_date', '>=', $firstYear.'-04-01')->whereDate('payment_date', '<=', ($firstYear + 1).'-03-31'),
            ];

            foreach ($queries as $key => $query) {
                $row = $query->selectRaw('count(*) as total, coalesce(sum(amount), 0) as amount')->first();
                $figures[$key] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
            }

            return $figures;
        });
    }

    public function recentVerified(int $limit = 10): Collection
    {
        return Donation::query()->verified()->orderByDesc('verified_at')->limit($limit)->get();
    }

    public function latestPending(int $limit = 5): Collection
    {
        return Donation::query()->pending()->orderByDesc('id')->limit($limit)->get()->reverse()->values();
    }
}
