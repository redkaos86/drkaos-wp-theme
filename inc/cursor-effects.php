<?php
/**
 * Effetti che seguono il mouse: nebbia fluida (WebGL), alone, scia, scintille, bolle,
 * onde al clic e pulsanti magnetici. Si impostano in Personalizza → Cursore personalizzato
 * e funzionano anche senza il cursore personalizzato.
 *
 * Non partono su touch, con "riduci movimento" o quando il visitatore ferma le animazioni
 * dal pannello di accessibilità.
 *
 * @package DrKaosWPTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Effetti disponibili.
 *
 * @return array
 */
function drkaos_fx_effects() {
	return array(
		'none'    => __( 'Nessuno', 'drkaos-wp-theme' ),
		'fog'     => __( 'Nebbia fluida', 'drkaos-wp-theme' ),
		'glow'    => __( 'Alone luminoso', 'drkaos-wp-theme' ),
		'trail'   => __( 'Scia', 'drkaos-wp-theme' ),
		'sparkle' => __( 'Scintille', 'drkaos-wp-theme' ),
		'bubbles' => __( 'Bolle', 'drkaos-wp-theme' ),
	);
}

/**
 * Valori di partenza.
 *
 * @return array
 */
function drkaos_fx_defaults() {
	return array(
		'effect'    => 'none',
		'rainbow'   => false,
		'intensity' => 5,
		'size'      => 5,
		'blend'     => 'normal',
		'ripple'    => false,
		'magnetic'  => false,
	);
}

/**
 * Valore di un'impostazione.
 *
 * @param string $key Chiave.
 * @return mixed
 */
function drkaos_fx_opt( $key ) {
	$defaults = drkaos_fx_defaults();
	return get_theme_mod( 'drkaos_fx_' . $key, $defaults[ $key ] );
}

/**
 * Effetti che hanno un proprio colore (le onde al clic hanno il loro, indipendente dall'effetto scelto).
 *
 * @return array chiave => etichetta del selettore colore.
 */
function drkaos_fx_color_labels() {
	return array(
		'fog'     => __( 'Colore della nebbia', 'drkaos-wp-theme' ),
		'glow'    => __( 'Colore dell’alone', 'drkaos-wp-theme' ),
		'trail'   => __( 'Colore della scia', 'drkaos-wp-theme' ),
		'sparkle' => __( 'Colore delle scintille', 'drkaos-wp-theme' ),
		'bubbles' => __( 'Colore delle bolle', 'drkaos-wp-theme' ),
		'ripple'  => __( 'Colore delle onde al clic', 'drkaos-wp-theme' ),
	);
}

/**
 * Colore di un effetto: il suo, altrimenti il vecchio colore unico, altrimenti l'accento del brand.
 *
 * @param string $effect Chiave dell'effetto.
 * @return string
 */
function drkaos_fx_color( $effect ) {
	$choices = array(
		get_theme_mod( 'drkaos_fx_color_' . $effect, '' ),
		get_theme_mod( 'drkaos_fx_color', '' ),
		get_theme_mod( 'drkaos_accent', '#00e0b5' ),
	);
	foreach ( $choices as $choice ) {
		$color = sanitize_hex_color( $choice );
		if ( $color ) {
			return $color;
		}
	}
	return '#00e0b5';
}

