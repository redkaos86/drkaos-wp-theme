<?php
/**
 * Pagina Aspetto → Accessibilità e modello della dichiarazione di accessibilità.
 *
 * La pagina della dichiarazione viene creata come BOZZA: va letta, adattata al sito e pubblicata
 * da chi ne è responsabile. I dati dell'intestazione si compilano una volta sola qui e compaiono
 * nel testo tramite lo shortcode [drkaos_a11y_dato].
 *
 * @package DrKaosWPTheme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pulizia dei valori salvati.
 *
 * @param mixed $in Valori inviati.
 * @return array
 */
function drkaos_a11y_sanitize( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$out = array(
		'enable'   => ! empty( $in['enable'] ),
		'side'     => ( isset( $in['side'] ) && 'right' === $in['side'] ) ? 'right' : 'left',
		'bottom'   => isset( $in['bottom'] ) ? min( 600, absint( $in['bottom'] ) ) : 20,
		'color'    => isset( $in['color'] ) ? (string) sanitize_hex_color( $in['color'] ) : '',
		'page_id'  => isset( $in['page_id'] ) ? absint( $in['page_id'] ) : 0,
		'email'    => isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '',
	);
	foreach ( array( 'nome', 'telefono', 'data' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
	}
	return $out;
}

/**
 * Dati dell'intestazione dentro il testo: [drkaos_a11y_dato campo="nome|sito|email|telefono|data"].
 *
 * @param array $atts Attributi.
 * @return string
 */
function drkaos_a11y_dato_shortcode( $atts ) {
	$atts  = shortcode_atts( array( 'campo' => 'nome' ), $atts, 'drkaos_a11y_dato' );
	$campo = $atts['campo'];

	if ( 'sito' === $campo ) {
		return '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( untrailingslashit( home_url( '/' ) ) ) . '</a>';
	}
	if ( 'nome' === $campo ) {
		$nome = drkaos_a11y_opt( 'nome' );
		return esc_html( $nome ? $nome : get_bloginfo( 'name' ) );
	}
	if ( 'email' === $campo ) {
		$email = drkaos_a11y_opt( 'email' );
		return $email ? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' : esc_html__( '[indirizzo email da compilare]', 'drkaos-wp-theme' );
	}
	if ( 'telefono' === $campo ) {
		$tel = drkaos_a11y_opt( 'telefono' );
		return $tel ? '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $tel ) ) . '">' . esc_html( $tel ) . '</a>' : esc_html__( '[telefono da compilare]', 'drkaos-wp-theme' );
	}
	if ( 'data' === $campo ) {
		$data = drkaos_a11y_opt( 'data' );
		return esc_html( $data ? $data : __( '[data da compilare]', 'drkaos-wp-theme' ) );
	}
	return '';
}
add_shortcode( 'drkaos_a11y_dato', 'drkaos_a11y_dato_shortcode' );

/**
 * Testo del modello, a blocchi. Contiene solo affermazioni prudenti: chi pubblica deve adattarle
 * alle verifiche realmente fatte sul proprio sito.
 *
 * @return string
 */
function drkaos_a11y_statement_template() {
	$nome = '[drkaos_a11y_dato campo="nome"]';
	$sito = '[drkaos_a11y_dato campo="sito"]';

	$h = function ( $text ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $text . "</h2>\n<!-- /wp:heading -->\n\n";
	};
	$p = function ( $text ) {
		return "<!-- wp:paragraph -->\n<p>" . $text . "</p>\n<!-- /wp:paragraph -->\n\n";
	};
	$list = function ( $items ) {
		$out = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";
		foreach ( $items as $item ) {
			$out .= "<!-- wp:list-item -->\n<li>" . $item . "</li>\n<!-- /wp:list-item -->";
		}
		return $out . "</ul>\n<!-- /wp:list -->\n\n";
	};

	$panel = drkaos_a11y_opt( 'enable' ) || function_exists( 'dk_a11y_markup' );

	$out  = $p( $nome . ' si impegna a rendere accessibile il sito ' . $sito . ', con riferimento alle linee guida WCAG 2.1 livello AA (norma europea EN 301 549).' );
	$out .= $h( 'Stato di conformità' );
	$out .= $p( 'Il sito è parzialmente conforme. Non abbiamo una certificazione di terzi.' );
	$out .= $h( 'Come abbiamo verificato' );
	$out .= $p( 'Valutazione interna. Non è stata fatta una prova manuale con screen reader.' );

	if ( $panel ) {
		$out .= $h( 'Strumenti a disposizione' );
		$out .= $list(
			array(
				'link «Salta al contenuto» all’inizio delle pagine;',
				'pannello di accessibilità (pulsante in basso) per ingrandire il testo, aumentare il contrasto, evidenziare link e titoli, usare un font più leggibile, aumentare la spaziatura, fermare le animazioni, nascondere le distrazioni, usare una riga di lettura e il cursore normale, con tre profili rapidi (ADHD, disabilità cognitiva e screen reader). Le preferenze restano solo sul dispositivo, senza cookie.',
			)
		);
	}

	$out .= $h( 'Contenuti non pienamente accessibili' );
	$out .= $list(
		array(
			'alcune immagini potrebbero non avere un testo alternativo adeguato e alcuni contrasti di colore potrebbero non essere sufficienti;',
			'i componenti di terze parti (ad esempio banner dei cookie, mappe, video o chat) dipendono dai rispettivi fornitori;',
			'il sito non è ancora stato verificato con screen reader reali (JAWS, NVDA, VoiceOver, TalkBack).',
		)
	);
	$out .= $h( 'Segnalazioni' );
	$out .= $p( 'Se trovi un ostacolo, scrivici a [drkaos_a11y_dato campo="email"] o chiama il [drkaos_a11y_dato campo="telefono"]. Rispondiamo entro 15 giorni. Se la risposta non ti soddisfa, puoi rivolgerti all’Agenzia per l’Italia Digitale (AgID, <a href="https://www.agid.gov.it" target="_blank" rel="noopener">www.agid.gov.it</a>).' );
	$out .= $p( 'Dichiarazione redatta il [drkaos_a11y_dato campo="data"]; la aggiorniamo a ogni modifica rilevante.' );

	return $out;
}

/**
 * La pagina della dichiarazione già esistente, in qualsiasi stato.
 *
 * @return WP_Post|null
 */
function drkaos_a11y_statement_page() {
	$id   = (int) drkaos_a11y_opt( 'page_id' );
	$page = $id ? get_post( $id ) : null;
	if ( ! $page || 'trash' === $page->post_status ) {
		$page = get_page_by_path( 'dichiarazione-di-accessibilita' );
	}
	return ( $page && 'trash' !== $page->post_status ) ? $page : null;
}

/** Crea la pagina come bozza (mai sovrascrive una pagina esistente). */
function drkaos_a11y_create_page() {
	check_admin_referer( 'drkaos_a11y_create_page' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Non hai i permessi per farlo.', 'drkaos-wp-theme' ), 403 );
	}

	$page = drkaos_a11y_statement_page();
	if ( ! $page ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => __( 'Dichiarazione di accessibilità', 'drkaos-wp-theme' ),
					'post_name'    => 'dichiarazione-di-accessibilita',
					'post_content' => drkaos_a11y_statement_template(),
				)
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$saved            = get_option( DRKAOS_A11Y_OPTION, array() );
			$saved            = is_array( $saved ) ? $saved : array();
			$saved['page_id'] = $id;
			if ( empty( $saved['data'] ) ) {
				$saved['data'] = date_i18n( 'j F Y' );
			}
			$saved['enable'] = drkaos_a11y_opt( 'enable' );
			update_option( DRKAOS_A11Y_OPTION, $saved );
		}
	}

	wp_safe_redirect( admin_url( 'themes.php?page=drkaos-accessibility' ) );
	exit;
}
add_action( 'admin_post_drkaos_a11y_create_page', 'drkaos_a11y_create_page' );

