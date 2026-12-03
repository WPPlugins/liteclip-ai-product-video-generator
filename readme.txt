=== LiteClip AI Product Video Generator ===
Contributors: excesspronet
Tags: woocommerce, product video, video slideshow, ai video, video templates
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 2.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Light micro videos from your WooCommerce product images, with templates and no AI costs, attached to each product.

== Description ==

LiteClip AI Product Video Generator makes a light micro video for each WooCommerce product from the images you already have, and attaches it to the product. It works in two ways. Ready-made templates need no AI, no account and no credits. Optional AI videos are made through your own RunwayML account. A 5-second video weighs about 150 to 300 KB, so your site stays small and fast.

= What you get =

* 10 ready-made templates: no AI, no credits, no limit on how many you make
* Ultra light and light file sizes, with every file checked against its size target
* Square, portrait, landscape or vertical. Every video is 5 seconds long and has no sound
* Shows the product name, price, sale badge and an end card, each of which you can turn off
* Attached automatically: in your theme's Product Video section when it has one (XStore), otherwise on the product page
* Nothing downloads until the video is on screen, so product pages load as fast as before
* Optional 5-second AI product videos through your own RunwayML account, as many as you like, made light automatically
* Optional text watermark in the bottom-right corner of the product-page player (off by default)
* A dashboard with a getting-started checklist, video coverage across your shop and a 7-day activity chart
* Video Library with file sizes, status filters, product search, pages, retry, download and shortcode copy
* A video status column, filter and "Make video" link on the WooCommerce Products screen
* Product page options: placement (automatic, below the summary, its own tab or shortcode only), a heading, autoplay, loop and controls
* VideoObject structured data for search engines
* A System Status tab that checks your setup and gives you a report for support

Template videos are made in your browser, which is what lets them work on any host. Use a current version of Chrome, Edge or Safari, over https. Your product images stay on your own site. They are only sent anywhere if you choose the AI option.

= Pro edition (separate purchase) =

