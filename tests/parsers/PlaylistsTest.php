<?php

use function Ytmusicapi\parse_playlist_header_meta;

function header_meta(array $extra = []): object
{
    $header = [
        'title' => (object) [
            'runs' => [
                (object) ['text' => 'My Playlist'],
            ],
        ],
        'thumbnail' => (object) [
            'musicThumbnailRenderer' => (object) [
                'thumbnail' => (object) [
                    'thumbnails' => [
                        (object) [
                            'url' => 'https://example.com/t.jpg',
                            'width' => 60,
                            'height' => 60,
                        ],
                    ],
                ],
            ],
        ],
    ];

    return (object) array_merge($header, $extra);
}

describe('parse_playlist_header_meta', function () {
    it('handles a missing second subtitle', function () {
        // Some playlists are served without a secondSubtitle at all.
        $parsed = (object) parse_playlist_header_meta(header_meta());

        expect($parsed->title)->toBe('My Playlist')
            ->and($parsed->views)->toBeNull()
            ->and($parsed->duration)->toBeNull()
            ->and($parsed->trackCount)->toBeNull();
    });

    it('parses track count and duration from the second subtitle', function () {
        $parsed = (object) parse_playlist_header_meta(header_meta([
            'secondSubtitle' => (object) [
                'runs' => [
                    (object) ['text' => '101 songs'],
                    (object) ['text' => ' • '],
                    (object) ['text' => '6+ hours'],
                ],
            ],
        ]));

        expect($parsed->trackCount)->toBe(101)
            ->and($parsed->duration)->toBe('6+ hours');
    });
});