<?php

namespace App\Http\Resources;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LaravelPaginatorWrapperResource
{
    private LengthAwarePaginator $paginator;
    private ?Closure $transformer = null;

    public function __construct($query, int $limit = 25)
    {
        $this->paginator = $query->paginate($limit);
    }

    public function transformItems(Closure $transformer): array
    {
        $this->transformer = $transformer;
        return $this->toArray();
    }

    public function toArray(): array
    {
        $items = $this->paginator->items();
        if ($this->transformer) {
            $items = array_map($this->transformer, $items);
        }

        return [
            'offset' => ($this->paginator->currentPage() - 1) * $this->paginator->perPage(),
            'limit' => $this->paginator->perPage(),
            'count' => $this->paginator->total(),
            'items' => $items,
        ];
    }
}
