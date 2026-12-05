<?php

use App\Rules\Ruc;

test('valid RUCs are accepted', function (string $ruc) {
    expect(Ruc::isValid($ruc))->toBeTrue();
})->with([
    'persona jurídica' => '20100047218',
    'entidad pública' => '20131312955',
    'persona natural' => '10'.'45678912'.Ruc::checkDigit('1045678912'),
]);

test('invalid RUCs are rejected', function (string $ruc) {
    expect(Ruc::isValid($ruc))->toBeFalse();
})->with([
    'wrong check digit' => '20100047217',
    'invalid prefix' => '30100047218',
    'too short' => '2010004721',
    'too long' => '201000472189',
    'not numeric' => '2010004721A',
    'empty' => '',
]);

test('the check digit follows the modulo 11 algorithm', function () {
    expect(Ruc::checkDigit('2010004721'))->toBe(8)
        ->and(Ruc::checkDigit('2013131295'))->toBe(5);
});