function drkaos_a11y_admin_init() {
	register_setting( 'drkaos_a11y_group', DRKAOS_A11Y_OPTION, array( 'type' => 'array', 'sanitize_callback' => 'drkaos_a11y_sanitize' ) );
}
add_action( 'admin_init', 'drkaos_a11y_admin_init' );

function drkaos_a11y_admin_menu() {
	add_theme_page( __( 'Accessibilità', 'drkaos-wp-theme' ), __( 'Accessibilità', 'drkaos-wp-theme' ), 'manage_options', 'drkaos-accessibility', 'drkaos_a11y_admin_page' );
}
add_action( 'admin_menu', 'drkaos_a11y_admin_menu' );

/**
 * Stile della pagina.
 *
 * @param string $hook Pagina corrente.
 */
function drkaos_a11y_admin_assets( $hook ) {
	if ( 'appearance_page_drkaos-accessibility' === $hook ) {
		wp_enqueue_style( 'drkaos-a11y-admin', DRKAOS_THEME_URL . '/assets/css/maintenance-admin.css', array(), drkaos_asset_ver( '/assets/css/maintenance-admin.css' ) );
	}
}
add_action( 'admin_enqueue_scripts', 'drkaos_a11y_admin_assets' );

/**
 * Pagina.
 */
function drkaos_a11y_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$n    = DRKAOS_A11Y_OPTION;
	$page = drkaos_a11y_statement_page();
	?>
	<div class="wrap dkma">
		<h1><?php esc_html_e( 'Accessibilità', 'drkaos-wp-theme' ); ?></h1>
		<p class="dkma-lead"><?php esc_html_e( 'Pannello di accessibilità per i visitatori e dichiarazione di accessibilità. Il pannello è un aiuto in più: da solo non rende un sito conforme alle norme.', 'drkaos-wp-theme' ); ?></p>
		<?php if ( function_exists( 'dk_a11y_markup' ) ) : ?>
			<div class="notice notice-info"><p><?php esc_html_e( 'Il tema figlio attivo ha già un proprio pannello di accessibilità: quello del tema genitore non viene mostrato.', 'drkaos-wp-theme' ); ?></p></div>
		<?php endif; ?>
		<?php settings_errors(); ?>

		<form method="post" action="options.php" style="max-width:760px">
			<?php settings_fields( 'drkaos_a11y_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[page_id]" value="<?php echo (int) drkaos_a11y_opt( 'page_id' ); ?>">

			<section class="dkma-card">
				<h2><?php esc_html_e( 'Pannello', 'drkaos-wp-theme' ); ?></h2>
				<label class="dkma-switch">
					<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enable]" value="1" <?php checked( drkaos_a11y_opt( 'enable' ) ); ?>>
					<span class="dkma-switch__ui"><i></i></span>
					<strong><?php esc_html_e( 'Mostra il pannello di accessibilità sul sito', 'drkaos-wp-theme' ); ?></strong>
				</label>
				<p class="dkma-row"><label for="dka-side"><?php esc_html_e( 'Posizione', 'drkaos-wp-theme' ); ?></label>
					<select id="dka-side" name="<?php echo esc_attr( $n ); ?>[side]">
						<option value="left" <?php selected( drkaos_a11y_opt( 'side' ), 'left' ); ?>><?php esc_html_e( 'In basso a sinistra', 'drkaos-wp-theme' ); ?></option>
						<option value="right" <?php selected( drkaos_a11y_opt( 'side' ), 'right' ); ?>><?php esc_html_e( 'In basso a destra', 'drkaos-wp-theme' ); ?></option>
					</select></p>
				<p class="dkma-row"><label for="dka-bottom"><?php esc_html_e( 'Distanza dal fondo (px)', 'drkaos-wp-theme' ); ?></label>
					<input type="number" id="dka-bottom" min="0" max="600" name="<?php echo esc_attr( $n ); ?>[bottom]" value="<?php echo (int) drkaos_a11y_opt( 'bottom' ); ?>">
					<span class="description"><?php esc_html_e( 'Alzalo se si sovrappone ad altri pulsanti, ad esempio WhatsApp.', 'drkaos-wp-theme' ); ?></span></p>
				<p class="dkma-row"><label for="dka-color"><?php esc_html_e( 'Colore', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dka-color" name="<?php echo esc_attr( $n ); ?>[color]" value="<?php echo esc_attr( drkaos_a11y_opt( 'color' ) ); ?>" placeholder="#00e0b5" pattern="#([0-9a-fA-F]{3}){1,2}">
					<span class="description"><?php esc_html_e( 'Vuoto = colore accento del brand.', 'drkaos-wp-theme' ); ?></span></p>
			</section>

			<section class="dkma-card">
				<h2><?php esc_html_e( 'Intestazione della dichiarazione', 'drkaos-wp-theme' ); ?></h2>
				<p class="dkma-row"><label for="dka-nome"><?php esc_html_e( 'Nome o ragione sociale', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dka-nome" class="regular-text" name="<?php echo esc_attr( $n ); ?>[nome]" value="<?php echo esc_attr( drkaos_a11y_opt( 'nome' ) ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></p>
				<p class="dkma-row"><label for="dka-email"><?php esc_html_e( 'Email per le segnalazioni', 'drkaos-wp-theme' ); ?></label>
					<input type="email" id="dka-email" class="regular-text" name="<?php echo esc_attr( $n ); ?>[email]" value="<?php echo esc_attr( drkaos_a11y_opt( 'email' ) ); ?>"></p>
				<p class="dkma-row"><label for="dka-tel"><?php esc_html_e( 'Telefono', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dka-tel" class="regular-text" name="<?php echo esc_attr( $n ); ?>[telefono]" value="<?php echo esc_attr( drkaos_a11y_opt( 'telefono' ) ); ?>"></p>
				<p class="dkma-row"><label for="dka-data"><?php esc_html_e( 'Data di redazione', 'drkaos-wp-theme' ); ?></label>
					<input type="text" id="dka-data" class="regular-text" name="<?php echo esc_attr( $n ); ?>[data]" value="<?php echo esc_attr( drkaos_a11y_opt( 'data' ) ); ?>" placeholder="<?php echo esc_attr( date_i18n( 'j F Y' ) ); ?>"></p>
			</section>

			<?php submit_button( __( 'Salva modifiche', 'drkaos-wp-theme' ) ); ?>
		</form>

		<section class="dkma-card" style="max-width:760px">
			<h2><?php esc_html_e( 'Pagina della dichiarazione', 'drkaos-wp-theme' ); ?></h2>
			<?php if ( $page ) : ?>
				<p><?php echo 'publish' === $page->post_status ? esc_html__( 'La pagina è pubblicata ed è collegata nel pannello.', 'drkaos-wp-theme' ) : esc_html__( 'La pagina esiste ma non è pubblicata: leggila, adattala alle verifiche fatte sul sito e pubblicala.', 'drkaos-wp-theme' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>"><?php esc_html_e( 'Modifica la pagina', 'drkaos-wp-theme' ); ?></a>
					<a class="button" href="<?php echo esc_url( get_permalink( $page->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visualizza', 'drkaos-wp-theme' ); ?></a></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Salva prima l’intestazione, poi crea la pagina. Nasce come bozza, con un testo di base prudente da controllare prima di pubblicare.', 'drkaos-wp-theme' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="drkaos_a11y_create_page">
					<?php wp_nonce_field( 'drkaos_a11y_create_page' ); ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Crea la pagina della dichiarazione', 'drkaos-wp-theme' ); ?></button>
				</form>
			<?php endif; ?>
		</section>
	</div>
	<?php
}
