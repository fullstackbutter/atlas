<?php

use Butter\Atlas\Connection;
use Butter\Atlas\Data;
use Butter\Atlas\Pdf;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('uses the configured host, trimming a trailing slash', function () {
    config(['atlas.url' => 'http://apibutter.test/']);
    Http::fake(['apibutter.test/v1/pdf/validate' => Http::response(['valid' => true])]);

    app(Pdf::class)->validate(['html' => '<p>x</p>']);

    Http::assertSent(fn (Request $request) => $request->url() === 'http://apibutter.test/v1/pdf/validate');
});

it('sends no Authorization header without a key', function () {
    config(['atlas.key' => null]);
    Http::fake(['api.butter.pub/v1/pdf/validate' => Http::response(['valid' => true])]);

    app(Pdf::class)->validate(['html' => '<p>x</p>']);

    Http::assertSent(fn (Request $request) => ! $request->hasHeader('Authorization'));
});

it('lets a client be built with another key without touching config', function () {
    Http::fake(['api.butter.pub/v1/data/currencies*' => Http::response(['object' => 'list', 'data' => [], 'has_more' => false, 'next_cursor' => null])]);
    $key = 'abk_test_'.str_repeat('b', 64);

    (new Data(new Connection(app(Factory::class), $key)))->currencies();

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', "Bearer {$key}"));
});
