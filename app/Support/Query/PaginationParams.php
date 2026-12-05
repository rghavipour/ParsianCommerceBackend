<?php

namespace App\Support\Query;

readonly class PaginationParams
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 15,
        public string $sortBy = 'id',
        public string $sortDir = 'desc',
    ) {}
}
