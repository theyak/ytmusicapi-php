<?php

dataset('missing sapisid cookies', [
    'similar cookie name' => [
        'SID=fake-sid; __Secure-3PAPISID-other=dummy',
    ],
    'invalid cookie name' => [
        'SID=fake-sid; bad/name=dummy',
    ],
    'missing equals sign' => [
        'SID=fake-sid; __Secure-3PAPISID',
    ],
]);

test('test_sapisid_from_cookie_missing', function (string $rawCookie) {
    try {
        Ytmusicapi\sapisid_from_cookie($rawCookie);
        test()->fail('Expected KeyError was not thrown.');
    } catch (Exception $exception) {
        expect($exception->getMessage())->toBe('Key Error');
    }
})->with('missing sapisid cookies');