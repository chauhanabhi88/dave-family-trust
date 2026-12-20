<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Repositories\Concerns\Reorderable;
use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;

beforeEach(function () {
    Schema::create('reorder_items', function ($table) {
        $table->increments('id');
        $table->unsignedInteger('group_id')->default(1);
        $table->unsignedInteger('sort_order')->default(0);
        $table->temporary();
    });

    $this->model = new class extends Model
    {
        protected $table = 'reorder_items';

        public $timestamps = false;

        protected $guarded = [];
    };

    $this->repository = new class($this->model) extends EloquentBaseRepository
    {
        use Reorderable;
    };

    $this->ids = collect(range(1, 4))->map(fn () => $this->model->newQuery()->create(['group_id' => 1])->id)->all();
    $this->otherGroupId = $this->model->newQuery()->create(['group_id' => 2, 'sort_order' => 7])->id;
});

function orderOf(Model $model, array $ids): array
{
    return $model->newQuery()->whereIn('id', $ids)->orderBy('sort_order')->pluck('id')->all();
}

it('writes positions 1..n in the given order', function () {
    $reordered = [$this->ids[2], $this->ids[0], $this->ids[3], $this->ids[1]];

    $this->repository->reorder($reordered);

    expect(orderOf($this->model, $this->ids))->toBe($reordered)
        ->and($this->model->newQuery()->whereKey($reordered[0])->value('sort_order'))->toBe(1)
        ->and($this->model->newQuery()->whereKey($reordered[3])->value('sort_order'))->toBe(4);
});

it('throws for an unknown id and changes nothing', function () {
    $this->repository->reorder($this->ids);

    expect(fn () => $this->repository->reorder([$this->ids[3], 9999, $this->ids[0]]))
        ->toThrow(InvalidArgumentException::class);

    expect(orderOf($this->model, $this->ids))->toBe($this->ids);
});

it('throws when an id falls outside the scope', function () {
    expect(fn () => $this->repository->reorder([$this->ids[0], $this->otherGroupId], ['group_id' => 1]))
        ->toThrow(InvalidArgumentException::class);

    expect($this->model->newQuery()->whereKey($this->otherGroupId)->value('sort_order'))->toBe(7);
});

it('reorders within a scope', function () {
    $this->repository->reorder([$this->ids[1], $this->ids[0]], ['group_id' => 1]);

    expect($this->model->newQuery()->whereKey($this->ids[1])->value('sort_order'))->toBe(1)
        ->and($this->model->newQuery()->whereKey($this->ids[0])->value('sort_order'))->toBe(2);
});
