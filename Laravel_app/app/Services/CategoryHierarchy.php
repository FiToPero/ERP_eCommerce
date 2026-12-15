<?php

namespace App\Services;

use App\Models\CategoryWebEcommerce;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class CategoryHierarchy
{
    /**
     * @return array<int, string>
     */
    public function parentOptions(?Model $record = null, string $modelClass = CategoryWebEcommerce::class): array
    {
        $modelClass = $record ? $record::class : $modelClass;
        $categories = $modelClass::query()->get(['id', 'parent_id', 'name'])->keyBy('id');
        $options = [];

        foreach ($categories as $category) {
            $path = $this->path($category, $categories);

            if ($record && $path->contains(fn (Model $ancestor): bool => $ancestor->is($record))) {
                continue;
            }

            $options[$category->id] = $path->pluck('name')->implode(' → ');
        }

        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function treeOptions(string $modelClass = CategoryWebEcommerce::class): array
    {
        $categories = $modelClass::query()->get(['id', 'parent_id', 'name'])->keyBy('id');
        $paths = [];

        foreach ($categories as $category) {
            $paths[$category->id] = $this->path($category, $categories);
        }

        uasort($paths, function (Collection $left, Collection $right): int {
            $length = min($left->count(), $right->count());

            for ($index = 0; $index < $length; $index++) {
                $comparison = strnatcasecmp($left[$index]->name, $right[$index]->name)
                    ?: ($left[$index]->id <=> $right[$index]->id);

                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            return $left->count() <=> $right->count();
        });

        $options = [];

        foreach ($paths as $id => $path) {
            $options[$id] = $path->pluck('name')->implode(' → ');
        }

        return $options;
    }

    public function parentError(
        mixed $parentId,
        ?Model $record = null,
        string $modelClass = CategoryWebEcommerce::class,
    ): ?string {
        if ($parentId === null) {
            return null;
        }

        if ((! is_int($parentId) && (! is_string($parentId) || ! ctype_digit($parentId))) || (int) $parentId < 1) {
            return __('Select an existing active parent category.');
        }

        $modelClass = $record ? $record::class : $modelClass;
        $categories = $modelClass::query()->get(['id', 'parent_id', 'name'])->keyBy('id');
        $parent = $categories->get($parentId);

        if (! $parent) {
            return __('Select an existing active parent category.');
        }

        if ($record && $this->path($parent, $categories)->contains(fn (Model $ancestor): bool => $ancestor->is($record))) {
            return __('A category cannot be its own parent or a descendant of itself.');
        }

        return null;
    }

    /**
     * @param  Collection<int, Model>  $categories
     * @return Collection<int, Model>
     */
    private function path(Model $category, Collection $categories): Collection
    {
        $path = new Collection;
        $visited = [];

        while (true) {
            if (isset($visited[$category->id])) {
                throw new RuntimeException(__('The category hierarchy contains a cycle.'));
            }

            $visited[$category->id] = true;
            $path->prepend($category);

            if ($category->parent_id === null) {
                return $path;
            }

            $parent = $categories->get($category->parent_id);

            if (! $parent) {
                throw new RuntimeException(__('The category hierarchy contains a missing or deleted parent.'));
            }

            $category = $parent;
        }
    }
}
