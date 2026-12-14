<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Qora_AC_Frontend {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_markup' ) );
		add_filter( 'script_loader_tag', array( $this, 'filter_blocked_scripts' ), 10, 3 );
		add_shortcode( 'qora_cookie_settings', array( $this, 'shortcode_cookie_settings' ) );
		add_shortcode( 'qora_accessibility_button', array( $this, 'shortcode_a11y_button' ) );
		add_shortcode( 'qora_cookie_list', array( $this, 'shortcode_cookie_list' ) );
	}

	public function filter_blocked_scripts( $tag, $handle, $src ) {
		if ( is_admin() || false !== strpos( $handle, 'qora-ac' ) ) {
			return $tag;
		}
		$s = qora_ac_get_settings();
		if ( empty( $s['cookie_enabled'] ) || empty( $s['cookie_blocked_patterns'] ) ) {
			return $tag;
		}
		$lines = array_filter( array_map( 'trim', explode( "\n", $s['cookie_blocked_patterns'] ) ) );
		foreach ( $lines as $pattern ) {
			if ( $pattern && false !== stripos( $src, $pattern ) ) {
				$cat = ( false !== stripos( $pattern, 'facebook' ) || false !== stripos( $pattern, 'pixel' ) || false !== stripos( $pattern, 'ads' ) )
					? 'marketing'
					: 'analytics';
				return str_replace( '<script ', '<script type="text/plain" data-qora-category="' . esc_attr( $cat ) . '" ', $tag );
			}
		}
		return $tag;
	}

	public function enqueue_assets() {
		$s = qora_ac_get_settings();
		if ( empty( $s['a11y_enabled'] ) && empty( $s['cookie_enabled'] ) ) {
			return;
		}

		wp_enqueue_style(
			'qora-ac-frontend',
			QORA_AC_URL . 'assets/css/qora-frontend.css',
			array(),
			QORA_AC_VERSION
		);

		wp_enqueue_script(
			'qora-ac-frontend',
			QORA_AC_URL . 'assets/js/qora-frontend.js',
			array(),
			QORA_AC_VERSION,
			true
		);

		$site_lang = substr( get_locale(), 0, 2 );

		wp_localize_script(
			'qora-ac-frontend',
			'qoraAcConfig',
			array(
				'restUrl'            => esc_url_raw( rest_url( 'qora-ac/v1/consent' ) ),
				'a11yEnabled'        => ! empty( $s['a11y_enabled'] ),
				'cookieEnabled'      => ! empty( $s['cookie_enabled'] ),
				'accentColor'        => $s['accent_color'],
				'darkColor'          => $s['dark_color'],
				'themeMode'          => $s['theme_mode'],
				'language'           => $s['widget_language'],
				'siteLanguage'       => $site_lang,
				'a11yPosition'       => $s['a11y_position'],
				'a11yButtonLabel'    => $s['a11y_button_label'],
				'a11yStatementUrl'   => $s['a11y_statement_url'],
				'a11ySkipLink'       => ! empty( $s['a11y_skip_link'] ),
				'a11yFocusOutline'   => ! empty( $s['a11y_focus_outline'] ),
				'a11yUnlockZoom'     => ! empty( $s['a11y_unlock_zoom'] ),
				'a11yTtsEnabled'     => ! empty( $s['a11y_tts_enabled'] ),
				'cookieLayout'       => $s['cookie_layout'],
				'cookieTitle'        => $s['cookie_title'],
				'cookieDescription'  => $s['cookie_description'],
				'cookieAcceptText'   => $s['cookie_accept_text'],
				'cookieRejectText'   => $s['cookie_reject_text'],
				'cookieCustomizeText'=> $s['cookie_customize_text'],
				'cookieSaveText'     => $s['cookie_save_text'],
				'cookiePolicyUrl'    => $s['cookie_policy_url'],
				'cookieGcmV2'        => ! empty( $s['cookie_gcm_v2'] ),
				'cookieBlockEmbeds'  => ! empty( $s['cookie_block_embeds'] ),
				'cookieLogEnabled'   => ! empty( $s['cookie_log_enabled'] ),
				'cookieVersion'      => $s['cookie_version'],
			)
		);
	}

	private function resolve_lang( $setting_lang ) {
		if ( 'auto' !== $setting_lang ) {
			return substr( strtolower( $setting_lang ), 0, 2 );
		}
		if ( ! empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			$hdr  = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) );
			$code = substr( strtolower( $hdr ), 0, 2 );
			if ( in_array( $code, array( 'en', 'de', 'fr', 'es', 'it', 'nl', 'pl', 'pt', 'ro', 'cs', 'sv', 'uk', 'ru', 'he' ), true ) ) {
				return $code;
			}
		}
		return substr( strtolower( get_locale() ), 0, 2 );
	}

	private function get_i18n( $lang ) {
		$all = array(
			'en' => array(
				'title' => 'Accessibility', 'largeWidget' => 'Large', 'textSize' => 'Bigger Text', 'contrast' => 'Contrast+',
				'links' => 'Highlight Links', 'spacing' => 'Text Spacing', 'lineHeight' => 'Line Height', 'textAlign' => 'Text Align',
				'dyslexia' => 'Dyslexia Friendly', 'hideImages' => 'Hide Images', 'pauseMotion' => 'Pause Animations',
				'bigCursor' => 'Big Cursor', 'tooltips' => 'Tooltips', 'grayscale' => 'Grayscale', 'readingGuide' => 'Reading Guide',
				'readAloud' => 'Read Aloud', 'resetAll' => 'Reset All', 'hide24h' => 'Hide (24h)', 'statement' => 'Statement',
				'profVision' => '👁 Vision', 'profDyslexia' => 'Df Dyslexia', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Seizure Safe',
			),
			'uk' => array(
				'title' => 'Доступність', 'largeWidget' => 'Великий', 'textSize' => 'Розмір тексту', 'contrast' => 'Контраст+',
				'links' => 'Підсвітка посилань', 'spacing' => 'Інтервал тексту', 'lineHeight' => 'Висота рядка', 'textAlign' => 'Вирівнювання',
				'dyslexia' => 'Для дислексії', 'hideImages' => 'Сховати фото', 'pauseMotion' => 'Пауза анімацій',
				'bigCursor' => 'Великий курсор', 'tooltips' => 'Підказки', 'grayscale' => 'Відтінки сірого', 'readingGuide' => 'Лінійка читання',
				'readAloud' => 'Озвучити текст', 'resetAll' => 'Скинути все', 'hide24h' => 'Сховати (24г)', 'statement' => 'Заява',
				'profVision' => '👁 Зір', 'profDyslexia' => 'Df Дислексія', 'profAdhd' => '🎯 Фокус', 'profSeizure' => '⚡ Без мерехтіння',
			),
			'ru' => array(
				'title' => 'Доступность', 'largeWidget' => 'Крупный', 'textSize' => 'Размер текста', 'contrast' => 'Контраст+',
				'links' => 'Подсветка ссылок', 'spacing' => 'Интервал текста', 'lineHeight' => 'Высота строки', 'textAlign' => 'Выравнивание',
				'dyslexia' => 'Для дислексии', 'hideImages' => 'Скрыть фото', 'pauseMotion' => 'Пауза анимаций',
				'bigCursor' => 'Большой курсор', 'tooltips' => 'Подсказки', 'grayscale' => 'Оттенки серого', 'readingGuide' => 'Линейка чтения',
				'readAloud' => 'Озвучить текст', 'resetAll' => 'Сбросить всё', 'hide24h' => 'Скрыть (24ч)', 'statement' => 'Заявление',
				'profVision' => '👁 Зрение', 'profDyslexia' => 'Df Дислексия', 'profAdhd' => '🎯 Фокус', 'profSeizure' => '⚡ Без анимаций',
			),
			'he' => array(
				'title' => 'נגישות', 'largeWidget' => 'יישומון גדול', 'textSize' => 'טקסט גדול', 'contrast' => 'ניגודיות+',
				'links' => 'הדגשת קישורים', 'spacing' => 'ריווח טקסט', 'lineHeight' => 'גובה שורה', 'textAlign' => 'יישור טקסט',
				'dyslexia' => 'תמיכה בדיסלקסיה', 'hideImages' => 'הסתרת תמונות', 'pauseMotion' => 'ביטול הנפשות',
				'bigCursor' => 'סמן', 'tooltips' => 'תיאורים', 'grayscale' => 'גווני אפור', 'readingGuide' => 'מדריך קריאה',
				'readAloud' => 'הקראת טקסט', 'resetAll' => 'איפוס הכל', 'hide24h' => 'הסתר (24ש)', 'statement' => 'הצהרה',
				'profVision' => '👁 ראייה', 'profDyslexia' => 'Df דיסלקסיה', 'profAdhd' => '🎯 קשב', 'profSeizure' => '⚡ ללא הנפשות',
			),
			'de' => array(
				'title' => 'Barrierefreiheit', 'largeWidget' => 'Groß', 'textSize' => 'Textgröße', 'contrast' => 'Kontrast+',
				'links' => 'Links hervorheben', 'spacing' => 'Textabstand', 'lineHeight' => 'Zeilenhöhe', 'textAlign' => 'Ausrichtung',
				'dyslexia' => 'Legasthenie', 'hideImages' => 'Bilder ausblenden', 'pauseMotion' => 'Animationen stoppen',
				'bigCursor' => 'Großer Cursor', 'tooltips' => 'Tooltips', 'grayscale' => 'Graustufen', 'readingGuide' => 'Lesehilfe',
				'readAloud' => 'Vorlesen', 'resetAll' => 'Zurücksetzen', 'hide24h' => 'Ausblenden (24h)', 'statement' => 'Erklärung',
				'profVision' => '👁 Sehhilfe', 'profDyslexia' => 'Df Legasthenie', 'profAdhd' => '🎯 ADHS', 'profSeizure' => '⚡ Reizarm',
			),
			'fr' => array(
				'title' => 'Accessibilité', 'largeWidget' => 'Grand', 'textSize' => 'Texte plus grand', 'contrast' => 'Contraste+',
				'links' => 'Surligner liens', 'spacing' => 'Espacement', 'lineHeight' => 'Hauteur de ligne', 'textAlign' => 'Alignement',
				'dyslexia' => 'Dyslexie', 'hideImages' => 'Masquer images', 'pauseMotion' => 'Pause animations',
				'bigCursor' => 'Grand curseur', 'tooltips' => 'Info-bulles', 'grayscale' => 'Niveaux de gris', 'readingGuide' => 'Guide de lecture',
				'readAloud' => 'Lecture vocale', 'resetAll' => 'Réinitialiser', 'hide24h' => 'Masquer (24h)', 'statement' => 'Déclaration',
				'profVision' => '👁 Vision', 'profDyslexia' => 'Df Dyslexie', 'profAdhd' => '🎯 TDAH', 'profSeizure' => '⚡ Anti-flash',
			),
			'es' => array(
				'title' => 'Accesibilidad', 'largeWidget' => 'Grande', 'textSize' => 'Texto grande', 'contrast' => 'Contraste+',
				'links' => 'Resaltar enlaces', 'spacing' => 'Espaciado', 'lineHeight' => 'Altura de línea', 'textAlign' => 'Alineación',
				'dyslexia' => 'Dislexia', 'hideImages' => 'Ocultar imágenes', 'pauseMotion' => 'Pausar animación',
				'bigCursor' => 'Cursor grande', 'tooltips' => 'Descripciones', 'grayscale' => 'Escala de grises', 'readingGuide' => 'Guía de lectura',
				'readAloud' => 'Leer en voz alta', 'resetAll' => 'Restablecer', 'hide24h' => 'Ocultar (24h)', 'statement' => 'Declaración',
				'profVision' => '👁 Visión', 'profDyslexia' => 'Df Dislexia', 'profAdhd' => '🎯 TDAH', 'profSeizure' => '⚡ Sin destellos',
			),
			'it' => array(
				'title' => 'Accessibilità', 'largeWidget' => 'Grande', 'textSize' => 'Testo grande', 'contrast' => 'Contrasto+',
				'links' => 'Evidenzia link', 'spacing' => 'Spaziatura', 'lineHeight' => 'Altezza riga', 'textAlign' => 'Allineamento',
				'dyslexia' => 'Dislessia', 'hideImages' => 'Nascondi immagini', 'pauseMotion' => 'Pausa animazioni',
				'bigCursor' => 'Cursore grande', 'tooltips' => 'Suggerimenti', 'grayscale' => 'Scala di grigi', 'readingGuide' => 'Guida lettura',
				'readAloud' => 'Leggi ad alta voce', 'resetAll' => 'Ripristina', 'hide24h' => 'Nascondi (24h)', 'statement' => 'Dichiarazione',
				'profVision' => '👁 Vista', 'profDyslexia' => 'Df Dislessia', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Sicuro',
			),
			'nl' => array(
				'title' => 'Toegankelijkheid', 'largeWidget' => 'Groot', 'textSize' => 'Grotere tekst', 'contrast' => 'Contrast+',
				'links' => 'Links markeren', 'spacing' => 'Tekstafstand', 'lineHeight' => 'Regelhoogte', 'textAlign' => 'Uitlijning',
				'dyslexia' => 'Dyslexie', 'hideImages' => 'Afbeeldingen verbergen', 'pauseMotion' => 'Animaties pauzeren',
				'bigCursor' => 'Grote cursor', 'tooltips' => 'Tooltips', 'grayscale' => 'Grijstinten', 'readingGuide' => 'Leesliniaal',
				'readAloud' => 'Voorlezen', 'resetAll' => 'Resetten', 'hide24h' => 'Verberg (24u)', 'statement' => 'Verklaring',
				'profVision' => '👁 Zicht', 'profDyslexia' => 'Df Dyslexie', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Veilig',
			),
			'pl' => array(
				'title' => 'Dostępność', 'largeWidget' => 'Duży', 'textSize' => 'Większy tekst', 'contrast' => 'Kontrast+',
				'links' => 'Podświetl linki', 'spacing' => 'Odstępy tekstu', 'lineHeight' => 'Wysokość linii', 'textAlign' => 'Wyrównanie',
				'dyslexia' => 'Dla dysleksji', 'hideImages' => 'Ukryj obrazy', 'pauseMotion' => 'Zatrzymaj animacje',
				'bigCursor' => 'Duży kursor', 'tooltips' => 'Podpowiedzi', 'grayscale' => 'Skala szarości', 'readingGuide' => 'Linijka czytania',
				'readAloud' => 'Czytaj na głos', 'resetAll' => 'Resetuj', 'hide24h' => 'Ukryj (24h)', 'statement' => 'Deklaracja',
				'profVision' => '👁 Wzrok', 'profDyslexia' => 'Df Dysleksja', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Bez migotania',
			),
			'pt' => array(
				'title' => 'Acessibilidade', 'largeWidget' => 'Grande', 'textSize' => 'Texto maior', 'contrast' => 'Contraste+',
				'links' => 'Destacar links', 'spacing' => 'Espaçamento', 'lineHeight' => 'Altura da linha', 'textAlign' => 'Alinhamento',
				'dyslexia' => 'Dislexia', 'hideImages' => 'Ocultar imagens', 'pauseMotion' => 'Pausar animações',
				'bigCursor' => 'Cursor grande', 'tooltips' => 'Dicas', 'grayscale' => 'Tons de cinza', 'readingGuide' => 'Guia de leitura',
				'readAloud' => 'Ler em voz alta', 'resetAll' => 'Redefinir', 'hide24h' => 'Ocultar (24h)', 'statement' => 'Declaração',
				'profVision' => '👁 Visão', 'profDyslexia' => 'Df Dislexia', 'profAdhd' => '🎯 TDAH', 'profSeizure' => '⚡ Seguro',
			),
			'ro' => array(
				'title' => 'Accesibilitate', 'largeWidget' => 'Mare', 'textSize' => 'Text mare', 'contrast' => 'Contrast+',
				'links' => 'Evidențiere linkuri', 'spacing' => 'Spațiere text', 'lineHeight' => 'Înălțime linie', 'textAlign' => 'Aliniere',
				'dyslexia' => 'Dislexie', 'hideImages' => 'Ascunde imagini', 'pauseMotion' => 'Oprește animații',
				'bigCursor' => 'Cursor mare', 'tooltips' => 'Indicii', 'grayscale' => 'Tonuri de gri', 'readingGuide' => 'Ghid citire',
				'readAloud' => 'Citește cu voce', 'resetAll' => 'Resetează', 'hide24h' => 'Ascunde (24h)', 'statement' => 'Declarație',
				'profVision' => '👁 Vedere', 'profDyslexia' => 'Df Dislexie', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Sigur',
			),
			'cs' => array(
				'title' => 'Přístupnost', 'largeWidget' => 'Velký', 'textSize' => 'Větší text', 'contrast' => 'Kontrast+',
				'links' => 'Zvýraznit odkazy', 'spacing' => 'Rozestupy textu', 'lineHeight' => 'Výška řádku', 'textAlign' => 'Zarovnání',
				'dyslexia' => 'Dyslexie', 'hideImages' => 'Skrýt obrázky', 'pauseMotion' => 'Zastavit animace',
				'bigCursor' => 'Velký kurzor', 'tooltips' => 'Popisky', 'grayscale' => 'Odstíny šedi', 'readingGuide' => 'Čtecí pravítko',
				'readAloud' => 'Číst nahlas', 'resetAll' => 'Obnovit', 'hide24h' => 'Skrýt (24h)', 'statement' => 'Prohlášení',
				'profVision' => '👁 Zrak', 'profDyslexia' => 'Df Dyslexie', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Bez blikání',
			),
			'sv' => array(
				'title' => 'Tillgänglighet', 'largeWidget' => 'Stor', 'textSize' => 'Större text', 'contrast' => 'Kontrast+',
				'links' => 'Markera länkar', 'spacing' => 'Textavstånd', 'lineHeight' => 'Radhöjd', 'textAlign' => 'Justering',
				'dyslexia' => 'Dyslexi', 'hideImages' => 'Dölj bilder', 'pauseMotion' => 'Pausa animering',
				'bigCursor' => 'Stor markör', 'tooltips' => 'Verktygstips', 'grayscale' => 'Gråskala', 'readingGuide' => 'Läslinjal',
				'readAloud' => 'Läs upp', 'resetAll' => 'Återställ', 'hide24h' => 'Dölj (24h)', 'statement' => 'Redogörelse',
				'profVision' => '👁 Syn', 'profDyslexia' => 'Df Dyslexi', 'profAdhd' => '🎯 ADHD', 'profSeizure' => '⚡ Säkert läge',
			),
		);
		return isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];
	}

	public function render_markup() {
		$s = qora_ac_get_settings();
		if ( empty( $s['a11y_enabled'] ) && empty( $s['cookie_enabled'] ) ) {
			return;
		}

		$theme_class = 'qora-theme-' . $s['theme_mode'];
		$accent      = $s['accent_color'];
		$dark_col    = $s['dark_color'];
		$lang        = $this->resolve_lang( $s['widget_language'] );
		$t           = $this->get_i18n( $lang );
		$is_rtl      = in_array( $lang, array( 'he', 'ar' ), true );
		$vis_classes = array();
		if ( ! empty( $s['cookie_enabled'] ) ) {
			$vis_classes[] = 'qora-has-cookie';
		}
		if ( empty( $s['a11y_show_desktop'] ) ) {
			$vis_classes[] = 'qora-hide-desktop';
		}
		if ( empty( $s['a11y_show_mobile'] ) ) {
			$vis_classes[] = 'qora-hide-mobile';
		}
		$vis_class_str = implode( ' ', $vis_classes );
		?>
		<div id="qora-ac-root" class="<?php echo esc_attr( trim( $theme_class . ( $is_rtl ? ' qora-rtl' : '' ) . ' ' . $vis_class_str ) ); ?>" dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>" style="--qora-accent: <?php echo esc_attr( $accent ); ?>; --qora-dark: <?php echo esc_attr( $dark_col ); ?>;">
			<?php if ( ! empty( $s['a11y_enabled'] ) ) : ?>
				<button
					type="button"
					id="qora-a11y-trigger"
					class="qora-a11y-trigger qora-pos-<?php echo esc_attr( $s['a11y_position'] ); ?>"
					aria-label="<?php echo esc_attr( $s['a11y_button_label'] ); ?>"
					aria-expanded="false"
					aria-controls="qora-a11y-panel"
				>
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
						<circle cx="12" cy="4.5" r="2" fill="currentColor"/>
						<path d="M4 8.5h16M12 8.5v5.5m0 0l-3.5 6.5m3.5-6.5l3.5 6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>

				<aside id="qora-a11y-panel" class="qora-a11y-panel qora-pos-<?php echo esc_attr( $s['a11y_position'] ); ?>" role="dialog" aria-modal="false" aria-label="<?php esc_attr_e( 'Accessibility Tools', 'qora-accessibility-cookie' ); ?>" hidden>
					<div class="qora-panel-head">
						<div class="qora-panel-title">
							<strong><?php echo esc_html( $t['title'] ); ?></strong>
							<span class="qora-brand-tag">Qora</span>
						</div>
						<div style="display:flex;align-items:center;gap:8px;">
							<label class="qora-oversized-toggle" title="<?php echo esc_attr( $t['largeWidget'] ); ?>">
								<input type="checkbox" id="qora-a11y-oversized" />
								<span><?php echo esc_html( $t['largeWidget'] ); ?></span>
							</label>
							<button type="button" id="qora-a11y-close" class="qora-icon-btn" aria-label="<?php esc_attr_e( 'Close', 'qora-accessibility-cookie' ); ?>">✕</button>
						</div>
					</div>

					<div class="qora-profiles-bar">
						<button type="button" class="qora-profile-chip" data-qora-profile="vision"><?php echo esc_html( $t['profVision'] ); ?></button>
						<button type="button" class="qora-profile-chip" data-qora-profile="dyslexia"><?php echo esc_html( $t['profDyslexia'] ); ?></button>
						<button type="button" class="qora-profile-chip" data-qora-profile="adhd"><?php echo esc_html( $t['profAdhd'] ); ?></button>
						<button type="button" class="qora-profile-chip" data-qora-profile="seizure"><?php echo esc_html( $t['profSeizure'] ); ?></button>
					</div>

					<div class="qora-a11y-grid">
						<button type="button" class="qora-a11y-opt" data-qora-a11y="fontScale">
							<span class="qora-opt-ico">TT</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['textSize'] ); ?> <em id="qora-font-val">100%</em></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="highContrast">
							<span class="qora-opt-ico">◐</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['contrast'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="highlightLinks">
							<span class="qora-opt-ico">🔗</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['links'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="textSpacing">
							<span class="qora-opt-ico">↔</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['spacing'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="lineHeight">
							<span class="qora-opt-ico">↕≡</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['lineHeight'] ); ?> <em id="qora-lh-val">1.0x</em></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="textAlign">
							<span class="qora-opt-ico">≡</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['textAlign'] ); ?> <em id="qora-align-val">Auto</em></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="dyslexia">
							<span class="qora-opt-ico">Df</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['dyslexia'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="hideImages">
							<span class="qora-opt-ico">🖼</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['hideImages'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="stopAnimations">
							<span class="qora-opt-ico">⏸</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['pauseMotion'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="bigCursor">
							<span class="qora-opt-ico">➤</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['bigCursor'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="tooltips">
							<span class="qora-opt-ico">💬</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['tooltips'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="grayscale">
							<span class="qora-opt-ico">◑</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['grayscale'] ); ?></span>
						</button>
						<button type="button" class="qora-a11y-opt" data-qora-a11y="readingGuide">
							<span class="qora-opt-ico">―</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['readingGuide'] ); ?></span>
						</button>
						<?php if ( ! empty( $s['a11y_tts_enabled'] ) ) : ?>
						<button type="button" class="qora-a11y-opt" id="qora-a11y-tts">
							<span class="qora-opt-ico">🔊</span>
							<span class="qora-opt-txt"><?php echo esc_html( $t['readAloud'] ); ?></span>
						</button>
						<?php endif; ?>
					</div>

					<div class="qora-panel-foot">
						<button type="button" id="qora-a11y-reset" class="qora-btn-secondary"><?php echo esc_html( $t['resetAll'] ); ?></button>
						<button type="button" id="qora-a11y-hide" class="qora-btn-ghost"><?php echo esc_html( $t['hide24h'] ); ?></button>
						<?php if ( ! empty( $s['a11y_statement_url'] ) ) : ?>
							<a href="<?php echo esc_url( $s['a11y_statement_url'] ); ?>" class="qora-link" target="_blank" rel="noopener"><?php echo esc_html( $t['statement'] ); ?></a>
						<?php endif; ?>
					</div>
				</aside>
				<div id="qora-reading-guide" class="qora-reading-guide" hidden aria-hidden="true"></div>
				<div id="qora-tooltip-box" class="qora-tooltip-box" hidden aria-hidden="true"></div>
			<?php endif; ?>

			<?php if ( ! empty( $s['cookie_enabled'] ) ) : ?>
				<div id="qora-cookie-banner" class="qora-cookie-banner qora-layout-<?php echo esc_attr( $s['cookie_layout'] ); ?>" role="dialog" aria-modal="false" aria-labelledby="qora-cookie-heading" hidden>
					<div class="qora-cookie-body">
						<div class="qora-cookie-text">
							<strong id="qora-cookie-heading"><?php echo esc_html( $s['cookie_title'] ); ?></strong>
							<p>
								<?php echo esc_html( $s['cookie_description'] ); ?>
								<?php if ( ! empty( $s['cookie_policy_url'] ) ) : ?>
									<a href="<?php echo esc_url( $s['cookie_policy_url'] ); ?>" class="qora-link" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy Policy', 'qora-accessibility-cookie' ); ?></a>
								<?php endif; ?>
							</p>
						</div>
						<div class="qora-cookie-actions">
							<button type="button" id="qora-cookie-customize" class="qora-btn-ghost"><?php echo esc_html( $s['cookie_customize_text'] ); ?></button>
							<button type="button" id="qora-cookie-reject" class="qora-btn-secondary"><?php echo esc_html( $s['cookie_reject_text'] ); ?></button>
							<button type="button" id="qora-cookie-accept" class="qora-btn-primary"><?php echo esc_html( $s['cookie_accept_text'] ); ?></button>
						</div>
					</div>
				</div>

				<div id="qora-cookie-modal" class="qora-cookie-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="qora-modal-heading" hidden>
					<div class="qora-cookie-modal">
						<div class="qora-panel-head">
							<strong id="qora-modal-heading"><?php esc_html_e( 'Cookie Preferences', 'qora-accessibility-cookie' ); ?></strong>
							<button type="button" id="qora-cookie-modal-close" class="qora-icon-btn" aria-label="<?php esc_attr_e( 'Close', 'qora-accessibility-cookie' ); ?>">✕</button>
						</div>
						<div class="qora-cookie-cats">
							<label class="qora-cat-row">
								<div>
									<strong><?php esc_html_e( 'Necessary', 'qora-accessibility-cookie' ); ?></strong>
									<p><?php esc_html_e( 'Required for core site security, cart, and session functionality.', 'qora-accessibility-cookie' ); ?></p>
								</div>
								<input type="checkbox" checked disabled />
							</label>
							<label class="qora-cat-row">
								<div>
									<strong><?php esc_html_e( 'Analytics', 'qora-accessibility-cookie' ); ?></strong>
									<p><?php esc_html_e( 'Helps us understand how visitors interact with the website.', 'qora-accessibility-cookie' ); ?></p>
								</div>
								<input type="checkbox" id="qora-cat-analytics" />
							</label>
							<label class="qora-cat-row">
								<div>
									<strong><?php esc_html_e( 'Marketing', 'qora-accessibility-cookie' ); ?></strong>
									<p><?php esc_html_e( 'Used to deliver relevant ads and measure campaign effectiveness.', 'qora-accessibility-cookie' ); ?></p>
								</div>
								<input type="checkbox" id="qora-cat-marketing" />
							</label>
						</div>
						<div class="qora-panel-foot">
							<button type="button" id="qora-cookie-modal-reject" class="qora-btn-secondary"><?php echo esc_html( $s['cookie_reject_text'] ); ?></button>
							<button type="button" id="qora-cookie-save" class="qora-btn-primary"><?php echo esc_html( $s['cookie_save_text'] ); ?></button>
						</div>
					</div>
				</div>

				<button type="button" id="qora-cookie-revisit" class="qora-cookie-revisit" title="<?php esc_attr_e( 'Cookie Settings', 'qora-accessibility-cookie' ); ?>" aria-label="<?php esc_attr_e( 'Cookie Settings', 'qora-accessibility-cookie' ); ?>" hidden>
					🍪
				</button>
			<?php endif; ?>
		</div>
		<?php
	}

	public function shortcode_cookie_settings( $atts ) {
		$atts = shortcode_atts( array( 'label' => __( 'Cookie Settings', 'qora-accessibility-cookie' ) ), $atts );
		return '<button type="button" class="qora-inline-btn" data-qora-open-cookie-modal="1">' . esc_html( $atts['label'] ) . '</button>';
	}

	public function shortcode_a11y_button( $atts ) {
		$atts = shortcode_atts( array( 'label' => __( 'Accessibility Options', 'qora-accessibility-cookie' ) ), $atts );
		return '<button type="button" class="qora-inline-btn" data-qora-open-a11y="1">' . esc_html( $atts['label'] ) . '</button>';
	}

	public function shortcode_cookie_list() {
		$s        = qora_ac_get_settings();
		$patterns = array_filter( array_map( 'trim', explode( "\n", $s['cookie_blocked_patterns'] ) ) );
		ob_start();
		?>
		<div class="qora-cookie-list-table-wrap">
			<table class="qora-cookie-list-table" style="width:100%;border-collapse:collapse;margin:16px 0;">
				<thead>
					<tr>
						<th style="text-align:left;padding:8px;border-bottom:2px solid #e5e7eb;"><?php esc_html_e( 'Category', 'qora-accessibility-cookie' ); ?></th>
						<th style="text-align:left;padding:8px;border-bottom:2px solid #e5e7eb;"><?php esc_html_e( 'Purpose', 'qora-accessibility-cookie' ); ?></th>
						<th style="text-align:left;padding:8px;border-bottom:2px solid #e5e7eb;"><?php esc_html_e( 'Services / Patterns', 'qora-accessibility-cookie' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong><?php esc_html_e( 'Necessary', 'qora-accessibility-cookie' ); ?></strong></td>
						<td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?php esc_html_e( 'Core session, security, consent storage (qora_ac_consent_v1).', 'qora-accessibility-cookie' ); ?></td>
						<td style="padding:8px;border-bottom:1px solid #e5e7eb;">WordPress, Qora Compliance</td>
					</tr>
					<tr>
						<td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong><?php esc_html_e( 'Analytics & Marketing', 'qora-accessibility-cookie' ); ?></strong></td>
						<td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?php esc_html_e( 'Traffic measurement, embedded media & ad attribution (blocked until consent).', 'qora-accessibility-cookie' ); ?></td>
						<td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?php echo esc_html( $patterns ? implode( ', ', $patterns ) : __( 'None configured', 'qora-accessibility-cookie' ) ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
		return ob_get_clean();
	}
}
