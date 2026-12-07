# Changelog

## 1.1 (2026-12-08)

- Tall photos are now cropped with a class instead of an inline style: `yagb-focus-0` to `yagb-focus-35` (the vertical `object-position` in percent, rounded to 5). The plugin adds the matching CSS to pages with a gallery, even when its grid and lightbox are off, so posts keep no `style` attribute.
- New setting **Crop tall photos around their upper third** (Blog → Yet Another Gallery Builder, on by default). Off: no class, tall photos are cropped around their middle.
- Galleries made before 1.1 keep their inline styles and look the same.

## 1.0.5 (2026-11-29)

- New setting **Photos shown at first in each gallery** (Blog → Yet Another Gallery Builder, 0 = all, the default). Longer galleries show that many photos and a **View more** button below them; each click shows the same number again, until all are shown. The lightbox still goes through every photo, and without JavaScript all photos are shown.
- It works whether or not the plugin's grid and lightbox are on (so also with a theme's own gallery styles), and applies to galleries already in posts.
- The button has the class `yagb-more` for theme styling.

## 1.0.4 (2026-11-26)

- Portrait photos fill the whole width of their grid cell, cropped at the top and bottom, and the visible part is centred on the point one third from the top (where faces usually are) instead of the middle. The gallery code gives each such photo its own `object-position`, so this also works with a theme's own grid CSS, as long as it crops with `object-fit: cover`.
- Their thumbnail is the smallest one at least as wide as the chosen size (for "small", the 448 px "medium" instead of a 192 px wide "small"), so they are not blown up and blurred.
- Only new galleries are concerned; galleries already in posts are unchanged.

## 1.0.3 (2026-11-19)

- The grid and lightbox are added to the page head of any page that shows a single entry with a gallery, whatever URL handler the theme uses for it.
- Same features as 1.0.2; the new version number makes the update, and the page-cache refresh that comes with it, run on sites that installed an early 1.0.2 build.

## 1.0.2 (2026-11-19)

- On posts and pages, the grid and lightbox are now added to the page head when the content has a gallery. Themes that print the post content with their own template tag skip the content filters the plugin used, so with a page cache such as Static Cache the cached pages had no grid or lightbox.
- A gallery inserted inside a paragraph (in visual or HTML source mode) no longer ends up nested in it, which left empty paragraphs around it. An empty paragraph is replaced; otherwise the paragraph is split at the cursor.
- Installing or updating the plugin now marks every blog as updated, so page caches such as Static Cache stop serving pages rendered before the plugin was installed, without the grid and lightbox.
- The plugin description says that it was developed with the help of AI.

## 1.0.1 (2026-11-19)

- The media folder suggestions, in the dialog and in the settings, now list every folder of the media folder, read from the disk. They used to show only folders that already contained a file known to the media manager, so empty folders, folders holding only subfolders and folders added by FTP were missing.
- The dialog has a close button (×) at the top right instead of a Cancel button; Esc does the same. As before, photos already uploaded are inserted when it is closed. The Upload and insert button is at the bottom right.

## 1.0 (2026-11-19)

First release.

- **Photo gallery** button in the default editor (visual and source modes; HTML, wiki and Markdown syntax).
- Multi-photo upload to the media manager, with numbered file names, a shared alt-text ending, per-photo descriptions and drag/arrow ordering.
- Photos resized in the browser before upload (configurable), with EXIF orientation applied.
- Upload resumes after a failed photo without sending the others twice.
- Plain-HTML gallery inserted at the cursor. On the blog, an optional responsive grid and an accessible lightbox, added only to pages with a gallery. They are part of the rendered post, so page caches such as Static Cache keep them.
- Photos whose embedded caption is longer than 255 characters no longer fail with "Data too long for column 'media_title'" on MySQL (this also fixes uploads through the media manager).
- Clear help for the media folder: a folder inside the blog's media folder, subfolders separated with a slash, created at the first upload.
- English and French.