/**
 * Controlli nel Customizer, nella sezione del cursore.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function drkaos_fx_customize_register( $wp_customize ) {
	$d    = drkaos_fx_defaults();
	$bool = 'rest_sanitize_boolean';
	$step = function ( $v ) {
		return max( 1, min( 10, absint( $v ) ) );
	};
	$range = array( 'min' => 1, 'max' => 10, 'step' => 1 );

	$fields = array(
		'effect'    => array(
			function ( $v ) {
				return array_key_exists( $v, drkaos_fx_effects() ) ? $v : 'none';
			},
			array( 'label' => __( 'Effetto che segue il mouse', 'drkaos-wp-theme' ), 'description' => __( 'Funziona anche con il cursore personalizzato spento.', 'drkaos-wp-theme' ), 'type' => 'select', 'choices' => drkaos_fx_effects() ),
		),
		'rainbow'   => array( $bool, array( 'label' => __( 'Effetto multicolore (ignora i colori scelti)', 'drkaos-wp-theme' ), 'type' => 'checkbox' ) ),
		'intensity' => array( $step, array( 'label' => __( 'Intensità dell’effetto', 'drkaos-wp-theme' ), 'type' => 'range', 'input_attrs' => $range ) ),
		'size'      => array( $step, array( 'label' => __( 'Ampiezza dell’effetto', 'drkaos-wp-theme' ), 'type' => 'range', 'input_attrs' => $range ) ),
		'blend'     => array(
			function ( $v ) {
				return 'screen' === $v ? 'screen' : 'normal';
			},
			array(
				'label'   => __( 'Fusione con la pagina', 'drkaos-wp-theme' ),
				'type'    => 'select',
				'choices' => array(
					'normal' => __( 'Normale (va bene su chiaro e scuro)', 'drkaos-wp-theme' ),
					'screen' => __( 'Luminosa (per siti scuri)', 'drkaos-wp-theme' ),
				),
			),
		),
		'ripple'    => array( $bool, array( 'label' => __( 'Onde al clic', 'drkaos-wp-theme' ), 'type' => 'checkbox' ) ),
		'magnetic'  => array( $bool, array( 'label' => __( 'Pulsanti magnetici (seguono leggermente il mouse)', 'drkaos-wp-theme' ), 'description' => __( 'Anche su qualsiasi elemento con data-cursor="magnet".', 'drkaos-wp-theme' ), 'type' => 'checkbox' ) ),
	);

	foreach ( $fields as $key => $f ) {
		$wp_customize->add_setting( 'drkaos_fx_' . $key, array( 'default' => $d[ $key ], 'sanitize_callback' => $f[0] ) );
		$wp_customize->add_control( 'drkaos_fx_' . $key, array_merge( $f[1], array( 'section' => 'drkaos_cursor' ) ) );

		// Sotto il menu dell'effetto i colori dei vari effetti; sotto "Onde al clic" il loro colore.
		if ( 'effect' === $key ) {
			foreach ( array( 'fog', 'glow', 'trail', 'sparkle', 'bubbles' ) as $effect ) {
				drkaos_fx_add_color_control( $wp_customize, $effect );
			}
		} elseif ( 'ripple' === $key ) {
			drkaos_fx_add_color_control( $wp_customize, 'ripple' );
		}
	}
}
add_action( 'customize_register', 'drkaos_fx_customize_register', 20 );

/**
 * Un selettore colore per un effetto.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 * @param string               $effect       Chiave dell'effetto.
 */
function drkaos_fx_add_color_control( $wp_customize, $effect ) {
	$labels = drkaos_fx_color_labels();
	$wp_customize->add_setting( 'drkaos_fx_color_' . $effect, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'drkaos_fx_color_' . $effect,
			array(
				'label'           => $labels[ $effect ],
				'description'     => __( 'Vuoto = colore accento del brand.', 'drkaos-wp-theme' ),
				'section'         => 'drkaos_cursor',
				'active_callback' => function () use ( $effect ) {
					return 'ripple' === $effect ? (bool) drkaos_fx_opt( 'ripple' ) : drkaos_fx_opt( 'effect' ) === $effect;
				},
			)
		)
	);
}


/** CSS e JS sul sito, solo se serve. */
function drkaos_fx_enqueue() {
	$effect   = drkaos_fx_opt( 'effect' );
	$ripple   = (bool) drkaos_fx_opt( 'ripple' );
	$magnetic = (bool) drkaos_fx_opt( 'magnetic' );

	if ( 'none' === $effect && ! $ripple && ! $magnetic ) {
		return;
	}
	// Mai in dashboard o dentro l'editor di Elementor.
	if ( is_admin() || isset( $_GET['elementor-preview'] ) || ! apply_filters( 'drkaos_fx_enabled', true ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}

	wp_enqueue_style( 'drkaos-fx', DRKAOS_THEME_URL . '/assets/css/cursor-fx.css', array(), drkaos_asset_ver( '/assets/css/cursor-fx.css' ) );
	wp_enqueue_script( 'drkaos-fx', DRKAOS_THEME_URL . '/assets/js/cursor-fx.js', array(), drkaos_asset_ver( '/assets/js/cursor-fx.js' ), true );
	wp_add_inline_script(
		'drkaos-fx',
		'window.drkaosFx = ' . drkaos_json(
			array(
				'effect'    => $effect,
				'color'       => drkaos_fx_color( 'none' === $effect ? 'ripple' : $effect ),
				'rippleColor' => drkaos_fx_color( 'ripple' ),
				'rainbow'   => (bool) drkaos_fx_opt( 'rainbow' ),
				'intensity' => (int) drkaos_fx_opt( 'intensity' ),
				'size'      => (int) drkaos_fx_opt( 'size' ),
				'blend'     => drkaos_fx_opt( 'blend' ),
				'ripple'    => $ripple,
				'magnetic'  => $magnetic,
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'drkaos_fx_enqueue' );
