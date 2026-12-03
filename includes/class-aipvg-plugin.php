<?php
/**
 * Main plugin singleton — wires up all subsystems.
 *
 * @package AIPVG_Free
 */

namespace AIPVG\Free;

defined( 'ABSPATH' ) || exit;

class Plugin {

	private static $instance = null;

	/** @var Admin\Admin */
	public $admin;

	/** @var Core\Db */
	public $db;

	/** @var Core\Logger */
	public $logger;

	/** @var Core\RateLimiter */
	public $rate_limiter;

	/** @var Core\VideoGenerator */
	public $video_generator;

	/** @var Core\WooCommerce */
	public $woocommerce;

	/** @var Core\Watermark */
	public $watermark;

	/** @var Core\Queue */
	public $queue;

	/** @var Api\Router */
	public $api_router;

	/** @var Core\Insights */
	public $insights;

	/** @var Core\ProductsScreen */
	public $products_screen;

	/** @var Core\MicroVideo */
	public $micro;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function boot() {
		$this->db              = new Core\Db();
		$this->logger          = new Core\Logger();
		$this->rate_limiter    = new Core\RateLimiter();
		$this->watermark       = new Core\Watermark();
		$this->video_generator = new Core\VideoGenerator();
		$this->woocommerce     = new Core\WooCommerce();
		$this->queue           = new Core\Queue();
		$this->api_router      = new Api\Router();
		$this->insights        = new Core\Insights();
		$this->micro           = new Core\MicroVideo();

		$this->woocommerce->register_hooks();
		$this->queue->register_hooks();
		$this->api_router->register_hooks();
		$this->micro->register_hooks();

		if ( is_admin() ) {
			$this->admin = new Admin\Admin();
			$this->admin->register_hooks();
			$this->products_screen = new Core\ProductsScreen();
			$this->products_screen->register_hooks();
		}

		add_filter( 'plugin_action_links_' . AIPVG_FREE_BASENAME, array( $this, 'plugin_action_links' ) );

		add_action( 'admin_init', array( $this, 'register_privacy_policy_content' ) );
		add_action( 'init', array( 'AIPVG\\Free\\Activator', 'maybe_upgrade' ), 5 );
	}

	/**
	 * Suggest privacy-policy text in WP → Settings → Privacy so site admins can
	 * inform their own visitors about the third-party RunwayML call.
	 */
	public function register_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		// Each __() must receive a single string literal — concatenating inside the call makes
		// the string unextractable for translators, and Plugin Check reports it as an error.
		$intro = sprintf(
			/* translators: %s: RunwayML homepage link */
			__( 'This site uses the LiteClip AI Product Video Generator plugin to make short videos from WooCommerce product images. Its optional AI videos are made by the third-party %s API.', 'liteclip-ai-product-video-generator' ),
			'<a href="https://runwayml.com/" target="_blank" rel="noopener">RunwayML</a>'
		);

		$policy = sprintf(
			/* translators: %s: link to the RunwayML privacy policy */
			__( 'RunwayML privacy policy: %s', 'liteclip-ai-product-video-generator' ),
			'<a href="https://runwayml.com/privacy-policy" target="_blank" rel="noopener">https://runwayml.com/privacy-policy</a>'
		);

		$content = '<p>' . $intro . '</p>'
			. '<p>' . esc_html__( 'Template videos are made in the administrator\'s browser and send nothing anywhere. When a site administrator chooses the AI option and clicks Generate video, or clicks Retry on a failed AI video, the following data is sent to RunwayML:', 'liteclip-ai-product-video-generator' ) . '</p>'
			. '<ul>'
			. '<li>' . esc_html__( 'One image of the WooCommerce product chosen for that video: a copy of the image file or, when no copy of it is under 3 MB, its public address on your site', 'liteclip-ai-product-video-generator' ) . '</li>'
			. '<li>' . esc_html__( 'The video length (5 seconds)', 'liteclip-ai-product-video-generator' ) . '</li>'
			. '<li>' . esc_html__( 'Any optional style prompt entered by the administrator', 'liteclip-ai-product-video-generator' ) . '</li>'
			. '</ul>'
			. '<p>' . esc_html__( 'No personal data from your visitors is ever sent. The plugin does not contact any other external service.', 'liteclip-ai-product-video-generator' ) . '</p>'
			. '<p>' . $policy . '</p>';

		wp_add_privacy_policy_content(
			'LiteClip AI Product Video Generator',
			wp_kses(
				$content,
				array(
					'p'  => array(),
					'ul' => array(),
					'li' => array(),
					'a'  => array( 'href' => true, 'target' => true, 'rel' => true ),
				)
			)
		);
	}

	public function plugin_action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-settings' ) ),
			esc_html__( 'Settings', 'liteclip-ai-product-video-generator' )
		);
		$go_pro = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . AIPVG_FREE_MENU_SLUG . '-upgrade' ) ),
			esc_html__( 'About Pro', 'liteclip-ai-product-video-generator' )
		);
		array_unshift( $links, $settings );
		$links[] = $go_pro;
		return $links;
	}
}
