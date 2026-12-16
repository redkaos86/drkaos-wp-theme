<?php
/**
 * Pannello di accessibilità: pulsante flottante con dimensione del testo, contrasto, link, font,
 * spaziatura, animazioni, cursore, riga di lettura, meno distrazioni, titoli e tre profili rapidi.
 * Nessun plugin e nessun cookie: le scelte restano solo sul dispositivo (localStorage).
 *
 * Si attiva e disattiva da Aspetto → Accessibilità (attivo di default), dove si crea anche la
 * pagina con la dichiarazione di accessibilità.
 * Se un tema figlio ha già il proprio pannello (dk_a11y_markup), questo non viene stampato.
 * Disattivazione via codice: add_filter( 'drkaos_a11y_enabled', '__return_false' );
 *
 * Il pannello è un aiuto in più: da solo non rende un sito conforme alle norme sull'accessibilità.
 *
 * @package DrKaosWPTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DRKAOS_A11Y_OPTION = 'drkaos_a11y';

/**
 * Impostazione dell'accessibilità.
 *
 * @param string $key Chiave.
 * @return mixed
 */
function drkaos_a11y_opt( $key ) {
	$defaults = array(
		'enable'   => true,
		'side'     => 'left',
		'bottom'   => 20,
		'color'    => '',
		'page_id'  => 0,
		'nome'     => '',
		'email'    => '',
		'telefono' => '',
		'data'     => '',
	);
	$saved = get_option( DRKAOS_A11Y_OPTION, array() );
	$all   = array_merge( $defaults, is_array( $saved ) ? $saved : array() );
	return isset( $all[ $key ] ) ? $all[ $key ] : null;
}

/**
 * Il pannello va mostrato?
 *
 * @return bool
 */
