<?php
/**
 * Plugin Name:       Insurance Panda: Car Insurance Minimums by State
 * Plugin URI:        https://github.com/insurance-panda/us-car-insurance-minimums-by-state
 * Description:       Show the minimum car insurance each U.S. state requires, as a table of all 50 states and D.C. or as a card for one state. The data ships with the plugin and was checked against official state sources.
 * Version:           1.1.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            Insurance Panda
 * Author URI:        https://www.insurancepanda.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       insurance-panda-car-insurance-minimums-by-state
 *
 * @package USCIM
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'USCIM_VERSION', '1.1.0' );
define( 'USCIM_FILE', __FILE__ );
define( 'USCIM_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Load the bundled state data once per request.
 *
 * @return array{data_version:string,checked:string,states:array<string,array>}
 */
function uscim_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$data = array(
		'data_version' => '',
		'checked'      => '',
		'states'       => array(),
	);
	$file = USCIM_DIR . 'data/state-minimums.json';
	if ( is_readable( $file ) ) {
		$decoded = wp_json_file_decode( $file, array( 'associative' => true ) );
		if ( is_array( $decoded ) && ! empty( $decoded['states'] ) ) {
			$data = $decoded;
		}
	}
	return $data;
}

/**
 * Format a whole-dollar amount.
 *
 * @param int $amount Dollars.
 * @return string
 */
function uscim_money( $amount ) {
	return '$' . number_format_i18n( (int) $amount );
}

/**
 * The date the data was last checked, formatted for the site.
 *
 * @return string
 */
function uscim_checked_date() {
	$data = uscim_data();
	$time = strtotime( $data['checked'] . ' 12:00:00 UTC' );
	return $time ? date_i18n( get_option( 'date_format' ), $time ) : '';
}

/**
 * Translate the fault-system label stored in the data file.
 *
 * @param string $fault Label from the data file.
 * @return string
 */
function uscim_fault_label( $fault ) {
	switch ( $fault ) {
		case 'No-fault':
			return __( 'No-fault', 'insurance-panda-car-insurance-minimums-by-state' );
		case 'Choice no-fault':
			return __( 'Choice no-fault', 'insurance-panda-car-insurance-minimums-by-state' );
		default:
			return __( 'At-fault', 'insurance-panda-car-insurance-minimums-by-state' );
	}
}

/**
 * Turn a yes/no style attribute into a boolean.
 *
 * @param mixed $value Raw attribute value.
 * @return bool
 */
function uscim_truthy( $value ) {
	if ( is_bool( $value ) ) {
		return $value;
	}
	return in_array( strtolower( trim( (string) $value ) ), array( '1', 'yes', 'true', 'on' ), true );
}

/**
 * Should the optional credit link be shown?
 *
 * The credit is off unless the site owner turns it on in Settings or sets credit="yes".
 *
 * @param string $attr The credit attribute ('' means use the site setting).
 * @return bool
 */
function uscim_show_credit( $attr ) {
	if ( '' === trim( (string) $attr ) ) {
		return (bool) get_option( 'uscim_show_credit', 0 );
	}
	return uscim_truthy( $attr );
}

/**
 * Footer line under a table or card.
 *
 * @param bool $credit Whether to include the optional credit link.
 * @return string HTML.
 */
function uscim_footer_line( $credit ) {
	$date = uscim_checked_date();
	if ( $credit ) {
		$text = sprintf(
			/* translators: 1: opening link tag, 2: closing link tag, 3: date. */
			__( 'Data: %1$sInsurance Panda%2$s open dataset, checked against official state sources on %3$s.', 'insurance-panda-car-insurance-minimums-by-state' ),
			'<a href="' . esc_url( 'https://www.insurancepanda.com/' ) . '">',
			'</a>',
			esc_html( $date )
		);
		return '<p class="uscim-foot">' . wp_kses( $text, array( 'a' => array( 'href' => array() ) ) ) . '</p>';
	}
	return '<p class="uscim-foot">' . esc_html(
		sprintf(
			/* translators: %s: date. */
			__( 'Checked against official state sources on %s. Laws change, so confirm with your state.', 'insurance-panda-car-insurance-minimums-by-state' ),
			$date
		)
	) . '</p>';
}

/**
 * Plain-language list of the other coverage a state requires.
 *
 * @param array $state One state's record.
 * @return string Escaped HTML.
 */
