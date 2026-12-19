<?php

namespace bloolab\blootrue;

/**
 * The frozen public embed, the same one the pasted snippet, the WordPress
 * plugin and the other platform apps print. This class only USES the
 * addresses; it never moves one.
 *
 *   reviews      <div class="blootrue-widget-{id}">      + /api/widgets/platform.js (once per page)
 *   showcase     <div class="blootrue-showcase-{id}">    + /api/showcase/embed/{id}/loader.js
 *   photo-quote  <div class="blootrue-photo-quote-{id}"> + /api/photo-quote/embed/{id}/loader.js
 *
 * Only an id matching [A-Za-z0-9_-]{6,40} ever reaches the page, escaped.
 */
final class Embed
{
    public const API = 'https://api.blootrue.com';

    private const ID = '([A-Za-z0-9_-]{6,40})';

    /** A widget id or a whole embed code -> ['type' => ..., 'id' => ...], or null. */
    public static function parse(string $input): ?array
    {
        $v = trim($input);
        if ($v === '') {
            return null;
        }
        if (preg_match('~blootrue-(widget|showcase|photo-quote|video-reviews)-' . self::ID . '~', $v, $m)) {
            return ['type' => $m[1], 'id' => $m[2]];
        }
        if (preg_match('~/api/(showcase|photo-quote|video-reviews)/embed/' . self::ID . '/~', $v, $m)) {
            return ['type' => $m[1], 'id' => $m[2]];
        }
        if (preg_match('~/api/widgets/embed/' . self::ID . '/~', $v, $m)) {
            return ['type' => 'widget', 'id' => $m[1]];
        }
        if (preg_match('~^' . self::ID . '$~', $v)) {
            return ['type' => 'widget', 'id' => $v];
        }
        return null;
    }

    /** The mount element for a parsed widget. */
    public static function mount(array $w): string
    {
        return '<div class="blootrue-' . htmlspecialchars($w['type'], ENT_QUOTES, 'UTF-8') . '-' . htmlspecialchars($w['id'], ENT_QUOTES, 'UTF-8') . '"></div>';
    }

    /** The loader that renders it: platform.js for reviews (shared by every widget on the page), a per-id loader otherwise. */
    public static function loader(array $w): string
    {
        if ($w['type'] === 'widget') {
            return self::API . '/api/widgets/platform.js';
        }
        return self::API . '/api/' . $w['type'] . '/embed/' . rawurlencode($w['id']) . '/loader.js';
    }

    /** What the field stores: the plain id for a reviews widget, the mount class otherwise. parse() reads both. */
    public static function canonical(array $w): string
    {
        return $w['type'] === 'widget' ? $w['id'] : 'blootrue-' . $w['type'] . '-' . $w['id'];
    }
}
