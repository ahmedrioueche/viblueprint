<?php

declare(strict_types=1);

namespace App\Domain\Project\Queries;

use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ProjectQuery
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForUser(User $user, array $filters = [], string $sort = '-createdAt', int $perPage = 15): LengthAwarePaginator
    {
        $query = Project::query()
            ->active()
            ->where('user_id', $user->id);

        $this->applyFilters($query, $filters);
        $this->applySort($query, $sort);

        return $query->paginate($perPage);
    }

    /**
     * @param  Builder<Project>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['name']) && is_string($filters['name']) && $filters['name'] !== '') {
            $query->where('name', 'like', '%'.$filters['name'].'%');
        }

        if (isset($filters['frontend_stack']) && is_string($filters['frontend_stack'])) {
            $query->where('frontend_stack', $filters['frontend_stack']);
        }

        if (isset($filters['backend_stack']) && is_string($filters['backend_stack'])) {
            $query->where('backend_stack', $filters['backend_stack']);
        }

        if (isset($filters['database_stack']) && is_string($filters['database_stack'])) {
            $query->where('database_stack', $filters['database_stack']);
        }
    }

    /**
     * @param  Builder<Project>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        $columnMap = [
            'createdAt' => 'created_at',
            'updatedAt' => 'updated_at',
            'name' => 'name',
        ];

        $query->orderBy($columnMap[$column] ?? 'created_at', $direction);
    }
}
