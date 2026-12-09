<?php

declare(strict_types=1);

namespace Sureformation;

use ArrayIterator;
use Closure;
use Countable;
use Generator;
use IteratorAggregate;

/**
 * One page of a list: {"data": [...], "meta": {"next_cursor"}}.
 *
 * foreach over the page itself gives this page only; autoPagingIterator() walks every page
 * by passing meta.next_cursor as cursor.
 *
 * @implements IteratorAggregate<int, SureformationObject>
 */
class Collection implements Countable, IteratorAggregate
{
    /**
     * @param  list<SureformationObject>  $data
     * @param  array<string, mixed>  $meta
     * @param  (Closure(array<string, mixed>): Collection)|null  $fetchPage  Fetches a page for the given query.
     * @param  array<string, mixed>  $query  The query this page was fetched with.
     */
    public function __construct(
        public readonly array $data,
        public readonly array $meta = [],
        private readonly ?Closure $fetchPage = null,
        private readonly array $query = [],
    ) {}

    public function hasMore(): bool
    {
        return $this->nextCursor() !== null;
    }

    public function nextCursor(): ?string
    {
        $cursor = $this->meta['next_cursor'] ?? null;

        return $cursor === null ? null : (string) $cursor;
    }

    public function requestId(): ?string
    {
        return isset($this->meta['request_id']) ? (string) $this->meta['request_id'] : null;
    }

    public function nextPage(): ?self
    {
        if (! $this->hasMore() || $this->nextCursor() === null || $this->fetchPage === null) {
            return null;
        }

        return ($this->fetchPage)(['cursor' => $this->nextCursor()] + $this->query);
    }

    /**
     * Every item on this and the following pages, fetched lazily.
     *
     * @return Generator<int, SureformationObject>
     */
    public function autoPagingIterator(): Generator
    {
        $page = $this;

        while ($page !== null) {
            foreach ($page->data as $item) {
                yield $item;
            }

            $page = $page->nextPage();
        }
    }

    public function count(): int
    {
        return count($this->data);
    }

    /**
     * @return ArrayIterator<int, SureformationObject>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->data);
    }
}
