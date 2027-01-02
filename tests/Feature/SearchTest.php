<?php

use Ytmusicapi\YTMusic;
use function Ytmusicapi\all;

test('Search should throw exceptions ', function () {
    $yt = ytmusic();

    $query = "have fun storming the castle";

    expect(fn () => $yt->search($query, "song"))->toThrow(\Exception::class);
    expect(fn () => $yt->search($query, scope: "upload"))->toThrow(\Exception::class);
    expect(fn () => $yt->search($query, scope: "uploads", filter: "songs"))->toThrow(\Exception::class);
    expect(fn () => $yt->search($query, scope: "library", filter: "community_playlists"))->toThrow(\Exception::class);
});

test('Search should allow filter', function () {
    $yt = ytmusic();

    $songs = $yt->search("Let It Be", "songs", limit: 50);
    expect($songs)->toBeArray();
    foreach ($songs as $song) {
        expect($song->resultType)->toBe("song");
    }
});

test('Search with filter playlists has special handling', function () {
    $yt = ytmusic();

    $playlists = $yt->search("Toy Story", "playlists");
    expect($playlists)->toBeArray();
    foreach ($playlists as $playlist) {
        expect($playlist->resultType)->toBe("playlist");
    }
});

test('Search top result video', function () {
    $yt = ytmusic();

    $results = $yt->search("Fuel Eminem");
    expect($results[0]->category)->toBe("Top result");

    // May return either song or video as top result. Allow either.
    expect($results[0]->resultType)->toBeIn(["video", "song"]);
    expect($results[0]->videoId)->toBeIn(["t5H_CewqpKA", "UrCcDPTyWms"]);
    expect($results[0]->artists)->toMatchArray([
        (object)["name" => "Eminem", "id" => "UCedvOgsKFzcK3hA5taf3KoQ"],
        (object)["name" => "JID", "id" => "UCRlGNubLJBgW9VRCuiUnuYw"]]
    );
});

test('search_top_result_playlist', function () {
    $yt = ytmusic();

    $results = $yt->search('intitle:"grace OST" playlist');

    expect($results[0]->category)->toBe('Top result')
        ->and($results[0]->resultType)->toBe('playlist')
        ->and($results[0]->playlistId)->toStartWith('PL')
        ->and($results[0]->author)->not->toBeEmpty();
});

test('Search uploads', function () {
    $yt = ytbrowser();
    $songs = $yt->search("Almost There", null, "uploads");

    // Probably empty, but at least it's an array
    expect($songs)->toBeArray();
});

// This function doesn't really work for library search.
test('Search library', function () {
    $yt = ytbrowser();
    $songs = $yt->search("Almost There", null, "library");
    expect($songs)->toBeArray();
});

test('No search results should return empty array', function () {
    $return = (object)['context' => []];

    $yt = Mockery::mock(YTMusic::class)->makePartial();
    $yt->shouldReceive("_send_request")->andReturn($return);

    /** @var Ytmusicapi\YTMusic $yt */
    $songs = $yt->search("Should throw");
    expect($songs)->toBeArray();
    expect($songs)->toBeEmpty();
});

test('get_search_suggestions()', function () {
    $yt = ytmusic();

    $suggestions = $yt->get_search_suggestions("Monekes");
    expect($suggestions)->toBeArray();
    expect($suggestions[0])->toBe("monkees");
});

dataset('album artist searches', [
    'eminem relapse' => [
        'eminem relapse',
        (object) [
            'title' => 'Relapse',
            'artists' => [(object) [
                'name' => 'Eminem',
                'id' => 'UCedvOgsKFzcK3hA5taf3KoQ',
            ]],
            'type' => 'Album',
            'resultType' => 'album',
        ],
    ],
    'Seven Martin Garrix' => [
        'Seven Martin Garrix',
        (object) [
            'title' => 'Seven',
            'artists' => [(object) [
                'name' => 'Martin Garrix',
                'id' => 'UCqJnSdHjKtfsrHi9aI-9d3g',
            ]],
        ],
    ],
    'Madeon The City' => [
        'Madeon The City',
        (object) [
            'title' => 'The City',
            'artists' => [(object) [
                'name' => 'Madeon',
                'id' => 'UC9TynkEiIsDxKjtDZKmiUvw',
            ]],
            'type' => 'EP',
            'resultType' => 'album',
        ],
    ],
]);

