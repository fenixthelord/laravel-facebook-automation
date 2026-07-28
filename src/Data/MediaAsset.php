<?php

namespace Fenixthelord\FacebookAutomation\Data;

final readonly class MediaAsset
{
    public function __construct(
        public ?string $id = null,
        public ?string $path = null,
        public ?string $url = null,
        public string $disk = 'public',
        public ?string $mimeType = null,
        public bool $primary = false,
        public int $sort = 0,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'path' => $this->path,
            'url' => $this->url,
            'disk' => $this->disk,
            'mime_type' => $this->mimeType,
            'primary' => $this->primary,
            'sort' => $this->sort,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (string) $data['id'] : null,
            path: isset($data['path']) ? (string) $data['path'] : null,
            url: isset($data['url']) ? (string) $data['url'] : null,
            disk: (string) ($data['disk'] ?? 'public'),
            mimeType: isset($data['mime_type']) ? (string) $data['mime_type'] : null,
            primary: (bool) ($data['primary'] ?? false),
            sort: (int) ($data['sort'] ?? 0),
        );
    }
}
