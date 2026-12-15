<?php
/**
 * Điểm mở: Remarketing (sự kiện gtag + "Bạn vừa xem"), Loyalty (đã có), Đánh giá chất lượng nội dung.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MNG_Extras {
	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'rating_box' ), 20 );
		add_action( 'wp_ajax_mng_rate_content', array( __CLASS__, 'ajax_rate' ) );
		add_action( 'wp_ajax_nopriv_mng_rate_content', array( __CLASS__, 'ajax_rate' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
		add_action( 'wp_head', array( __CLASS__, 'favicon' ), 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'localize' ), 20 );
	}

	public static function favicon() {
		$b = plugins_url( 'assets/logo/', dirname( __FILE__ ) );
		echo '<link rel="icon" type="image/svg+xml" href="' . esc_url( $b . 'favicon.svg' ) . '" />' . "\n";
		echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $b . 'favicon-32.png' ) . '" />' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $b . 'apple-touch-icon.png' ) . '" />' . "\n";
	}

	public static function localize() {
		wp_register_script( 'mng-extras-data', '', array(), false, true );
		wp_enqueue_script( 'mng-extras-data' );
		wp_add_inline_script( 'mng-extras-data', 'window.MNG_AJAX=' . wp_json_encode( array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'mng_rate' ) ) ) . ';', 'before' );
	}

	public static function rating_box( $content ) {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
		$id  = get_the_ID();
		$yes = (int) get_post_meta( $id, '_mng_helpful_yes', true );
		$no  = (int) get_post_meta( $id, '_mng_helpful_no', true );
		$tot = $yes + $no;
		$pct = $tot ? round( $yes * 100 / $tot ) : 0;
		$sum = $tot ? sprintf( '%d%% người đọc thấy hữu ích (%d lượt đánh giá)', $pct, $tot ) : 'Hãy là người đầu tiên đánh giá bài viết này.';
		$box = '<div class="mng-rate" data-post="' . (int) $id . '"><div><strong>Nội dung này có hữu ích với bạn không?</strong><span class="mng-rate__sum">' . esc_html( $sum ) . '</span></div>'
			. '<div class="mng-rate__btns"><button type="button" data-v="yes">Hữu ích</button><button type="button" data-v="no">Chưa hữu ích</button></div></div>';
		return $content . $box;
	}

	public static function ajax_rate() {
		check_ajax_referer( 'mng_rate', 'nonce' );
		$id = isset( $_POST['post'] ) ? (int) $_POST['post'] : 0;
		$v  = isset( $_POST['v'] ) && 'yes' === $_POST['v'] ? 'yes' : 'no';
		if ( ! $id || 'post' !== get_post_type( $id ) ) { wp_send_json_error(); }
		$k = '_mng_helpful_' . $v;
		update_post_meta( $id, $k, (int) get_post_meta( $id, $k, true ) + 1 );
		$yes = (int) get_post_meta( $id, '_mng_helpful_yes', true );
		$no  = (int) get_post_meta( $id, '_mng_helpful_no', true );
		wp_send_json_success( array( 'yes' => $yes, 'no' => $no, 'pct' => round( $yes * 100 / max( 1, $yes + $no ) ) ) );
	}

	public static function dashboard_widget() {
		wp_add_dashboard_widget( 'mng_content_quality', 'Đánh giá chất lượng nội dung (độc giả bình chọn)', function () {
			$posts = get_posts( array( 'numberposts' => 20, 'post_type' => 'post' ) );
			echo '<table class="widefat striped"><thead><tr><th>Bài viết</th><th>Hữu ích</th><th>Chưa</th><th>Tỷ lệ</th></tr></thead><tbody>';
			foreach ( $posts as $p ) {
				$y = (int) get_post_meta( $p->ID, '_mng_helpful_yes', true );
				$n = (int) get_post_meta( $p->ID, '_mng_helpful_no', true );
				printf( '<tr><td><a href="%s">%s</a></td><td>%d</td><td>%d</td><td>%s</td></tr>', esc_url( get_edit_post_link( $p->ID ) ), esc_html( wp_trim_words( $p->post_title, 9 ) ), $y, $n, ( $y + $n ) ? round( $y * 100 / ( $y + $n ) ) . '%' : '-' );
			}
			echo '</tbody></table><p>Kết hợp điểm đọc (Yoast Readability) và SEO trong từng bài để đánh giá chất lượng nội dung.</p>';
		} );
	}
}
MNG_Extras::init();
