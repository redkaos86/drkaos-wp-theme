<?php
/**
 * Brand personalizzabile (white label).
 *
 * Di base il tema è DR.KAOS. Da Aspetto → Brand si possono cambiare nome, logo, icona, link,
 * sfondo del login, testo in fondo alla dashboard, nome/autore del tema in Aspetto → Temi e
 * nascondere i suggerimenti DR.KAOS (popup KaosSlider).
 *
 * Ripristino rapido: pulsante "Ripristina DR.KAOS" nella pagina, oppure
 * define( 'DRKAOS_BRAND_FORCE_DEFAULT', true ); in wp-config.php (ignora le impostazioni salvate).
 *
 * @package DrKaosWPTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DRKAOS_BRAND_OPTION = 'drkaos_brand';

/**
 * Valori di partenza: il brand DR.KAOS.
 *
 * @return array
 */
function drkaos_brand_defaults() {
	return array(
		'name'             => 'DR.KAOS',
		'logo'             => '',
		'icon'             => '',
		'link'             => 'https://drkaos.it',
		'login_bg'         => '',
		'admin_footer'     => '',
		'hide_footer'      => false,
		'theme_name'       => '',
		'theme_author'     => '',
		'theme_author_url' => '',
		'show_promo'       => true,
	);
}

/**
 * Tutte le impostazioni del brand.
 *
 * @return array
 */
function drkaos_brand_all() {
	if ( defined( 'DRKAOS_BRAND_FORCE_DEFAULT' ) && DRKAOS_BRAND_FORCE_DEFAULT ) {
		return drkaos_brand_defaults();
	}
	$saved = get_option( DRKAOS_BRAND_OPTION, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), drkaos_brand_defaults() );
}

/**
 * Una impostazione del brand.
 *
 * @param string $key Chiave.
 * @return mixed
 */
function drkaos_brand( $key ) {
	$all = drkaos_brand_all();
	return isset( $all[ $key ] ) ? $all[ $key ] : null;
}

/**
 * Immagine del brand: quella scelta oppure quella DR.KAOS del tema.
 *
 * @param string $key logo | icon | login_bg.
 * @return string
 */
function drkaos_brand_asset( $key ) {
	$files  = array(
		'logo'     => 'logo-white.png',
		'icon'     => 'icon-white.png',
		'login_bg' => 'login-bg.jpg',
	);
	$custom = drkaos_brand( $key );
	if ( $custom ) {
		return $custom;
	}
	return DRKAOS_THEME_URL . '/assets/img/' . ( isset( $files[ $key ] ) ? $files[ $key ] : 'logo-white.png' );
}

/**
 * Nome con cui il tema si presenta (per il testo in fondo alla dashboard).
 *
 * @return string
 */
function drkaos_brand_theme_display_name() {
	$name = drkaos_brand( 'theme_name' );
	return $name ? $name : 'DR.KAOS WP THEME';
}

/**
 * Pulizia dei valori salvati.
 *
 * @param mixed $in Valori inviati.
 * @return array
 */
