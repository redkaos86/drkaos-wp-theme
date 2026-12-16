<?php
/**
 * Pulsante "Torna su": anello di avanzamento, icone, forme, colori ed effetti.
 * Si imposta in Personalizza → Pulsante "Torna su" (spento di default).
 *
 * @package DrKaosWPTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Valori di partenza.
 *
 * @return array
 */
function drkaos_top_defaults() {
	return array(
		'enable'   => false,
		'icon'     => 'arrow',
		'shape'    => 'circle',
		'progress' => true,
		'gradient' => false,
		'grad1'    => '#00e0b5',
		'grad2'    => '#4f7bff',
		'grad3'    => '#ff4fd8',
		'side'     => 'right',
		'bottom'   => 24,
		'size'     => 54,
		'color'    => '',
		'ink'      => '',
		'entrance' => 'slide',
		'hover'    => 'lift',
		'after'    => 400,
	);
}

/**
 * Valore di un'impostazione.
 *
 * @param string $key Chiave.
 * @return mixed
 */
function drkaos_top_opt( $key ) {
	$defaults = drkaos_top_defaults();
	return get_theme_mod( 'drkaos_top_' . $key, $defaults[ $key ] );
}

/**
 * Scelte dei menu.
 *
 * @param string $key Chiave.
 * @return array
 */
function drkaos_top_choices( $key ) {
	$all = array(
		'icon'     => array(
			'arrow'   => __( 'Freccia', 'drkaos-wp-theme' ),
			'chevron' => __( 'Punta', 'drkaos-wp-theme' ),
			'double'  => __( 'Doppia punta', 'drkaos-wp-theme' ),
			'rocket'  => __( 'Razzo (parte al clic)', 'drkaos-wp-theme' ),
		),
		'shape'    => array(
			'circle'  => __( 'Cerchio', 'drkaos-wp-theme' ),
			'rounded' => __( 'Quadrato arrotondato', 'drkaos-wp-theme' ),
			'square'  => __( 'Quadrato', 'drkaos-wp-theme' ),
		),
		'side'     => array(
			'right' => __( 'In basso a destra', 'drkaos-wp-theme' ),
			'left'  => __( 'In basso a sinistra', 'drkaos-wp-theme' ),
		),
		'entrance' => array(
			'slide'  => __( 'Sale dal basso', 'drkaos-wp-theme' ),
			'fade'   => __( 'Dissolvenza', 'drkaos-wp-theme' ),
			'zoom'   => __( 'Zoom', 'drkaos-wp-theme' ),
			'rotate' => __( 'Rotazione', 'drkaos-wp-theme' ),
		),
		'hover'    => array(
			'lift'   => __( 'Si solleva', 'drkaos-wp-theme' ),
			'bounce' => __( 'La freccia rimbalza', 'drkaos-wp-theme' ),
			'pulse'  => __( 'Pulsazione', 'drkaos-wp-theme' ),
			'glow'   => __( 'Bagliore', 'drkaos-wp-theme' ),
			'spin'   => __( 'Gira su se stesso', 'drkaos-wp-theme' ),
		),
	);
	return $all[ $key ];
}

