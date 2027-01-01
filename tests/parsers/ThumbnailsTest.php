<?php

use function Ytmusicapi\parse_album;
use function Ytmusicapi\parse_related_artist;
use function Ytmusicapi\parse_single;
use function Ytmusicapi\parse_song;
use function Ytmusicapi\parse_watch_playlist;
use function Ytmusicapi\parse_chart_playlist;
use function Ytmusicapi\parse_albums;
use function Ytmusicapi\parse_playlist_header_meta;
use function Ytmusicapi\parse_base_header;
use function Ytmusicapi\parse_podcast;
use function Ytmusicapi\parse_watch_track;

function title(
    string $text = 'Title',
    ?string $browse_id = null,
    ?string $video_id = null,
): object {
    $run = ['text' => $text];

    if ($browse_id) {
        $run['navigationEndpoint'] = (object) [
            'browseEndpoint' => (object) ['browseId' => $browse_id],
        ];
    }

    if ($video_id) {
        $run['navigationEndpoint'] = (object) [
            'watchEndpoint' => (object) ['videoId' => $video_id],
        ];
    }

    return (object) [
        'title' => (object) [
            'runs' => [(object) $run],
        ],
    ];
}

function subtitle(string ...$texts): object
{
    return (object) [
        'subtitle' => (object) [
            'runs' => array_map(
                fn (string $text) => (object) ['text' => $text],
                $texts,
            ),
        ],
    ];
}

describe('parsers tolerate missing thumbnails', function () {
    it('handles items without thumbnail data', function (callable $parse_func, object $item) {
        $parsed = $parse_func($item);

        if (is_array($parsed)) {
            expect($parsed['thumbnails'])->toBeNull();
        } else {
            expect($parsed->thumbnails)->toBeNull();
        }
    })->with([
        'album' => [
            parse_album(...),
            (object) [
                ...get_object_vars(title(browse_id: 'MPREb_1')),
                ...get_object_vars(subtitle('Album', ' • ', '2024')),
            ],
        ],

        'single' => [
            parse_single(...),
            (object) [
                ...get_object_vars(title(browse_id: 'MPREb_1')),
                ...get_object_vars(subtitle('2024')),
            ],
        ],

        'song' => [
            parse_song(...),
            (object) [
                ...get_object_vars(title()),
                ...get_object_vars(subtitle('Artist')),
                'navigationEndpoint' => (object) [
                    'watchEndpoint' => (object) [
                        'videoId' => 'videoId1',
                    ],
                ],
            ],
        ],

        'related artist' => [
            parse_related_artist(...),
            (object) [
                ...get_object_vars(title(browse_id: 'UC_1')),
                ...get_object_vars(subtitle('1M subscribers')),
            ],
        ],

        'watch playlist' => [
            parse_watch_playlist(...),
            (object) [
                ...get_object_vars(title()),
                'navigationEndpoint' => (object) [
                    'watchPlaylistEndpoint' => (object) [
                        'playlistId' => 'RD1',
                    ],
                ],
            ],
        ],

        'chart playlist' => [
            parse_chart_playlist(...),
            title(browse_id: 'VLPL1'),
        ],

        'podcast' => [
            parse_podcast(...),
            (object) [
                ...get_object_vars(title(browse_id: 'MPSP1')),
                ...get_object_vars(subtitle('Channel')),
            ],
        ],

        'podcast base header' => [
            parse_base_header(...),
            (object) [
                ...get_object_vars(title()),
                'straplineTextOne' => (object) [],
            ],
        ],

        'playlist header meta' => [
            parse_playlist_header_meta(...),
            (object) [
                ...get_object_vars(title()),
                'secondSubtitle' => (object) [],
            ],
        ],
    ]);
});

it('handles missing thumbnails in library albums', function () {
    $item = (object) [
        'musicTwoRowItemRenderer' => (object) [
            ...get_object_vars(title(browse_id: 'MPREb_1')),
            'subtitle' => (object) [],
        ],
    ];

    $parsed = parse_albums([$item]);

    expect($parsed[0]->thumbnails)->toBeNull();
});

it('handles missing thumbnails in watch tracks', function () {
    $track = (object) [
        'videoId' => 'videoId1',
        ...get_object_vars(title()),
        'menu' => (object) [
            'menuRenderer' => (object) [
                'items' => [],
            ],
        ],
        'longBylineText' => (object) [
            'runs' => [
                (object) ['text' => 'Artist'],
            ],
        ],
    ];

    $parsed = parse_watch_track($track);

    expect($parsed->thumbnail)->toBeNull();
});
