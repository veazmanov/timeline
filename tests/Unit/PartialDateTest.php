<?php

use App\Support\PartialDate;

it('labels dates at each precision', function () {
    expect(PartialDate::parse('1613')->label())->toBe('1613')
        ->and(PartialDate::parse('1613-10')->label())->toBe('Oct 1613')
        ->and(PartialDate::parse('1613-10-30')->label())->toBe('30 Oct 1613');
});

it('turns a period into decimal years from its start to its end', function () {
    $y = PartialDate::parse('1600');
    expect($y->start())->toBe(1600.0)->and($y->end())->toBe(1601.0);

    $m = PartialDate::parse('1600-09');          // 1600 is a leap year: Sept starts on day 244
    expect($m->start())->toEqualWithDelta(1600 + 244 / 366, 1e-9)
        ->and($m->end())->toEqualWithDelta(1600 + 274 / 366, 1e-9);

    $d = PartialDate::parse('1630-11-15');
    expect($d->end() - $d->start())->toEqualWithDelta(1 / 365, 1e-9);
});

it('rejects impossible dates', function (string $s) {
    PartialDate::parse($s);
})->throws(InvalidArgumentException::class)->with(['1601-02-29', '1600-13', '1600-04-31', 'spring 1600', '1600-6-']);

it('accepts 29 February in leap years', function () {
    expect(PartialDate::parse('1600-02-29')->label())->toBe('29 Feb 1600');
});

it('round-trips the ISO-ish form', function () {
    expect(PartialDate::parse('1613-1-3')->iso())->toBe('1613-01-03');
});

it('marks ==highlights== and *italics* in text', function () {
    expect(App\Support\Rich::html('Dear sir, ==the wedding is on the 30th==, *Deo volente*. a == b'))
        ->toBe('Dear sir, <mark>the wedding is on the 30th</mark>, <em>Deo volente</em>. a == b');
});