function drkaos_brand_sanitize( $in ) {
	$d   = drkaos_brand_defaults();
	$in  = is_array( $in ) ? $in : array();
	$out = array();

	$name        = isset( $in['name'] ) ? trim( sanitize_text_field( $in['name'] ) ) : '';
	$out['name'] = '' !== $name ? mb_substr( $name, 0, 60 ) : $d['name'];

	foreach ( array( 'logo', 'icon', 'login_bg', 'theme_author_url' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? esc_url_raw( $in[ $k ] ) : '';
	}

	$link        = isset( $in['link'] ) ? esc_url_raw( $in['link'] ) : '';
	$out['link'] = '' !== $link ? $link : $d['link'];

	$out['admin_footer'] = isset( $in['admin_footer'] )
		? wp_kses(
			$in['admin_footer'],
			array(
				'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
				'strong' => array(),
				'em'     => array(),
				'br'     => array(),
			)
		)
		: '';

	foreach ( array( 'theme_name', 'theme_author' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? mb_substr( trim( sanitize_text_field( $in[ $k ] ) ), 0, 80 ) : '';
	}

	$out['hide_footer'] = ! empty( $in['hide_footer'] );
	$out['show_promo']  = ! empty( $in['show_promo'] );

	return $out;
}

/* ---------------------------------------------------------------------------
 * Dove il brand si vede
 * ------------------------------------------------------------------------- */

/**
 * Testo in fondo alla dashboard.
 *
 * @param string $text Testo di WordPress.
 * @return string
 */
function drkaos_brand_admin_footer( $text ) {
	if ( drkaos_brand( 'hide_footer' ) ) {
		return $text;
	}
	$custom = drkaos_brand( 'admin_footer' );
	if ( '' !== $custom ) {
		return $custom;
	}
	/* translators: %s: nome del tema */
	return sprintf( esc_html__( 'Sito realizzato con %s', 'drkaos-wp-theme' ), '<strong>' . esc_html( drkaos_brand_theme_display_name() ) . '</strong>' );
}
add_filter( 'admin_footer_text', 'drkaos_brand_admin_footer' );

/**
 * Nome e autore del tema in Aspetto → Temi (solo se impostati).
 *
 * @param array $themes Temi.
 * @return array
 */
function drkaos_brand_theme_listing( $themes ) {
	$slug = get_template();
	if ( ! isset( $themes[ $slug ] ) ) {
		return $themes;
	}
	$name   = drkaos_brand( 'theme_name' );
	$author = drkaos_brand( 'theme_author' );
	$url    = drkaos_brand( 'theme_author_url' );

	if ( $name ) {
		$themes[ $slug ]['name'] = $name;
	}
	if ( $author ) {
		$themes[ $slug ]['author']       = $author;
		$themes[ $slug ]['authorAndUri'] = $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $author ) . '</a>' : esc_html( $author );
	}
	return $themes;
}
add_filter( 'wp_prepare_themes_for_js', 'drkaos_brand_theme_listing' );

/* ---------------------------------------------------------------------------
 * Pagina Aspetto → Brand
 * ------------------------------------------------------------------------- */

function drkaos_brand_admin_init() {
	register_setting(
		'drkaos_brand_group',
		DRKAOS_BRAND_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'drkaos_brand_sanitize',
			'default'           => drkaos_brand_defaults(),
		)
	);
}
add_action( 'admin_init', 'drkaos_brand_admin_init' );

function drkaos_brand_admin_menu() {
	add_theme_page(
		__( 'Brand', 'drkaos-wp-theme' ),
		__( 'Brand', 'drkaos-wp-theme' ),
		'manage_options',
		'drkaos-brand',
		'drkaos_brand_admin_page'
	);
}
add_action( 'admin_menu', 'drkaos_brand_admin_menu' );

/**
 * Risorse della pagina.
 *
 * @param string $hook Pagina corrente.
 */