function uscim_also_html( $state ) {
	if ( empty( $state['also'] ) ) {
		return esc_html__( 'Nothing else', 'insurance-panda-car-insurance-minimums-by-state' );
	}
	$parts = array();
	foreach ( $state['also'] as $item ) {
		$parts[] = esc_html( $item['name'] . ': ' . $item['amount'] );
	}
	return implode( '<br>', $parts );
}

/**
 * The year a state's current liability limits took effect, as text.
 *
 * @param array $state One state's record.
 * @return array{0:string,1:bool} The text, and whether the exact year is unconfirmed.
 */
function uscim_since_text( $state ) {
	$low  = isset( $state['since_low'] ) ? (int) $state['since_low'] : 0;
	$high = isset( $state['since_high'] ) ? (int) $state['since_high'] : 0;
	$kind = isset( $state['since_kind'] ) ? $state['since_kind'] : 'exact';
	if ( $high < 1900 ) {
		return array( '', false );
	}
	if ( 'by' === $kind ) {
		/* translators: %d: a year. */
		return array( sprintf( __( '%d or earlier', 'insurance-panda-car-insurance-minimums-by-state' ), $high ), true );
	}
	if ( 'range' === $kind && $low >= 1900 && $low < $high ) {
		/* translators: 1: first possible year, 2: last possible year. */
		return array( sprintf( __( 'Between %1$d and %2$d', 'insurance-panda-car-insurance-minimums-by-state' ), $low, $high ), true );
	}
	return array( (string) $high, false );
}

/**
 * Parse a list of state codes from a shortcode attribute.
 *
 * @param string $raw Comma-separated two-letter codes.
 * @return string[] Valid codes, in the order given.
 */
function uscim_parse_states( $raw ) {
	$data  = uscim_data();
	$codes = array();
	foreach ( preg_split( '/[\s,]+/', strtoupper( (string) $raw ) ) as $code ) {
		if ( '' !== $code && isset( $data['states'][ $code ] ) && ! in_array( $code, $codes, true ) ) {
			$codes[] = $code;
		}
	}
	return $codes;
}

/**
 * Render the table of states.
 *
 * @param array $atts Attributes: states, sources, since, credit, caption.
 * @return string HTML.
 */
