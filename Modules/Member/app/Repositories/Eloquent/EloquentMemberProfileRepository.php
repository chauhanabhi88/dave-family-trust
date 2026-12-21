<?php

namespace Modules\Member\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;
use Modules\Member\Repositories\MemberProfileRepository;

class EloquentMemberProfileRepository extends EloquentBaseRepository implements MemberProfileRepository
{
    use GridFilters;

    private const SORTS = [
        'id' => 'member_profile.id',
        'name' => 'customer.first_name',
        'email' => 'customer.email',
        'mobile' => 'customer.contact_number',
        'city' => 'member_profile.city',
        'registered_at' => 'customer.created_at',
    ];

    protected function entityName(): string
    {
        return config('member.member_profile.name');
    }

    public function filter(Request $request): Builder
    {
        $query = $this->model->newQuery()
            ->join('customer', 'customer.id', '=', 'member_profile.customer_id')
            ->whereNull('customer.deleted_at')
            ->select('member_profile.*');

        if ($name = $this->filterValue($request, 'name')) {
            $query->whereRaw("CONCAT(customer.first_name, ' ', customer.last_name) like ?", [$this->like($name)]);
        }
        foreach (['email' => 'customer.email', 'mobile' => 'customer.contact_number', 'city' => 'member_profile.city'] as $field => $column) {
            if ($value = $this->filterValue($request, $field)) {
                $query->where($column, 'like', $this->like($value));
            }
        }
        if ($approval = $this->filterValue($request, 'approval_status')) {
            $query->where('member_profile.approval_status', $approval);
        }

        match ($this->filterValue($request, 'account_status')) {
            'active' => $query->whereNotNull('member_profile.approved_at')->where('customer.status', config('core.enabled')),
            'inactive' => $query->whereNotNull('member_profile.approved_at')->where('customer.status', config('core.disabled')),
            'awaiting' => $query->whereNull('member_profile.approved_at'),
            default => null,
        };

        match ((string) $this->filterValue($request, 'email_verified')) {
            (string) config('core.yes') => $query->whereNotNull('customer.email_verified_at'),
            (string) config('core.no') => $query->whereNull('customer.email_verified_at'),
            default => null,
        };

        if ($from = $this->filterDate($request, 'registered_from')) {
            $query->whereDate('customer.created_at', '>=', $from);
        }
        if ($to = $this->filterDate($request, 'registered_to')) {
            $query->whereDate('customer.created_at', '<=', $to);
        }

        return $query;
    }

    public function countRegisteredSince(string $date): int
    {
        return $this->model->newQuery()
            ->join('customer', 'customer.id', '=', 'member_profile.customer_id')
            ->whereNull('customer.deleted_at')
            ->whereDate('customer.created_at', '>=', $date)
            ->count();
    }

    public function getFilters(Request $request): array
    {
        $label = fn (string $field) => trans('member::member.labels.'.$field);

        return [
            $this->textFilter($request, 'name', $label('name')),
            $this->textFilter($request, 'email', $label('email')),
            $this->textFilter($request, 'mobile', $label('mobile')),
            $this->textFilter($request, 'city', $label('city')),
            $this->selectFilter($request, 'approval_status', $label('approval_status'), trans('member::member.approval')),
            $this->selectFilter($request, 'account_status', $label('account_status'), trans('member::member.account')),
            $this->selectFilter($request, 'email_verified', $label('email_verified'), [
                config('core.yes') => trans('core::core.options.yesno.yes'),
                config('core.no') => trans('core::core.options.yesno.no'),
            ]),
            $this->dateRangeFilter($request, 'registered_from', 'registered_to', $label('registered_at')),
            $this->actionFilter(),
        ];
    }

    public function pagination($request)
    {
        $query = $this->filter($request)
            ->with('customer')
            ->withExists(['changeRequests as has_pending' => fn (Builder $requests) => $requests->pending()]);

        return $this->sortAndPaginate($query, $request, self::SORTS, ['id', 'desc']);
    }
}
