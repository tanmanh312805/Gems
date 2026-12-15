<?php
/**
 * SEO bổ sung: 1 thẻ H1/trang, schema Organization + FAQPage, preload ảnh hero, hreflang.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MNG_SEO {
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'buffer' ), 1 );
		add_filter( 'wpseo_schema_graph_pieces', array( __CLASS__, 'pieces' ), 11, 2 );
		add_filter( 'wpseo_schema_organization', array( __CLASS__, 'organization' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 3 );
		add_filter( 'wpseo_metadesc', array( __CLASS__, 'metadesc' ) );
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'img_attrs' ), 10, 2 );
	}

	/** Trang scroll đã có H1 trong hero: hạ H1 của tiêu đề ẩn xuống thẻ p để mỗi trang chỉ có 1 H1. */
	public static function buffer() {
		if ( ! ( is_front_page() || is_page( 'vong-da-cam-thach-tu-nhien-type-a-chuan-kiem-dinh' ) ) ) { return; }
		ob_start( function ( $html ) {
			return preg_replace( '#<h1 class="page-title"([^>]*)>(.*?)</h1>#s', '<p class="page-title"$1>$2</p>', $html, 1 );
		} );
	}

	public static function organization( $data ) {
		$data['@type']       = array( 'Organization', 'Store' );
		$data['telephone']   = '+84909888686';
		$data['priceRange']  = '₫₫';
		$data['description'] = 'Hà Trang Gems chuyên vòng ngọc bích, vòng ngọc cẩm thạch, vòng tay ngọc phỉ thúy Type A chuẩn kiểm định.';
		$data['address']     = array( '@type' => 'PostalAddress', 'addressCountry' => 'VN' );
		$data['contactPoint'] = array( array( '@type' => 'ContactPoint', 'telephone' => '+84909888686', 'contactType' => 'customer service', 'areaServed' => 'VN', 'availableLanguage' => 'vi' ) );
		return $data;
	}

	public static function pieces( $pieces, $context ) {
		if ( is_singular( 'page' ) && preg_match( '#<summary>#', get_post_field( 'post_content', get_the_ID() ) ) ) {
			require_once __DIR__ . '/seo-faq.php';
			$pieces[] = new MNG_FAQ_Piece( $context );
		}
		return $pieces;
	}

	public static function head() {
		echo '<link rel="alternate" hreflang="vi-VN" href="' . esc_url( ( is_front_page() ? home_url( '/' ) : get_permalink() ) ?: home_url( '/' ) ) . '" />' . "\n";
		echo '<meta name="geo.region" content="VN" />' . "\n";
		if ( is_front_page() ) {
			$u = wp_get_attachment_url( 57 );
			if ( $u ) { echo '<link rel="preload" as="image" href="' . esc_url( $u ) . '" fetchpriority="high" />' . "\n"; }
		}
	}

	public static function img_attrs( $a, $att ) {
		if ( empty( $a['alt'] ) ) { $a['alt'] = trim( wp_strip_all_tags( get_the_title( $att ) ) ) . ' - Hà Trang Gems'; }
		return $a;
	}

	public static function metadesc( $d ) {
		if ( is_front_page() ) {
			return 'Vòng ngọc bích, vòng ngọc cẩm thạch trắng, xanh lý, phỉ thúy Type A chuẩn kiểm định. Ảnh thật 100%, đổi ni 7 ngày, VietQR hoặc COD toàn quốc.';
		}
		return mb_strlen( $d ) > 158 ? rtrim( mb_substr( $d, 0, 155 ) ) . '...' : $d;
	}
}
MNG_SEO::init();
