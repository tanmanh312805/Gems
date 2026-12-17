<?php
/**
 * Sửa lỗi dữ liệu: ảnh trỏ về tên miền cũ, ảnh thiếu alt.
 */
defined( 'ABSPATH' ) || exit;

/** Đổi tên miền cũ trong nội dung sang tên miền hiện tại (ảnh trang Giới thiệu bị vỡ). */
function mng_fix_old_domain( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'hatranggems.infinityfreeapp.com' ) ) {
		return $html;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return preg_replace( '#https?://hatranggems\.infinityfreeapp\.com#i', home_url(), str_replace( 'hatranggems.infinityfreeapp.com', $host, $html ) );
}

/** Thêm alt cho ảnh trong nội dung nếu thiếu hoặc rỗng. */
function mng_fix_missing_alt( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
		return $html;
	}
	return preg_replace_callback(
		'#<img\b[^>]*>#i',
		function ( $m ) {
			$tag = $m[0];
			if ( preg_match( '#\balt\s*=\s*("([^"]*)"|\'([^\']*)\')#i', $tag, $a ) ) {
				if ( '' !== trim( $a[2] . ( isset( $a[3] ) ? $a[3] : '' ) ) ) {
					return $tag;
				}
				$tag = preg_replace( '#\salt\s*=\s*("[^"]*"|\'[^\']*\')#i', '', $tag );
			}
			return preg_replace( '#<img\b#i', '<img alt="Vòng đá cẩm thạch Type A Hà Trang Gems"', $tag, 1 );
		},
		$html
	);
}

add_filter( 'the_content', 'mng_fix_old_domain', 99 );
add_filter( 'the_content', 'mng_fix_missing_alt', 100 );
add_filter( 'post_thumbnail_html', 'mng_fix_missing_alt', 100 );
add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
	if ( empty( trim( (string) ( $attr['alt'] ?? '' ) ) ) ) {
		$attr['alt'] = 'Vòng đá cẩm thạch Type A Hà Trang Gems';
	}
	return $attr;
}, 99 );

/** Sửa tên miền cũ còn sót trong toàn bộ trang (kể cả JSON-LD của Yoast, dạng http:\/\/...). */
add_action( 'template_redirect', function () {
	if ( is_admin() ) {
		return;
	}
	ob_start( function ( $buf ) {
		if ( false === strpos( $buf, 'hatranggems.infinityfreeapp.com' ) ) {
			return $buf;
		}
		$home = untrailingslashit( home_url() );
		$esc  = str_replace( '/', '\/', $home );
		$buf  = preg_replace( '#https?:\\\\/\\\\/hatranggems\.infinityfreeapp\.com#i', $esc, $buf );
		$buf  = preg_replace( '#https?://hatranggems\.infinityfreeapp\.com#i', $home, $buf );
		return $buf;
	} );
}, 0 );
