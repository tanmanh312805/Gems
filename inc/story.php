<?php
/**
 * Shortcodes cho trang chủ chuyển động: [mng_fullstage_showcase], [mng_product_story], [mng_photo_rail]
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MNG_Story {

	/** Màu nhấn theo từng chủng ngọc (xoay vòng). */
	const ACCENTS = array( '#2F8F6B', '#1E6B4F', '#9FD3C7', '#8E7CC3', '#1B7D58', '#E0B34F' );

	/** Ánh xạ ID sản phẩm -> ID ảnh PNG tách nền trong suốt trong Media Library. */
	const CUTOUT_MAP = array(
		19 => 110, // Vòng Ngọc Cẩm Thạch Xanh Lý Type A
		28 => 111, // Vòng Tay Ngọc Phỉ Thúy Hoa Rêu Sơn Thủy
		29 => 112, // Vòng Ngọc Cẩm Thạch Trắng Băng Chủng
		24 => 113, // Vòng Ngọc Cẩm Thạch Tím Xuân Đái Thải
		30 => 114, // Vòng Đá Ngọc Bích Xanh Lục Đậm
		31 => 115, // Vòng Ngọc Thạch Tam Tài Hoàng Phỉ
	);

	/** Thứ tự trình diễn 6 tuyệt tác tương ứng trên sân khấu toàn màn hình. */
	const STAGE_ORDER = array( 19, 28, 29, 24, 30, 31 );

	const STAGE_BG_ID = 109; // banner-stage-emerald-silk.jpg

	public static function init() {
		add_shortcode( 'mng_fullstage_showcase', array( __CLASS__, 'fullstage' ) );
		add_shortcode( 'mng_product_story', array( __CLASS__, 'story' ) );
		add_shortcode( 'mng_photo_rail', array( __CLASS__, 'rail' ) );
		add_filter( 'body_class', function ( $c ) {
			if ( is_front_page() || is_page( 'vong-da-cam-thach-tu-nhien-type-a-chuan-kiem-dinh' ) ) {
				$c[] = 'mng-fullpage';
			}
			return $c;
		} );
		add_action( 'blocksy:header:before', array( __CLASS__, 'topbar' ) );
		add_action( 'blocksy:header:after', array( __CLASS__, 'menu_no_collapse' ) );
		add_action( 'blocksy:footer:before', array( __CLASS__, 'footer_block' ) );
		add_filter( 'wp_nav_menu_items', array( __CLASS__, 'cart_menu_item' ), 10, 2 );
	}

	private static function split_title( $name ) {
		if ( preg_match( '/^(.*?)\s*\((.+)\)\s*$/u', $name, $m ) ) {
			return array( trim( $m[1] ), trim( $m[2] ) );
		}
		return array( $name, '' );
	}

	private static function get_ordered_stage_products() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}
		$all = wc_get_products( array( 'status' => 'publish', 'limit' => 12 ) );
		if ( ! $all ) {
			return array();
		}
		$by_id = array();
		foreach ( $all as $p ) {
			$by_id[ $p->get_id() ] = $p;
		}
		$ordered = array();
		foreach ( self::STAGE_ORDER as $pid ) {
			if ( isset( $by_id[ $pid ] ) ) {
				$ordered[] = $by_id[ $pid ];
				unset( $by_id[ $pid ] );
			}
		}
		foreach ( $by_id as $extra ) {
			$ordered[] = $extra;
		}
		return array_slice( $ordered, 0, 6 );
	}

	/**
	 * Sân khấu toàn màn hình từ đầu trang:
	 * Nền lụa xanh ngọc 100vh ghim cố định + 6 vòng PNG tách nền chuyển động theo cuộn + thẻ ảnh thật PiP.
	 */
	public static function fullstage( $atts = array() ) {
		$atts = shortcode_atts( array(
			'mode' => 'home',
		), $atts, 'mng_fullstage_showcase' );

		$products = self::get_ordered_stage_products();
		if ( ! $products ) {
			return '';
		}

		$total  = count( $products );
		$bg_url = wp_get_attachment_image_url( self::STAGE_BG_ID, 'full' );
		if ( ! $bg_url ) {
			$bg_url = wp_get_attachment_image_url( 109, 'full' );
		}

		$is_landing = ( 'landing' === $atts['mode'] );
		$eyebrow    = $is_landing
			? 'Vòng đá cẩm thạch Type A • Có giấy kiểm định'
			: 'Tinh hoa ngọc phỉ thúy • Ảnh thật 100%';
		$headline   = $is_landing
			? 'Vòng đá cẩm thạch <em>thiên nhiên</em> Type A chuẩn kiểm định'
			: 'Vòng ngọc cẩm thạch <em>thiên nhiên</em> chuẩn Type A';
		$lead_html  = $is_landing
			? 'Cách chọn <strong>vòng đá cẩm thạch thiên nhiên</strong> không bị mua nhầm ngọc nhuộm: xem giấy kiểm định, soi băng chủng dưới ánh sáng thật, chọn đúng ni và đúng mệnh. Thanh toán <strong>quét VietQR</strong> tức thì hoặc <strong>ship COD</strong> đồng kiểm.'
			: 'Tuyển chọn <strong>vòng ngọc bích</strong>, <strong>vòng ngọc cẩm thạch trắng</strong>, xanh lý và <strong>vòng tay ngọc phỉ thúy</strong> nguyên khối. Cam kết 100% tự nhiên, không xử lý màu — thanh toán <strong>quét VietQR</strong> tức thì hoặc <strong>ship COD</strong> đồng kiểm.';

		ob_start();
		?>
		<section class="mng-fstage alignfull" id="trang-dau" data-total="<?php echo (int) $total; ?>">
			<!-- Lớp 1: Ảnh nền lụa xanh ngọc & đá phiến 100vh ghim cố định toàn màn hình -->
			<div class="mng-fstage__backdrop" aria-hidden="true">
				<div class="mng-fstage__bg" style="background-image:url(<?php echo esc_url( $bg_url ); ?>)"></div>
				<div class="mng-fstage__scrim"></div>
			</div>

			<!-- Lớp 2A: Cột phải ghim cố định (6 vòng PNG chuyển động theo cuộn + Ảnh thật đối chiếu PiP) -->
			<div class="mng-fstage__right" aria-hidden="false">
				<div class="mng-fstage__glow" aria-hidden="true"></div>

				<div class="mng-fstage__bangles">
					<?php foreach ( $products as $i => $p ) :
						$pid        = $p->get_id();
						$cutout_id  = isset( self::CUTOUT_MAP[ $pid ] ) ? self::CUTOUT_MAP[ $pid ] : $p->get_image_id();
						$cutout_url = wp_get_attachment_image_url( $cutout_id, 'large' );
						if ( ! $cutout_url ) {
							$cutout_url = wp_get_attachment_image_url( $p->get_image_id(), 'large' );
						}
						list( $main, ) = self::split_title( $p->get_name() );
						?>
						<div class="mng-fstage__bangle<?php echo 0 === $i ? ' is-active' : ''; ?>" data-bangle="<?php echo (int) $i; ?>">
							<img src="<?php echo esc_url( $cutout_url ); ?>" alt="<?php echo esc_attr( $main ); ?>" loading="<?php echo $i < 2 ? 'eager' : 'lazy'; ?>" />
						</div>
					<?php endforeach; ?>
				</div>

				<!-- Thẻ ảnh thật chụp ngoài trời (Hybrid Picture-in-Picture) -->
				<a class="mng-fstage__pip" href="#anh-thuc-te" title="Xem bộ ảnh thật ngoài trời">
					<div class="mng-fstage__pip-thumbs">
						<?php foreach ( $products as $i => $p ) :
							$real_url = wp_get_attachment_image_url( $p->get_image_id(), 'medium' );
							?>
							<img class="mng-fstage__pip-img<?php echo 0 === $i ? ' is-active' : ''; ?>" src="<?php echo esc_url( $real_url ); ?>" alt="<?php echo esc_attr( 'Ảnh thật ' . $p->get_name() ); ?>" loading="<?php echo $i < 2 ? 'eager' : 'lazy'; ?>" />
						<?php endforeach; ?>
					</div>
					<div class="mng-fstage__pip-meta">
						<span>Ảnh thật ngoài trời</span>
						<strong class="mng-fstage__pip-label">01 / <?php echo esc_html( str_pad( $total, 2, '0', STR_PAD_LEFT ) ); ?></strong>
					</div>
				</a>

				<!-- Thanh điều hướng chấm 01..06 & tên vòng đang dừng -->
				<div class="mng-fstage__hud">
					<div class="mng-fstage__counter">
						<b class="mng-fstage__now">01</b>
						<span>/ <?php echo esc_html( str_pad( $total, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<em class="mng-fstage__active-name"><?php echo esc_html( self::split_title( $products[0]->get_name() )[0] ); ?></em>
					</div>
					<div class="mng-fstage__dots" role="tablist" aria-label="Chọn mẫu vòng ngọc">
						<?php foreach ( $products as $i => $p ) : ?>
							<button type="button" class="mng-fstage__dot<?php echo 0 === $i ? ' is-active' : ''; ?>" data-jump="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( 'Xem mẫu ' . ( $i + 1 ) . ': ' . $p->get_name() ); ?>">
								<span><?php echo esc_html( str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- Lớp 2B: Cột trái cuộn tự nhiên (Mở đầu Hero + 6 Chương sản phẩm nối tiếp từ đầu trang) -->
			<div class="mng-fstage__left">
				<!-- Nhịp 0: Hero mở đầu ngay đầu trang -->
				<div class="mng-fstage__hero">
					<div class="mng-hero__copy">
						<p class="mng-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
						<h1 class="wp-block-heading"><?php echo wp_kses_post( $headline ); ?></h1>
						<p class="mng-hero__lead"><?php echo wp_kses_post( $lead_html ); ?></p>
						<ul class="mng-pills">
							<li>Giấy kiểm định Type A</li>
							<li>Đủ ni 52 – 58mm</li>
							<li>Quay clip thật trước khi gửi</li>
						</ul>
						<div class="wp-block-buttons mng-btns">
							<div class="wp-block-button mng-btn mng-btn--gold"><a class="wp-block-button__link wp-element-button" href="#fstage-ch-0">Khám phá 6 tuyệt tác ↓</a></div>
							<div class="wp-block-button mng-btn mng-btn--ghost"><a class="wp-block-button__link wp-element-button" href="#dat-hang-vietqr">Đặt nhanh &amp; quét VietQR</a></div>
						</div>
						<div class="mng-scroll-cue">
							<span class="mng-scroll-cue__line"></span>
							<span>Cuộn xuống để chiêm ngưỡng từng chiếc vòng chuyển động</span>
						</div>
					</div>
				</div>

				<!-- Nhịp 01..06: 6 Chương giới thiệu từng sản phẩm đồng bộ với vòng bay trên sân khấu -->
				<div class="mng-fstage__chapters" id="bo-suu-tap">
					<?php foreach ( $products as $i => $p ) :
						$pid        = $p->get_id();
						list( $main, $alt ) = self::split_title( $p->get_name() );
						$accent     = self::ACCENTS[ $i % count( self::ACCENTS ) ];
						$short      = wp_strip_all_tags( $p->get_short_description() );
						$sku_txt    = '';
						if ( preg_match( '/Mã SKU:\s*([A-Z0-9\-]+)/u', $short, $m ) ) {
							$sku_txt = $m[1];
							$short   = trim( preg_replace( '/Mã SKU:\s*[A-Z0-9\-]+\s*(\([^)]*\))?\s*(•)?/u', '', $short ) );
						}
						$price_min  = $p->is_type( 'variable' ) ? $p->get_variation_price( 'min', true ) : $p->get_price();
						$price_max  = $p->is_type( 'variable' ) ? $p->get_variation_price( 'max', true ) : $p->get_price();
						$regular    = $p->is_on_sale() && ! $p->is_type( 'variable' ) ? $p->get_regular_price() : '';
						$cats       = wp_strip_all_tags( wc_get_product_category_list( $pid, ' · ' ) );
						$is_var     = $p->is_type( 'variable' );
						$cutout_id  = isset( self::CUTOUT_MAP[ $pid ] ) ? self::CUTOUT_MAP[ $pid ] : $p->get_image_id();
						$cutout_url = wp_get_attachment_image_url( $cutout_id, 'large' );
						$real_url   = wp_get_attachment_image_url( $p->get_image_id(), 'medium_large' );
						?>
						<article id="fstage-ch-<?php echo (int) $i; ?>" class="mng-chapter mng-fstage__chapter<?php echo 0 === $i ? ' is-active' : ''; ?>" data-index="<?php echo (int) $i; ?>" data-accent="<?php echo esc_attr( $accent ); ?>" data-product="<?php echo (int) $pid; ?>" data-name="<?php echo esc_attr( $main ); ?>">
							<!-- Hiển thị Mobile: PNG tách nền + Ảnh thật đối chiếu góc -->
							<div class="mng-fstage__mobile-visual">
								<img class="mng-fstage__mobile-cutout" src="<?php echo esc_url( $cutout_url ); ?>" alt="<?php echo esc_attr( $main ); ?>" loading="lazy" />
								<div class="mng-fstage__mobile-pip">
									<img src="<?php echo esc_url( $real_url ); ?>" alt="<?php echo esc_attr( 'Ảnh thật ' . $main ); ?>" loading="lazy" />
									<span>Ảnh thật</span>
								</div>
							</div>

							<span class="mng-chapter__no"><?php echo esc_html( str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php if ( $cats ) : ?><span class="mng-chapter__tag"><?php echo esc_html( $cats ); ?></span><?php endif; ?>
							<h2 class="mng-chapter__title"><?php echo esc_html( $main ); ?></h2>
							<?php if ( $alt ) : ?><p class="mng-chapter__alt"><?php echo esc_html( $alt ); ?></p><?php endif; ?>
							<p class="mng-chapter__desc"><?php echo esc_html( $short ); ?></p>
							<ul class="mng-chapter__facts">
								<li><b>Chuẩn</b> Type A tự nhiên</li>
								<?php if ( $sku_txt ) : ?><li><b>Mã SKU</b> <?php echo esc_html( $sku_txt ); ?></li><?php endif; ?>
								<li><b>Thanh toán</b> Quét VietQR / Ship COD đồng kiểm</li>
							</ul>
							<div class="mng-chapter__price">
								<?php if ( $price_min !== $price_max ) : ?>
									<strong><?php echo wp_kses_post( wc_price( $price_min ) ); ?></strong><span>–</span><strong><?php echo wp_kses_post( wc_price( $price_max ) ); ?></strong>
								<?php else : ?>
									<strong><?php echo wp_kses_post( wc_price( $price_min ) ); ?></strong>
									<?php if ( $regular ) : ?><del><?php echo wp_kses_post( wc_price( $regular ) ); ?></del><?php endif; ?>
								<?php endif; ?>
							</div>
							<div class="mng-chapter__actions">
								<a class="mng-btn mng-btn--gold" href="#dat-hang-vietqr" data-pick-product="<?php echo (int) $pid; ?>">Quét VietQR đặt ngay</a>
								<?php if ( $is_var ) : ?>
									<a class="mng-btn mng-btn--ghost" href="<?php echo esc_url( $p->get_permalink() ); ?>">Chọn ni vòng</a>
								<?php else : ?>
									<a class="mng-btn mng-btn--ghost add_to_cart_button ajax_add_to_cart" href="<?php echo esc_url( $p->add_to_cart_url() ); ?>" data-product_id="<?php echo (int) $pid; ?>" data-quantity="1" rel="nofollow">Thêm vào giỏ</a>
								<?php endif; ?>
								<a class="mng-link" href="<?php echo esc_url( $p->get_permalink() ); ?>">Xem chi tiết</a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	public static function story() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}
		$products = wc_get_products( array( 'status' => 'publish', 'limit' => 8, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		if ( ! $products ) {
			return '';
		}
		$total = count( $products );
		ob_start();
		?>
		<div class="mng-story" data-total="<?php echo (int) $total; ?>">
			<div class="mng-story__stage">
				<div class="mng-story__glow" aria-hidden="true"></div>
				<div class="mng-story__frame">
					<?php foreach ( $products as $i => $p ) :
						$img = wp_get_attachment_image_url( $p->get_image_id(), 'large' );
						?>
						<img class="mng-story__img<?php echo 0 === $i ? ' is-active' : ''; ?>" src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $p->get_name() ); ?>" loading="<?php echo $i < 2 ? 'eager' : 'lazy'; ?>" width="800" height="1000" />
					<?php endforeach; ?>
					<div class="mng-story__counter"><b class="mng-story__now">01</b><span>/ <?php echo esc_html( str_pad( $total, 2, '0', STR_PAD_LEFT ) ); ?></span></div>
				</div>
				<div class="mng-story__dots" aria-hidden="true">
					<?php foreach ( $products as $i => $p ) : ?><i class="<?php echo 0 === $i ? 'is-active' : ''; ?>"></i><?php endforeach; ?>
				</div>
			</div>

			<div class="mng-story__chapters">
				<?php foreach ( $products as $i => $p ) :
					list( $main, $alt ) = self::split_title( $p->get_name() );
					$accent  = self::ACCENTS[ $i % count( self::ACCENTS ) ];
					$short   = wp_strip_all_tags( $p->get_short_description() );
					$sku_txt = '';
					if ( preg_match( '/Mã SKU:\s*([A-Z0-9\-]+)/u', $short, $m ) ) {
						$sku_txt = $m[1];
						$short   = trim( preg_replace( '/Mã SKU:\s*[A-Z0-9\-]+\s*(\([^)]*\))?\s*(•)?/u', '', $short ) );
					}
					$price_min = $p->is_type( 'variable' ) ? $p->get_variation_price( 'min', true ) : $p->get_price();
					$price_max = $p->is_type( 'variable' ) ? $p->get_variation_price( 'max', true ) : $p->get_price();
					$regular   = $p->is_on_sale() && ! $p->is_type( 'variable' ) ? $p->get_regular_price() : '';
					$cats      = wp_strip_all_tags( wc_get_product_category_list( $p->get_id(), ' · ' ) );
					$is_var    = $p->is_type( 'variable' );
					?>
					<article class="mng-chapter<?php echo 0 === $i ? ' is-active' : ''; ?>" data-index="<?php echo (int) $i; ?>" data-accent="<?php echo esc_attr( $accent ); ?>" data-product="<?php echo (int) $p->get_id(); ?>">
						<div class="mng-chapter__mobile-img"><img src="<?php echo esc_url( wp_get_attachment_image_url( $p->get_image_id(), 'medium_large' ) ); ?>" alt="<?php echo esc_attr( $p->get_name() ); ?>" loading="lazy" /></div>
						<span class="mng-chapter__no"><?php echo esc_html( str_pad( $i + 1, 2, '0', STR_PAD_LEFT ) ); ?></span>
						<?php if ( $cats ) : ?><span class="mng-chapter__tag"><?php echo esc_html( $cats ); ?></span><?php endif; ?>
						<h3 class="mng-chapter__title"><?php echo esc_html( $main ); ?></h3>
						<?php if ( $alt ) : ?><p class="mng-chapter__alt"><?php echo esc_html( $alt ); ?></p><?php endif; ?>
						<p class="mng-chapter__desc"><?php echo esc_html( $short ); ?></p>
						<ul class="mng-chapter__facts">
							<li><b>Chuẩn</b> Type A tự nhiên</li>
							<?php if ( $sku_txt ) : ?><li><b>Mã</b> <?php echo esc_html( $sku_txt ); ?></li><?php endif; ?>
							<li><b>Giao</b> VietQR / COD đồng kiểm</li>
						</ul>
						<div class="mng-chapter__price">
							<?php if ( $price_min !== $price_max ) : ?>
								<strong><?php echo wp_kses_post( wc_price( $price_min ) ); ?></strong><span>–</span><strong><?php echo wp_kses_post( wc_price( $price_max ) ); ?></strong>
							<?php else : ?>
								<strong><?php echo wp_kses_post( wc_price( $price_min ) ); ?></strong>
								<?php if ( $regular ) : ?><del><?php echo wp_kses_post( wc_price( $regular ) ); ?></del><?php endif; ?>
							<?php endif; ?>
						</div>
						<div class="mng-chapter__actions">
							<a class="mng-btn mng-btn--gold" href="#dat-hang-vietqr" data-pick-product="<?php echo (int) $p->get_id(); ?>">Quét VietQR đặt ngay</a>
							<?php if ( $is_var ) : ?>
								<a class="mng-btn mng-btn--ghost" href="<?php echo esc_url( $p->get_permalink() ); ?>">Chọn ni vòng</a>
							<?php else : ?>
								<a class="mng-btn mng-btn--ghost add_to_cart_button ajax_add_to_cart" href="<?php echo esc_url( $p->add_to_cart_url() ); ?>" data-product_id="<?php echo (int) $p->get_id(); ?>" data-quantity="1" rel="nofollow">Thêm vào giỏ</a>
							<?php endif; ?>
							<a class="mng-link" href="<?php echo esc_url( $p->get_permalink() ); ?>">Xem chi tiết</a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/** Dải ảnh thực tế cuộn ngang theo thao tác cuộn dọc. */
	public static function rail() {
		$files = array( 'img_8338', 'img_8339', 'img_8340', 'img_8341', 'img_8342', 'img_8343', 'img_8344', 'img_8345', 'img_8346', 'img_8348' );
		$out   = '';
		foreach ( $files as $n => $slug ) {
			$q = get_posts( array( 'post_type' => 'attachment', 'name' => $slug, 'numberposts' => 1, 'post_status' => 'inherit' ) );
			if ( ! $q ) {
				continue;
			}
			$out .= sprintf(
				'<figure class="mng-rail__card"><img src="%s" alt="%s" loading="lazy" width="600" height="800" /><figcaption><b>%s</b> Ảnh thực tế ngoài trời</figcaption></figure>',
				esc_url( wp_get_attachment_image_url( $q[0]->ID, 'large' ) ),
				esc_attr( 'Vòng đá cẩm thạch Type A ảnh thật ' . ( $n + 1 ) ),
				esc_html( str_pad( $n + 1, 2, '0', STR_PAD_LEFT ) )
			);
		}
		return '<div class="mng-rail"><div class="mng-rail__sticky"><div class="mng-rail__track">' . $out . '</div></div></div>';
	}

	/** Giữ đủ các mục menu trên desktop (không gộp vào "Xem thêm"). */
	public static function menu_no_collapse() {
		echo '<script>document.querySelectorAll("#header [data-device=\\"desktop\\"] [data-responsive]").forEach(function(n){n.removeAttribute("data-responsive");});</script>';
	}

	public static function topbar() {
		?>
		<div class="mng-topbar">
			<div class="mng-topbar__row">
				<div><span>Ngọc tự nhiên Type A</span><span>Đổi ni miễn phí 7 ngày</span><span>Ship COD toàn quốc</span></div>
				<div><span>Hotline / Zalo: <a href="tel:0909888686">0909 888 686</a></span></div>
			</div>
		</div>
		<?php
	}

	public static function footer_block() {
		$s = MinhNgoc_Ecommerce_Suite::get_settings();
		?>
		<section class="mng-footer" aria-label="Thông tin cửa hàng">
			<div class="mng-footer__grid">
				<div>
					<div class="mng-footer__brand">Hà Trang Gems</div>
					<p>Chuyên vòng ngọc bích, vòng ngọc cẩm thạch trắng, xanh lý và vòng tay ngọc phỉ thúy Type A chuẩn kiểm định. Ảnh thật, giá minh bạch.</p>
					<div class="mng-footer__pay"><span>VIETQR 24/7</span><span>COD</span><span>TYPE A</span></div>
				</div>
				<div>
					<h4>Mua sắm</h4>
					<ul>
						<li><a href="<?php echo esc_url( home_url( '/#bo-suu-tap' ) ); ?>">Bộ sưu tập vòng ngọc</a></li>
						<li><a href="<?php echo esc_url( home_url( '/cua-hang/' ) ); ?>">Tất cả sản phẩm</a></li>
						<li><a href="<?php echo esc_url( home_url( '/#phong-thuy' ) ); ?>">Bảng đo ni &amp; hợp mệnh</a></li>
						<li><a href="<?php echo esc_url( home_url( '/#dat-hang-vietqr' ) ); ?>">Đặt nhanh quét VietQR</a></li>
					</ul>
				</div>
				<div>
					<h4>Hỗ trợ</h4>
					<ul>
						<li><a href="<?php echo esc_url( home_url( '/gioi-thieu/' ) ); ?>">Giới thiệu</a></li>
						<li><a href="<?php echo esc_url( home_url( '/tin-tuc/' ) ); ?>">Cẩm nang vòng ngọc</a></li>
						<li><a href="<?php echo esc_url( home_url( '/lien-he/' ) ); ?>">Liên hệ</a></li>
						<li><a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>">Câu hỏi thường gặp</a></li>
					</ul>
				</div>
				<div>
					<h4>Liên hệ</h4>
					<p>Hotline / Zalo: <a href="tel:0909888686">0909 888 686</a></p>
					<p>Thanh toán: <?php echo esc_html( $s['bank_name'] ); ?></p>
					<p>Đồng kiểm khi nhận hàng · Đổi ni 7 ngày</p>
				</div>
			</div>
		</section>
		<?php
	}

	public static function cart_menu_item( $items, $args ) {
		if ( ! function_exists( 'WC' ) || empty( $args->theme_location ) || 'menu_1' !== $args->theme_location ) {
			return $items;
		}
		$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
		$items .= '<li class="menu-item mng-cart-item"><a class="ct-menu-link" href="' . esc_url( wc_get_cart_url() ) . '">Giỏ hàng <span class="mng-cart-count">' . (int) $count . '</span></a></li>';
		return $items;
	}
}
MNG_Story::init();
