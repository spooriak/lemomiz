<?php
/**
 * Customizer: one panel ("Lemomiz settings") with a dedicated section per feature.
 *
 * @package Lemomiz
 */

defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', 'lmz_customize_register' );

/**
 * Register panel, sections, settings and controls from lmz_settings().
 *
 * @param WP_Customize_Manager $wp WP_Customize_Manager instance.
 */
function lmz_customize_register( $wp ) {
	$wp->add_panel(
		'lmz',
		array(
			'title'       => 'تنظیمات لمومیز',
			'description' => 'همه امکانات قالب لمومیز، هر کدام در بخش مخصوص به خود.',
			'priority'    => 20,
		)
	);
	$prio = 1;
	foreach ( lmz_settings() as $sid => $sec ) {
		$wp->add_section(
			'lmz_' . $sid,
			array(
				'title'       => $sec['title'],
				'description' => $sec['desc'],
				'panel'       => 'lmz',
				'priority'    => $prio++,
			)
		);
		foreach ( $sec['fields'] as $key => $f ) {
			$type = $f[0];
			$id   = 'lmz_' . $key;
			$wp->add_setting(
				$id,
				array(
					'default'           => $f[2],
					'sanitize_callback' => lmz_sanitizer( $type, isset( $f[3] ) ? $f[3] : array() ),
					'transport'         => 'refresh',
				)
			);
			$args = array(
				'label'   => $f[1],
				'section' => 'lmz_' . $sid,
			);
			if ( 'color' === $type ) {
				$wp->add_control( new WP_Customize_Color_Control( $wp, $id, $args ) );
			} elseif ( 'image' === $type ) {
				$wp->add_control( new WP_Customize_Image_Control( $wp, $id, $args ) );
			} else {
				$map = array(
					'text'     => 'text',
					'list'     => 'text',
					'textarea' => 'textarea',
					'html'     => 'textarea',
					'checkbox' => 'checkbox',
					'number'   => 'number',
					'url'      => 'url',
					'select'   => 'select',
					'page'     => 'dropdown-pages',
				);
				$args['type'] = isset( $map[ $type ] ) ? $map[ $type ] : 'text';
				if ( 'select' === $type ) {
					$args['choices'] = $f[3];
				}
				if ( 'list' === $type ) {
					$args['description'] = 'شناسه یا نامک، با ویرگول جدا شود.';
				}
				if ( 'textarea' === $type || 'html' === $type ) {
					$args['input_attrs'] = array( 'rows' => 6, 'style' => 'direction:rtl;font-size:12px' );
				}
				$wp->add_control( $id, $args );
			}
		}
	}
}

/**
 * Sanitize callback for a field type.
 *
 * @param string $type    Field type.
 * @param array  $choices Allowed values for selects.
 * @return callable
 */
function lmz_sanitizer( $type, $choices ) {
	switch ( $type ) {
		case 'checkbox':
			return function ( $v ) { return $v ? 1 : 0; };
		case 'number':
			return function ( $v ) { return is_numeric( $v ) ? $v + 0 : 0; };
		case 'url':
		case 'image':
			return 'esc_url_raw';
		case 'color':
			return 'sanitize_hex_color';
		case 'page':
			return 'absint';
		case 'select':
			return function ( $v ) use ( $choices ) { return isset( $choices[ $v ] ) ? $v : key( $choices ); };
		case 'html':
			return function ( $v ) { return current_user_can( 'unfiltered_html' ) ? $v : wp_kses_post( $v ); };
		case 'textarea':
			return 'sanitize_textarea_field';
		default:
			return 'sanitize_text_field';
	}
}

/**
 * Colour and type settings as CSS custom properties.
 */
function lmz_custom_css() {
	$vars = array(
		'--cream'   => lmz( 'color_bg' ),
		'--cta'     => lmz( 'color_cta' ),
		'--red-btn' => lmz( 'color_red' ),
		'--sale'    => lmz( 'color_sale' ),
		'--sage'    => lmz( 'color_sage' ),
		'--ok'      => lmz( 'color_ok' ),
		'--fs-body' => absint( lmz( 'fs_body' ) ) . 'px',
		'--fs-h1'   => absint( lmz( 'fs_h1' ) ) . 'px',
		'--fs-h2'   => absint( lmz( 'fs_h2' ) ) . 'px',
	);
	$css = ':root{';
	foreach ( $vars as $k => $v ) {
		if ( '' !== (string) $v && 'px' !== $v ) {
			$css .= $k . ':' . $v . ';';
		}
	}
	return $css . '}';
}
