<?php
/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;

$free_features = array(
	__( '10 templates that make 5-second videos from your product images, with no AI and no credits', 'liteclip-ai-product-video-generator' ),
	__( 'Ultra light and light file sizes, in four shapes', 'liteclip-ai-product-video-generator' ),
	__( 'As many videos as you like, one product at a time', 'liteclip-ai-product-video-generator' ),
	__( 'Optional 5-second AI videos through your own RunwayML account', 'liteclip-ai-product-video-generator' ),
	__( 'Optional text watermark', 'liteclip-ai-product-video-generator' ),
	__( 'Automatic attachment to WooCommerce product pages', 'liteclip-ai-product-video-generator' ),
	__( 'Dashboard with a setup checklist, video coverage and a 7-day activity chart', 'liteclip-ai-product-video-generator' ),
	__( 'Ready-made video styles and a default style', 'liteclip-ai-product-video-generator' ),
	__( 'Video Library with filters, search, retry and download', 'liteclip-ai-product-video-generator' ),
	__( 'Video status column and filter on the Products screen', 'liteclip-ai-product-video-generator' ),
	__( 'Product page placement, player options and search engine data', 'liteclip-ai-product-video-generator' ),
	__( 'System status checks', 'liteclip-ai-product-video-generator' ),
);

$pro_features = array(
	__( 'All 50 templates, up from 10, in nine styles', 'liteclip-ai-product-video-generator' ),
	__( 'Template videos up to 15 seconds, and a sharper 720 px size', 'liteclip-ai-product-video-generator' ),
	__( 'Make template videos for a whole category at once, each with its own template if you like', 'liteclip-ai-product-video-generator' ),
	__( 'Longer AI videos: 10, 15, 20, 25, and 30 seconds', 'liteclip-ai-product-video-generator' ),
	__( 'Six AI providers — RunwayML, Kling AI, fal.ai, Replicate, OpenRouter and Alibaba Cloud Model Studio — with hundreds of video models', 'liteclip-ai-product-video-generator' ),
	__( 'AI prompt writer — drafts each video prompt from the product\'s details with OpenAI, Claude, DeepSeek, OpenRouter or Qwen', 'liteclip-ai-product-video-generator' ),
	__( 'Bulk AI generation across many products at once: add a whole category, or every product still without a video', 'liteclip-ai-product-video-generator' ),
	__( 'Bulk and automatic template videos made on your server in the background, when it can run ffmpeg', 'liteclip-ai-product-video-generator' ),
	__( 'Save your own video styles and reuse them', 'liteclip-ai-product-video-generator' ),
	__( 'Email digests when videos finish or fail', 'liteclip-ai-product-video-generator' ),
	__( '9-position watermark grid, logo watermarks, and burning the mark into the video file', 'liteclip-ai-product-video-generator' ),
	__( 'Make videos automatically when a product is published or its images change', 'liteclip-ai-product-video-generator' ),
	__( 'Per-product custom AI prompts', 'liteclip-ai-product-video-generator' ),
	__( 'AI videos scheduled for a date and time', 'liteclip-ai-product-video-generator' ),
	__( 'Detailed error log with filters and CSV export', 'liteclip-ai-product-video-generator' ),
);
?>
<div class="aipvg-wrap">
	<header class="aipvg-page-header aipvg-page-header--upgrade">
		<div class="aipvg-page-header__icon"><span class="dashicons dashicons-star-filled"></span></div>
		<div>
			<h1 class="aipvg-page-header__title"><?php esc_html_e( 'Upgrade to LiteClip AI Product Video Generator Pro', 'liteclip-ai-product-video-generator' ); ?></h1>
			<p class="aipvg-page-header__subtitle"><?php esc_html_e( 'A separate plugin with more templates, longer videos, bulk making and more AI providers.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
		<div class="aipvg-page-header__cta"></div>
	</header>

	<div class="aipvg-upgrade-grid">
		<div class="aipvg-card aipvg-upgrade-features">
			<h2><?php esc_html_e( 'What this plugin does', 'liteclip-ai-product-video-generator' ); ?></h2>
			<ul>
				<?php foreach ( $free_features as $f ) : ?>
					<li><span class="dashicons dashicons-yes-alt"></span> <?php echo esc_html( $f ); ?></li>
				<?php endforeach; ?>
			</ul>
			<h2 style="margin-top:24px;"><?php esc_html_e( 'What Pro adds', 'liteclip-ai-product-video-generator' ); ?></h2>
			<ul>
				<?php foreach ( $pro_features as $f ) : ?>
					<li><span class="dashicons dashicons-star-filled" style="color:#d6aa00;"></span> <?php echo esc_html( $f ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="aipvg-card aipvg-upgrade-cta">
			<h2><?php esc_html_e( 'Get Pro', 'liteclip-ai-product-video-generator' ); ?></h2>
			<p><?php esc_html_e( 'Licensed and delivered through Excess Pro Net LLC.', 'liteclip-ai-product-video-generator' ); ?></p>
			<a class="aipvg-button aipvg-button--primary aipvg-button--xl" href="<?php echo esc_url( AIPVG_FREE_UPGRADE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See pricing →', 'liteclip-ai-product-video-generator' ); ?></a>
			<p style="margin-top:12px;font-size:12px;color:#6b7280;"><?php esc_html_e( 'Monthly, annual and lifetime plans. Prices are on the Pro page.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
	</div>
</div>
