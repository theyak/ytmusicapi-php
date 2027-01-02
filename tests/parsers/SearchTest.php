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

dataset('search suggestions layouts', [
    'suggestions_section' => loadJsonFixture("search_suggestions_section"),
    // 'music_shelf' => loadJsonFixture("search_suggestions_shelf"),
]);

test('test_layouts', function ($response) {
    $suggestions = Ytmusicapi\parse_search_suggestions($response, detailed_runs: false);
    expect($suggestions)->toEqual(['faded', 'faded remix']);

    $detailed = Ytmusicapi\parse_search_suggestions($response, detailed_runs: true);

    $map = array_map(fn ($item) => $item->fromHistory, $detailed);
    expect($map)->toEqual([true, false]);

    $map = array_map(fn ($item) => $item->feedbackToken, $detailed);
    expect($map)->toEqual(['token', null]);
})->with('search suggestions layouts');


dataset('empty search suggestions', [
    'no_contents' => [(object) []],
    'empty_contents' => [(object) ['contents' => []]],
    'empty_section' => loadJsonFixture("search_suggestions_empty_section"),
]);

test('test_no_suggestions', function ($response) {
    expect(Ytmusicapi\parse_search_suggestions($response, detailed_runs: true))
        ->toBe([]);
})->with('empty search suggestions');