<?php

use function Ytmusicapi\parse_playlist;
use function Ytmusicapi\parse_content_list;
use function Ytmusicapi\parse_mixed_content;

test('parse_playlist marks a playlist with an editor endpoint as owned', function () {
    $owned_playlist = loadJsonFixture("owned_playlist");
    $playlist = parse_playlist($owned_playlist);
    expect($playlist->owned)->toBeTrue();
});

test('parse_playlist marks a playlist without an editor endpoint as not owned', function () {
    $saved_playlist = loadJsonFixture("owned_playlist");

    $saved_playlist->menu
        ->menuRenderer
        ->items[0]
        ->menuNavigationItemRenderer
        ->navigationEndpoint = (object) [
            'watchPlaylistEndpoint' => (object) [
                'playlistId' => 'PL_family',
            ],
        ];

    $playlist = parse_playlist($saved_playlist);

    expect($playlist->owned)->toBeFalse();
});

// Playlist helper

function playlist_item(object $thumbnail_renderer): object
{
    return (object) [
        'title' => (object) [
            'runs' => [
                (object) [
                    'text' => 'My playlist',
                    'navigationEndpoint' => (object) [
                        'browseEndpoint' => (object) [
                            'browseId' => 'VLPLabc123',
                        ],
                    ],
                ],
            ],
        ],
        'subtitle' => (object) [
            'runs' => [
                (object) ['text' => 'Playlist'],
            ],
        ],
        ...get_object_vars($thumbnail_renderer),
    ];
}

$thumbnail_renderer = (object) [
    'thumbnailRenderer' => (object) [
        'musicThumbnailRenderer' => (object) [
            'thumbnail' => (object) [
                'thumbnails' => [
                    (object) [
                        'url' => 'https://example.com/t.jpg',
                        'width' => 1,
                        'height' => 1,
                    ],
                ],
            ],
        ],
    ],
];

// Parse playlist

describe('parse_playlist', function () use ($thumbnail_renderer) {
    test('parses thumbnails', function () use ($thumbnail_renderer) {
        $parsed = parse_playlist(playlist_item($thumbnail_renderer));

        expect($parsed->playlistId)->toBe('PLabc123')
            ->and($parsed->thumbnails)->toEqual([
                (object) [
                    'url' => 'https://example.com/t.jpg',
                    'width' => 1,
                    'height' => 1,
                ],
            ]);
    });

    test('handles missing thumbnails', function (object $thumbnail_renderer) {
        $parsed = parse_playlist(playlist_item($thumbnail_renderer));

        expect($parsed->playlistId)->toBe('PLabc123')
            ->and($parsed->thumbnails)->toBeNull();
    })->with([
        'absent' => (object) [],
        'empty_renderer' => (object) [
            'thumbnailRenderer' => (object) [],
        ],
        'empty_music_renderer' => (object) [
            'thumbnailRenderer' => (object) [
                'musicThumbnailRenderer' => (object) [],
            ],
        ],
        'empty_thumbnail' => (object) [
            'thumbnailRenderer' => (object) [
                'musicThumbnailRenderer' => (object) [
                    'thumbnail' => (object) [],
                ],
            ],
        ],
    ]);
});

// Parse content list

describe('parse_content_list', function () {
    test('skips mixed renderers', function () {
        $results = [
            (object) [Ytmusicapi\MTRIR => (object) ['id' => 1]],
            (object) [Ytmusicapi\MRLIR => (object) ['id' => 2]],
            (object) [Ytmusicapi\MTRIR => (object) ['id' => 3]],
        ];

        expect(parse_content_list(
            $results,
            fn ($item) => $item->id,
            Ytmusicapi\MTRIR,
        ))->toBe([1, 3]);

        expect(parse_content_list(
            $results,
            fn ($item) => $item->id,
            Ytmusicapi\MRLIR,
        ))->toBe([2]);
    });
});

// Parse mixed content

describe('parse_mixed_content', function () {
    test('does not let unavailable uploads hide other recommendations', function (bool $include_unavailable) {
        $artist_endpoint = (object) [
            'browseEndpoint' => (object) [
                'browseId' => 'UCartist',
                'browseEndpointContextSupportedConfigs' => (object) [
                    'browseEndpointContextMusicConfig' => (object) [
                        'pageType' => 'MUSIC_PAGE_TYPE_ARTIST',
                    ],
                ],
            ],
        ];

        $artist = (object) [
            'title' => (object) [
                'runs' => [
                    (object) [
                        'text' => 'Artist',
                        'navigationEndpoint' => $artist_endpoint,
                    ],
                ],
            ],
            'subtitle' => (object) [],
            'navigationEndpoint' => $artist_endpoint,
        ];

        $song = (object) [
            'title' => (object) [
                'runs' => [(object) ['text' => 'Song']],
            ],
            'subtitle' => (object) [
                'runs' => [(object) ['text' => 'Artist']],
            ],
            'navigationEndpoint' => (object) [
                'watchEndpoint' => (object) [
                    'videoId' => 'video-id',
                ],
            ],
        ];

        $watch_playlist = (object) [
            'title' => (object) [
                'runs' => [(object) ['text' => 'Radio']],
            ],
            'navigationEndpoint' => (object) [
                'watchPlaylistEndpoint' => (object) [
                    'playlistId' => 'RDplaylist',
                ],
            ],
        ];

        $contents = [
            (object) [Ytmusicapi\MTRIR => $artist],
            (object) [Ytmusicapi\MTRIR => $song],
            (object) [Ytmusicapi\MTRIR => $watch_playlist],
        ];

        if ($include_unavailable) {
            // A deleted upload has no title navigation and no outer browse ID.
            $unavailable = clone $artist;
            $unavailable->title = (object) [
                'runs' => [(object) ['text' => 'Anthony M']],
            ];

            // Clone nested objects before modifying them to avoid changing $artist.
            $unavailable->navigationEndpoint = clone $artist_endpoint;
            $unavailable->navigationEndpoint->browseEndpoint = clone $artist_endpoint->browseEndpoint;

            unset($unavailable->navigationEndpoint->browseEndpoint->browseId);

            array_splice($contents, 1, 0, [
                (object) [Ytmusicapi\MTRIR => $unavailable],
            ]);
        }

        $parsed = parse_mixed_content([
            (object) [
                'musicCarouselShelfRenderer' => (object) [
                    'contents' => $contents,
                ],
            ],
        ]);
        $parsed = json_decode(json_encode($parsed));

        expect($parsed)->toEqual([
            (object) [
                'title' => null,
                'contents' => [
                    (object) [
                        'title' => 'Artist',
                        'browseId' => 'UCartist',
                        'subscribers' => null,
                        'thumbnails' => null,
                        'resultType' => 'artist',
                    ],
                    (object) [
                        'title' => 'Song',
                        'videoId' => 'video-id',
                        'playlistId' => null,
                        'thumbnails' => null,
                        'artists' => [
                            (object) [
                                'name' => 'Artist',
                                'id' => null,
                            ],
                        ],
                        'resultType' => 'song',
                    ],
                    (object) [
                        'title' => 'Radio',
                        'playlistId' => 'RDplaylist',
                        'thumbnails' => null,
                        'resultType' => 'watch_playlist',
                    ],
                ],
            ],
        ]);
    })->with([
        'without unavailable upload' => false,
        'with unavailable upload' => true,
    ]);
});