function uscim_render_table( $atts ) {
	$atts = shortcode_atts(
		array(
			'states'  => '',
			'sources' => 'no',
			'since'   => 'no',
			'credit'  => '',
			'caption' => '',
		),
		$atts,
		'state_car_insurance_minimums'
	);
	$data = uscim_data();
	if ( empty( $data['states'] ) ) {
		return '';
	}
	wp_enqueue_style( 'uscim-style' );

	$codes   = uscim_parse_states( $atts['states'] );
	$codes   = $codes ? $codes : array_keys( $data['states'] );
	$sources = uscim_truthy( $atts['sources'] );
	$since   = uscim_truthy( $atts['since'] );
	$caption = '' !== trim( $atts['caption'] ) ? $atts['caption'] : __( 'Minimum car insurance required by state', 'insurance-panda-car-insurance-minimums-by-state' );

	$html  = '<div class="uscim-wrap' . ( $sources ? ' uscim-has-sources' : '' ) . ( $since ? ' uscim-has-since' : '' ) . '"><div class="uscim-scroll" role="region" tabindex="0" aria-label="' . esc_attr( $caption ) . '"><table class="uscim-table">';
	$html .= '<caption>' . esc_html( $caption ) . '</caption><thead><tr>';
	$html .= '<th scope="col">' . esc_html__( 'State', 'insurance-panda-car-insurance-minimums-by-state' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'Minimum liability', 'insurance-panda-car-insurance-minimums-by-state' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'Also required', 'insurance-panda-car-insurance-minimums-by-state' ) . '</th>';
	$html .= '<th scope="col">' . esc_html__( 'System', 'insurance-panda-car-insurance-minimums-by-state' ) . '</th>';
	if ( $since ) {
		$html .= '<th scope="col">' . esc_html__( 'In force since', 'insurance-panda-car-insurance-minimums-by-state' ) . '</th>';
	}
	if ( $sources ) {
		$html .= '<th scope="col">' . esc_html__( 'Official source', 'insurance-panda-car-insurance-minimums-by-state' ) . '</th>';
	}
	$html .= '</tr></thead><tbody>';

	foreach ( $codes as $code ) {
		$s     = $data['states'][ $code ];
		$html .= '<tr><th scope="row">' . esc_html( $s['name'] ) . '</th><td>';
		if ( $s['bi_person'] > 0 ) {
			$html .= '<strong>' . esc_html( $s['shorthand'] ) . '</strong><br><span class="uscim-small">' . esc_html( uscim_money( $s['bi_person'] ) . ' / ' . uscim_money( $s['bi_accident'] ) . ' / ' . uscim_money( $s['pd'] ) ) . '</span>';
		} else {
			$html .= esc_html(
				sprintf(
					/* translators: %s: dollar amount. */
					__( '%s property damage. Bodily injury liability not required.', 'insurance-panda-car-insurance-minimums-by-state' ),
					uscim_money( $s['pd'] )
				)
			);
		}
		if ( ! $s['mandatory'] ) {
			$html .= '<br><span class="uscim-small">' . esc_html__( 'Applies when a policy is bought.', 'insurance-panda-car-insurance-minimums-by-state' ) . '</span>';
		}
		$html .= '</td><td>' . uscim_also_html( $s ) . '</td><td>' . esc_html( uscim_fault_label( $s['fault'] ) ) . '</td>';
		if ( $since ) {
			list( $since_text, $since_unsure ) = uscim_since_text( $s );
			$html                             .= '<td class="uscim-since">' . esc_html( $since_text );
			if ( $since_unsure ) {
				$html .= '<br><span class="uscim-small">' . esc_html__( 'Exact year not confirmed', 'insurance-panda-car-insurance-minimums-by-state' ) . '</span>';
			}
			$html .= '</td>';
		}
		if ( $sources ) {
			$html .= '<td><a href="' . esc_url( $s['source_url'] ) . '" rel="nofollow noopener">' . esc_html( $s['source_name'] ) . '</a></td>';
		}
		$html .= '</tr>';
	}

	$html .= '</tbody></table></div>';
	$html .= '<p class="uscim-key">' . esc_html__( 'Liability limits are bodily injury per person / bodily injury per crash / property damage.', 'insurance-panda-car-insurance-minimums-by-state' );
	if ( $since ) {
		$html .= ' ' . esc_html__( '"In force since" is the year the current liability limits took effect.', 'insurance-panda-car-insurance-minimums-by-state' );
	}
	$html .= '</p>';
	$html .= uscim_footer_line( uscim_show_credit( $atts['credit'] ) ) . '</div>';
	return $html;
}

/**
 * Render a card for one state.
 *
 * @param array $atts Attributes: state, sources, since, credit, heading.
 * @return string HTML.
 */
