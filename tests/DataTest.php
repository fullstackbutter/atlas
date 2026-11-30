<?php

use Butter\Atlas\Data;
use Butter\Atlas\Exceptions\AtlasException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// From API Butter's OpenAPI examples for data_countries and data_currencies.
$canada = ['object' => 'country', 'id' => 'CA', 'alpha2' => 'CA', 'alpha3' => 'CAN', 'numeric' => '124', 'name' => 'Canada', 'region' => 'Americas', 'subregion' => 'Northern America', 'currencies' => ['CAD'], 'flag' => '🇨🇦'];
$us = ['object' => 'country', 'id' => 'US', 'alpha2' => 'US', 'alpha3' => 'USA', 'numeric' => '840', 'name' => 'United States', 'region' => 'Americas', 'subregion' => 'Northern America', 'currencies' => ['USD'], 'flag' => '🇺🇸'];
$cad = ['object' => 'currency', 'id' => 'CAD', 'code' => 'CAD', 'numeric' => '124', 'name' => 'Canadian Dollar', 'symbol' => 'CA$', 'narrow_symbol' => '$', 'minor_unit_digits' => 2, 'countries' => ['CA'], 'tender' => true];

it('reads a page of countries, joining listed codes with commas', function () use ($canada) {
    Http::fake(['api.butter.pub/v1/data/countries*' => Http::response(['object' => 'list', 'data' => [$canada], 'has_more' => true, 'next_cursor' => 'Q0E='])]);

    $page = app(Data::class)->countries(['codes' => ['CA', 'US'], 'limit' => 1]);

    expect($page->data)->toBe([$canada])
        ->and($page->hasMore)->toBeTrue()
        ->and($page->nextCursor)->toBe('Q0E=');

    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->url() === 'https://api.butter.pub/v1/data/countries?codes=CA%2CUS&limit=1'
        && $request->hasHeader('Authorization', 'Bearer abk_test_'.str_repeat('a', 64)));
});

it('sends tender as the words true and false, which is all the API accepts', function () use ($cad) {
    Http::fake(['api.butter.pub/v1/data/currencies*' => Http::response(['object' => 'list', 'data' => [$cad], 'has_more' => false, 'next_cursor' => null])]);

    $data = app(Data::class);
    $data->currencies(['tender' => false, 'country' => 'CA']);
    $page = $data->currencies(['tender' => true]);

    expect($page->data)->toBe([$cad])->and($page->hasMore)->toBeFalse()->and($page->nextCursor)->toBeNull();
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.butter.pub/v1/data/currencies?tender=false&country=CA');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.butter.pub/v1/data/currencies?tender=true');
});

it('follows cursors with the same filters until the last page', function () use ($canada, $us) {
    Http::fakeSequence('api.butter.pub/v1/data/countries*')
        ->push(['object' => 'list', 'data' => [$canada], 'has_more' => true, 'next_cursor' => 'Q0E='])
        ->push(['object' => 'list', 'data' => [$us], 'has_more' => false, 'next_cursor' => null]);

    $countries = app(Data::class)->allCountries(['region' => 'Northern America'])->all();

    expect(array_column($countries, 'id'))->toBe(['CA', 'US']);

    $urls = Http::recorded()->map(fn (array $pair) => $pair[0]->url())->all();
    expect($urls)->toBe([
        'https://api.butter.pub/v1/data/countries?region=Northern%20America&limit=250',
        'https://api.butter.pub/v1/data/countries?region=Northern%20America&limit=250&cursor=Q0E%3D',
    ]);
});

it('fetches nothing until the lazy list is iterated', function () {
    Http::fake();

    app(Data::class)->allCurrencies();

    Http::assertNothingSent();
});

it('throws the problem when a live key is used during preview', function () {
    Http::fake(['api.butter.pub/v1/data/countries*' => Http::response(problem(403, 'test_keys_only', 'This operation is free during preview and accepts abk_test_ keys only.'), 403)]);

    expect(fn () => app(Data::class)->countries())
        ->toThrow(AtlasException::class, 'API Butter 403 test_keys_only');
});

it('throws a readable error when the response is not problem details', function () {
    Http::fake(['api.butter.pub/v1/data/countries*' => Http::response('<html>Bad gateway</html>', 502, ['Request-Id' => 'req_x'])]);

    try {
        app(Data::class)->countries();
        $this->fail('Expected an AtlasException.');
    } catch (AtlasException $e) {
        expect($e->problem->status)->toBe(502)
            ->and($e->problem->code)->toBe('http_error')
            ->and($e->problem->requestId)->toBe('req_x');
    }
});