/**
 * Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function drkaos_top_customize_register( $wp_customize ) {
	$d = drkaos_top_defaults();

	$wp_customize->add_section(
		'drkaos_top',
		array(
			'title'    => esc_html__( 'Pulsante "Torna su"', 'drkaos-wp-theme' ),
			'priority' => 35,
		)
	);

	$number = function ( $min, $max, $fallback ) {
		return function ( $v ) use ( $min, $max, $fallback ) {
			return is_numeric( $v ) ? max( $min, min( $max, (int) $v ) ) : $fallback;
		};
	};
	$choice = function ( $key ) use ( $d ) {
		return function ( $v ) use ( $key, $d ) {
			return array_key_exists( $v, drkaos_top_choices( $key ) ) ? $v : $d[ $key ];
		};
	};
	$select = function ( $key, $label ) use ( $choice ) {
		return array( $choice( $key ), array( 'label' => $label, 'type' => 'select', 'choices' => drkaos_top_choices( $key ) ) );
	};

	$fields = array(
		'enable'   => array( 'rest_sanitize_boolean', array( 'label' => __( 'Mostra il pulsante "Torna su"', 'drkaos-wp-theme' ), 'type' => 'checkbox' ) ),
		'icon'     => $select( 'icon', __( 'Icona', 'drkaos-wp-theme' ) ),
		'shape'    => $select( 'shape', __( 'Forma', 'drkaos-wp-theme' ) ),
		'progress' => array( 'rest_sanitize_boolean', array( 'label' => __( 'Anello che mostra quanto hai letto (solo forma a cerchio)', 'drkaos-wp-theme' ), 'type' => 'checkbox' ) ),
		'entrance' => $select( 'entrance', __( 'Effetto di comparsa', 'drkaos-wp-theme' ) ),
		'hover'    => $select( 'hover', __( 'Effetto al passaggio del mouse', 'drkaos-wp-theme' ) ),
		'side'     => $select( 'side', __( 'Posizione', 'drkaos-wp-theme' ) ),
		'bottom'   => array( $number( 0, 600, $d['bottom'] ), array( 'label' => __( 'Distanza dal fondo (px)', 'drkaos-wp-theme' ), 'description' => __( 'Alzalo se si sovrappone a WhatsApp o al pannello di accessibilità.', 'drkaos-wp-theme' ), 'type' => 'number' ) ),
		'size'     => array( $number( 36, 90, $d['size'] ), array( 'label' => __( 'Dimensione (px)', 'drkaos-wp-theme' ), 'type' => 'range', 'input_attrs' => array( 'min' => 36, 'max' => 90, 'step' => 2 ) ) ),
		'after'    => array( $number( 0, 5000, $d['after'] ), array( 'label' => __( 'Compare dopo aver scorso (px)', 'drkaos-wp-theme' ), 'type' => 'number' ) ),
	);

	foreach ( $fields as $key => $f ) {
		$wp_customize->add_setting( 'drkaos_top_' . $key, array( 'default' => $d[ $key ], 'sanitize_callback' => $f[0] ) );
		$wp_customize->add_control( 'drkaos_top_' . $key, array_merge( $f[1], array( 'section' => 'drkaos_top' ) ) );
	}

	$wp_customize->add_setting( 'drkaos_top_gradient', array( 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
	$wp_customize->add_control( 'drkaos_top_gradient', array(
		'label'       => __( 'Anello con gradiente a più colori', 'drkaos-wp-theme' ),
		'description' => __( 'Richiede l’anello attivo. Con il colore del pulsante vuoto, lo sfondo diventa scuro e l’icona bianca.', 'drkaos-wp-theme' ),
		'section'     => 'drkaos_top',
		'type'        => 'checkbox',
	) );
	foreach ( array( 'grad1', 'grad2', 'grad3' ) as $i => $key ) {
		$wp_customize->add_setting( 'drkaos_top_' . $key, array( 'default' => $d[ $key ], 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'drkaos_top_' . $key, array(
			/* translators: %d: numero del colore */
			'label'   => sprintf( __( 'Gradiente: colore %d', 'drkaos-wp-theme' ), $i + 1 ),
			'section' => 'drkaos_top',
		) ) );
	}

	$colors = array(
		'color' => __( 'Colore del pulsante (vuoto = accento)', 'drkaos-wp-theme' ),
		'ink'   => __( 'Colore dell’icona (vuoto = automatico)', 'drkaos-wp-theme' ),
	);
	foreach ( $colors as $key => $label ) {
		$wp_customize->add_setting( 'drkaos_top_' . $key, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'drkaos_top_' . $key, array( 'label' => $label, 'section' => 'drkaos_top' ) ) );
	}
}
add_action( 'customize_register', 'drkaos_top_customize_register' );

/**
 * Il pulsante va mostrato?
 *
 * @return bool
 */
