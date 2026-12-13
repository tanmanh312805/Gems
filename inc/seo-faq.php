<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( class_exists( 'Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece' ) ) {
	class MNG_FAQ_Piece extends Yoast\WP\SEO\Generators\Schema\Abstract_Schema_Piece {
		public function is_needed() { return true; }
		public function generate() {
			preg_match_all( '#<summary>(.*?)</summary>.*?<p>(.*?)</p>#s', get_post_field( 'post_content', get_the_ID() ), $m, PREG_SET_ORDER );
			$items = array();
			foreach ( $m as $x ) {
				$items[] = array( '@type' => 'Question', 'name' => wp_strip_all_tags( $x[1] ), 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $x[2] ) ) );
			}
			return array( '@type' => 'FAQPage', '@id' => get_permalink() . '#faq', 'mainEntity' => $items );
		}
	}
} else {
	class MNG_FAQ_Piece { public function __construct() {} public function is_needed() { return false; } public function generate() { return false; } }
}