test('search_album_artists', function (string $query, object $expected) {
    $yt = ytmusic();

    $results = $yt->search($query, filter: 'albums');

    $found = false;

    foreach ($results as $result) {
        $matches = true;

        foreach (get_object_vars($expected) as $key => $value) {
            if (! property_exists($result, $key) || $result->$key != $value) {
                $matches = false;
                break;
            }
        }

        if ($matches) {
            $found = true;
            break;
        }
    }

    expect($found)->toBeTrue();
})->with('album artist searches');

test('test_search_filters', function () {
    $query = 'hip hop playlist';
    $podcastQuery = 'hip hop';

    $yt = ytbrowser();

    $results = $yt->search($query, filter: 'songs');

    expect(count($results))->toBeGreaterThan(10);
    expect(all($results, fn ($item) => $item->views !== ''))->toBeTrue();
    expect(all($results, fn ($item) => count($item->artists) > 0))->toBeTrue();
    expect(all($results, fn ($item) => $item->resultType === 'song'))->toBeTrue();

    $results = $yt->search($query, filter: 'videos');

    expect(count($results))->toBeGreaterThan(10);
    expect(all(
        $results,
        fn ($item) => $item->videoType === 'MUSIC_VIDEO_TYPE_PODCAST_EPISODE'
            || $item->views !== ''
    ))->toBeTrue(); // Video results include podcast episodes, which can't track views.
    expect(all($results, fn ($item) => $item->resultType === 'video'))->toBeTrue();

    $results = $yt->search($query, filter: 'albums', limit: 40);

    expect(count($results))->toBeGreaterThan(20);
    expect(all($results, fn ($item) => $item->resultType === 'album'))->toBeTrue();

    $results = $yt->search('armen van buren', filter: 'artists', ignore_spelling: true);

    // Without ignore_spelling the query is corrected to "armin van buuren",
    // matching far more artists.
    expect(count($results))->toBeLessThan(
        count($yt->search('armen van buren', filter: 'artists'))
    );
    expect(all($results, fn ($item) => $item->resultType === 'artist'))->toBeTrue();

    $results = $yt->search('classical music', filter: 'playlists');

    expect(count($results))->toBeGreaterThan(10);
    expect(all($results, fn ($item) => $item->resultType === 'playlist'))->toBeTrue();

    $results = $yt->search('clasical music', filter: 'playlists', ignore_spelling: true);

    expect(count($results))->toBeGreaterThan(10);

    $results = $yt->search('clasic rock', filter: 'community_playlists', ignore_spelling: true);

    expect(count($results))->toBeGreaterThan(10);
    expect(all($results, fn ($item) => $item->resultType === 'playlist'))->toBeTrue();

    $results = $yt->search('hip hop', filter: 'featured_playlists');

    expect(count($results))->toBeGreaterThan(10);
    expect(all($results, fn ($item) => $item->resultType === 'playlist'))->toBeTrue();

    $results = $yt->search('some user', filter: 'profiles');

    expect(count($results))->toBeGreaterThan(10);
    expect(all($results, fn ($item) => $item->resultType === 'profile'))->toBeTrue();

    $results = $yt->search($podcastQuery, filter: 'podcasts');

    expect(count($results))->toBeGreaterThan(5);
    expect(all($results, fn ($item) => $item->resultType === 'podcast'))->toBeTrue();

    $results = $yt->search($query, filter: 'episodes');

    expect(count($results))->toBeGreaterThanOrEqual(3);
    expect(all($results, fn ($item) => $item->resultType === 'episode'))->toBeTrue();
});


test('test_search_playlist_return_correct_item_count', function () {
    $yt = ytmusic();

    $results = $yt->search(query: 'Best Phonk music', filter: 'community_playlists');

    expect(all($results, fn ($item) => $item->itemCount === null))->toBeTrue();

    $results = $yt->search(query: 'Best Phonk music', filter: 'featured_playlists');

    // Chart playlists are also featured, but YTM doesn't show an item count for them.
    $playlists = array_values(array_filter(
        $results,
        fn ($item) => $item->author === 'YouTube Music'
    ));

    expect(count($playlists))->toBeGreaterThan(5);
    expect(all($playlists, fn ($item) => is_int($item->itemCount)))->toBeTrue();
});