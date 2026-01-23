<?php

namespace App\Base;

use App\Base\BaseRepositoryInterface;
use App\Enums\UserRoleEnum;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\Order;

class BaseRepository implements BaseRepositoryInterface
{
    protected Model $model;
    protected $query;

    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->query = $this->buildRoleScopedQuery();
    }

    public function all(): LengthAwarePaginator | \Illuminate\Http\Resources\Json\ResourceCollection
    {
        $data = request()->auth && $this->isSuperAdmin()
            ?  $this->model->newQuery()->with($this->model->getAllRelationNames())
            : $this->query;

        $sortColumn = request()->query('sortColumn', 'created_at');
        $sortOrder  = request()->query('sortOrder', 'desc');

        // public product/category specific conditions
        if (
            $this->model instanceof \Modules\Ecommerce\Entities\Category
        ) {
            if (request()->routeIs('api.public.*')) {
                $data->whereNull('parent_id')
                    ->whereIsParent(true);
            }

            if (request()->auth && $this->isSuperAdmin()) {
            } else {
                $sortColumn = request()->query('sortColumn', 'order');
                $sortOrder  = request()->query('sortOrder', 'asc');
            }
        }

        if (request()->auth && $this->model instanceof \Modules\General\Entities\Notification) {
            $data->whereMorphRelation('notifiable', [get_class(request()->auth)], fn($query) => $query->where('id', request()->auth->id));
        }

        if ($this->model instanceof \Modules\Admin\Entities\User) {
            // exclude admin/superadmin users if current user isn't admin
            $data->whereDoesntHave('roles', fn($q) => $q->whereIn('name', UserRoleEnum::adminRoleUser()));

            if ($this->isSuperAdmin()) {
                if (request()->routeIs('admin.registered-users.index')) {
                    $data->where(function ($query) {
                        $query->whereHas(
                            'roles',
                            fn($q) =>
                            $q->whereIn('name', UserRoleEnum::registeredUser())
                        )
                            ->orWhereDoesntHave('roles');
                    });
                }

                if (request()->routeIs('admin.internal-users.index')) {
                    $data
                        // only users who are admins
                        ->whereHas('roles', function ($q) {
                            $q->where('name', UserRoleEnum::ADMIN);
                        })

                        // addedBy must be superadmin
                        ->orWhereHas('addedBy.roles', function ($q) {
                            $q->where('name', UserRoleEnum::SUPERADMIN);
                        });
                }
            }
        }

        // only parent site/company
        if ($this->model instanceof \Modules\Admin\Entities\Company) {
            $data->whereNull('parent_id')
                ->where(function ($q) {
                    $q->whereJsonDoesntContainKey('custom_fields->is_address');
                });

            // if ($user->isSuperAdmin()) {
            //     $data->where(function ($q) {
            //         $q->whereJsonContainsKey('custom_fields->is_address');
            //     });
            // }
        }

        if ($this->model instanceof \Modules\Ecommerce\Entities\ShippingCharge) {
            if (request()->query('postal_code')) {
                // dd(gettype(request()->query('postal_code')));
                $data->wherePostalCode(request()->query('postal_code'));
            }
        }

        // advance search & filters
        if (
            $this->model instanceof \Modules\Ecommerce\Entities\Product &&
            method_exists($this->model, 'scopeAdvanceSearch') &&
            request()->query('filters', []) &&
            request()->query('search_type') === 'advance'
        ) {
            $data->advanceSearch(request()->query('filters', []));
        }

        if (method_exists($this->model, 'scopeFilter')) {
            $filters = request()->input('filters', []);
            $filters = is_array($filters) ? $filters : [];

            $filterableColumns = $this->model->filterableColumns ?? [];
            $filterableColumns = is_array($filterableColumns) ? $filterableColumns : [];
            $filterKeys = collect($filters)
                ->flatMap(fn($filter) => is_array($filter) ? array_keys($filter) : [])
                ->toArray();

            if (!empty(array_intersect($filterKeys, $filterableColumns))) {
                $data->filter(request()->input('filters', []));
            }
        }

        return $data->orderBy($sortColumn, $sortOrder)->paginate(request()->query('limit', 10));
    }

    /**
     * Store or restore soft-deleted record if unique keys match
     */
    public function store($request, ?array $other = []): Model
    {
        $data = $this->prepareData($request, $other);

        if ($this->modelHasSoftDeletes()) {
            $existing = $this->findSoftDeletedMatch($data);
            if ($existing) {
                $existing->restore();
                $existing->update($data);
                return $existing->refresh();
            }
        }

        return $this->model->create($data)->refresh();
    }

    public function firstOrCreate($request, ?array $other = []): Model
    {
        if (!isset($other['match']) || !is_array($other['match'])) {
            throw new InvalidArgumentException("The 'match' key must be provided as an array in \$other.");
        }

        $data = $this->prepareData($request, $other);
        return $this->model->firstOrCreate($other['match'], $data)->refresh();
    }

    public function updateOrCreate($request, ?array $other = []): Model
    {
        if (!isset($other['match']) || !is_array($other['match'])) {
            throw new InvalidArgumentException("The 'match' key must be provided as an array in \$other.");
        }

        $data = $this->prepareData($request, $other);
        return $this->model->updateOrCreate($other['match'], $data)->refresh();
    }

    public function update($request, string $id): Model
    {
        $model = isUuid($id) ? $this->findByUuid($id) : $this->findOne($id);

        if (!$model) {
            throw new ModelNotFoundException("Model not found for UUID: {$id}");
        }

        $data = $this->prepareData($request);

        $model->update($data);

        return $model->refresh();
    }

    public function findOne(string|int $id, array $relations = []): ?Model
    {
        return $this->model->newQuery()->with($relations)->find($id);
    }

    public function count(): int
    {
        return $this->model->count();
    }

    public function first(): ?Model
    {
        return $this->model->first();
    }

    public function latest(): ?Model
    {
        return $this->model->latest()->first();
    }

    public function findBySlug(string $slug, array $relations = []): ?Model
    {
        if (request()->auth && (request()->auth->isAdmin() || request()->auth->isSuperAdmin())) {
            $relations = array_merge($relations, $this->model->getAllRelationNames());
        }

        return $this->model->with($relations)->where('slug', $slug)->first();
    }

    public function findByName(string $name): ?Model
    {
        return $this->model->where('name', $name)->first();
    }

    public function findByUuid(string $uuid, array $relations = []): ?Model
    {
        if (request()->auth && (request()->auth->isAdmin() || request()->auth->isSuperAdmin())) {
            $relations = array_merge($relations, $this->model->getAllRelationNames());
        }

        return $this->model->with($relations)->where('uuid', $uuid)->first();
    }

    public function destroy(string $id): bool
    {
        $model = isUuid($id) ? $this->findByUuid($id) : $this->findOne($id);

        return $model ? $model->delete() : false;
    }

    public function setModel(Model $model): void
    {
        $this->model = $model;
    }

    private function modelHasSoftDeletes(): bool
    {
        if (!in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($this->model))) {
            return false;
        }

        return Schema::hasColumn($this->model->getTable(), 'deleted_at');
    }

    private function findSoftDeletedMatch(array $data): ?Model
    {
        $uniqueKeys = $this->getUniqueKeys();
        $query = $this->model->onlyTrashed();
        foreach ($uniqueKeys as $key) {
            if (isset($data[$key])) {
                $query->where($key, $data[$key]);
            }
        }
        return $query->first();
    }

    private function prepareData($request, ?array $other = []): array
    {
        if (is_array($request)) {
            $data = array_intersect_key($request, array_flip($this->model->getFillable()));
        } elseif (is_object($request) && method_exists($request, 'only')) {
            $data = $request->only($this->model->getFillable());
        } else {
            throw new InvalidArgumentException('Invalid request type provided to prepareData.');
        }

        if ($other) {
            $data = array_merge($data, $other);
        }

        return $this->transformFields($data);
    }

    private function transformFields(array $data): array
    {
        $table = $this->model->getTable();
        $tinyIntFields = collect(DB::select("SHOW COLUMNS FROM {$table}"))
            ->filter(fn($col) => str_starts_with(strtolower($col->Type), 'tinyint'))
            ->pluck('Field')
            ->toArray();

        foreach ($data as $key => $value) {
            if (in_array($key, $tinyIntFields)) {
                $data[$key] = in_array(strtolower((string)$value), ['1', 'true', 'yes', 'active'], true) ? 1 : 0;
            }
        }

        return $data;
    }

    protected function getUniqueKeys(): array
    {
        $defaultKeys = ['name', 'title', 'slug'];
        $table = $this->model->getTable();
        $uniqueColumns = collect(DB::select("SHOW INDEXES FROM {$table} WHERE Non_unique = 0"))
            ->pluck('Column_name')->toArray();
        return array_intersect($defaultKeys, $uniqueColumns) ?: $defaultKeys;
    }

    private function buildRoleScopedQuery(): ?\Illuminate\Database\Eloquent\Builder
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        $user = request()->auth;

        if ($this->model instanceof \Modules\General\Entities\Address) {
            // return $this->model->newQuery()
            //     ->whereHasMorph('addressable', [User::class, Order::class], fn($q) => $q->where('id', request()->auth->id))
            //     ->orWhereHasMorph('addressable', [Order::class], fn($q) => $q->whereIn('orderable_type', [User::class])->where('orderable_id', request()->auth->id));

            // Guest user → return empty result or guest-specific logic
            if (!$user) {
                return $this->model->newQuery()->whereNull('addressable_id');
            }

            // Auth user
            return $this->model->newQuery()
                ->whereHasMorph(
                    'addressable',
                    [User::class, Order::class],
                    fn($q) =>
                    $q->where('id', $user->id)
                )
                ->orWhereHasMorph(
                    'addressable',
                    [Order::class],
                    fn($q) =>
                    $q->where('orderable_type', User::class)
                        ->where('orderable_id', $user->id)
                )
                ->orWhereHasMorph(
                    'addressable',
                    [Order::class],
                    fn($q) =>
                    $q->where('user_id', $user->id)
                )
            ;
        }

        if ($this->model instanceof \Modules\Ecommerce\Entities\ShippingCharge) {
            return $this->model->newQuery();
        }

        if ($this->model instanceof \Modules\Admin\Entities\Company) {
            $userId = request()->auth->id;

            // returns only companies that are assigned to the user
            return $this->model
                ->newQuery()
                ->whereHas('users', function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                });
        }

        if ($this->model instanceof \Modules\Admin\Entities\User) {
            $companyId = request()->auth?->currentSite?->id;
            $authUserId = request()->auth?->id;

            // returns only companies that are assigned to the user
            return $this->model
                ->newQuery()
                ->when($authUserId, function ($query, $authUserId) {
                    $query->where('id', '!=', $authUserId)
                        ->where('added_by', $authUserId);
                })
                ->when($companyId, function ($query, $companyId) {
                    $query->forCompany($companyId)->get();
                });
        }

        // if (request()->auth && request()->auth->hasRole(UserRoleEnum::COMPANY->value) && $this->model instanceof \Modules\Ecommerce\Entities\Product) {
        //     return $this->model->newQuery()
        //         ->whereMorphRelation('addedable', [get_class(request()->auth)], fn($q) => $q->where('id', request()->auth->id))
        //         ->orWhere('user_id', request()->auth->id);
        // }

        if ($this->model instanceof \Modules\Ecommerce\Entities\Order) {
            if (!$user) {
                return $this->model->newQuery()->whereNull('orderable_id');
            }

            return $this->model
                ->whereHasMorph(
                    'orderable',
                    get_class($user),
                    fn(Builder $q) => $q->where('id', $user->id)
                )
                ->orWhereHasMorph(
                    'deliverable',
                    get_class($user),
                    fn(Builder $q) => $q->where('id', $user->id)
                )
                ->orWhere('user_id', $user->id);
        }

        if ($this->model instanceof \Modules\Ecommerce\Entities\Campaign) {
            return $this->model->newQuery()
                ->whereMorphRelation('addedable', [get_class(request()->auth)], fn($q) => $q->where('id', request()->auth->id));
        }

        return $this->model->newQuery();
    }

    private function isAdmin()
    {
        if (!request()->auth) {
            return false;
        }

        return request()->routeIs('api.admin.*') || request()->routeIs('admin.*') || request()->auth->hasAnyRole(UserRoleEnum::admins());
    }

    private function isSuperAdmin()
    {
        if (!request()->auth) {
            return false;
        }

        return request()->auth->hasRole(UserRoleEnum::superAdmin());
    }
}
