<?php

namespace Modules\Member\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;
use Modules\Customer\Models\Customer;
use Modules\Member\Repositories\MemberChangeRequestRepository;

class EloquentMemberChangeRequestRepository extends EloquentBaseRepository implements MemberChangeRequestRepository
{
    use GridFilters;

    private const SORTS = [
        'id' => 'member_change_request.id',
        'name' => 'customer.first_name',
        'submitted_at' => 'member_change_request.submitted_at',
        'reviewed_at' => 'member_change_request.reviewed_at',
    ];

    protected function entityName(): string
    {
        return config('member.member_change.name');
    }

    public function filter(Request $request): Builder
    {
        $query = $this->model->newQuery()
            ->join('member_profile', 'member_profile.id', '=', 'member_change_request.member_profile_id')
            ->join('customer', 'customer.id', '=', 'member_profile.customer_id')
            ->whereNull('customer.deleted_at')
            ->select('member_change_request.*');

        if ($status = $this->filterValue($request, 'status', config('member.change_request.status.pending'))) {
            $query->where('member_change_request.status', $status);
        }
        if ($type = $this->filterValue($request, 'type')) {
            $query->where('member_change_request.type', $type);
        }
        if ($name = $this->filterValue($request, 'name')) {
            Customer::whereNameLike($query, $this->like($name), 'customer.');
        }

        match ((string) $this->filterValue($request, 'email_verified')) {
            (string) config('core.yes') => $query->whereNotNull('customer.email_verified_at'),
            (string) config('core.no') => $query->whereNull('customer.email_verified_at'),
            default => null,
        };

        if ($from = $this->filterDate($request, 'submitted_from')) {
            $query->whereDate('member_change_request.submitted_at', '>=', $from);
        }
        if ($to = $this->filterDate($request, 'submitted_to')) {
            $query->whereDate('member_change_request.submitted_at', '<=', $to);
        }

        return $query;
    }

    public function getFilters(Request $request): array
    {
        $label = fn (string $field) => trans('member::member_change.labels.'.$field);

        return [
            $this->textFilter($request, 'name', $label('name')),
            $this->selectFilter($request, 'status', $label('status'), trans('member::member_change.statuses'), config('member.change_request.status.pending')),
            $this->selectFilter($request, 'type', $label('type'), trans('member::member_change.types')),
            $this->selectFilter($request, 'email_verified', $label('email_verified'), [
                config('core.yes') => trans('core::core.options.yesno.yes'),
                config('core.no') => trans('core::core.options.yesno.no'),
            ]),
            $this->dateRangeFilter($request, 'submitted_from', 'submitted_to', $label('submitted_at')),
            $this->actionFilter(),
        ];
    }

    public function pagination($request)
    {
        // Oldest first: the queue is worked from the top.
        return $this->sortAndPaginate(
            $this->filter($request)->with(['profile.customer', 'reviewer']),
            $request,
            self::SORTS,
            ['submitted_at', 'asc'],
        );
    }

    public function countPendingByType(): array
    {
        $counts = $this->model->newQuery()
            ->pending()
            ->whereHas('profile.customer')
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return [
            'registration' => (int) ($counts[config('member.change_request.type.registration')] ?? 0),
            'update' => (int) ($counts[config('member.change_request.type.update')] ?? 0),
        ];
    }

    public function countUnverifiedRegistrations(): int
    {
        return $this->model->newQuery()
            ->pending()
            ->where('type', config('member.change_request.type.registration'))
            ->whereHas('profile.customer', fn ($query) => $query->whereNull('email_verified_at'))
            ->count();
    }
}
