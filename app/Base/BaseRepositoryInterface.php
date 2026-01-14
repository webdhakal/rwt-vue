<?php

namespace App\Base;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Database\Eloquent\Model;

interface BaseRepositoryInterface
{
    /**
     * Get a paginated list of models.
     *
     * @return LengthAwarePaginator
     */
    public function all(): LengthAwarePaginator | ResourceCollection;

    /**
     * Store a new model instance.
     *
     * @param mixed $request
     * @param array|null $other
     * @return Model
     */
    public function store($request, ?array $other = []): Model;

    /**
     * Store only one model instance.
     *
     * @param mixed $request
     * @param array|null $other
     * @return Model
     */
    public function firstOrCreate($request, ?array $other = []): Model;

    /**
     * Update or create an existing model instance.
     *
     * @param mixed $request
     * @param array $match
     * @return Model
     */
    public function updateOrCreate($request, array $match): Model;

    /**
     * Update an existing model instance.
     *
     * @param mixed $request
     * @param string $id
     * @return Model
     */
    public function update($request, string $id): Model;

    /**
     * Find a model by its ID.
     *
     * @param string $id
     * @param array $relations
     * @return Model|null
     */
    public function findOne(string $id, array $relations = []): ?Model;

    /**
     * Get the count of models.
     *
     * @return int
     */
    public function count(): int;

    /**
     * Get the first model.
     *
     * @return Model|null
     */
    public function first(): ?Model;

    /**
     * Get the latest model.
     *
     * @return Model|null
     */
    public function latest(): ?Model;

    /**
     * Find a model by its slug.
     *
     * @param string $slug
     * @return Model|null
     */
    public function findBySlug(string $slug): ?Model;

    /**
     * Find a model by its name.
     *
     * @param string $name
     * @return Model|null
     */
    public function findByName(string $name): ?Model;

    /**
     * Find a model by its uuid.
     *
     * @param string $uuid
     * @param array $relations
     * @return Model|null
     */
    public function findByUuid(string $uuid, array $relations = []): ?Model;

    /**
     * Delete a model by its ID.
     *
     * @param string $id
     * @return bool
     */
    public function destroy(string $id): bool;
}