Everything listed above works without the Pro edition. [LiteClip AI Product Video Generator Pro](https://excesspronet.com/plugins/ai-product-video-generator/) is a separate plugin, sold and delivered from excesspronet.com, for shops that want more: 50 templates, longer and sharper videos, videos for a whole category at once, six AI providers, an AI prompt writer, your own saved styles, automatic and scheduled videos, logo watermarks and email digests.

= Bundled libraries and their source =

The plugin's own JavaScript and CSS are shipped as written, not minified. Two libraries are bundled with it:

* [Chart.js](https://github.com/chartjs/Chart.js) 4.6.2 (MIT), in `assets/js/chart.umd.min.js`. This is the unmodified minified build that the Chart.js project publishes; its source is at https://github.com/chartjs/Chart.js/tree/v4.6.2/src
* [mp4-muxer](https://github.com/Vanilagy/mp4-muxer) 5.2.2 (MIT), in `assets/vendor/mp4-muxer/mp4-muxer.js`. This is the unmodified, unminified build from the mp4-muxer project; its TypeScript source is at https://github.com/Vanilagy/mp4-muxer

Both are loaded from the plugin's own folder. Nothing is loaded from a CDN.

== External services ==

Template videos are made in your own browser from your own images. They use no external service.

The optional AI videos are made by the **RunwayML** API. The plugin contacts RunwayML only when you choose the AI option and click "Generate video", when you click "Retry" on a failed AI video in the Video Library, while that video is being made (it asks RunwayML whether the video is ready and then downloads it into your Media Library), and when you click "Test connection" on the Settings page. Nothing is sent when the plugin is activated or when an admin page loads.

The plugin does **not** add any tracking, telemetry, or analytics of its own. It does not call home to excesspronet.com.

What is sent to RunwayML:

* One image of the WooCommerce product you chose: a copy of the image file itself or, when no copy of it is under 3 MB, its public address on your site
* The video length (5 seconds) and a picture shape chosen from the image
* Any style prompt you typed, or your default style from Settings
* Your RunwayML API key in the request authorization header

"Test connection" sends only your API key.

Service provider: **RunwayML, Inc.**
Service: RunwayML image-to-video API (Gen-4 Turbo model) at `https://api.dev.runwayml.com/`
Terms of Use: https://runwayml.com/terms-of-use
Privacy Policy: https://runwayml.com/privacy-policy

If you never use the AI option, the plugin contacts no third party. One request can still leave your server: when your product images are stored away from your site (offloaded to a CDN or cloud storage by another plugin), the plugin downloads the image from that address, which is your own media, so that your browser can draw the video.

Your RunwayML API key is stored encrypted in your WordPress database.

== Installation ==

1. Upload the plugin ZIP via Plugins → Add New → Upload Plugin, then activate it.
2. Make sure WooCommerce is installed and active (required).
3. Open Product Videos → Generate Videos, pick a product and a template, and click Make video.
4. For optional AI videos, go to Product Videos → Settings → API Keys and paste your RunwayML API key.

== Frequently Asked Questions ==

= Where does the video appear on the product page? =

Above the add-to-cart area. Page builders such as Elementor or XStore sometimes leave that spot out of their product templates; in that case add the shortcode [aipvg_product_video] where you want the player (or [aipvg_product_video id="123"] for a specific product).

= Does this plugin send my product images to a third-party service? =

Not for template videos: those are made in your browser and your images stay on your site. Only the optional AI videos send the product image to RunwayML, and only when you click Generate video, or Retry on a failed AI video.

= Does it cost money? =

The plugin is free and open-source under GPLv2, and template videos cost nothing to make. If you use the optional AI videos, RunwayML charges for each one at its own prices, billed to your RunwayML account and not through this plugin.

= How long are the videos? =

5 seconds, which suits a product preview that plays on a loop and keeps the file light. You can make as many as you like. The separate Pro edition makes longer ones.

= How long does it take to make a video? =

A template video takes a few seconds in your browser. An AI video usually takes RunwayML 30 to 90 seconds; the plugin checks in the background and attaches the finished video to the product by itself.

= Where is the video stored? =

In your WordPress Media Library, as an MP4, attached to the product. You can also see it on the product edit page. If you delete the plugin, the videos stay in your Media Library.

= I installed this plugin before, when it was called "AI Product Video Generator". What do I do? =

Install this one, then deactivate the earlier copy on the Plugins screen. LiteClip takes over with the same videos and settings, and you can then delete the earlier copy without losing anything.

== Security ==

If you find a vulnerability in this plugin, please do not post it publicly. Report it privately to **security@excesspronet.com** with the plugin version and the steps to reproduce it. We answer within 72 hours. If you cannot reach us, the WordPress.org Plugin Security team takes reports at **plugins@wordpress.org**.

== Screenshots ==

1. Dashboard with 7-day generation activity chart.
2. Generate Videos screen — pick a product and a template, and click Make video.
3. Video Library — preview, manage, and delete generated videos.
4. Settings — configure your AI provider API key and optional watermark.

== Changelog ==

= 2.0.4 =
* Changed: WordPress admin files are loaded only where a background request needs them.
* Updated: the bundled Chart.js library to 4.6.2.

= 2.0.3 =
* Changed: copying existing videos into the theme's Product Video section, and clearing cached product pages after a settings change, now run in the background a few products at a time.
* Changed: the plugin no longer deactivates itself on an unsupported server. It stays idle and says why on the Plugins screen.
* Changed: the storefront player script is now a small file loaded with defer, only on pages that show a video.
* Changed: the Pro banner on the Settings page is gone, and the menu entry is now called About Pro.
* Changed: uploaded videos go through WordPress' own upload handling.
* Changed: the plugin no longer writes the video address under two general-purpose product fields (`_product_video_url`, `_woo_product_video_url`). Its own fields and player are unchanged.
* Fixed: deleting the earlier copy of the plugin reset the template defaults (template, size, shape and the text options) to their starting values.
* Fixed: a shop manager could open Settings but not save them.
* Removed: drawing code that none of the ten templates used.
* Tested with WooCommerce 11.3.

= 2.0.2 =
* Changed: the plugin is now called LiteClip AI Product Video Generator. Your videos and settings stay as they are.
* Changed: if you installed an earlier copy from a zip file, deactivate it after installing this one. You can then delete it without losing your videos or settings.
* Updated: the bundled Chart.js library, from 4.4.0 to 4.6.1.

Version 2.0.1 and earlier are listed in changelog.txt, in the plugin's folder.