function drkaos_top_active() {
	if ( is_admin() || ! drkaos_top_opt( 'enable' ) || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	return (bool) apply_filters( 'drkaos_top_enabled', true );
}

/**
 * Anello a gradiente attivo (solo forma a cerchio con anello).
 *
 * @return bool
 */
function drkaos_top_gradient_on() {
	return 'circle' === drkaos_top_opt( 'shape' ) && drkaos_top_opt( 'progress' ) && drkaos_top_opt( 'gradient' );
}

/** CSS e JS. */
function drkaos_top_assets() {
	if ( ! drkaos_top_active() ) {
		return;
	}
	wp_enqueue_style( 'drkaos-top', DRKAOS_THEME_URL . '/assets/css/back-to-top.css', array(), drkaos_asset_ver( '/assets/css/back-to-top.css' ) );

	$gradient = drkaos_top_gradient_on();
	$color    = sanitize_hex_color( drkaos_top_opt( 'color' ) );
	if ( ! $color ) {
		$color = $gradient ? '#0a1a20' : sanitize_hex_color( get_theme_mod( 'drkaos_accent', '#00e0b5' ) );
	}
	$ink = sanitize_hex_color( drkaos_top_opt( 'ink' ) );
	if ( ! $ink ) {
		$ink = $gradient ? '#ffffff' : '#02121a';
	}
	$css = ':root{--dkt-color:' . ( $color ? $color : '#00e0b5' ) . ';--dkt-ink:' . $ink . ';--dkt-size:' . (int) drkaos_top_opt( 'size' ) . 'px;--dkt-bottom:' . (int) drkaos_top_opt( 'bottom' ) . 'px';
	foreach ( array( 'grad1', 'grad2', 'grad3' ) as $key ) {
		$c    = sanitize_hex_color( drkaos_top_opt( $key ) );
		$css .= ';--dkt-' . $key . ':' . ( $c ? $c : $color );
	}
	wp_add_inline_style( 'drkaos-top', $css . '}' );
	wp_enqueue_script( 'drkaos-top', DRKAOS_THEME_URL . '/assets/js/back-to-top.js', array(), drkaos_asset_ver( '/assets/js/back-to-top.js' ), true );
}
add_action( 'wp_enqueue_scripts', 'drkaos_top_assets' );

/** Pulsante. */
function drkaos_top_markup() {
	if ( ! drkaos_top_active() ) {
		return;
	}
	$icons = array(
		'arrow'   => '<path d="M12 19V5M5 12l7-7 7 7"/>',
		'chevron' => '<path d="M5 15l7-7 7 7"/>',
		'double'  => '<path d="M6 13l6-6 6 6M6 19l6-6 6 6"/>',
		'rocket'  => '<path d="M12 2.5c3.5 2.6 5 6.4 4 11.5h-8c-1-5.100.5-8.900 4-11.500zM8 14l-2.500 3v-4.500L7.700 10M16 14l2.500 3v-4.500L16.300 10M10 17.500v3M14 17.500v3"/><circle cx="12" cy="8.500" r="1.600"/>',
	);
	$icon  = drkaos_top_opt( 'icon' );
	$icon  = isset( $icons[ $icon ] ) ? $icon : 'arrow';
	$shape = drkaos_top_opt( 'shape' );
	$class = 'dkt dkt-' . $shape . ' dkt-side-' . drkaos_top_opt( 'side' ) . ' dkt-in-' . drkaos_top_opt( 'entrance' ) . ' dkt-hover-' . drkaos_top_opt( 'hover' ) . ' dkt-icon-' . $icon;

	printf(
		'<button type="button" class="%1$s" data-after="%2$d" aria-label="%3$s" title="%3$s">',
		esc_attr( $class ),
		(int) drkaos_top_opt( 'after' ),
		esc_attr__( 'Torna su', 'drkaos-wp-theme' )
	);
	if ( drkaos_top_gradient_on() ) {
		echo '<span class="dkt-grad" aria-hidden="true"><span></span></span>';
	} elseif ( 'circle' === $shape && drkaos_top_opt( 'progress' ) ) {
		echo '<svg class="dkt-ring" viewBox="0 0 48 48" aria-hidden="true"><circle class="dkt-ring-bg" cx="24" cy="24" r="21"/><circle class="dkt-ring-fill" cx="24" cy="24" r="21"/></svg>';
	}
	echo '<svg class="dkt-svg" viewBox="0 0 24 24" aria-hidden="true">' . $icons[ $icon ] . '</svg></button>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_footer', 'drkaos_top_markup', 6 );
