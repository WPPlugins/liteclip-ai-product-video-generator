<?php
/**
 * @var array $totals
 * @var array $series
 * @var array $coverage
 * @var array $steps
 * @var int[] $missing
 * @var array $recent
 *
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 */

defined( 'ABSPATH' ) || exit;
$steps_done = count( array_filter( wp_list_pluck( $steps, 'done' ) ) );
$generate   = admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-generate' );
$library    = admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-library' );
$badges     = array(
	'completed'  => 'aipvg-badge--success',
	'failed'     => 'aipvg-badge--error',
	'pending'    => 'aipvg-badge--warn',
	'processing' => 'aipvg-badge--warn',
);
$statuses   = array(
	'completed'  => __( 'Completed', 'liteclip-ai-product-video-generator' ),
	'failed'     => __( 'Failed', 'liteclip-ai-product-video-generator' ),
	'pending'    => __( 'Pending', 'liteclip-ai-product-video-generator' ),
	'processing' => __( 'Processing', 'liteclip-ai-product-video-generator' ),
	'scheduled'  => __( 'Scheduled', 'liteclip-ai-product-video-generator' ),
);
?>
<div class="aipvg-wrap">
	<header class="aipvg-page-header">
		<div class="aipvg-page-header__icon"><span class="dashicons dashicons-video-alt3"></span></div>
		<div>
			<h1 class="aipvg-page-header__title"><?php esc_html_e( 'Dashboard', 'liteclip-ai-product-video-generator' ); ?></h1>
			<p class="aipvg-page-header__subtitle"><?php esc_html_e( 'See which products have a video, what is still in progress, and what to do next.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
		<div class="aipvg-page-header__cta">
			<span class="aipvg-pill aipvg-pill--free"><?php esc_html_e( 'Free Edition', 'liteclip-ai-product-video-generator' ); ?></span>
		</div>
	</header>

	<div class="aipvg-grid-2">
		<div class="aipvg-card aipvg-coverage">
			<h2 class="aipvg-card__title"><?php esc_html_e( 'Video coverage', 'liteclip-ai-product-video-generator' ); ?></h2>
			<div class="aipvg-coverage__figure">
				<span class="aipvg-coverage__percent"><?php echo (int) $coverage['percent']; ?>%</span>
				<span class="aipvg-coverage__text">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: products with a video, 2: all published products */
							_n( '%1$d of %2$d product has a video', '%1$d of %2$d products have a video', (int) $coverage['total'], 'liteclip-ai-product-video-generator' ),
							(int) $coverage['with'],
							(int) $coverage['total']
						)
					);
					?>
				</span>
			</div>
			<div class="aipvg-meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $coverage['percent']; ?>">
				<span class="aipvg-meter__fill" style="width:<?php echo (int) $coverage['percent']; ?>%"></span>
			</div>
			<?php if ( $missing ) : ?>
				<h3 class="aipvg-subtitle"><?php esc_html_e( 'Waiting for a video', 'liteclip-ai-product-video-generator' ); ?></h3>
				<ul class="aipvg-rows">
					<?php foreach ( $missing as $missing_id ) : ?>
						<li class="aipvg-row">
							<span class="aipvg-row__title"><?php echo esc_html( get_the_title( $missing_id ) ); ?></span>
							<a class="aipvg-button aipvg-button--small aipvg-button--secondary" href="<?php echo esc_url( $generate . '&product_id=' . (int) $missing_id ); ?>"><?php esc_html_e( 'Generate', 'liteclip-ai-product-video-generator' ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( $coverage['total'] ) : ?>
				<p class="aipvg-meta"><?php esc_html_e( 'Every published product has a video.', 'liteclip-ai-product-video-generator' ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $steps_done < count( $steps ) ) : ?>
			<div class="aipvg-card aipvg-setup">
				<h2 class="aipvg-card__title">
					<?php esc_html_e( 'Getting started', 'liteclip-ai-product-video-generator' ); ?>
					<span class="aipvg-setup__count">
						<?php
						/* translators: 1: steps finished, 2: all steps */
						echo esc_html( sprintf( __( '%1$d of %2$d done', 'liteclip-ai-product-video-generator' ), $steps_done, count( $steps ) ) );
						?>
					</span>
				</h2>
				<ul class="aipvg-steps">
					<?php foreach ( $steps as $step ) : ?>
						<li class="aipvg-step <?php echo esc_attr( $step['done'] ? 'is-done' : 'is-todo' ); ?>">
							<span class="aipvg-step__mark" aria-hidden="true"></span>
							<span class="aipvg-step__label"><?php echo esc_html( $step['label'] ); ?></span>
							<?php if ( ! $step['done'] ) : ?>
								<a class="aipvg-button aipvg-button--small aipvg-button--secondary" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['action'] ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php else : ?>
			<div class="aipvg-card">
				<h2 class="aipvg-card__title"><?php esc_html_e( 'Quick actions', 'liteclip-ai-product-video-generator' ); ?></h2>
				<ul class="aipvg-actions">
					<li><a class="aipvg-button aipvg-button--primary" href="<?php echo esc_url( $generate ); ?>"><?php esc_html_e( 'Generate videos', 'liteclip-ai-product-video-generator' ); ?></a></li>
					<li><a class="aipvg-button" href="<?php echo esc_url( $library ); ?>"><?php esc_html_e( 'Open video library', 'liteclip-ai-product-video-generator' ); ?></a></li>
				</ul>
			</div>
		<?php endif; ?>
	</div>

	<div class="aipvg-stat-grid">
		<div class="aipvg-card aipvg-stat">
			<span class="aipvg-stat__label"><?php esc_html_e( 'Videos this month', 'liteclip-ai-product-video-generator' ); ?></span>
			<span class="aipvg-stat__value"><?php echo (int) $totals['this_month']; ?></span>
			<span class="aipvg-stat__hint"><?php esc_html_e( 'Unlimited 5-second clips', 'liteclip-ai-product-video-generator' ); ?></span>
		</div>
		<div class="aipvg-card aipvg-stat aipvg-stat--good">
			<span class="aipvg-stat__label"><?php esc_html_e( 'Completed', 'liteclip-ai-product-video-generator' ); ?></span>
			<span class="aipvg-stat__value"><?php echo (int) $totals['completed']; ?></span>
			<span class="aipvg-badge aipvg-badge--success"><?php esc_html_e( 'Ready', 'liteclip-ai-product-video-generator' ); ?></span>
		</div>
		<div class="aipvg-card aipvg-stat aipvg-stat--warn">
			<span class="aipvg-stat__label"><?php esc_html_e( 'In progress', 'liteclip-ai-product-video-generator' ); ?></span>
			<span class="aipvg-stat__value"><?php echo (int) $totals['pending']; ?></span>
			<span class="aipvg-badge aipvg-badge--warn"><?php esc_html_e( 'Processing', 'liteclip-ai-product-video-generator' ); ?></span>
		</div>
		<div class="aipvg-card aipvg-stat aipvg-stat--bad">
			<span class="aipvg-stat__label"><?php esc_html_e( 'Failed', 'liteclip-ai-product-video-generator' ); ?></span>
			<span class="aipvg-stat__value"><?php echo (int) $totals['failed']; ?></span>
			<?php if ( $totals['failed'] ) : ?>
				<a class="aipvg-stat__hint" href="<?php echo esc_url( $library . '&status=failed' ); ?>"><?php esc_html_e( 'See why and retry', 'liteclip-ai-product-video-generator' ); ?></a>
			<?php else : ?>
				<span class="aipvg-stat__hint"><?php esc_html_e( 'Nothing to fix', 'liteclip-ai-product-video-generator' ); ?></span>
			<?php endif; ?>
		</div>
		<div class="aipvg-card aipvg-stat">
			<span class="aipvg-stat__label"><?php esc_html_e( 'Space used', 'liteclip-ai-product-video-generator' ); ?></span>
			<span class="aipvg-stat__value"><?php echo esc_html( size_format( (int) $totals['storage']['bytes'], 1 ) ?: '0 B' ); ?></span>
			<span class="aipvg-stat__hint">
				<?php
				/* translators: %s: average file size */
				echo esc_html( $totals['storage']['count'] ? sprintf( __( 'About %s per video', 'liteclip-ai-product-video-generator' ), size_format( (int) ( $totals['storage']['bytes'] / $totals['storage']['count'] ), 0 ) ) : __( 'No videos yet', 'liteclip-ai-product-video-generator' ) );
				?>
			</span>
		</div>
	</div>

	<div class="aipvg-grid-2">
		<div class="aipvg-card">
			<h2 class="aipvg-card__title"><?php esc_html_e( 'Last 7 days activity', 'liteclip-ai-product-video-generator' ); ?></h2>
			<div class="aipvg-chart-wrap"><canvas id="aipvg-activity-chart" data-series='<?php echo esc_attr( wp_json_encode( $series ) ); ?>'></canvas></div>
		</div>
		<div class="aipvg-card">
			<h2 class="aipvg-card__title"><?php esc_html_e( 'Recent videos', 'liteclip-ai-product-video-generator' ); ?></h2>
			<?php if ( $recent ) : ?>
				<ul class="aipvg-rows">
					<?php foreach ( $recent as $row ) : ?>
						<li class="aipvg-row">
							<span class="aipvg-row__title"><?php echo esc_html( get_the_title( (int) $row['product_id'] ) ?: __( 'Unknown product', 'liteclip-ai-product-video-generator' ) ); ?></span>
							<span class="aipvg-badge <?php echo esc_attr( $badges[ $row['status'] ] ?? '' ); ?>"><?php echo esc_html( $statuses[ $row['status'] ] ?? $row['status'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="aipvg-rows__more"><a href="<?php echo esc_url( $library ); ?>"><?php esc_html_e( 'Open video library →', 'liteclip-ai-product-video-generator' ); ?></a></p>
			<?php else : ?>
				<p class="aipvg-meta"><?php esc_html_e( 'No videos yet.', 'liteclip-ai-product-video-generator' ); ?></p>
				<a class="aipvg-button aipvg-button--primary" href="<?php echo esc_url( $generate ); ?>"><?php esc_html_e( 'Generate your first video', 'liteclip-ai-product-video-generator' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<div class="aipvg-card aipvg-card--inset aipvg-upsell-strip">
		<div>
			<strong><?php esc_html_e( 'There is also a Pro edition', 'liteclip-ai-product-video-generator' ); ?></strong>
			<p><?php esc_html_e( 'A separate plugin with 50 templates, longer videos, bulk making, six AI providers, an AI prompt writer and email digests.', 'liteclip-ai-product-video-generator' ); ?></p>
		</div>
		<a class="aipvg-button aipvg-button--upgrade" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-upgrade' ) ); ?>"><?php esc_html_e( 'See Pro', 'liteclip-ai-product-video-generator' ); ?></a>
	</div>
</div>