function drkaos_a11y_active() {
	if ( is_admin() || ! drkaos_a11y_opt( 'enable' ) ) {
		return false;
	}
	// Il tema figlio ha già il suo pannello: non se ne mettono due.
	if ( function_exists( 'dk_a11y_markup' ) ) {
		return false;
	}
	// Mai dentro l'editor di Elementor.
	if ( isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	return (bool) apply_filters( 'drkaos_a11y_enabled', true );
}

/**
 * Testi del pannello (modificabili con il filtro drkaos_a11y_labels).
 *
 * @return array
 */
function drkaos_a11y_labels() {
	return apply_filters(
		'drkaos_a11y_labels',
		array(
			'open'      => __( 'Opzioni di accessibilità', 'drkaos-wp-theme' ),
			'title'     => __( 'Accessibilità', 'drkaos-wp-theme' ),
			'close'     => __( 'Chiudi', 'drkaos-wp-theme' ),
			'text'      => __( 'Dimensione del testo', 'drkaos-wp-theme' ),
			'smaller'   => __( 'Riduci il testo', 'drkaos-wp-theme' ),
			'bigger'    => __( 'Ingrandisci il testo', 'drkaos-wp-theme' ),
			'contrast'  => __( 'Contrasto alto', 'drkaos-wp-theme' ),
			'links'     => __( 'Evidenzia i link', 'drkaos-wp-theme' ),
			'font'      => __( 'Font leggibile', 'drkaos-wp-theme' ),
			'space'     => __( 'Spaziatura del testo', 'drkaos-wp-theme' ),
			'still'     => __( 'Ferma le animazioni', 'drkaos-wp-theme' ),
			'cursor'    => __( 'Cursore normale', 'drkaos-wp-theme' ),
			'reading'   => __( 'Riga di lettura', 'drkaos-wp-theme' ),
			'calm'      => __( 'Nascondi distrazioni', 'drkaos-wp-theme' ),
			'headings'  => __( 'Evidenzia i titoli', 'drkaos-wp-theme' ),
			'profiles'  => __( 'Profili rapidi', 'drkaos-wp-theme' ),
			'adhd'      => __( 'Modalità ADHD', 'drkaos-wp-theme' ),
			'adhd_d'    => __( 'Meno distrazioni e lettura guidata', 'drkaos-wp-theme' ),
			'cog'       => __( 'Modalità disabilità cognitiva', 'drkaos-wp-theme' ),
			'cog_d'     => __( 'Testo chiaro, link e titoli evidenziati', 'drkaos-wp-theme' ),
			'sr'        => __( 'Modalità cecità', 'drkaos-wp-theme' ),
			'sr_d'      => __( 'Per chi usa JAWS, NVDA, VoiceOver o TalkBack', 'drkaos-wp-theme' ),
			'sr_info'   => __( 'Semplifica la pagina per chi usa uno screen reader (JAWS, NVDA, VoiceOver, TalkBack): toglie animazioni e decorazioni e mostra il link «Salta al contenuto». Lo screen reader si installa sul computer, mentre su iPhone e Android è già incluso (VoiceOver e TalkBack).', 'drkaos-wp-theme' ),
			'on'        => __( 'attivata', 'drkaos-wp-theme' ),
			'off'       => __( 'disattivata', 'drkaos-wp-theme' ),
			'reset'     => __( 'Ripristina', 'drkaos-wp-theme' ),
			'note'      => __( 'Le preferenze restano solo su questo dispositivo.', 'drkaos-wp-theme' ),
			'statement' => __( 'Dichiarazione di accessibilità', 'drkaos-wp-theme' ),
		)
	);
}

/**
 * Indirizzo della dichiarazione di accessibilità: la pagina scelta nel Customizer,
 * altrimenti la pagina "dichiarazione-di-accessibilita" se esiste.
 *
 * @return string Vuoto se non c'è.
 */
function drkaos_a11y_statement_url() {
	$id   = (int) drkaos_a11y_opt( 'page_id' );
	$page = $id ? get_post( $id ) : get_page_by_path( 'dichiarazione-di-accessibilita' );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
}

/**
 * Colore del pulsante e colore del testo che ci si legge sopra.
 *
 * @return array( colore, testo ).
 */
function drkaos_a11y_colors() {
	$color = sanitize_hex_color( drkaos_a11y_opt( 'color' ) );
	if ( ! $color ) {
		$color = sanitize_hex_color( get_theme_mod( 'drkaos_accent', '#00e0b5' ) );
	}
	$color = $color ? $color : '#00e0b5';

	$hex = ltrim( $color, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	// Su un colore chiaro testo scuro, su un colore scuro testo bianco.
	$light = ( 0.299 * hexdec( substr( $hex, 0, 2 ) ) + 0.587 * hexdec( substr( $hex, 2, 2 ) ) + 0.114 * hexdec( substr( $hex, 4, 2 ) ) ) > 140;
	return array( $color, $light ? '#02121a' : '#ffffff' );
}

/** Applica le preferenze salvate prima del primo disegno della pagina (nessun "salto" visivo). */
function drkaos_a11y_head_script() {
	if ( ! drkaos_a11y_active() ) {
		return;
	}
	echo "<script>(function(){try{var s=JSON.parse(localStorage.getItem('drkaos_a11y')||'{}'),r=document.documentElement;if(s.fs>0&&s.fs<4){r.classList.add('dka-fs-'+s.fs);}[['ct','contrast'],['ln','links'],['ft','font'],['sp','space'],['st','still'],['cu','cursor'],['rl','reading'],['dx','calm'],['hd','headings'],['sr','sr']].forEach(function(p){if(s[p[0]]){r.classList.add('dka-'+p[1]);}});}catch(e){}})();</script>\n";
}
add_action( 'wp_head', 'drkaos_a11y_head_script', 1 );

/** CSS e JS. */
function drkaos_a11y_assets() {
	if ( ! drkaos_a11y_active() ) {
		return;
	}
	wp_enqueue_style( 'drkaos-a11y', DRKAOS_THEME_URL . '/assets/css/accessibility.css', array(), drkaos_asset_ver( '/assets/css/accessibility.css' ) );

	list( $color, $ink ) = drkaos_a11y_colors();
	$bottom = (int) drkaos_a11y_opt( 'bottom' );
	wp_add_inline_style( 'drkaos-a11y', ':root{--dka-color:' . $color . ';--dka-ink:' . $ink . ';--dka-bottom:' . $bottom . 'px}' );

	$labels = drkaos_a11y_labels();
	wp_enqueue_script( 'drkaos-a11y', DRKAOS_THEME_URL . '/assets/js/accessibility.js', array(), drkaos_asset_ver( '/assets/js/accessibility.js' ), true );
	wp_add_inline_script(
		'drkaos-a11y',
		'window.drkaosA11y = ' . drkaos_json( array( 'on' => $labels['on'], 'off' => $labels['off'] ) ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'drkaos_a11y_assets', 30 );

/** Pulsante e pannello. */
function drkaos_a11y_markup() {
	if ( ! drkaos_a11y_active() ) {
		return;
	}
	$l         = drkaos_a11y_labels();
	$statement = drkaos_a11y_statement_url();
	$side      = 'right' === drkaos_a11y_opt( 'side' ) ? 'right' : 'left';
	$profiles  = array( 'adhd', 'cog', 'sr' );
	$options   = array(
		'ct' => 'contrast',
		'ln' => 'links',
		'ft' => 'font',
		'sp' => 'space',
		'st' => 'still',
		'cu' => 'cursor',
		'rl' => 'reading',
		'dx' => 'calm',
		'hd' => 'headings',
	);
	?>
<div class="dka-root dka-<?php echo esc_attr( $side ); ?>">
	<button type="button" class="dka-fab" id="dka-fab" aria-expanded="false" aria-controls="dka-panel" aria-label="<?php echo esc_attr( $l['open'] ); ?>">
		<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><circle cx="12" cy="4" r="2.2"/><path d="M4 7.6l.7-1.9C7 6.5 9.4 7 12 7s5-.5 7.3-1.3l.7 1.9c-1.6.6-3.3 1-5 1.2v3.9l2 8-2.1.6-2.3-6.8h-1.2l-2.3 6.8-2.1-.6 2-8V8.8c-1.7-.2-3.4-.6-5-1.2z"/></svg>
	</button>
	<div class="dka-status" id="dka-status" role="status" aria-live="polite"></div>
	<div class="dka-panel" id="dka-panel" role="dialog" aria-label="<?php echo esc_attr( $l['title'] ); ?>" hidden>
		<div class="dka-head"><strong><?php echo esc_html( $l['title'] ); ?></strong><button type="button" class="dka-x" data-dka="close" aria-label="<?php echo esc_attr( $l['close'] ); ?>">&times;</button></div>
		<div class="dka-profiles" role="group" aria-label="<?php echo esc_attr( $l['profiles'] ); ?>">
			<?php foreach ( $profiles as $p ) : ?>
				<button type="button" class="dka-prof" data-dka="pf" data-profile="<?php echo esc_attr( $p ); ?>" aria-pressed="false"><b><?php echo esc_html( $l[ $p ] ); ?></b><span><?php echo esc_html( $l[ $p . '_d' ] ); ?></span></button>
			<?php endforeach; ?>
		</div>
		<p class="dka-info" id="dka-sr-info" hidden><?php echo esc_html( $l['sr_info'] ); ?></p>
		<div class="dka-size" role="group" aria-label="<?php echo esc_attr( $l['text'] ); ?>">
			<button type="button" class="dka-step" data-dka="smaller" aria-label="<?php echo esc_attr( $l['smaller'] ); ?>">A&minus;</button>
			<span class="dka-size-label" aria-live="polite"><span><?php echo esc_html( $l['text'] ); ?></span><b id="dka-size-val">100%</b></span>
			<button type="button" class="dka-step" data-dka="bigger" aria-label="<?php echo esc_attr( $l['bigger'] ); ?>">A+</button>
		</div>
		<div class="dka-grid">
			<?php foreach ( $options as $key => $label ) : ?>
				<button type="button" class="dka-opt" data-dka="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $l[ $label ] ); ?></button>
			<?php endforeach; ?>
		</div>
		<button type="button" class="dka-reset" data-dka="reset"><?php echo esc_html( $l['reset'] ); ?></button>
		<p class="dka-note"><?php echo esc_html( $l['note'] ); ?>
			<?php if ( $statement ) : ?>
				<a href="<?php echo esc_url( $statement ); ?>"><?php echo esc_html( $l['statement'] ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</div>
	<?php
}
// Priorità 5: il pannello deve esistere nella pagina prima che partano gli script del footer.
add_action( 'wp_footer', 'drkaos_a11y_markup', 5 );

require_once DRKAOS_THEME_DIR . '/inc/accessibility-admin.php';
