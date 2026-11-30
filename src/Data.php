<?php

namespace Butter\Atlas;

use Butter\Atlas\Exceptions\AtlasException;
use Illuminate\Support\LazyCollection;

/**
 * API Butter's reference data: GET /v1/data/countries and GET /v1/data/currencies (CLDR-sourced).
 * Free during preview, and only with abk_test_ keys that allow data.countries / data.currencies.
 *
 * Filters are passed through as query parameters. Lists (codes) are joined with commas and
 * booleans (tender) are sent as true/false, as the API expects.
 */
final class Data
{
    public function __construct(private readonly Connection $connection) {}

    /**
     * One page of countries in alpha-2 order.
     *
     * @param  array{limit?: int, cursor?: string, region?: string, currency?: string, q?: string, codes?: string|list<string>}  $filters
     *
     * @throws AtlasException
     */
    public function countries(array $filters = []): Page
    {
        return $this->page('data/countries', $filters);
    }

    /**
     * One page of currencies in code order.
     *
     * @param  array{limit?: int, cursor?: string, country?: string, tender?: bool, q?: string, codes?: string|list<string>}  $filters
     *
     * @throws AtlasException
     */
    public function currencies(array $filters = []): Page
    {
        return $this->page('data/currencies', $filters);
    }

    /**
     * Every matching country, fetching pages of 250 (or the given limit) as you iterate.
     *
     * @param  array{limit?: int, region?: string, currency?: string, q?: string, codes?: string|list<string>}  $filters
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function allCountries(array $filters = []): LazyCollection
    {
        return $this->all('data/countries', $filters);
    }

    /**
     * Every matching currency, fetching pages of 250 (or the given limit) as you iterate.
     *
     * @param  array{limit?: int, country?: string, tender?: bool, q?: string, codes?: string|list<string>}  $filters
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function allCurrencies(array $filters = []): LazyCollection
    {
        return $this->all('data/currencies', $filters);
    }

    /** @param array<string, mixed> $filters */
    private function page(string $path, array $filters): Page
    {
        $query = array_map(fn (mixed $value): mixed => match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => implode(',', array_filter($value, is_string(...))),
            default => $value,
        }, $filters);

        return Page::fromResponse($this->connection->successful($this->connection->request()->get($path, $query)));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LazyCollection<int, array<string, mixed>>
     */
    private function all(string $path, array $filters): LazyCollection
    {
        return LazyCollection::make(function () use ($path, $filters) {
            $filters += ['limit' => 250];

            do {
                $page = $this->page($path, $filters);

                yield from $page->data;

                $filters['cursor'] = $page->nextCursor;
            } while ($page->hasMore && $page->nextCursor !== null);
        })->values();
    }
}
