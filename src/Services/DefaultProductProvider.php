<?php

namespace Fenixthelord\FacebookAutomation\Services;

use Fenixthelord\FacebookAutomation\Contracts\FacebookPostable;
use Fenixthelord\FacebookAutomation\Contracts\ProductProvider;
use Fenixthelord\FacebookAutomation\Data\MediaAsset;
use Fenixthelord\FacebookAutomation\Data\ProductData;
use Fenixthelord\FacebookAutomation\Models\FacebookPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DefaultProductProvider implements ProductProvider
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function find(string|int $id): ?ProductData
    {
        $modelClass = $this->modelClass();
        $model = $this->baseQuery($modelClass)->find($id);

        return $model ? $this->toData($model) : null;
    }

    public function select(?string $forcedId = null): ?ProductData
    {
        if ($forcedId !== null && $forcedId !== '') {
            return $this->find($forcedId);
        }

        $modelClass = $this->modelClass();
        $model = new $modelClass;
        $keyName = $model->getKeyName();
        $morphClass = $model->getMorphClass();
        $repeatDays = max(1, $this->settings->int('schedule.repeat_days', 30));
        $includeOutOfStock = $this->settings->bool('schedule.include_out_of_stock', false);
        $recentCutoff = now()->subDays($repeatDays);

        $excludedIds = FacebookPost::query()
            ->where('subject_type', $morphClass)
            ->where(function (Builder $query) use ($recentCutoff): void {
                $query
                    ->where(function (Builder $query) use ($recentCutoff): void {
                        $query->where('status', FacebookPost::STATUS_PUBLISHED)
                            ->where('published_at', '>=', $recentCutoff);
                    })
                    ->orWhereIn('status', [
                        FacebookPost::STATUS_PENDING_GENERATION,
                        FacebookPost::STATUS_GENERATING,
                        FacebookPost::STATUS_DRAFT,
                        FacebookPost::STATUS_GENERATED,
                        FacebookPost::STATUS_PUBLISHING,
                    ])
                    ->orWhere(function (Builder $query) use ($recentCutoff): void {
                        $query->where('status', FacebookPost::STATUS_FAILED)
                            ->where('created_at', '>=', $recentCutoff);
                    });
            })
            ->pluck('subject_id')
            ->all();

        $query = $this->baseQuery($modelClass);

        if ($excludedIds !== []) {
            $query->whereNotIn($keyName, $excludedIds);
        }

        $this->applyConfiguredScope($query, 'eligible');
        $this->applyConfiguredScope($query, 'published');

        if (! $includeOutOfStock) {
            if (! $this->applyConfiguredScope($query, 'available')) {
                $quantityColumn = config('facebook-automation.products.columns.quantity');

                if (filled($quantityColumn)) {
                    $query->where($quantityColumn, '>', 0);
                }
            }
        }

        $this->applyBooleanColumnFilter($query, 'active', 'active_values');
        $this->applyBooleanColumnFilter($query, 'published', 'published_values');

        $featuredColumn = config('facebook-automation.products.columns.featured');

        if (filled($featuredColumn)) {
            $query->orderByDesc($featuredColumn);
        }

        $query->orderBy($keyName);

        foreach ($query->cursor() as $candidate) {
            $data = $this->toData($candidate);

            if (! config('facebook-automation.products.require_images', true) || $data->images !== []) {
                return $data;
            }
        }

        return null;
    }

    private function baseQuery(string $modelClass): Builder
    {
        $relations = array_values(array_filter([
            config('facebook-automation.products.relations.images'),
            config('facebook-automation.products.relations.category'),
        ]));

        return $modelClass::query()->when(
            $relations !== [],
            fn (Builder $query): Builder => $query->with($relations),
        );
    }

    private function toData(Model $model): ProductData
    {
        if ($model instanceof FacebookPostable) {
            return $model->toFacebookAutomationProductData();
        }

        $columns = (array) config('facebook-automation.products.columns', []);
        $categoryRelation = (string) config('facebook-automation.products.relations.category', 'category');
        $category = filled($categoryRelation) ? data_get($model, $categoryRelation) : null;
        $categoryTitleColumn = (string) config('facebook-automation.products.category.title_column', 'name');
        $categoryKeyColumn = (string) config('facebook-automation.products.category.key_column', 'id');
        $images = $this->images($model);

        return new ProductData(
            subjectType: $model->getMorphClass(),
            subjectId: (string) $model->getKey(),
            name: trim((string) $this->value($model, $columns['title'] ?? 'name')),
            sku: $this->nullableText($this->value($model, $columns['sku'] ?? 'sku')),
            category: $category instanceof Model
                ? $this->nullableText(data_get($category, $categoryTitleColumn))
                : null,
            categoryKey: $category instanceof Model
                ? $this->nullableText(data_get($category, $categoryKeyColumn))
                : null,
            shortDescription: $this->cleanText($this->value($model, $columns['short_description'] ?? null)),
            description: $this->cleanText($this->value($model, $columns['description'] ?? null)),
            price: $this->money($this->value($model, $columns['price'] ?? null)),
            oldPrice: $this->money($this->value($model, $columns['old_price'] ?? null)),
            currency: (string) config('facebook-automation.content.currency', '$'),
            quantity: is_numeric($this->value($model, $columns['quantity'] ?? null))
                ? (int) $this->value($model, $columns['quantity'] ?? null)
                : null,
            stockLabel: $this->nullableText($this->value($model, $columns['stock_label'] ?? null)),
            condition: $this->nullableText($this->value($model, $columns['condition'] ?? null)),
            productUrl: $this->productUrl($model, $columns),
            images: $images,
            extra: [],
        );
    }

    /** @return array<int, MediaAsset> */
    private function images(Model $model): array
    {
        $relation = (string) config('facebook-automation.products.relations.images', 'images');
        $items = filled($relation) ? data_get($model, $relation) : null;
        $items = $items instanceof Collection ? $items : collect($items);
        $imageConfig = (array) config('facebook-automation.products.images', []);

        return $items
            ->map(function (mixed $image) use ($imageConfig): ?MediaAsset {
                if (! is_object($image) && ! is_array($image)) {
                    return null;
                }

                return new MediaAsset(
                    id: $this->nullableText(data_get($image, 'id')),
                    path: $this->nullableText(data_get($image, $imageConfig['path_column'] ?? 'path')),
                    url: $this->nullableText(data_get($image, $imageConfig['url_column'] ?? 'url')),
                    disk: (string) ($imageConfig['disk'] ?? 'public'),
                    mimeType: null,
                    primary: (bool) data_get($image, $imageConfig['primary_column'] ?? 'is_primary', false),
                    sort: (int) data_get($image, $imageConfig['sort_column'] ?? 'sort_order', 0),
                );
            })
            ->filter()
            ->sortBy(fn (MediaAsset $asset): string => sprintf('%d-%010d-%s', $asset->primary ? 0 : 1, $asset->sort, $asset->id ?? ''))
            ->values()
            ->all();
    }

    private function productUrl(Model $model, array $columns): ?string
    {
        $urlColumn = $columns['url'] ?? null;

        if (filled($urlColumn)) {
            $url = $this->nullableText($this->value($model, $urlColumn));

            if ($url !== null) {
                return $url;
            }
        }

        $routeName = (string) config('facebook-automation.products.url.route_name', 'products.show');

        if ($routeName === '' || ! Route::has($routeName)) {
            return null;
        }

        $parameter = (string) config('facebook-automation.products.url.route_parameter', 'product');
        $routeKeyColumn = (string) config('facebook-automation.products.url.route_key_column', $model->getRouteKeyName());
        $routeKey = data_get($model, $routeKeyColumn, $model->getRouteKey());

        try {
            return route($routeName, [$parameter => $routeKey]);
        } catch (Throwable) {
            return null;
        }
    }

    private function applyConfiguredScope(Builder $query, string $name): bool
    {
        $scope = config("facebook-automation.products.scopes.{$name}");

        if (! filled($scope)) {
            return false;
        }

        $method = Str::camel((string) $scope);
        $scopeMethod = 'scope' . Str::studly($method);

        if (! method_exists($query->getModel(), $scopeMethod)) {
            return false;
        }

        $query->{$method}();

        return true;
    }

    private function applyBooleanColumnFilter(Builder $query, string $columnKey, string $valuesKey): void
    {
        $column = config("facebook-automation.products.columns.{$columnKey}");

        if (! filled($column)) {
            return;
        }

        $values = (array) config("facebook-automation.products.{$valuesKey}", [true, 1, '1']);
        $query->whereIn($column, $values);
    }

    private function modelClass(): string
    {
        $modelClass = (string) config('facebook-automation.products.model');

        if ($modelClass === '' || ! class_exists($modelClass) || ! is_subclass_of($modelClass, Model::class)) {
            throw new RuntimeException('Configure a valid Eloquent model in facebook-automation.products.model.');
        }

        return $modelClass;
    }

    private function value(Model $model, ?string $path): mixed
    {
        return filled($path) ? data_get($model, $path) : null;
    }

    private function nullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function cleanText(mixed $value): ?string
    {
        $value = $this->nullableText($value);

        if ($value === null) {
            return null;
        }

        return trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?: '');
    }

    private function money(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value)
            ? number_format((float) $value, 2, '.', '')
            : trim((string) $value);
    }
}
