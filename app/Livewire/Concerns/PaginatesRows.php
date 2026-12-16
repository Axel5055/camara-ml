<?php

namespace App\Livewire\Concerns;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Pagination for reports whose rows are computed in PHP. The component must also use Livewire's WithPagination.
 */
trait PaginatesRows
{
    public const PER_PAGE_OPTIONS = [10, 25, 50];

    public int $perPage = 10;

    /**
     * The current page of the rows. A page past the end (after filtering) falls back to the last one.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    protected function paginateRows(array $rows): LengthAwarePaginator
    {
        $perPage = in_array($this->perPage, self::PER_PAGE_OPTIONS, true) ? $this->perPage : self::PER_PAGE_OPTIONS[0];
        $page = max(1, min((int) $this->getPage(), (int) ceil(count($rows) / $perPage)));

        if ($page !== (int) $this->getPage()) {
            $this->setPage($page);
        }

        return new LengthAwarePaginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page);
    }
}
