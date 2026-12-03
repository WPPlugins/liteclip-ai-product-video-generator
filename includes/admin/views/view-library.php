<?php
/**
 * @var array  $videos
 * @var array  $counts
 * @var string $status
 * @var string $search
 * @var int    $page_num
 * @var int    $total_pages
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;
$status_labels = array(
	'pending'    => array( 'label' => __( 'Pending', 'liteclip-ai-product-video-generator' ), 'class' => 'aipvg-badge--warn' ),
	'scheduled'  => array( 'label' => __( 'Scheduled', 'liteclip-ai-product-video-generator' ), 'class' => 'aipvg-badge' ),
	'processing' => array( 'label' => __( 'Processing', 'liteclip-ai-product-video-generator' ), 'class' => 'aipvg-badge--warn' ),
	'completed'  => array( 'label' => __( 'Completed', 'liteclip-ai-product-video-generator' ), 'class' => 'aipvg-badge--success' ),
	'failed'     => array( 'label' => __( 'Failed', 'liteclip-ai-product-video-generator' ), 'class' => 'aipvg-badge--error' ),
);
$base_url = admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-library' );
$filters  = array(
	''          => array( __( 'All', 'liteclip-ai-product-video-generator' ), array_sum( $counts ) ),
	'completed' => array( __( 'Completed', 'liteclip-ai-product-video-generator' ), (int) ( $counts['completed'] ?? 0 ) ),
	'active'    => array( __( 'In progress', 'liteclip-ai-product-video-generator' ), (int) ( $counts['pending'] ?? 0 ) + (int) ( $counts['processing'] ?? 0 ) ),
	'failed'    => array( __( 'Failed', 'liteclip-ai-product-video-generator' ), (int) ( $counts['failed'] ?? 0 ) ),
);
?>
<div class="aipvg-wrap">
	<header class="aipvg-page-header">
		<div class="aipvg-page-header__icon"><span class="dashicons dashicons-grid-view"></span></div>
		<div>
			<h1 class="aipvg-page-header__title"><?php esc_html_e( 'Video Library', 'liteclip-ai-product-video-generator' ); ?></h1>
			<p class="aipvg-page-header__subtitle"><?php esc_html_e( 'Preview, download, retry, or delete your product videos, and see what each one weighs.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
	</header>

	<div class="aipvg-toolbar">
		<nav class="aipvg-filter-tabs" aria-label="<?php esc_attr_e( 'Filter by status', 'liteclip-ai-product-video-generator' ); ?>">
			<?php foreach ( $filters as $key => $filter ) :
				$url = $key ? add_query_arg( 'status', $key, $base_url ) : $base_url;
				if ( '' !== $search ) {
					$url = add_query_arg( 's', rawurlencode( $search ), $url );
				}
				?>
				<a class="aipvg-filter-tab <?php echo esc_attr( $key === $status ? 'is-active' : '' ); ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $filter[0] ); ?> <span class="aipvg-filter-tab__count"><?php echo (int) $filter[1]; ?></span></a>
			<?php endforeach; ?>
		</nav>
		<form class="aipvg-search" method="get">
			<input type="hidden" name="page" value="<?php echo esc_attr( AIPVG_FREE_MENU_SLUG . '-library' ); ?>" />
			<?php if ( $status ) : ?>
				<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
			<?php endif; ?>
			<input type="search" name="s" class="aipvg-input" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by product name or ID…', 'liteclip-ai-product-video-generator' ); ?>" aria-label="<?php esc_attr_e( 'Search videos by product', 'liteclip-ai-product-video-generator' ); ?>" />
			<button type="submit" class="aipvg-button aipvg-button--secondary"><?php esc_html_e( 'Search', 'liteclip-ai-product-video-generator' ); ?></button>
		</form>
		<?php if ( ! empty( $counts['failed'] ) ) : ?>
			<button type="button" id="aipvg-clear-failed" class="aipvg-button aipvg-button--danger"><?php esc_html_e( 'Delete all failed', 'liteclip-ai-product-video-generator' ); ?></button>
		<?php endif; ?>
	</div>

	<?php if ( empty( $videos ) ) : ?>
		<div class="aipvg-card aipvg-empty">
			<?php if ( '' !== $search || '' !== $status ) : ?>
				<p><?php esc_html_e( 'No videos match this filter.', 'liteclip-ai-product-video-generator' ); ?></p>
				<a class="aipvg-button" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Show all videos', 'liteclip-ai-product-video-generator' ); ?></a>
			<?php else : ?>
				<p><?php esc_html_e( 'No videos yet. Generate your first one.', 'liteclip-ai-product-video-generator' ); ?></p>
				<a class="aipvg-button aipvg-button--primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-generate' ) ); ?>"><?php esc_html_e( 'Generate now', 'liteclip-ai-product-video-generator' ); ?></a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="aipvg-library-grid">
			<?php foreach ( $videos as $v ) :
				$row_status = $status_labels[ $v['status'] ] ?? $status_labels['pending'];
				$product    = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $v['product_id'] ) : null;
				?>
				<div class="aipvg-card aipvg-library-item" data-id="<?php echo (int) $v['id']; ?>">
					<div class="aipvg-library-item__thumb">
						<?php if ( ! empty( $v['video_url'] ) ) : ?>
							<video controls preload="none"<?php if ( ! empty( $v['thumbnail_url'] ) ) : ?> poster="<?php echo esc_url( $v['thumbnail_url'] ); ?>"<?php endif; ?>>
								<source src="<?php echo esc_url( $v['video_url'] ); ?>" type="video/mp4">
							</video>
						<?php else : ?>
							<div class="aipvg-library-item__placeholder"><span class="dashicons dashicons-format-video"></span></div>
						<?php endif; ?>
						<span class="aipvg-badge <?php echo esc_attr( $row_status['class'] ); ?>"><?php echo esc_html( $row_status['label'] ); ?></span>
						<span class="aipvg-library-item__duration"><?php echo (int) $v['duration']; ?>s</span>
					</div>
					<div class="aipvg-library-item__body">
						<div class="aipvg-library-item__title">
							<?php echo $product ? esc_html( $product->get_name() ) : esc_html__( 'Unknown product', 'liteclip-ai-product-video-generator' ); ?>
						</div>
						<div class="aipvg-library-item__meta">
							<span class="aipvg-meta">
								<?php
								/* translators: %s: template name */
								echo esc_html( \AIPVG\Free\Core\MicroVideo::PROVIDER === $v['provider'] ? sprintf( __( 'Template: %s', 'liteclip-ai-product-video-generator' ), $v['prompt'] ) : $v['provider'] );
								?>
							</span>
							<?php if ( ! empty( $v['attachment_id'] ) ) : ?>
								<span class="aipvg-meta">·</span>
								<span class="aipvg-meta aipvg-video-size"><?php echo esc_html( size_format( \AIPVG\Free\Core\MicroVideo::file_size( (int) $v['attachment_id'] ), 1 ) ?: '' ); ?></span>
							<?php endif; ?>
							<span class="aipvg-meta">·</span>
							<span class="aipvg-meta"><?php echo esc_html( mysql2date( get_option( 'date_format' ), $v['created_at'] ) ); ?></span>
						</div>
						<?php if ( ! empty( $v['error_message'] ) ) : ?>
							<p class="aipvg-error-text"><?php echo esc_html( $v['error_message'] ); ?></p>
						<?php endif; ?>
						<div class="aipvg-library-item__actions">
							<?php if ( 'failed' === $v['status'] && $product && \AIPVG\Free\Core\MicroVideo::PROVIDER !== $v['provider'] ) : ?>
								<button type="button" class="aipvg-button aipvg-button--small aipvg-button--primary aipvg-retry-video"><?php esc_html_e( 'Retry', 'liteclip-ai-product-video-generator' ); ?></button>
							<?php endif; ?>
							<?php if ( \AIPVG\Free\Core\MicroVideo::is_heavy( $v ) ) : ?>
								<button type="button" class="aipvg-button aipvg-button--small aipvg-button--primary aipvg-make-lighter" data-url="<?php echo esc_url( $v['video_url'] ); ?>"><?php esc_html_e( 'Make lighter', 'liteclip-ai-product-video-generator' ); ?></button>
							<?php endif; ?>
							<?php if ( 'completed' === $v['status'] && ! empty( $v['video_url'] ) ) : ?>
								<a class="aipvg-button aipvg-button--small" href="<?php echo esc_url( $v['video_url'] ); ?>" download><?php esc_html_e( 'Download', 'liteclip-ai-product-video-generator' ); ?></a>
								<button type="button" class="aipvg-button aipvg-button--small aipvg-copy" data-copy-text="<?php echo esc_attr( '[aipvg_product_video id="' . (int) $v['product_id'] . '"]' ); ?>"><?php esc_html_e( 'Copy shortcode', 'liteclip-ai-product-video-generator' ); ?></button>
							<?php endif; ?>
							<?php if ( $product ) : ?>
								<a class="aipvg-button aipvg-button--small" href="<?php echo esc_url( get_permalink( (int) $v['product_id'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View product', 'liteclip-ai-product-video-generator' ); ?></a>
								<a class="aipvg-button aipvg-button--small" href="<?php echo esc_url( get_edit_post_link( (int) $v['product_id'] ) ); ?>"><?php esc_html_e( 'Edit', 'liteclip-ai-product-video-generator' ); ?></a>
							<?php endif; ?>
							<button type="button" class="aipvg-button aipvg-button--small aipvg-button--danger aipvg-delete-video"><?php esc_html_e( 'Delete', 'liteclip-ai-product-video-generator' ); ?></button>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $total_pages > 1 ) : ?>
			<nav class="aipvg-pagination" aria-label="<?php esc_attr_e( 'Video pages', 'liteclip-ai-product-video-generator' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%' ),
							'format'    => '',
							'current'   => $page_num,
							'total'     => $total_pages,
							'prev_text' => '←',
							'next_text' => '→',
						)
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</div>
