<?php

namespace Fenixthelord\FacebookAutomation\Data;

final readonly class ProductData
{
    /** @param array<int, MediaAsset> $images */
    public function __construct(
        public string $subjectType,
        public string $subjectId,
        public string $name,
        public ?string $sku = null,
        public ?string $category = null,
        public ?string $categoryKey = null,
        public ?string $shortDescription = null,
        public ?string $description = null,
        public ?string $price = null,
        public ?string $oldPrice = null,
        public string $currency = '$',
        public ?int $quantity = null,
        public ?string $stockLabel = null,
        public ?string $condition = null,
        public ?string $productUrl = null,
        public array $images = [],
        public array $extra = [],
    ) {
    }

    public function snapshot(): array
    {
        return [
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
            'name' => $this->name,
            'sku' => $this->sku,
            'category' => $this->category,
            'category_key' => $this->categoryKey,
            'short_description' => $this->shortDescription,
            'description' => $this->description,
            'price' => $this->price,
            'old_price' => $this->oldPrice,
            'currency' => $this->currency,
            'quantity' => $this->quantity,
            'stock_label' => $this->stockLabel,
            'condition' => $this->condition,
            'product_url' => $this->productUrl,
            'images' => array_map(
                static fn (MediaAsset $asset): array => $asset->toArray(),
                $this->images,
            ),
            'extra' => $this->extra,
        ];
    }

    public static function fromSnapshot(array $snapshot): self
    {
        return new self(
            subjectType: (string) ($snapshot['subject_type'] ?? ''),
            subjectId: (string) ($snapshot['subject_id'] ?? ''),
            name: (string) ($snapshot['name'] ?? ''),
            sku: self::nullableString($snapshot['sku'] ?? null),
            category: self::nullableString($snapshot['category'] ?? null),
            categoryKey: self::nullableString($snapshot['category_key'] ?? null),
            shortDescription: self::nullableString($snapshot['short_description'] ?? null),
            description: self::nullableString($snapshot['description'] ?? null),
            price: self::nullableString($snapshot['price'] ?? null),
            oldPrice: self::nullableString($snapshot['old_price'] ?? null),
            currency: (string) ($snapshot['currency'] ?? '$'),
            quantity: isset($snapshot['quantity']) ? (int) $snapshot['quantity'] : null,
            stockLabel: self::nullableString($snapshot['stock_label'] ?? null),
            condition: self::nullableString($snapshot['condition'] ?? null),
            productUrl: self::nullableString($snapshot['product_url'] ?? null),
            images: array_map(
                static fn (array $asset): MediaAsset => MediaAsset::fromArray($asset),
                array_values(array_filter((array) ($snapshot['images'] ?? []), 'is_array')),
            ),
            extra: (array) ($snapshot['extra'] ?? []),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
