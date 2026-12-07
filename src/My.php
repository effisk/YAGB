<?php

/**
 * @brief YAGB, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @copyright AGPL-3.0
 */
declare(strict_types=1);

namespace Dotclear\Plugin\YAGB;

use Dotclear\App;
use Dotclear\Module\MyPlugin;
use Throwable;

/**
 * Module helper and settings.
 */
class My extends MyPlugin
{
    public const DEFAULTS = [
        'css_class'    => 'photo-gallery',  // class of the <ul>
        'heading'      => 'h4',             // heading tag above the gallery, or '' for none
        'thumb_size'   => 's',              // Dotclear thumbnail size used in the grid
        'folder'       => '',               // default media folder
        'max_size'     => 1600,             // longest edge in px before upload, 0 = keep
        'quality'      => 85,               // JPEG quality when resizing (1-100)
        'front_assets' => true,             // load the plugin's grid CSS and lightbox on the blog
        'show_first'   => 0,                // photos shown at first in each gallery, then "View more" (0 = all)
        'focus'        => true,             // crop tall photos around their upper third (classes yagb-focus-N)
    ];

    /** Class prefix of the crop position of tall photos, followed by 0, 5… 35 (percent). */
    public const FOCUS_CLASS = 'yagb-focus-';

    /**
     * Class that crops a photo taller than the 3:2 grid cell around the point one third
     * from its top (where faces usually are), or '' for photos that fit the cell. The
     * position is rounded to 5 %, so a few classes cover every photo.
     */
    public static function focusClass(int $width, int $height): string
    {
        if ($width <= 0 || $height <= 0) {
            return '';
        }
        $r = $height / $width;
        if ($r <= 2 / 3 + 0.01) {
            return '';
        }
        $y = max(0, min(100, (($r / 3 - 1 / 3) / ($r - 2 / 3)) * 100));

        return self::FOCUS_CLASS . (int) (round($y / 5) * 5);
    }

    /**
     * CSS of the crop classes, for galleries with the given class.
     */
    public static function focusCss(string $class): string
    {
        $css = '';
        for ($y = 0; $y <= 35; $y += 5) {
            $css .= 'ul.' . $class . ' img.' . self::FOCUS_CLASS . $y . '{object-position:50% ' . $y . '%}';
        }

        return $css;
    }

    public const HEADINGS = ['h2', 'h3', 'h4', 'h5', 'h6', ''];

    /** Highest value for show_first. */
    public const SHOW_FIRST_MAX = 500;

    /** Size of Dotclear's media_title column. */
    public const TITLE_MAX = 255;

    /**
     * Settings with defaults applied and values checked.
     *
     * @return array{css_class: string, heading: string, thumb_size: string, folder: string, max_size: int, quality: int, front_assets: bool, show_first: int, focus: bool}
     */
    public static function config(): array
    {
        $s = self::settings();
        $c = self::DEFAULTS;

        if ($s->settingExists('css_class')) {
            $v = trim($s->getStr('css_class', false));
            if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $v)) {
                $c['css_class'] = $v;
            }
        }
        if ($s->settingExists('heading') && in_array($v = $s->getStr('heading', false), self::HEADINGS, true)) {
            $c['heading'] = $v;
        }
        if ($s->settingExists('thumb_size') && preg_match('/^[a-z0-9]{1,4}$/', $v = $s->getStr('thumb_size', false))) {
            $c['thumb_size'] = $v;
        }
        if ($s->settingExists('folder')) {
            $c['folder'] = self::cleanFolder($s->getStr('folder', false));
        }
        if ($s->settingExists('max_size')) {
            $v              = $s->getInt('max_size', false);
            $c['max_size']  = $v === 0 ? 0 : max(320, min(10000, $v));
        }
        if ($s->settingExists('quality')) {
            $c['quality'] = max(1, min(100, $s->getInt('quality', false)));
        }
        if ($s->settingExists('front_assets')) {
            $c['front_assets'] = (bool) $s->getBool('front_assets', false);
        }
        if ($s->settingExists('show_first')) {
            $c['show_first'] = max(0, min(self::SHOW_FIRST_MAX, $s->getInt('show_first', false)));
        }
        if ($s->settingExists('focus')) {
            $c['focus'] = (bool) $s->getBool('focus', false);
        }

        return $c;
    }

    /**
     * Most folders listed in the folder suggestions.
     */
    public const FOLDERS_MAX = 2000;

    /**
     * Every folder of the blog's media folder, relative to its root and sorted,
     * read from the disk. The media table only knows folders that contain an
     * indexed file, so folders created by FTP, never opened in the media
     * manager, or holding only subfolders would be missing from it.
     * Hidden folders, symbolic links and Dotclear's own folders are skipped.
     *
     * @return string[]
     */
    public static function mediaFolders(): array
    {
        try {
            if (App::media()->isRootMissing()) {
                return [];
            }
            $root = realpath(App::media()->getRoot());
        } catch (Throwable) {
            return [];
        }
        if ($root === false || !is_dir($root)) {
            return [];
        }

        $skip = [];
        foreach ([App::config()->dotclearRoot(), dirname(App::config()->configPath())] as $path) {
            $real = realpath($path);
            if ($real !== false && $real !== $root && !str_starts_with($root . '/', $real . '/')) {
                $skip[] = $real;
            }
        }

        $folders = [];
        $queue   = [''];
        while ($queue !== [] && count($folders) < self::FOLDERS_MAX) {
            $rel  = array_shift($queue);
            $path = $rel === '' ? $root : $root . '/' . $rel;
            $list = @scandir($path);
            if ($list === false) {
                continue;
            }
            foreach ($list as $name) {
                if ($name === '' || $name[0] === '.') {
                    continue;
                }
                $full = $path . '/' . $name;
                if (is_link($full) || !is_dir($full) || in_array($full, $skip, true)) {
                    continue;
                }
                $child     = $rel === '' ? $name : $rel . '/' . $name;
                $folders[] = $child;
                $queue[]   = $child;
                if (count($folders) >= self::FOLDERS_MAX) {
                    break;
                }
            }
        }

        sort($folders, SORT_NATURAL | SORT_FLAG_CASE);

        return $folders;
    }

    /**
     * A media folder path relative to the media root: no leading/trailing
     * slash, no "." or ".." segments, no hidden segments.
     */
    public static function cleanFolder(string $folder): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $folder)) as $part) {
            $part = trim($part);
            if ($part === '' || $part === '.' || $part === '..' || str_starts_with($part, '.')) {
                continue;
            }
            $parts[] = $part;
        }

        return implode('/', $parts);
    }

    /**
     * A media title that fits the media_title column, cut on a word boundary when
     * possible. With $escape, the length is checked after HTML escaping (as Dotclear
     * stores titles escaped), and an entity is never cut in half.
     */
    public static function fitTitle(string $title, bool $escape = true): string
    {
        $title = trim($title);
        $out   = $escape ? \Dotclear\Helper\Html\Html::escapeHTML($title) : $title;
        if (mb_strlen($out) <= self::TITLE_MAX) {
            return $out;
        }

        $cut = mb_substr($title, 0, self::TITLE_MAX - 1);
        while ($cut !== '') {
            $space = mb_strrpos($cut, ' ');
            $try   = ($space !== false && $space > self::TITLE_MAX / 2 ? mb_substr($cut, 0, $space) : $cut) . '…';
            $out   = $escape ? \Dotclear\Helper\Html\Html::escapeHTML($try) : $try;
            if (mb_strlen($out) <= self::TITLE_MAX) {
                return $out;
            }
            $cut = mb_substr($cut, 0, -10);
        }

        return '';
    }
}
