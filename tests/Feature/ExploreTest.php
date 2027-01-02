<?php

use Ytmusicapi\YTMusic;

test('get_mood_playlists', function () {
    $yt = ytmusic();
    $categories = $yt->get_mood_categories();
    $this->expect(count($categories))->toBeGreaterThan(0);

    foreach ($categories as $sectionCategories) {
        expect($sectionCategories)->not->toBeEmpty();

        // Limit to 3 categories otherwise test takes forever:
        for ($i = 0; $i < 3; $i++) {
            $cat = $sectionCategories[$i];
            $playlists = $yt->get_mood_playlists($cat->params);
            expect($playlists)->not->toBeEmpty();
        }
    }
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