function uscim_render_card( $atts ) {
	$atts = shortcode_atts(
		array(
			'state'   => '',
			'sources' => 'no',
			'since'   => 'no',
			'credit'  => '',
			'heading' => 'h3',
		),
		$atts,
		'state_car_insurance_minimum'
	);
	$data  = uscim_data();
	$codes = uscim_parse_states( $atts['state'] );
	if ( empty( $codes ) ) {
		return current_user_can( 'edit_posts' ) ? '<p class="uscim-foot">' . esc_html__( 'Car insurance minimums: add a two-letter state code, for example state="TX".', 'insurance-panda-car-insurance-minimums-by-state' ) . '</p>' : '';
	}
	wp_enqueue_style( 'uscim-style' );

	$s   = $data['states'][ $codes[0] ];
	$tag = in_array( strtolower( $atts['heading'] ), array( 'h2', 'h3', 'h4', 'h5' ), true ) ? strtolower( $atts['heading'] ) : 'h3';

	$html  = '<div class="uscim-wrap uscim-card">';
	$html .= '<' . $tag . ' class="uscim-title">' . esc_html(
		sprintf(
			/* translators: %s: state name. */
			__( 'Minimum car insurance in %s', 'insurance-panda-car-insurance-minimums-by-state' ),
			$s['name']
		)
	) . '</' . $tag . '>';

	$html .= '<ul class="uscim-list">';
	if ( $s['bi_person'] > 0 ) {
		$html .= '<li><strong>' . esc_html( uscim_money( $s['bi_person'] ) ) . '</strong> ' . esc_html__( 'for injuries to one person', 'insurance-panda-car-insurance-minimums-by-state' ) . '</li>';
		$html .= '<li><strong>' . esc_html( uscim_money( $s['bi_accident'] ) ) . '</strong> ' . esc_html__( 'for all injuries in one crash', 'insurance-panda-car-insurance-minimums-by-state' ) . '</li>';
	} else {
		$html .= '<li>' . esc_html__( 'Bodily injury liability is not required for most drivers', 'insurance-panda-car-insurance-minimums-by-state' ) . '</li>';
	}
	$html .= '<li><strong>' . esc_html( uscim_money( $s['pd'] ) ) . '</strong> ' . esc_html__( 'for damage to other people\'s property', 'insurance-panda-car-insurance-minimums-by-state' ) . '</li>';
	$html .= '</ul>';

	if ( $s['bi_person'] > 0 ) {
		$html .= '<p class="uscim-row">' . esc_html(
			sprintf(
				/* translators: %s: liability limits such as 25/50/25. */
				__( 'Insurers write this as %s.', 'insurance-panda-car-insurance-minimums-by-state' ),
				$s['shorthand']
			)
		) . '</p>';
	}
	$html .= '<p class="uscim-row"><strong>' . esc_html__( 'Also required:', 'insurance-panda-car-insurance-minimums-by-state' ) . '</strong> ' . str_replace( '<br>', '; ', uscim_also_html( $s ) ) . '</p>';
	$html .= '<p class="uscim-row"><strong>' . esc_html__( 'System:', 'insurance-panda-car-insurance-minimums-by-state' ) . '</strong> ' . esc_html( uscim_fault_label( $s['fault'] ) ) . '</p>';
	if ( uscim_truthy( $atts['since'] ) ) {
		list( $since_text, $since_unsure ) = uscim_since_text( $s );
		if ( '' !== $since_text ) {
			$html .= '<p class="uscim-row"><strong>' . esc_html__( 'In force since:', 'insurance-panda-car-insurance-minimums-by-state' ) . '</strong> ' . esc_html( $since_text );
			if ( $since_unsure ) {
				$html .= ' <span class="uscim-small">(' . esc_html__( 'exact year not confirmed', 'insurance-panda-car-insurance-minimums-by-state' ) . ')</span>';
			}
			$html .= '</p>';
		}
	}
	if ( ! empty( $s['note'] ) ) {
		$html .= '<p class="uscim-row uscim-small">' . esc_html( $s['note'] ) . '</p>';
	}
	if ( uscim_truthy( $atts['sources'] ) ) {
		$html .= '<p class="uscim-row uscim-small">' . esc_html__( 'Official source:', 'insurance-panda-car-insurance-minimums-by-state' ) . ' <a href="' . esc_url( $s['source_url'] ) . '" rel="nofollow noopener">' . esc_html( $s['source_name'] ) . '</a></p>';
	}
	$html .= uscim_footer_line( uscim_show_credit( $atts['credit'] ) ) . '</div>';
	return $html;
}

/**
 * Register the stylesheet, shortcodes and block.
 */
