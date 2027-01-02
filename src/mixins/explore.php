<?php

namespace Ytmusicapi;

trait Explore
{
    /**
     * Fetch "Moods & Genres" categories from YouTube Music.
     *
     * @return array<string, Category[]> Array of sections and categories.
     */
    public function get_mood_categories()
    {
        $sections = [];
        $response = $this->_send_request('browse', ['browseId' => 'FEmusic_moods_and_genres']);

        foreach (nav($response, join(SINGLE_COLUMN_TAB, SECTION_LIST)) as $section) {
            $title = nav($section, join(GRID, 'header.gridHeaderRenderer', TITLE_TEXT));
            $sections[$title] = [];
            foreach (nav($section, GRID_ITEMS) as $category) {
                $sections[$title][] = (object)[
                    "title" => nav($category, CATEGORY_TITLE),
                    "params" => nav($category, CATEGORY_PARAMS)
                ];
            }
        }
        return $sections;
    }

    /**
     * Retrieve a list of songs, playlists, music videos and / or albums for a given "Moods & Genres" category.
     *
     * @param string $params obtained by `get_mood_categories`
     * @return array keyed with 'title' text and 'contents'
     */
    public function get_moods_genres($params)
    {
        $response = $this->_send_request('browse', [
            'browseId' => 'FEmusic_moods_and_genres_category',
            'params' => $params
        ]);

        $results = nav($response, join(SINGLE_COLUMN_TAB, SECTION_LIST));
        return parse_mixed_content($results);
    }

    /**
     * Retrieve a list of playlists for a given "Moods & Genres" category.
     * This method is provided for backwards compatibility.
     * It returns a list of all playlists found in the output of get_moods_genres.
     *
     * @param string $params obtained by `get_mood_categories`
     * @return PlaylistInfo[] List of playlists
     */
    function get_mood_playlists($params)
    {
        $playlists = [];

        $genres = $this->get_moods_genres($params);
        foreach ($genres as $section) {
            foreach ($section->contents ?? [] as $item) {
                if ($item->playlistId ?? null) {
                    $playlists[] = $item;
                }
            }
        }

        return $playlists;
    }

    /**
     * Get latest explore data from YouTube Music.
     * The Top Songs chart is only returned when authenticated with a premium account.
     *
     * @return array Array containing new album releases, top songs (if authenticated with a premium account), moods & genres, popular episodes, trending tracks, and new music videos.
     */
    public function get_explore()
    {
        $body = ['browseId' => 'FEmusic_explore'];

        $response = $this->_send_request("browse", $body);
        $results = nav($response, [SINGLE_COLUMN_TAB, SECTION_LIST]);

        $explore = [];
        foreach ($results as $result) {
            $browse_id = nav($result, [CAROUSEL, CAROUSEL_TITLE, NAVIGATION_BROWSE_ID], true);
            if ($browse_id === null) {
                continue;
            }

            $contents = nav($result, [CAROUSEL_CONTENTS]);
            switch ($browse_id) {
                case "FEmusic_new_releases_albums":
                    $explore["new_releases"] = parse_content_list($contents, "Ytmusicapi\\parse_album");
                    break;
                case "FEmusic_moods_and_genres":
                    $explore["moods_and_genres"] = array_map(function($genre) {
                        return [
                            "title" => nav($genre, CATEGORY_TITLE),
                            "params" => nav($genre, CATEGORY_PARAMS)
                        ];
                    }, nav($result, [CAROUSEL_CONTENTS]));
                    break;
                case "FEmusic_top_non_music_audio_episodes":
                    $explore["top_episodes"] = parse_content_list($contents, fn ($item) => parse_chart_episode($item), MMRIR);
                    break;
                case "FEmusic_new_releases_videos":
                    $explore["new_videos"] = parse_content_list($contents, fn ($item) => parse_video($item), MTRIR);
                    break;
                default:
                    if (str_starts_with($browse_id, "VLPL")) {
                        $explore["top_songs"] = [
                            "playlist" => $browse_id,
                            "items" => parse_content_list($contents, fn ($item) => parse_chart_song($item), MRLIR)
                        ];
                    } else if (str_starts_with($browse_id, "VLOLA")) {
                        $explore["trending"] = [
                            "playlist" => $browse_id,
                            "items" => parse_content_list($contents, fn ($item) => parse_trending_item($item), MRLIR)
                        ];
                    }
            }
        }

        return $explore;
    }
}
