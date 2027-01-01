<?php

use Ytmusicapi\YTMusic;

test('get_mood_playlists', function () {
    $yt = ytmusic();
    $categories = $yt->get_mood_categories();
    $this->expect(count($categories))->toBeGreaterThan(0);

    $cat = array_key_first($categories);
    $this->expect(count($categories[$cat]))->toBeGreaterThan(5);

    $first = $categories[$cat][0];
    $this->expect($first)->toHaveProperties(["title", "params"]);

    $playlists = $yt->get_mood_playlists($first->params);
    $this->expect(count($playlists))->toBeGreaterThan(0);

    $first = $playlists[0];
    $this->expect($first)->toHaveProperties(["title", "playlistId", "thumbnails", "description"]);
});

test('get_explore() - Not authenticated', function () {
    $yt = ytmusic();
    $explore = $yt->get_explore();

    expect(count($explore))->toBe(5);
});

test('get_explore() - Premium User', function () {
    $yt = ytbrowser();
    $explore = $yt->get_explore();

    expect(count($explore))->toBeGreaterThan(5);

    foreach ($explore["new_releases"] as $item) {
        expect($item->audioPlaylistId)->toStartWith("OLA");
    }

    foreach ($explore->top_songs->items ?? [] as $item) {
        expect($item->videoId)->toBeTruthy();
        expect($item->videoType)->toBeTruthy();

        expect($item->views ?? $item->album ?? null)->toBeTruthy();

        if ($podcast = $item->podcast ?? null) {
            expect($podcast->id)->toBeTruthy();
            expect($podcast->name)->toBeTruthy();
        } else {
            expect($item->views ?? $item->album ?? null)->toBeTruthy();
        }
    }

    foreach ($explore["trending"]["items"] as $item) {
        expect($item->videoId)->toBeTruthy();
        foreach ($item->artists as $artist) {
            expect($artist->name)->toBeTruthy();
        }
    }

    foreach ($explore["trending"]["items"] as $item) {
        expect($item->videoId)->toBeTruthy();
    }

    foreach ($explore["top_episodes"] as $item) {
        expect($item->duration)->toBeTruthy();
        expect($item->podcast->id)->toBeTruthy();
        expect($item->podcast->name)->toBeTruthy();
    }
});
