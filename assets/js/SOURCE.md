# Bundled third-party JavaScript: where the source is

WordPress.org plugin guideline 4 ("Code must be (mostly) human readable") asks that the source of
any minified or built file shipped in a plugin be available. Two libraries are bundled. Both are
loaded from the plugin's own folder, never from a CDN (guideline 8).

## assets/js/chart.umd.min.js

- **Library:** Chart.js
- **Version:** 4.6.2
- **License:** MIT
- **Source repository:** https://github.com/chartjs/Chart.js
- **Source for this exact version:** https://github.com/chartjs/Chart.js/tree/v4.6.2/src
- **The same version as one readable file:** https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.js
- The minified file is the unmodified build that the Chart.js project publishes.

## assets/vendor/mp4-muxer/mp4-muxer.js

- **Library:** mp4-muxer
- **Version:** 5.2.2
- **License:** MIT (see `assets/vendor/mp4-muxer/LICENSE`)
- **Source repository (TypeScript):** https://github.com/Vanilagy/mp4-muxer
- The file is the unmodified, unminified build that the mp4-muxer project publishes.
