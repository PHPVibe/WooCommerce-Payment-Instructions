<?php
/**
 * Main plugin class.
 *
 * @package PHPVibePaymentEmailInstructions
 */

namespace Vibe\PHPVibePaymentEmailInstructions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private const OPTION_KEY = 'wupei_options';

	private const TEXT_DOMAIN = 'phpvibe-payment-email-instructions';

	/** @var self|null */
	private static $instance = null;

	/** @var string */
	private $plugin_file;

	/** @var bool */
	private $email_hook_registered = false;

	/**
	 * Create or fetch the plugin singleton.
	 */
	public static function instance( string $plugin_file ) : self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin_file );
		}

		return self::$instance;
	}

	private function __construct( string $plugin_file ) {
		$this->plugin_file = $plugin_file;

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_features' ) );
		add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
		add_action( 'admin_menu', array( $this, 'add_admin_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'woocommerce_init', array( $this, 'register_email_hooks' ), 30 );
		add_filter( 'plugin_action_links_' . plugin_basename( $this->plugin_file ), array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() : void {
		load_plugin_textdomain(
			self::TEXT_DOMAIN,
			false,
			dirname( plugin_basename( $this->plugin_file ) ) . '/languages'
		);
	}

	/**
	 * Load the lightweight admin styling only on this plugin's settings page.
	 */
	public function enqueue_admin_assets( string $hook_suffix ) : void {
		if ( 'woocommerce_page_wupei-payment-email-instructions' !== $hook_suffix ) {
			return;
		}

		wp_register_style( 'wupei-admin', false, array(), defined( 'WUPEI_VERSION' ) ? WUPEI_VERSION : '1.0.3' );
		wp_enqueue_style( 'wupei-admin' );
		wp_add_inline_style( 'wupei-admin', $this->admin_css() );
	}

	/**
	 * Admin page CSS.
	 */
	private function admin_css() : string {
		return '
			.wupei-wrap { max-width: 1240px; }
			.wupei-hero { background: #fff; border: 1px solid #dcdcde; border-radius: 14px; padding: 24px; margin: 18px 0 18px; display: flex; justify-content: space-between; gap: 24px; align-items: center; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
			.wupei-kicker { display: inline-flex; align-items: center; gap: 6px; color: #2563eb; font-weight: 700; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; margin-bottom: 8px; }
			.wupei-hero h1 { margin: 0 0 8px; font-size: 28px; line-height: 1.2; }
			.wupei-hero p { margin: 0; color: #50575e; max-width: 760px; font-size: 14px; }
			.wupei-hero-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; min-width: 260px; }
			.wupei-status-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 0 0 18px; }
			.wupei-stat-card { background: #fff; border: 1px solid #dcdcde; border-radius: 12px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,.035); }
			.wupei-stat-card strong { display: block; color: #1d2327; font-size: 22px; line-height: 1.1; margin-bottom: 6px; }
			.wupei-stat-card span { display: block; color: #646970; font-size: 13px; }
			.wupei-card { background: #fff; border: 1px solid #dcdcde; border-radius: 12px; padding: 18px 20px 20px; margin: 18px 0; box-shadow: 0 1px 2px rgba(0,0,0,.035); }
			.wupei-card > h2 { margin: 0 0 8px; font-size: 18px; }
			.wupei-card > p { margin-top: 0; color: #646970; }
			.wupei-card .form-table th { width: 230px; }
			.wupei-card table.widefat { border-radius: 8px; overflow: hidden; border-color: #dcdcde; }
			.wupei-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 4px 9px; font-size: 12px; font-weight: 600; background: #eef7ff; color: #135e96; }
			.wupei-pill-warning { background: #fcf9e8; color: #8a5a00; }
			.wupei-pill-ok { background: #edfaef; color: #1f7a35; }
			.wupei-note { border-left: 4px solid #2271b1; background: #f6f7f7; padding: 12px 14px; margin: 16px 0 0; color: #3c434a; }
			.wupei-free-note { background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 10px; padding: 12px 14px; color: #50575e; margin: 12px 0 0; }
			.wupei-free-note a { font-weight: 600; }
			.wupei-preview { border: 1px solid #dcdcde; background: #fbfbfb; border-radius: 10px; padding: 16px; margin-top: 10px; max-width: 720px; }
			.wupei-preview h3 { margin: 0 0 10px; }
			@media (max-width: 960px) { .wupei-hero { display: block; } .wupei-hero-actions { justify-content: flex-start; margin-top: 16px; } .wupei-status-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
			@media (max-width: 600px) { .wupei-status-grid { grid-template-columns: 1fr; } }
		';
	}

	/**
	 * Declare WooCommerce compatibility features.
	 */
	public function declare_woocommerce_features() : void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->plugin_file, true );
		}
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 */
	public function woocommerce_missing_notice() : void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( class_exists( '\WooCommerce' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'PHPVibe Payment Email Instructions requires WooCommerce to be active.', self::TEXT_DOMAIN );
		echo '</p></div>';
	}

	/**
	 * Add settings shortcut on the Plugins page.
	 */
	public function plugin_action_links( array $links ) : array {
		if ( class_exists( '\WooCommerce' ) ) {
			$settings_url = admin_url( 'admin.php?page=wupei-payment-email-instructions' );
			array_unshift(
				$links,
				'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', self::TEXT_DOMAIN ) . '</a>'
			);
		}

		return $links;
	}

	/**
	 * Register WooCommerce submenu page.
	 */
	public function add_admin_page() : void {
		add_submenu_page(
			'woocommerce',
			esc_html__( 'Payment Email Instructions', self::TEXT_DOMAIN ),
			esc_html__( 'Payment Email Instructions', self::TEXT_DOMAIN ),
			'manage_woocommerce',
			'wupei-payment-email-instructions',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Register options.
	 */
	public function register_settings() : void {
		register_setting(
			'wupei_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => $this->default_options(),
			)
		);
	}

	/**
	 * Default plugin options.
	 */
	private function default_options() : array {
		return array(
			'enabled'                     => 'yes',
			'title'                       => 'Payment instructions',
			'position'                    => 'after_order_table',
			'priority'                    => 20,
			'hide_default_bacs'           => 'yes',
			'include_bacs_accounts'       => 'yes',
			'include_gateway_description' => 'no',
			'include_manage_order_button' => 'yes',
			'manage_order_button_text'    => 'Manage your order',
			'use_email_base_color'        => 'yes',
			'show_admin_emails'           => 'no',
			'email_ids'                   => array(
				'customer_on_hold_order',
				'customer_processing_order',
				'customer_invoice',
			),
			'gateway_extra_notes'         => array(),
		);
	}

	/**
	 * Fetch options merged with defaults.
	 */
	private function get_options() : array {
		$saved = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_replace_recursive( $this->default_options(), $saved );
	}

	/**
	 * Sanitize settings.
	 */
	public function sanitize_options( $input ) : array {
		$input    = is_array( $input ) ? wp_unslash( $input ) : array();
		$defaults = $this->default_options();

		$options = array();

		$options['enabled']                     = empty( $input['enabled'] ) ? 'no' : 'yes';
		$options['hide_default_bacs']           = empty( $input['hide_default_bacs'] ) ? 'no' : 'yes';
		$options['include_bacs_accounts']       = empty( $input['include_bacs_accounts'] ) ? 'no' : 'yes';
		$options['include_gateway_description'] = empty( $input['include_gateway_description'] ) ? 'no' : 'yes';
		$options['include_manage_order_button'] = empty( $input['include_manage_order_button'] ) ? 'no' : 'yes';
		$options['use_email_base_color']        = empty( $input['use_email_base_color'] ) ? 'no' : 'yes';
		$options['show_admin_emails']           = empty( $input['show_admin_emails'] ) ? 'no' : 'yes';

		$options['title'] = isset( $input['title'] ) && '' !== trim( (string) $input['title'] )
			? sanitize_text_field( $input['title'] )
			: $defaults['title'];

		$options['manage_order_button_text'] = isset( $input['manage_order_button_text'] ) && '' !== trim( (string) $input['manage_order_button_text'] )
			? sanitize_text_field( $input['manage_order_button_text'] )
			: $defaults['manage_order_button_text'];

		$allowed_positions = array_keys( $this->email_positions() );
		$options['position'] = isset( $input['position'] ) && in_array( sanitize_key( $input['position'] ), $allowed_positions, true )
			? sanitize_key( $input['position'] )
			: $defaults['position'];

		$options['priority'] = isset( $input['priority'] )
			? max( 1, min( 999, absint( $input['priority'] ) ) )
			: $defaults['priority'];

		$options['email_ids'] = array();
		if ( isset( $input['email_ids'] ) && is_array( $input['email_ids'] ) ) {
			foreach ( $input['email_ids'] as $email_id ) {
				$email_id = sanitize_key( $email_id );
				if ( '' !== $email_id ) {
					$options['email_ids'][] = $email_id;
				}
			}
			$options['email_ids'] = array_values( array_unique( $options['email_ids'] ) );
		}

		$options['gateway_extra_notes'] = array();
		if ( isset( $input['gateway_extra_notes'] ) && is_array( $input['gateway_extra_notes'] ) ) {
			foreach ( $input['gateway_extra_notes'] as $gateway_id => $note ) {
				$gateway_id = sanitize_key( $gateway_id );
				$note       = trim( (string) $note );

				if ( '' !== $gateway_id && '' !== $note ) {
					$options['gateway_extra_notes'][ $gateway_id ] = wp_kses_post( $note );
				}
			}
		}

		return $options;
	}

	/**
	 * Supported email positions.
	 */
	private function email_positions() : array {
		return array(
			'before_order_table'     => array(
				'label' => __( 'Before order summary', self::TEXT_DOMAIN ),
				'hook'  => 'woocommerce_email_before_order_table',
			),
			'after_order_table'      => array(
				'label' => __( 'After order summary', self::TEXT_DOMAIN ),
				'hook'  => 'woocommerce_email_after_order_table',
			),
			'before_customer_details' => array(
				'label' => __( 'Before billing/shipping address', self::TEXT_DOMAIN ),
				'hook'  => 'woocommerce_email_customer_details',
			),
		);
	}

	/**
	 * Register the selected email hook and optionally remove WooCommerce's default BACS output.
	 */
	public function register_email_hooks() : void {
		if ( $this->email_hook_registered ) {
			return;
		}

		$options = $this->get_options();

		if ( 'yes' !== $options['enabled'] ) {
			return;
		}

		if ( 'yes' === $options['hide_default_bacs'] ) {
			$this->remove_default_bacs_email_instructions();
		}

		$positions = $this->email_positions();
		$position  = isset( $positions[ $options['position'] ] ) ? $options['position'] : 'after_order_table';
		$hook      = $positions[ $position ]['hook'];
		$priority  = max( 1, min( 999, absint( $options['priority'] ) ) );

		add_action( $hook, array( $this, 'render_email_instructions' ), $priority, 4 );

		$this->email_hook_registered = true;
	}

	/**
	 * Remove WooCommerce core BACS email output to prevent duplicate bank instructions.
	 */
	private function remove_default_bacs_email_instructions() : void {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();

		if ( isset( $gateways['bacs'] ) && is_object( $gateways['bacs'] ) ) {
			remove_action( 'woocommerce_email_before_order_table', array( $gateways['bacs'], 'email_instructions' ), 10 );
		}
	}

	/**
	 * Main email renderer.
	 *
	 * @param mixed $order         WC_Order expected.
	 * @param bool  $sent_to_admin Whether email is sent to admin.
	 * @param bool  $plain_text    Plain text email flag.
	 * @param mixed $email         WC_Email object.
	 */
	public function render_email_instructions( $order, bool $sent_to_admin = false, bool $plain_text = false, $email = null ) : void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$options = $this->get_options();

		if ( 'yes' !== $options['enabled'] ) {
			return;
		}

		if ( $sent_to_admin && 'yes' !== $options['show_admin_emails'] ) {
			return;
		}

		$email_id = is_object( $email ) && ! empty( $email->id ) ? sanitize_key( $email->id ) : '';
		if ( ! $this->is_allowed_email( $email_id, $sent_to_admin, $options ) ) {
			return;
		}

		$payload = $this->build_payment_payload( $order, $options );

		if ( empty( $payload['has_content'] ) ) {
			return;
		}

		if ( $plain_text ) {
			$this->render_plain_text_payload( $payload, $order, $options );
			return;
		}

		$this->render_html_payload( $payload, $order, $options );
	}

	/**
	 * Check whether output is allowed for this email.
	 */
	private function is_allowed_email( string $email_id, bool $sent_to_admin, array $options ) : bool {
		if ( $sent_to_admin ) {
			return 'yes' === $options['show_admin_emails'];
		}

		if ( '' === $email_id ) {
			return false;
		}

		$allowed_ids = isset( $options['email_ids'] ) && is_array( $options['email_ids'] ) ? $options['email_ids'] : array();

		return in_array( $email_id, $allowed_ids, true );
	}

	/**
	 * Build payment instructions payload for an order.
	 */
	private function build_payment_payload( \WC_Order $order, array $options ) : array {
		$gateway_id = sanitize_key( $order->get_payment_method() );

		if ( '' === $gateway_id ) {
			return array( 'has_content' => false );
		}

		$gateway = $this->get_gateway_instance( $gateway_id );
		$title   = $order->get_payment_method_title();

		if ( '' === $title && $gateway && method_exists( $gateway, 'get_title' ) ) {
			$title = (string) $gateway->get_title();
		}

		$payload = array(
			'has_content'   => false,
			'gateway_id'    => $gateway_id,
			'gateway_title' => $title,
			'description'   => '',
			'instructions'  => '',
			'extra_note'    => '',
			'order_url'     => '',
			'accounts'      => array(),
		);

		if ( 'bacs' === $gateway_id ) {
			$payload = $this->add_bacs_payload( $payload, $order, $options, $gateway );
		} else {
			$payload = $this->add_generic_gateway_payload( $payload, $order, $options, $gateway );
		}

		$extra_notes = isset( $options['gateway_extra_notes'] ) && is_array( $options['gateway_extra_notes'] ) ? $options['gateway_extra_notes'] : array();
		if ( ! empty( $extra_notes[ $gateway_id ] ) ) {
			$payload['extra_note'] = $this->replace_variables( $extra_notes[ $gateway_id ], $order );
		}

		$payload['has_content'] = ! empty( $payload['description'] ) || ! empty( $payload['instructions'] ) || ! empty( $payload['extra_note'] ) || ! empty( $payload['accounts'] );

		if ( $payload['has_content'] && 'yes' === $options['include_manage_order_button'] ) {
			$payload['order_url'] = $this->get_manage_order_url( $order );
		}

		return $payload;
	}

	/**
	 * Build payload for WooCommerce BACS.
	 */
	private function add_bacs_payload( array $payload, \WC_Order $order, array $options, $gateway ) : array {
		$settings = get_option( 'woocommerce_bacs_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();

		if ( 'yes' === $options['include_gateway_description'] ) {
			$payload['description'] = $this->replace_variables( $this->get_setting_or_gateway_value( $settings, $gateway, array( 'description' ) ), $order );
		}

		$payload['instructions'] = $this->replace_variables( $this->get_setting_or_gateway_value( $settings, $gateway, array( 'instructions' ) ), $order );

		if ( 'yes' === $options['include_bacs_accounts'] ) {
			$payload['accounts'] = $this->get_bacs_accounts();
		}

		return $payload;
	}

	/**
	 * Build payload for generic/core/third-party gateways.
	 */
	private function add_generic_gateway_payload( array $payload, \WC_Order $order, array $options, $gateway ) : array {
		$gateway_id = $payload['gateway_id'];
		$settings   = get_option( 'woocommerce_' . $gateway_id . '_settings', array() );
		$settings   = is_array( $settings ) ? $settings : array();

		if ( 'yes' === $options['include_gateway_description'] ) {
			$payload['description'] = $this->replace_variables( $this->get_setting_or_gateway_value( $settings, $gateway, array( 'description' ) ), $order );
		}

		$payload['instructions'] = $this->replace_variables( $this->get_setting_or_gateway_value( $settings, $gateway, $this->detectable_instruction_keys() ), $order );

		return $payload;
	}

	/**
	 * Get a gateway object by ID.
	 */
	private function get_gateway_instance( string $gateway_id ) {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return null;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();

		return $gateways[ $gateway_id ] ?? null;
	}

	/**
	 * Read the first non-empty allowed setting value from gateway settings or object property.
	 */
	private function get_setting_or_gateway_value( array $settings, $gateway, array $keys ) : string {
		foreach ( $keys as $key ) {
			$key = sanitize_key( $key );

			if ( isset( $settings[ $key ] ) && is_scalar( $settings[ $key ] ) && '' !== trim( (string) $settings[ $key ] ) ) {
				return trim( (string) $settings[ $key ] );
			}
		}

		if ( is_object( $gateway ) ) {
			foreach ( $keys as $key ) {
				$key = sanitize_key( $key );
				if ( isset( $gateway->{$key} ) && is_scalar( $gateway->{$key} ) && '' !== trim( (string) $gateway->{$key} ) ) {
					return trim( (string) $gateway->{$key} );
				}
			}
		}

		return '';
	}

	/**
	 * Fetch and normalize BACS account records.
	 */
	private function get_bacs_accounts() : array {
		$accounts = get_option( 'woocommerce_bacs_accounts', array() );

		if ( ! is_array( $accounts ) ) {
			return array();
		}

		$normalized = array();

		foreach ( $accounts as $account ) {
			if ( ! is_array( $account ) ) {
				continue;
			}

			$item = array(
				'account_name'   => isset( $account['account_name'] ) ? wc_clean( $account['account_name'] ) : '',
				'bank_name'      => isset( $account['bank_name'] ) ? wc_clean( $account['bank_name'] ) : '',
				'account_number' => isset( $account['account_number'] ) ? wc_clean( $account['account_number'] ) : '',
				'sort_code'      => isset( $account['sort_code'] ) ? wc_clean( $account['sort_code'] ) : '',
				'iban'           => isset( $account['iban'] ) ? wc_clean( $account['iban'] ) : '',
				'bic'            => isset( $account['bic'] ) ? wc_clean( $account['bic'] ) : '',
			);

			$item = array_filter(
				$item,
				static function ( $value ) {
					return '' !== trim( (string) $value );
				}
			);

			if ( ! empty( $item ) ) {
				$normalized[] = $item;
			}
		}

		return $normalized;
	}

	/**
	 * Render HTML email payload.
	 */
	private function render_html_payload( array $payload, \WC_Order $order, array $options ) : void {
		$title = isset( $options['title'] ) && '' !== trim( (string) $options['title'] ) ? $options['title'] : 'Payment instructions';

		echo '<div class="wupei-payment-instructions" style="margin: 0 0 32px;">';
		echo '<h2 style="color: inherit; display: block; font-family: inherit; font-size: 18px; font-weight: 700; line-height: 130%; margin: 0 0 18px; text-align: left;">' . esc_html( $title ) . '</h2>';
		echo '<div style="border: 1px solid #dcdcde; background: #f9f9f9; padding: 16px 18px;">';

		if ( ! empty( $payload['gateway_title'] ) ) {
			echo '<p style="margin: 0 0 12px;"><strong>' . esc_html__( 'Payment method:', self::TEXT_DOMAIN ) . '</strong> ' . esc_html( $payload['gateway_title'] ) . '</p>';
		}

		if ( ! empty( $payload['description'] ) ) {
			echo '<div style="margin: 0 0 12px;">' . wpautop( wp_kses_post( $payload['description'] ) ) . '</div>';
		}

		if ( ! empty( $payload['instructions'] ) ) {
			echo '<div style="margin: 0 0 12px;">' . wpautop( wp_kses_post( $payload['instructions'] ) ) . '</div>';
		}

		if ( ! empty( $payload['accounts'] ) ) {
			$this->render_html_accounts_table( $payload['accounts'] );
		}

		if ( ! empty( $payload['extra_note'] ) ) {
			echo '<div style="margin: 14px 0 0;">' . wpautop( wp_kses_post( $payload['extra_note'] ) ) . '</div>';
		}

		if ( ! empty( $payload['order_url'] ) ) {
			$this->render_html_manage_order_button( $payload['order_url'], $options );
		}

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render BACS accounts as an email-safe table.
	 */
	private function render_html_accounts_table( array $accounts ) : void {
		$labels = $this->account_labels();

		echo '<table cellspacing="0" cellpadding="8" style="width: 100%; border-collapse: collapse; margin: 12px 0 0; border: 1px solid #dcdcde;" border="1">';
		echo '<tbody>';

		foreach ( $accounts as $index => $account ) {
			if ( count( $accounts ) > 1 ) {
				echo '<tr><td colspan="2" style="border: 1px solid #dcdcde; background: #f1f1f1;"><strong>' . esc_html( sprintf( __( 'Account %d', self::TEXT_DOMAIN ), $index + 1 ) ) . '</strong></td></tr>';
			}

			foreach ( $labels as $key => $label ) {
				if ( empty( $account[ $key ] ) ) {
					continue;
				}

				echo '<tr>';
				echo '<th scope="row" style="width: 34%; text-align: left; border: 1px solid #dcdcde; background: #fff; font-weight: 700;">' . esc_html( $label ) . '</th>';
				echo '<td style="border: 1px solid #dcdcde; background: #fff;">' . esc_html( $account[ $key ] ) . '</td>';
				echo '</tr>';
			}
		}

		echo '</tbody>';
		echo '</table>';
	}

	/**
	 * Render plain text payload.
	 */
	private function render_plain_text_payload( array $payload, \WC_Order $order, array $options ) : void {
		$title = isset( $options['title'] ) && '' !== trim( (string) $options['title'] ) ? $options['title'] : 'Payment instructions';

		echo "\n";
		echo strtoupper( $this->plain_text( $title ) ) . "\n";
		echo str_repeat( '-', max( 20, strlen( $this->plain_text( $title ) ) ) ) . "\n";

		if ( ! empty( $payload['gateway_title'] ) ) {
			echo __( 'Payment method:', self::TEXT_DOMAIN ) . ' ' . $this->plain_text( $payload['gateway_title'] ) . "\n\n";
		}

		if ( ! empty( $payload['description'] ) ) {
			echo $this->plain_text( $payload['description'] ) . "\n\n";
		}

		if ( ! empty( $payload['instructions'] ) ) {
			echo $this->plain_text( $payload['instructions'] ) . "\n\n";
		}

		if ( ! empty( $payload['accounts'] ) ) {
			$this->render_plain_text_accounts( $payload['accounts'] );
		}

		if ( ! empty( $payload['extra_note'] ) ) {
			echo $this->plain_text( $payload['extra_note'] ) . "\n\n";
		}

		if ( ! empty( $payload['order_url'] ) ) {
			$button_text = isset( $options['manage_order_button_text'] ) && '' !== trim( (string) $options['manage_order_button_text'] ) ? $options['manage_order_button_text'] : 'Manage your order';
			echo $this->plain_text( $button_text ) . ': ' . esc_url_raw( $payload['order_url'] ) . "\n\n";
		}
	}

	/**
	 * Render the manage order button for HTML emails.
	 */
	private function render_html_manage_order_button( string $url, array $options ) : void {
		$button_text = isset( $options['manage_order_button_text'] ) && '' !== trim( (string) $options['manage_order_button_text'] ) ? $options['manage_order_button_text'] : 'Manage your order';
		$button_bg   = $this->get_button_background_color( $options );

		echo '<p style="margin: 18px 0 0;">';
		echo '<a href="' . esc_url( $url ) . '" style="display: inline-block; padding: 11px 18px; background: ' . esc_attr( $button_bg ) . '; color: #ffffff !important; text-decoration: none; border-radius: 4px; font-weight: 700; line-height: 1.2;">' . esc_html( $button_text ) . '</a>';
		echo '</p>';
	}

	/**
	 * Get the email-safe button background color.
	 */
	private function get_button_background_color( array $options ) : string {
		$fallback = '#2f2f2f';

		if ( 'yes' !== ( $options['use_email_base_color'] ?? 'yes' ) ) {
			return $fallback;
		}

		$color = get_option( 'woocommerce_email_base_color', $fallback );
		$color = is_string( $color ) ? trim( $color ) : $fallback;

		if ( function_exists( 'sanitize_hex_color' ) ) {
			$color = sanitize_hex_color( $color );
		}

		return $color ?: $fallback;
	}

	/**
	 * Get a customer-facing order URL for the email button.
	 */
	private function get_manage_order_url( \WC_Order $order ) : string {
		$url = '';

		if ( $order->get_customer_id() && method_exists( $order, 'get_view_order_url' ) ) {
			$url = $order->get_view_order_url();
		}

		if ( '' === $url && method_exists( $order, 'get_checkout_order_received_url' ) ) {
			$url = $order->get_checkout_order_received_url();
		}

		/**
		 * Filter the Manage your order button URL.
		 *
		 * @param string   $url   Generated customer-facing order URL.
		 * @param WC_Order $order Current order.
		 */
		$url = (string) apply_filters( 'wupei_manage_order_button_url', $url, $order );

		return esc_url_raw( $url );
	}

	/**
	 * Render BACS accounts in plain text.
	 */
	private function render_plain_text_accounts( array $accounts ) : void {
		$labels = $this->account_labels();

		foreach ( $accounts as $index => $account ) {
			if ( count( $accounts ) > 1 ) {
				echo sprintf( __( 'Account %d', self::TEXT_DOMAIN ), $index + 1 ) . "\n";
			}

			foreach ( $labels as $key => $label ) {
				if ( ! empty( $account[ $key ] ) ) {
					echo $label . ': ' . $this->plain_text( $account[ $key ] ) . "\n";
				}
			}

			echo "\n";
		}
	}

	/**
	 * BACS account field labels.
	 */
	private function account_labels() : array {
		return array(
			'account_name'   => __( 'Account name', self::TEXT_DOMAIN ),
			'bank_name'      => __( 'Bank name', self::TEXT_DOMAIN ),
			'account_number' => __( 'Account details', self::TEXT_DOMAIN ),
			'sort_code'      => __( 'Sort code', self::TEXT_DOMAIN ),
			'iban'           => __( 'IBAN', self::TEXT_DOMAIN ),
			'bic'            => __( 'BIC / Swift', self::TEXT_DOMAIN ),
		);
	}

	/**
	 * Replace supported variables in any rendered instruction text.
	 */
	private function replace_variables( string $text, \WC_Order $order ) : string {
		if ( '' === $text ) {
			return '';
		}

		$replacements = array(
			'{order_number}'       => $order->get_order_number(),
			'{order_total}'        => wp_strip_all_tags( $order->get_formatted_order_total() ),
			'{payment_method}'     => $order->get_payment_method_title(),
			'{billing_first_name}' => $order->get_billing_first_name(),
			'{billing_last_name}'  => $order->get_billing_last_name(),
			'{billing_email}'      => $order->get_billing_email(),
			'{site_name}'          => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{order_url}'          => $this->get_manage_order_url( $order ),
		);

		return strtr( $text, $replacements );
	}

	/**
	 * Convert HTML-ish content to plain text for plain text emails.
	 */
	private function plain_text( string $html ) : string {
		$html = preg_replace( '#<\s*br\s*/?>#i', "\n", $html );
		$html = preg_replace( '#</p\s*>#i', "\n\n", $html );
		$html = preg_replace( '#</div\s*>#i', "\n", $html );
		$text = wp_strip_all_tags( $html );
		$text = html_entity_decode( $text, ENT_QUOTES, get_bloginfo( 'charset' ) );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( $text );
	}

	/**
	 * Render the admin settings page.
	 */
	public function render_admin_page() : void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$options                = $this->get_options();
		$gateways               = $this->get_available_gateways_for_admin();
		$emails                 = $this->get_customer_order_emails_for_admin();
		$positions              = $this->email_positions();
		$detected_gateway_count = $this->count_detected_gateways( $gateways );
		$bacs_account_count     = count( $this->get_bacs_accounts() );
		$selected_email_count   = isset( $options['email_ids'] ) && is_array( $options['email_ids'] ) ? count( $options['email_ids'] ) : 0;
		$payment_settings_url   = admin_url( 'admin.php?page=wc-settings&tab=checkout' );
		$bacs_settings_url      = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=bacs' );
		$email_settings_url     = admin_url( 'admin.php?page=wc-settings&tab=email' );
		$button_color           = $this->get_button_background_color( $options );

		?>
		<div class="wrap wupei-wrap">
			<div class="wupei-hero">
				<div>
					<span class="wupei-kicker"><?php echo esc_html__( 'Free PHPVibe utility', self::TEXT_DOMAIN ); ?></span>
					<h1><?php echo esc_html__( 'Payment Email Instructions', self::TEXT_DOMAIN ); ?></h1>
					<p>
						<?php echo esc_html__( 'Show clear payment instructions in WooCommerce order emails without duplicating text manually. The plugin reads the customer-facing details from each gateway settings page and adds a simple order-management button for customers.', self::TEXT_DOMAIN ); ?>
					</p>
				</div>
				<div class="wupei-hero-actions">
					<a class="button button-primary" href="<?php echo esc_url( $payment_settings_url ); ?>"><?php echo esc_html__( 'Payment settings', self::TEXT_DOMAIN ); ?></a>
					<a class="button" href="<?php echo esc_url( $bacs_settings_url ); ?>"><?php echo esc_html__( 'Bank transfer settings', self::TEXT_DOMAIN ); ?></a>
					<a class="button" href="<?php echo esc_url( $email_settings_url ); ?>"><?php echo esc_html__( 'Email settings', self::TEXT_DOMAIN ); ?></a>
				</div>
			</div>

			<div class="wupei-status-grid" aria-label="<?php echo esc_attr__( 'Plugin status overview', self::TEXT_DOMAIN ); ?>">
				<div class="wupei-stat-card">
					<strong><?php echo 'yes' === $options['enabled'] ? esc_html__( 'On', self::TEXT_DOMAIN ) : esc_html__( 'Off', self::TEXT_DOMAIN ); ?></strong>
					<span><?php echo esc_html__( 'Instructions box status', self::TEXT_DOMAIN ); ?></span>
				</div>
				<div class="wupei-stat-card">
					<strong><?php echo esc_html( sprintf( '%d/%d', $detected_gateway_count, count( $gateways ) ) ); ?></strong>
					<span><?php echo esc_html__( 'Gateways with detected details', self::TEXT_DOMAIN ); ?></span>
				</div>
				<div class="wupei-stat-card">
					<strong><?php echo esc_html( (string) $bacs_account_count ); ?></strong>
					<span><?php echo esc_html__( 'Bank transfer accounts found', self::TEXT_DOMAIN ); ?></span>
				</div>
				<div class="wupei-stat-card">
					<strong><?php echo esc_html( (string) $selected_email_count ); ?></strong>
					<span><?php echo esc_html__( 'Customer emails selected', self::TEXT_DOMAIN ); ?></span>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'wupei_settings_group' ); ?>

				<div class="wupei-card">
					<h2><?php echo esc_html__( 'General settings', self::TEXT_DOMAIN ); ?></h2>
					<p><?php echo esc_html__( 'Keep the defaults for a clean free-plugin setup, then adjust the title, button text, and email position only when needed.', self::TEXT_DOMAIN ); ?></p>

					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row"><?php echo esc_html__( 'Enable', self::TEXT_DOMAIN ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enabled]" value="1" <?php checked( 'yes', $options['enabled'] ); ?> />
										<?php echo esc_html__( 'Show payment instructions in selected emails', self::TEXT_DOMAIN ); ?>
									</label>
								</td>
							</tr>

							<tr>
								<th scope="row"><label for="wupei-title"><?php echo esc_html__( 'Box title', self::TEXT_DOMAIN ); ?></label></th>
								<td>
									<input type="text" id="wupei-title" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[title]" value="<?php echo esc_attr( $options['title'] ); ?>" />
								</td>
							</tr>

							<tr>
								<th scope="row"><?php echo esc_html__( 'Manage order button', self::TEXT_DOMAIN ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[include_manage_order_button]" value="1" <?php checked( 'yes', $options['include_manage_order_button'] ); ?> />
										<?php echo esc_html__( 'Show a customer-facing order link button under the instructions box', self::TEXT_DOMAIN ); ?>
									</label>
									<p style="margin-top: 8px;">
										<label for="wupei-manage-order-button-text"><?php echo esc_html__( 'Button text', self::TEXT_DOMAIN ); ?></label><br />
										<input type="text" id="wupei-manage-order-button-text" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[manage_order_button_text]" value="<?php echo esc_attr( $options['manage_order_button_text'] ); ?>" />
									</p>
									<p class="description"><?php echo esc_html__( 'Logged-in customers receive their My Account order link. Guest orders receive the WooCommerce order received link with the order key.', self::TEXT_DOMAIN ); ?></p>
								</td>
							</tr>

							<tr>
								<th scope="row"><?php echo esc_html__( 'Button color', self::TEXT_DOMAIN ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[use_email_base_color]" value="1" <?php checked( 'yes', $options['use_email_base_color'] ); ?> />
										<?php echo esc_html__( 'Use the WooCommerce email base color for the button', self::TEXT_DOMAIN ); ?>
									</label>
									<p class="description"><?php echo esc_html__( 'Disable this to use a neutral dark button.', self::TEXT_DOMAIN ); ?></p>
								</td>
							</tr>

							<tr>
								<th scope="row"><label for="wupei-position"><?php echo esc_html__( 'Email position', self::TEXT_DOMAIN ); ?></label></th>
								<td>
									<select id="wupei-position" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[position]">
										<?php foreach ( $positions as $position_key => $position_data ) : ?>
											<option value="<?php echo esc_attr( $position_key ); ?>" <?php selected( $options['position'], $position_key ); ?>>
												<?php echo esc_html( $position_data['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php echo esc_html__( 'For most WooCommerce templates, “After order summary” is the clearest position.', self::TEXT_DOMAIN ); ?></p>
								</td>
							</tr>

							<tr>
								<th scope="row"><label for="wupei-priority"><?php echo esc_html__( 'Hook priority', self::TEXT_DOMAIN ); ?></label></th>
								<td>
									<input type="number" min="1" max="999" id="wupei-priority" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[priority]" value="<?php echo esc_attr( (string) $options['priority'] ); ?>" class="small-text" />
									<p class="description"><?php echo esc_html__( 'Leave this at 20 unless another email plugin needs the box to move earlier or later.', self::TEXT_DOMAIN ); ?></p>
								</td>
							</tr>

							<tr>
								<th scope="row"><?php echo esc_html__( 'Bank transfer details', self::TEXT_DOMAIN ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[include_bacs_accounts]" value="1" <?php checked( 'yes', $options['include_bacs_accounts'] ); ?> />
										<?php echo esc_html__( 'Show BACS/Direct bank transfer account table from WooCommerce settings', self::TEXT_DOMAIN ); ?>
									</label>
									<br />
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[hide_default_bacs]" value="1" <?php checked( 'yes', $options['hide_default_bacs'] ); ?> />
										<?php echo esc_html__( 'Hide WooCommerce default BACS instructions to prevent duplicate bank details', self::TEXT_DOMAIN ); ?>
									</label>
									<p class="description"><a href="<?php echo esc_url( $bacs_settings_url ); ?>"><?php echo esc_html__( 'Edit Direct bank transfer details in WooCommerce', self::TEXT_DOMAIN ); ?></a></p>
								</td>
							</tr>

							<tr>
								<th scope="row"><?php echo esc_html__( 'Gateway description', self::TEXT_DOMAIN ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[include_gateway_description]" value="1" <?php checked( 'yes', $options['include_gateway_description'] ); ?> />
										<?php echo esc_html__( 'Also show the payment method description from WooCommerce settings', self::TEXT_DOMAIN ); ?>
									</label>
									<p class="description"><?php echo esc_html__( 'Recommended: leave disabled unless you want the checkout description repeated in emails.', self::TEXT_DOMAIN ); ?></p>
								</td>
							</tr>

							<tr>
								<th scope="row"><?php echo esc_html__( 'Admin emails', self::TEXT_DOMAIN ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[show_admin_emails]" value="1" <?php checked( 'yes', $options['show_admin_emails'] ); ?> />
										<?php echo esc_html__( 'Also show in admin/new order emails', self::TEXT_DOMAIN ); ?>
									</label>
								</td>
							</tr>
						</tbody>
					</table>

					<div class="wupei-preview" aria-label="<?php echo esc_attr__( 'Email preview', self::TEXT_DOMAIN ); ?>">
						<h3><?php echo esc_html( $options['title'] ); ?></h3>
						<p><strong><?php echo esc_html__( 'Payment method:', self::TEXT_DOMAIN ); ?></strong> <?php echo esc_html__( 'Direct bank transfer', self::TEXT_DOMAIN ); ?></p>
						<p><?php echo esc_html__( 'Customer-facing instructions are pulled from the selected gateway. Bank accounts are shown in a clean table when the order uses Direct bank transfer.', self::TEXT_DOMAIN ); ?></p>
						<?php if ( 'yes' === $options['include_manage_order_button'] ) : ?>
							<a href="#" onclick="return false;" style="display:inline-block;padding:10px 16px;background:<?php echo esc_attr( $button_color ); ?>;color:#fff;text-decoration:none;border-radius:4px;font-weight:700;"><?php echo esc_html( $options['manage_order_button_text'] ); ?></a>
						<?php endif; ?>
					</div>
				</div>

				<div class="wupei-card">
					<h2><?php echo esc_html__( 'Customer emails', self::TEXT_DOMAIN ); ?></h2>
					<p><?php echo esc_html__( 'Choose where customers should receive payment instructions. The default is On-hold, Processing, and Customer invoice/order details.', self::TEXT_DOMAIN ); ?></p>

					<table class="widefat striped">
						<thead>
							<tr>
								<th style="width: 70px;"><?php echo esc_html__( 'Show', self::TEXT_DOMAIN ); ?></th>
								<th><?php echo esc_html__( 'Email', self::TEXT_DOMAIN ); ?></th>
								<th><?php echo esc_html__( 'Email ID', self::TEXT_DOMAIN ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $emails ) ) : ?>
								<tr><td colspan="3"><?php echo esc_html__( 'No WooCommerce customer order emails found.', self::TEXT_DOMAIN ); ?></td></tr>
							<?php else : ?>
								<?php foreach ( $emails as $email_id => $email_title ) : ?>
									<tr>
										<td>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[email_ids][]" value="<?php echo esc_attr( $email_id ); ?>" <?php checked( in_array( $email_id, $options['email_ids'], true ) ); ?> />
										</td>
										<td><?php echo esc_html( $email_title ); ?></td>
										<td><code><?php echo esc_html( $email_id ); ?></code></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>

				<div class="wupei-card">
					<h2><?php echo esc_html__( 'Detected payment gateways', self::TEXT_DOMAIN ); ?></h2>
					<p><?php echo esc_html__( 'The plugin automatically reads safe customer-facing fields such as instructions and payment_instructions from each gateway settings option. For Direct bank transfer it also reads WooCommerce account details.', self::TEXT_DOMAIN ); ?></p>

					<table class="widefat striped">
						<thead>
							<tr>
								<th style="width: 220px;"><?php echo esc_html__( 'Gateway', self::TEXT_DOMAIN ); ?></th>
								<th style="width: 140px;"><?php echo esc_html__( 'Gateway ID', self::TEXT_DOMAIN ); ?></th>
								<th style="width: 150px;"><?php echo esc_html__( 'Status', self::TEXT_DOMAIN ); ?></th>
								<th><?php echo esc_html__( 'Detected details', self::TEXT_DOMAIN ); ?></th>
								<th style="width: 360px;"><?php echo esc_html__( 'Optional extra note', self::TEXT_DOMAIN ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $gateways ) ) : ?>
								<tr><td colspan="5"><?php echo esc_html__( 'No WooCommerce payment gateways found.', self::TEXT_DOMAIN ); ?></td></tr>
							<?php else : ?>
								<?php foreach ( $gateways as $gateway_id => $gateway_title ) : ?>
									<?php
									$summary      = $this->get_gateway_detection_summary( $gateway_id );
									$has_detected = $this->gateway_has_detected_details( $gateway_id );
									?>
									<tr>
										<td><strong><?php echo esc_html( $gateway_title ); ?></strong></td>
										<td><code><?php echo esc_html( $gateway_id ); ?></code></td>
										<td>
											<?php if ( $has_detected ) : ?>
												<span class="wupei-pill wupei-pill-ok"><?php echo esc_html__( 'Auto detected', self::TEXT_DOMAIN ); ?></span>
											<?php else : ?>
												<span class="wupei-pill wupei-pill-warning"><?php echo esc_html__( 'Needs note', self::TEXT_DOMAIN ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo wp_kses_post( $summary ); ?></td>
										<td>
											<textarea rows="5" style="width: 100%;" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[gateway_extra_notes][<?php echo esc_attr( $gateway_id ); ?>]"><?php echo esc_textarea( $options['gateway_extra_notes'][ $gateway_id ] ?? '' ); ?></textarea>
											<p class="description">
												<?php echo esc_html__( 'Optional. Appended after the automatic WooCommerce gateway details.', self::TEXT_DOMAIN ); ?>
											</p>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>

					<div class="wupei-note">
						<?php echo esc_html__( 'Variables supported in gateway instructions and extra notes:', self::TEXT_DOMAIN ); ?>
						<code>{order_number}</code>,
						<code>{order_total}</code>,
						<code>{payment_method}</code>,
						<code>{billing_first_name}</code>,
						<code>{billing_last_name}</code>,
						<code>{billing_email}</code>,
						<code>{site_name}</code>,
						<code>{order_url}</code>
					</div>
				</div>

				<?php submit_button( __( 'Save settings', self::TEXT_DOMAIN ) ); ?>

				<div class="wupei-free-note">
					<?php echo wp_kses_post( __( 'A small free utility from PHPVibe. While you build your store workflow, consider checking the other practical WooCommerce tools at <a href="https://PHPVibe.com" target="_blank" rel="noopener noreferrer">PHPVibe.com</a>.', self::TEXT_DOMAIN ) ); ?>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Count gateways where the plugin can detect customer-facing details automatically.
	 */
	private function count_detected_gateways( array $gateways ) : int {
		$count = 0;

		foreach ( array_keys( $gateways ) as $gateway_id ) {
			if ( $this->gateway_has_detected_details( (string) $gateway_id ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Check whether a gateway has instruction content that can be shown automatically.
	 */
	private function gateway_has_detected_details( string $gateway_id ) : bool {
		$gateway_id = sanitize_key( $gateway_id );
		$settings   = get_option( 'woocommerce_' . $gateway_id . '_settings', array() );
		$settings   = is_array( $settings ) ? $settings : array();
		$gateway    = $this->get_gateway_instance( $gateway_id );

		if ( '' !== $this->get_setting_or_gateway_value( $settings, $gateway, $this->detectable_instruction_keys() ) ) {
			return true;
		}

		if ( 'bacs' === $gateway_id && ! empty( $this->get_bacs_accounts() ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Gateway option keys that are safe and likely to be customer-facing.
	 */
	private function detectable_instruction_keys() : array {
		return array(
			'instructions',
			'instruction',
			'email_instructions',
			'customer_instructions',
			'payment_instructions',
			'order_instructions',
			'thankyou_instructions',
			'thank_you_instructions',
			'receipt_instructions',
			'customer_message',
		);
	}

	/**
	 * Admin helper: gateways list.
	 */
	private function get_available_gateways_for_admin() : array {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return array();
		}

		$list     = array();
		$gateways = WC()->payment_gateways()->payment_gateways();

		foreach ( $gateways as $gateway_id => $gateway ) {
			$title = $gateway_id;

			if ( is_object( $gateway ) && method_exists( $gateway, 'get_title' ) ) {
				$title = $gateway->get_title();
			} elseif ( is_object( $gateway ) && isset( $gateway->title ) ) {
				$title = $gateway->title;
			}

			$list[ sanitize_key( $gateway_id ) ] = (string) $title;
		}

		ksort( $list );

		return $list;
	}

	/**
	 * Admin helper: customer order emails.
	 */
	private function get_customer_order_emails_for_admin() : array {
		if ( ! function_exists( 'WC' ) || ! WC()->mailer() ) {
			return array();
		}

		$emails = WC()->mailer()->get_emails();
		$list   = array();

		foreach ( $emails as $email ) {
			if ( ! is_object( $email ) || empty( $email->id ) ) {
				continue;
			}

			$email_id = sanitize_key( $email->id );

			if ( 0 !== strpos( $email_id, 'customer_' ) ) {
				continue;
			}

			// Skip non-order account emails where the order hook is not relevant.
			if ( in_array( $email_id, array( 'customer_new_account', 'customer_reset_password' ), true ) ) {
				continue;
			}

			$title = isset( $email->title ) ? $email->title : $email_id;
			$list[ $email_id ] = (string) $title;
		}

		return $list;
	}

	/**
	 * Admin helper: summarize what will be pulled from a gateway.
	 */
	private function get_gateway_detection_summary( string $gateway_id ) : string {
		$settings = get_option( 'woocommerce_' . sanitize_key( $gateway_id ) . '_settings', array() );
		$settings = is_array( $settings ) ? $settings : array();

		$found = array();

		foreach ( $this->detectable_instruction_keys() as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				$found[] = '<code>' . esc_html( $key ) . '</code>';
			}
		}

		if ( ! empty( $settings['description'] ) ) {
			$found[] = '<code>description</code>';
		}

		if ( 'bacs' === sanitize_key( $gateway_id ) ) {
			$accounts = $this->get_bacs_accounts();
			if ( ! empty( $accounts ) ) {
				$found[] = esc_html( sprintf( _n( '%d bank account', '%d bank accounts', count( $accounts ), self::TEXT_DOMAIN ), count( $accounts ) ) );
			}
		}

		if ( empty( $found ) ) {
			return esc_html__( 'No customer-facing instruction fields detected. Use the optional extra note if this gateway stores its instructions in custom fields.', self::TEXT_DOMAIN );
		}

		return implode( ', ', $found );
	}
}