function drkaos_brand_admin_assets( $hook ) {
	if ( 'appearance_page_drkaos-brand' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'drkaos-brand-admin', DRKAOS_THEME_URL . '/assets/css/maintenance-admin.css', array(), drkaos_asset_ver( '/assets/css/maintenance-admin.css' ) );
	wp_enqueue_script( 'drkaos-brand-admin', DRKAOS_THEME_URL . '/assets/js/brand-admin.js', array(), drkaos_asset_ver( '/assets/js/brand-admin.js' ), true );
	wp_add_inline_script(
		'drkaos-brand-admin',
		'window.drkaosBrandAdmin = ' . drkaos_json(
			array(
				'pick' => __( 'Scegli immagine', 'drkaos-wp-theme' ),
				'use'  => __( 'Usa questa immagine', 'drkaos-wp-theme' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'admin_enqueue_scripts', 'drkaos_brand_admin_assets' );

/**
 * Campo immagine con selettore della libreria media.
 *
 * @param string $key     Chiave.
 * @param string $value   Valore salvato.
 * @param string $default Immagine predefinita (mostrata se il valore è vuoto).
 */
function drkaos_brand_image_field( $key, $value, $default ) {
	?>
	<div class="dkma-image">
		<div class="dkma-image__thumb" data-default="<?php echo esc_url( $default ); ?>" style="background-image:url('<?php echo esc_url( $value ? $value : $default ); ?>')"></div>
		<div>
			<input type="hidden" name="<?php echo esc_attr( DRKAOS_BRAND_OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_url( $value ); ?>" data-dkb="<?php echo esc_attr( $key ); ?>">
			<button type="button" class="button" data-dkb-pick="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Scegli immagine', 'drkaos-wp-theme' ); ?></button>
			<button type="button" class="button-link" data-dkb-clear="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Ripristina predefinita', 'drkaos-wp-theme' ); ?></button>
		</div>
	</div>
	<?php
}

/** Ripristina il brand DR.KAOS. */
function drkaos_brand_reset() {
	check_admin_referer( 'drkaos_brand_reset' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per farlo.', 'drkaos-wp-theme' ), 403 );
	}
	delete_option( DRKAOS_BRAND_OPTION );
	wp_safe_redirect( add_query_arg( 'drkaos_reset', '1', admin_url( 'themes.php?page=drkaos-brand' ) ) );
	exit;
}
add_action( 'admin_post_drkaos_brand_reset', 'drkaos_brand_reset' );

/**
 * Pagina.
 */
function drkaos_brand_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$b    = drkaos_brand_all();
	$opt  = DRKAOS_BRAND_OPTION;
	$img  = DRKAOS_THEME_URL . '/assets/img/';
	$forc = defined( 'DRKAOS_BRAND_FORCE_DEFAULT' ) && DRKAOS_BRAND_FORCE_DEFAULT;
	?>
	<div class="wrap dkma">
		<h1><?php esc_html_e( 'Brand', 'drkaos-wp-theme' ); ?></h1>
		<p class="dkma-lead"><?php esc_html_e( 'Di base il tema è DR.KAOS. Qui puoi cambiare nome, logo, link e testi che compaiono nella dashboard, nel login e nell’elenco dei temi, per presentarlo con il tuo marchio.', 'drkaos-wp-theme' ); ?></p>

		<?php if ( isset( $_GET['drkaos_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Brand ripristinato: ora il tema si presenta come DR.KAOS.', 'drkaos-wp-theme' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $forc ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'DRKAOS_BRAND_FORCE_DEFAULT è attivo in wp-config.php: le impostazioni qui sotto sono ignorate.', 'drkaos-wp-theme' ); ?></p></div>
		<?php endif; ?>

		<form method="post" action="options.php" class="dkb-form" style="max-width:760px">
			<?php settings_fields( 'drkaos_brand_group' ); ?>

			<section class="dkma-card">
				<h2><?php esc_html_e( 'Identità', 'drkaos-wp-theme' ); ?></h2>
				<p class="dkma-row"><label for="dkb-name"><?php esc_html_e( 'Nome del brand', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dkb-name" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[name]" value="<?php echo esc_attr( $b['name'] ); ?>" maxlength="60"></p>
				<p class="dkma-row"><label><?php esc_html_e( 'Logo', 'drkaos-wp-theme' ); ?></label></p>
				<?php drkaos_brand_image_field( 'logo', $b['logo'], $img . 'logo-white.png' ); ?>
				<p class="description"><?php esc_html_e( 'Compare in cima al menu della dashboard, nel login e nella pagina di manutenzione. Meglio un PNG o SVG trasparente e chiaro (si vede su sfondo scuro).', 'drkaos-wp-theme' ); ?></p>
				<p class="dkma-row"><label><?php esc_html_e( 'Icona', 'drkaos-wp-theme' ); ?></label></p>
				<?php drkaos_brand_image_field( 'icon', $b['icon'], $img . 'icon-white.png' ); ?>
				<p class="description"><?php esc_html_e( 'Versione quadrata del logo: si vede nel menu della dashboard ridotto e come simbolo del cursore.', 'drkaos-wp-theme' ); ?></p>
				<p class="dkma-row"><label for="dkb-link"><?php esc_html_e( 'Link del logo', 'drkaos-wp-theme' ); ?></label>
					<input type="url" id="dkb-link" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[link]" value="<?php echo esc_attr( $b['link'] ); ?>" placeholder="https://"></p>
			</section>

			<section class="dkma-card">
				<h2><?php esc_html_e( 'Login e dashboard', 'drkaos-wp-theme' ); ?></h2>
				<p class="dkma-row"><label><?php esc_html_e( 'Sfondo del login', 'drkaos-wp-theme' ); ?></label></p>
				<?php drkaos_brand_image_field( 'login_bg', $b['login_bg'], $img . 'login-bg.jpg' ); ?>
				<p class="dkma-row"><label for="dkb-footer"><?php esc_html_e( 'Testo in fondo alla dashboard', 'drkaos-wp-theme' ); ?></label>
					<textarea id="dkb-footer" class="large-text" rows="2" name="<?php echo esc_attr( $opt ); ?>[admin_footer]" placeholder="<?php echo esc_attr( sprintf( /* translators: %s: nome del tema */ __( 'Sito realizzato con %s', 'drkaos-wp-theme' ), drkaos_brand_theme_display_name() ) ); ?>"><?php echo esc_textarea( $b['admin_footer'] ); ?></textarea>
					<span class="description"><?php esc_html_e( 'Vuoto = testo predefinito. Sono ammessi link, grassetto, corsivo e a capo.', 'drkaos-wp-theme' ); ?></span></p>
				<label class="dkma-switch dkma-switch--small">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[hide_footer]" value="1" <?php checked( $b['hide_footer'] ); ?>>
					<span class="dkma-switch__ui"><i></i></span>
					<strong><?php esc_html_e( 'Usa il testo standard di WordPress', 'drkaos-wp-theme' ); ?></strong>
				</label>
			</section>

			<section class="dkma-card">
				<h2><?php esc_html_e( 'Tema (Aspetto → Temi)', 'drkaos-wp-theme' ); ?></h2>
				<p class="dkma-row"><label for="dkb-tname"><?php esc_html_e( 'Nome del tema', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dkb-tname" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[theme_name]" value="<?php echo esc_attr( $b['theme_name'] ); ?>" placeholder="DR.KAOS WP THEME"></p>
				<p class="dkma-row"><label for="dkb-tauthor"><?php esc_html_e( 'Autore', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dkb-tauthor" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[theme_author]" value="<?php echo esc_attr( $b['theme_author'] ); ?>" placeholder="DR.KAOS"></p>
				<p class="dkma-row"><label for="dkb-tauthorurl"><?php esc_html_e( 'Link dell’autore', 'drkaos-wp-theme' ); ?></label>
					<input type="url" id="dkb-tauthorurl" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[theme_author_url]" value="<?php echo esc_attr( $b['theme_author_url'] ); ?>" placeholder="https://"></p>
				<p class="description"><?php esc_html_e( 'Lascia vuoto per mostrare i dati originali del tema.', 'drkaos-wp-theme' ); ?></p>
			</section>

			<section class="dkma-card">
				<h2><?php esc_html_e( 'Suggerimenti DR.KAOS', 'drkaos-wp-theme' ); ?></h2>
				<label class="dkma-switch dkma-switch--small">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[show_promo]" value="1" <?php checked( $b['show_promo'] ); ?>>
					<span class="dkma-switch__ui"><i></i></span>
					<strong><?php esc_html_e( 'Mostra il popup che invita a scaricare KaosSlider', 'drkaos-wp-theme' ); ?></strong>
				</label>
			</section>

			<?php submit_button( __( 'Salva modifiche', 'drkaos-wp-theme' ) ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:760px">
			<input type="hidden" name="action" value="drkaos_brand_reset">
			<?php wp_nonce_field( 'drkaos_brand_reset' ); ?>
			<button type="submit" class="button-link" onclick="return confirm('<?php echo esc_js( __( 'Ripristinare il brand DR.KAOS? Le impostazioni qui sopra verranno azzerate.', 'drkaos-wp-theme' ) ); ?>');"><?php esc_html_e( 'Ripristina DR.KAOS', 'drkaos-wp-theme' ); ?></button>
		</form>
	</div>
	<?php
}