function uscim_init() {
	wp_register_style( 'uscim-style', plugins_url( 'assets/css/style.css', USCIM_FILE ), array(), USCIM_VERSION );

	add_shortcode( 'state_car_insurance_minimums', 'uscim_render_table' );
	add_shortcode( 'state_car_insurance_minimum', 'uscim_render_card' );

	wp_register_script(
		'uscim-block',
		plugins_url( 'assets/js/block.js', USCIM_FILE ),
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		USCIM_VERSION,
		true
	);
	$states = array();
	$data   = uscim_data();
	foreach ( $data['states'] as $code => $state ) {
		$states[] = array(
			'value' => $code,
			'label' => $state['name'],
		);
	}
	wp_add_inline_script( 'uscim-block', 'window.uscimStates = ' . wp_json_encode( $states ) . ';', 'before' );
	wp_set_script_translations( 'uscim-block', 'insurance-panda-car-insurance-minimums-by-state' );

	register_block_type(
		'uscim/minimums',
		array(
			'api_version'           => 3,
			'title'                 => __( 'State Car Insurance Minimums', 'insurance-panda-car-insurance-minimums-by-state' ),
			'description'           => __( 'A table of every state\'s minimum car insurance, or a card for one state.', 'insurance-panda-car-insurance-minimums-by-state' ),
			'category'              => 'widgets',
			'icon'                  => 'shield',
			'keywords'              => array( 'insurance', 'car', 'auto', 'state' ),
			'editor_script_handles' => array( 'uscim-block' ),
			'style_handles'         => array( 'uscim-style' ),
			'attributes'            => array(
				'display' => array(
					'type'    => 'string',
					'default' => 'table',
				),
				'state'   => array(
					'type'    => 'string',
					'default' => 'TX',
				),
				'sources' => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'since'   => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			'supports'              => array( 'html' => false ),
			'render_callback'       => 'uscim_render_block',
		)
	);
}
add_action( 'init', 'uscim_init' );

/**
 * Server-side render for the block.
 *
 * @param array $attributes Block attributes.
 * @return string HTML.
 */
function uscim_render_block( $attributes ) {
	$sources = ! empty( $attributes['sources'] ) ? 'yes' : 'no';
	$since   = ! empty( $attributes['since'] ) ? 'yes' : 'no';
	if ( isset( $attributes['display'] ) && 'card' === $attributes['display'] ) {
		return uscim_render_card(
			array(
				'state'   => isset( $attributes['state'] ) ? $attributes['state'] : '',
				'sources' => $sources,
				'since'   => $since,
			)
		);
	}
	return uscim_render_table(
		array(
			'sources' => $sources,
			'since'   => $since,
		)
	);
}

/**
 * Settings: one checkbox for the optional credit link.
 */
function uscim_register_settings() {
	register_setting(
		'uscim_settings',
		'uscim_show_credit',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'default'           => 0,
		)
	);
}
add_action( 'admin_init', 'uscim_register_settings' );

/**
 * Add the settings page under Settings.
 */
function uscim_admin_menu() {
	add_options_page(
		__( 'Car Insurance Minimums', 'insurance-panda-car-insurance-minimums-by-state' ),
		__( 'Car Insurance Minimums', 'insurance-panda-car-insurance-minimums-by-state' ),
		'manage_options',
		'uscim',
		'uscim_settings_page'
	);
}
add_action( 'admin_menu', 'uscim_admin_menu' );

/**
 * Output the settings page.
 */
function uscim_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$data = uscim_data();
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Car Insurance Minimums by State', 'insurance-panda-car-insurance-minimums-by-state' ); ?></h1>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: dataset version, 2: date. */
					__( 'Data version %1$s, checked against official state sources on %2$s. New data arrives with plugin updates.', 'insurance-panda-car-insurance-minimums-by-state' ),
					$data['data_version'],
					uscim_checked_date()
				)
			);
			?>
		</p>
		<h2><?php echo esc_html__( 'How to use it', 'insurance-panda-car-insurance-minimums-by-state' ); ?></h2>
		<p><?php echo esc_html__( 'Add the "State Car Insurance Minimums" block, or paste one of these shortcodes:', 'insurance-panda-car-insurance-minimums-by-state' ); ?></p>
		<p><code>[state_car_insurance_minimums]</code> <?php echo esc_html__( 'All 50 states and D.C.', 'insurance-panda-car-insurance-minimums-by-state' ); ?></p>
		<p><code>[state_car_insurance_minimums states="TX,OK,LA" sources="yes"]</code> <?php echo esc_html__( 'Chosen states, with a link to each official source.', 'insurance-panda-car-insurance-minimums-by-state' ); ?></p>
		<p><code>[state_car_insurance_minimum state="TX"]</code> <?php echo esc_html__( 'A card for one state.', 'insurance-panda-car-insurance-minimums-by-state' ); ?></p>
		<p><code>[state_car_insurance_minimums since="yes"]</code> <?php echo esc_html__( 'Adds the year each state\'s current limits took effect. Works on the card too.', 'insurance-panda-car-insurance-minimums-by-state' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'uscim_settings' ); ?>
			<h2><?php echo esc_html__( 'Credit link', 'insurance-panda-car-insurance-minimums-by-state' ); ?></h2>
			<label>
				<input type="checkbox" name="uscim_show_credit" value="1" <?php checked( 1, (int) get_option( 'uscim_show_credit', 0 ) ); ?>>
				<?php echo esc_html__( 'Show a small "Data: Insurance Panda" link under tables and cards. Off by default.', 'insurance-panda-car-insurance-minimums-by-state' ); ?>
			</label>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Add a Settings link on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function uscim_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=uscim' ) ) . '">' . esc_html__( 'Settings', 'insurance-panda-car-insurance-minimums-by-state' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'uscim_action_links' );
