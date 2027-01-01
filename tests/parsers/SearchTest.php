<?php

use function Ytmusicapi\parse_search_result;

function flex_result(array $extra = []): object
{
    $result = [
        'flexColumns' => [
            (object) [
                'musicResponsiveListItemFlexColumnRenderer' => (object) [
                    'text' => (object) [
                        'runs' => [
                            (object) ['text' => 'Song Title'],
                        ],
                    ],
                ],
            ],
            (object) [
                'musicResponsiveListItemFlexColumnRenderer' => (object) [
                    'text' => (object) [
                        'runs' => [
                            (object) ['text' => 'Artist'],
                        ],
                    ],
                ],
            ],
        ],
    ];

    return (object) array_merge($result, $extra);
}

describe('parse_search_result availability', function () {
    it('defaults to available', function () {
        $parsed = parse_search_result(flex_result(), 'song', 'Songs');

        expect($parsed->isAvailable)->toBeTrue();
    });

    it('marks greyed-out results as unavailable', function () {
        $parsed = parse_search_result(flex_result([
            'musicItemRendererDisplayPolicy' => 'MUSIC_ITEM_RENDERER_DISPLAY_POLICY_GREY_OUT',
        ]), 'video', 'Videos');

        expect($parsed->isAvailable)->toBeFalse();
    });

    it('keeps other policy values available', function () {
        $parsed = parse_search_result(flex_result([
            'musicItemRendererDisplayPolicy' => 'MUSIC_ITEM_RENDERER_DISPLAY_POLICY_DEFAULT',
        ]), 'song', 'Songs');

        expect($parsed->isAvailable)->toBeTrue();
    });

    it('does not add availability to other result types', function () {
        // isAvailable is only meaningful for playable song/video/episode results.
        $parsed = parse_search_result(flex_result(), 'album', 'Albums');

        expect(property_exists($parsed, 'isAvailable'))->toBeFalse();
    });

    it('marks greyed-out episodes as unavailable', function () {
        $parsed = parse_search_result(flex_result([
            'musicItemRendererDisplayPolicy' => 'MUSIC_ITEM_RENDERER_DISPLAY_POLICY_GREY_OUT',
        ]), 'episode', 'Episodes');

        expect($parsed->isAvailable)->toBeFalse()
            ->and($parsed->videoId)->toBeNull();
    });
});