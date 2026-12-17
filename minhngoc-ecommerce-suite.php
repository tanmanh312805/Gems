<?php
/**
 * Plugin Name: Hà Trang Gems - E-Commerce Suite (Luxury UI, VietQR Instant, Loyalty, GSC/GA4/Ads)
 * Description: Giao diện Luxury Vòng Ngọc, Đặt hàng nhanh & Thanh toán VietQR tức thì, Loyalty VIP, Google Search Console, GA4 & Google Ads Remarketing.
 * Version: 2.0.0
 * Author: Hà Trang Gems
 * Text Domain: minhngoc-suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'inc/story.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/seo.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/extras.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/fixes.php';

class MinhNgoc_Ecommerce_Suite {

	const OPTION_KEY = 'mng_tracking_settings';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_head', array( $this, 'output_head_tracking' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_luxury_assets' ), 30 );
		add_action( 'wp_footer', array( $this, 'output_scroll_scripts' ), 30 );

		// VietQR động trên Checkout, Thank-You & Order Details
		add_action( 'woocommerce_review_order_after_payment', array( $this, 'render_checkout_vietqr_notice' ), 10 );
		add_action( 'woocommerce_thankyou_bacs', array( $this, 'render_vietqr_thankyou' ), 15 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_vietqr_order_details' ), 15 );

		// Shortcode Đặt hàng nhanh + Sinh mã VietQR tức thì trên Landing Page / Trang chủ cuộn
		add_shortcode( 'mng_quick_order_vietqr', array( $this, 'render_quick_order_widget' ) );
		add_action( 'wp_ajax_mng_create_quick_order', array( $this, 'ajax_create_quick_order' ) );
		add_action( 'wp_ajax_nopriv_mng_create_quick_order', array( $this, 'ajax_create_quick_order' ) );

		// Loyalty points calculation & My Account display
		add_action( 'woocommerce_order_status_completed', array( $this, 'award_loyalty_points' ), 10, 1 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'award_loyalty_points' ), 10, 1 );
		add_action( 'woocommerce_account_dashboard', array( $this, 'render_account_loyalty_box' ) );
		add_shortcode( 'mng_loyalty_status', array( $this, 'loyalty_shortcode' ) );

		// Google Ads / GA4 Ecommerce Remarketing events
		add_action( 'woocommerce_after_single_product', array( $this, 'track_view_item_event' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'track_purchase_event' ), 20 );
	}

	public static function get_settings() {
		$defaults = array(
			'gsc_verification' => '',
			'ga4_id'           => 'G-MNGJADE2026',
			'gads_id'          => 'AW-1089966880',
			'fb_pixel_id'      => '',
			'bank_id'          => 'VCB',
			'bank_name'        => 'Vietcombank (VCB) - CN Quận 5, TP.HCM',
			'bank_account'     => '1028996688',
			'bank_holder'      => 'CONG TY TNHH HA TRANG GEMS',
		);
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}

	public function register_settings_page() {
		add_options_page(
			'Marketing, Tracking & VietQR - Hà Trang Gems',
			'GSC / GA4 / Ads & VietQR',
			'manage_options',
			'mng-tracking-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'mng_tracking_group', self::OPTION_KEY, array( $this, 'sanitize_settings' ) );
	}

	public function sanitize_settings( $input ) {
		$clean  = array();
		$fields = array( 'gsc_verification', 'ga4_id', 'gads_id', 'fb_pixel_id', 'bank_id', 'bank_name', 'bank_account', 'bank_holder' );
		foreach ( $fields as $f ) {
			$clean[ $f ] = isset( $input[ $f ] ) ? sanitize_text_field( $input[ $f ] ) : '';
		}
		return $clean;
	}

	public function render_settings_page() {
		$s = self::get_settings();
		?>
		<div class="wrap">
			<h1>Cấu hình Marketing (GSC, GA4, Google Ads Remarketing) &amp; Thanh toán VietQR</h1>
			<p>Nhập mã xác thực khi đưa website lên tên miền thật (InfinityFree / GoogieHost / Hosting PaaS).</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'mng_tracking_group' ); ?>
				<table class="form-table">
					<tr>
						<th scope="row">Google Search Console Verification Code</th>
						<td>
							<input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[gsc_verification]" value="<?php echo esc_attr( $s['gsc_verification'] ); ?>" class="regular-text" placeholder="Ví dụ: xYz123AbC_verification_token" />
							<p class="description">Chỉ nhập phần <code>content="..."</code> trong thẻ meta của Google Search Console.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Google Analytics 4 (GA4) Measurement ID</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[ga4_id]" value="<?php echo esc_attr( $s['ga4_id'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row">Google Ads Remarketing / Conversion ID</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[gads_id]" value="<?php echo esc_attr( $s['gads_id'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row">Meta (Facebook) Pixel ID</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[fb_pixel_id]" value="<?php echo esc_attr( $s['fb_pixel_id'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr><th colspan="2"><hr><h2>Thông tin tài khoản nhận VietQR</h2></th></tr>
					<tr>
						<th scope="row">Mã ngân hàng VietQR (VCB, TCB, MB, ACB...)</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[bank_id]" value="<?php echo esc_attr( $s['bank_id'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row">Tên ngân hàng hiển thị</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[bank_name]" value="<?php echo esc_attr( $s['bank_name'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row">Số tài khoản</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[bank_account]" value="<?php echo esc_attr( $s['bank_account'] ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row">Chủ tài khoản</th>
						<td><input type="text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[bank_holder]" value="<?php echo esc_attr( $s['bank_holder'] ); ?>" class="regular-text" /></td>
					</tr>
				</table>
				<?php submit_button( 'Lưu cấu hình' ); ?>
			</form>
		</div>
		<?php
	}

	public function output_head_tracking() {
		$s = self::get_settings();
		if ( ! empty( $s['gsc_verification'] ) ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $s['gsc_verification'] ) . '" />' . "\n";
		}

		$primary_gtag = ! empty( $s['ga4_id'] ) ? $s['ga4_id'] : $s['gads_id'];
		if ( ! empty( $primary_gtag ) ) {
			?>
			<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $primary_gtag ); ?>"></script>
			<script>
				window.dataLayer = window.dataLayer || [];
				function gtag(){dataLayer.push(arguments);}
				gtag('js', new Date());
				<?php if ( ! empty( $s['ga4_id'] ) ) : ?>
				gtag('config', '<?php echo esc_js( $s['ga4_id'] ); ?>');
				<?php endif; ?>
				<?php if ( ! empty( $s['gads_id'] ) ) : ?>
				gtag('config', '<?php echo esc_js( $s['gads_id'] ); ?>');
				<?php endif; ?>
			</script>
			<?php
		}

		if ( ! empty( $s['fb_pixel_id'] ) ) {
			?>
			<script>
				!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
				n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
				n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];
				s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
				fbq('init', '<?php echo esc_js( $s['fb_pixel_id'] ); ?>');
				fbq('track', 'PageView');
			</script>
			<?php
		}
	}

	public function enqueue_luxury_assets() {
		$dir = plugin_dir_path( __FILE__ );
		$url = plugin_dir_url( __FILE__ );
		wp_enqueue_style(
			'mng-google-fonts',
			'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap',
			array(),
			null
		);
		wp_enqueue_style( 'mng-luxury', $url . 'assets/mng.css', array( 'mng-google-fonts' ), filemtime( $dir . 'assets/mng.css' ) );
		wp_enqueue_script( 'mng-motion', $url . 'assets/mng.js', array(), filemtime( $dir . 'assets/mng.js' ), true );
	}

	public function output_scroll_scripts() {
		if ( is_front_page() || is_page( 'vong-da-cam-thach-tu-nhien-type-a-chuan-kiem-dinh' ) ) {
			echo '<a class="mng-float-cta" href="#dat-hang-vietqr">Quét VietQR / Đặt Ngay</a>';
		}
	}

	public function render_quick_order_widget() {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return '';
		}
		$s        = self::get_settings();
		$products = wc_get_products( array( 'status' => 'publish', 'limit' => 12, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		$nonce    = wp_create_nonce( 'mng_quick_order_nonce' );
		$ajax_url = admin_url( 'admin-ajax.php' );

		$first_price = 5950000;
		$first_name  = 'Vòng Ngọc Cẩm Thạch';
		if ( ! empty( $products ) ) {
			$first_price = (int) $products[0]->get_price();
			if ( ! $first_price ) {
				$first_price = 5950000;
			}
			$first_name = $products[0]->get_name();
		}
		$preview_qr = sprintf(
			'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
			rawurlencode( $s['bank_id'] ),
			rawurlencode( $s['bank_account'] ),
			$first_price,
			rawurlencode( 'MNGDATNHANH' ),
			rawurlencode( $s['bank_holder'] )
		);

		ob_start();
		?>
		<div class="mng-quick-order-wrap" id="mng-quick-order-box">
			<div class="mng-quick-order-grid">
				<div>
					<span class="mng-eyebrow">Đặt hàng trực tiếp &amp; Tạo mã VietQR tức thì</span>
					<h2 style="color:#FFFFFF;margin-top:4px;margin-bottom:8px;">Giữ Chiếc Vòng Ngọc Hợp Mệnh &amp; Quét VietQR Ngay</h2>
					<p style="color:#E7E2D8;margin-bottom:20px;">Đơn hàng được lưu trực tiếp vào hệ thống WooCommerce. Chọn <strong>Quét VietQR</strong> để sinh mã QR đúng số tiền, hoặc <strong>Ship COD</strong> kiểm tra trước khi thanh toán.</p>

					<form id="mng-quick-order-form">
						<input type="hidden" name="action" value="mng_create_quick_order" />
						<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>" />

						<div class="mng-form-field">
							<label for="mng_product_id">1. Chọn mẫu vòng ngọc / vòng đá cẩm thạch</label>
							<select id="mng_product_id" name="product_id" required>
								<?php foreach ( $products as $p ) :
									$p_price = (int) $p->get_price();
									if ( ! $p_price && $p->is_type( 'variable' ) ) {
										$p_price = (int) $p->get_variation_price( 'min', true );
									}
									?>
									<option value="<?php echo esc_attr( $p->get_id() ); ?>" data-price="<?php echo esc_attr( $p_price ); ?>" data-name="<?php echo esc_attr( $p->get_name() ); ?>">
										<?php echo esc_html( $p->get_name() . ' — ' . number_format( $p_price, 0, ',', '.' ) . '₫' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="mng-form-row-2">
							<div class="mng-form-field">
								<label for="mng_ni_size">2. Chọn Ni vòng (Size tay)</label>
								<select id="mng_ni_size" name="ni_size">
									<option value="52mm">Ni 52mm (42–50kg)</option>
									<option value="54mm" selected>Ni 54mm (50–58kg • Phổ biến)</option>
									<option value="56mm">Ni 56mm (58–66kg)</option>
									<option value="58mm">Ni 58mm (Trên 66kg)</option>
									<option value="Tư vấn đo ni qua Zalo">Chưa rõ ni — Tư vấn đo qua Zalo</option>
								</select>
							</div>
							<div class="mng-form-field">
								<label for="mng_payment_method">3. Hình thức thanh toán</label>
								<select id="mng_payment_method" name="payment_method">
									<option value="bacs" selected>VietQR – chuyển khoản 24/7</option>
									<option value="cod">COD – đồng kiểm rồi trả tiền</option>
								</select>
							</div>
						</div>

						<div class="mng-form-row-2">
							<div class="mng-form-field">
								<label for="mng_fullname">Họ và tên người nhận *</label>
								<input type="text" id="mng_fullname" name="fullname" required placeholder="VD: Nguyễn Minh Ngọc" />
							</div>
							<div class="mng-form-field">
								<label for="mng_phone">Số điện thoại / Zalo *</label>
								<input type="tel" id="mng_phone" name="phone" required placeholder="VD: 0909 888 686" />
							</div>
						</div>

						<div class="mng-form-row-2">
							<div class="mng-form-field">
								<label for="mng_address">Địa chỉ nhận hàng *</label>
								<input type="text" id="mng_address" name="address" required placeholder="Số nhà, Đường, Quận/Huyện, Tỉnh/TP" />
							</div>
							<div class="mng-form-field">
								<label for="mng_coupon">Mã ưu đãi (nếu có)</label>
								<input type="text" id="mng_coupon" name="coupon" placeholder="NGOCMOI100K hoặc VIPNGOC5" />
							</div>
						</div>

						<button type="submit" class="mng-submit-btn" id="mng-submit-order-btn">Đặt Hàng &amp; Hiện Mã VietQR Thanh Toán</button>
					</form>
				</div>

				<div class="mng-qr-panel" id="mng-qr-result-panel">
					<span style="display:inline-block;background:#0B5D45;color:#7FE3B8;padding:4px 12px;border-radius:999px;font-size:0.78rem;font-weight:700;">CỔNG THANH TOÁN VIETQR 24/7</span>
					<h3 id="mng-qr-title" style="color:#0B5D45;margin:10px 0 4px;">Quét Mã VietQR Mẫu Theo Sản Phẩm</h3>
					<p id="mng-qr-subtitle" style="font-size:0.86rem;color:#4D6258;margin:0 0 8px;">Bấm <strong>Đặt Hàng</strong> bên trái để hệ thống cấp mã đơn hàng riêng (<code>MNG...</code>) &amp; trừ mã giảm giá chính xác.</p>
					<img id="mng-qr-img" src="<?php echo esc_url( $preview_qr ); ?>" alt="Mã VietQR Hà Trang Gems" />
					<div style="text-align:left;font-size:0.86rem;margin-top:10px;border-top:1px dashed #CFE3D7;padding-top:10px;">
						<div><strong>Ngân hàng:</strong> <?php echo esc_html( $s['bank_name'] ); ?></div>
						<div>
							<strong>Số TK:</strong> <code id="mng-qr-acc"><?php echo esc_html( $s['bank_account'] ); ?></code>
							<button type="button" class="mng-copy-btn" onclick="mngCopyText('<?php echo esc_js( $s['bank_account'] ); ?>', this)">Copy</button>
						</div>
						<div><strong>Chủ TK:</strong> <?php echo esc_html( $s['bank_holder'] ); ?></div>
						<div><strong>Số tiền:</strong> <strong id="mng-qr-amount" style="color:#0B5D45;"><?php echo esc_html( number_format( $first_price, 0, ',', '.' ) . '₫' ); ?></strong></div>
						<div>
							<strong>Nội dung CK:</strong> <code id="mng-qr-ref">MNGDATNHANH</code>
							<button type="button" class="mng-copy-btn" id="mng-copy-ref-btn" onclick="mngCopyText(document.getElementById('mng-qr-ref').textContent, this)">Copy</button>
						</div>
					</div>
				</div>
			</div>
		</div>

		<script>
		(function(){
			var prodSel = document.getElementById('mng_product_id');
			var qrImg   = document.getElementById('mng-qr-img');
			var qrAmt   = document.getElementById('mng-qr-amount');
			var form    = document.getElementById('mng-quick-order-form');
			if (!prodSel || !form) return;

			var bankId = '<?php echo esc_js( $s['bank_id'] ); ?>';
			var bankAcc = '<?php echo esc_js( $s['bank_account'] ); ?>';
			var bankHolder = '<?php echo esc_js( $s['bank_holder'] ); ?>';

			function updatePreviewQR() {
				var opt = prodSel.options[prodSel.selectedIndex];
				var price = parseInt(opt.getAttribute('data-price') || '0', 10);
				qrAmt.textContent = price.toLocaleString('vi-VN') + '₫';
				qrImg.src = 'https://img.vietqr.io/image/' + encodeURIComponent(bankId) + '-' + encodeURIComponent(bankAcc) + '-compact2.png?amount=' + price + '&addInfo=MNGDATNHANH&accountName=' + encodeURIComponent(bankHolder);
			}
			prodSel.addEventListener('change', updatePreviewQR);

			form.addEventListener('submit', function(e){
				e.preventDefault();
				var btn = document.getElementById('mng-submit-order-btn');
				var origText = btn.textContent;
				btn.disabled = true;
				btn.textContent = 'Đang khởi tạo đơn hàng & mã VietQR...';

				var fd = new FormData(form);
				fetch('<?php echo esc_url( $ajax_url ); ?>', { method: 'POST', body: fd })
					.then(function(r){ return r.json(); })
					.then(function(res){
						btn.disabled = false;
						btn.textContent = origText;
						if (!res || !res.success) {
							alert((res && res.data && res.data.message) ? res.data.message : 'Có lỗi xảy ra, vui lòng kiểm tra lại thông tin.');
							return;
						}
						var d = res.data;
						document.getElementById('mng-qr-title').textContent = 'Đơn Hàng #' + d.order_id + ' Đã Tạo Thành Công!';
						document.getElementById('mng-qr-subtitle').innerHTML = d.payment_method === 'bacs'
							? 'Quét mã VietQR dưới đây để thanh toán đúng <strong>' + d.total_formatted + '</strong> (Mã CK: <code>' + d.ref + '</code>).'
							: 'Quý khách đã chọn <strong>Ship COD</strong>. Chúng tôi sẽ gọi xác nhận ni <strong>' + d.ni_size + '</strong> và gửi hàng sớm nhất!';
						document.getElementById('mng-qr-amount').textContent = d.total_formatted;
						document.getElementById('mng-qr-ref').textContent = d.ref;
						if (d.qr_url) {
							qrImg.src = d.qr_url;
						}
						if (typeof gtag === 'function') {
							gtag('event', 'purchase', { transaction_id: String(d.order_id), value: d.total, currency: 'VND' });
						}
					})
					.catch(function(){
						btn.disabled = false;
						btn.textContent = origText;
						alert('Không thể kết nối máy chủ, vui lòng thử lại.');
					});
			});
		})();
		</script>
		<?php
		return ob_get_clean();
	}

	public function ajax_create_quick_order() {
		check_ajax_referer( 'mng_quick_order_nonce', 'nonce' );

		$product_id     = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$ni_size        = isset( $_POST['ni_size'] ) ? sanitize_text_field( wp_unslash( $_POST['ni_size'] ) ) : '54mm';
		$payment_method = isset( $_POST['payment_method'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) : 'bacs';
		$fullname       = isset( $_POST['fullname'] ) ? sanitize_text_field( wp_unslash( $_POST['fullname'] ) ) : '';
		$phone          = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$address        = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
		$coupon_code    = isset( $_POST['coupon'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon'] ) ) : '';

		if ( ! $product_id || empty( $fullname ) || empty( $phone ) || empty( $address ) ) {
			wp_send_json_error( array( 'message' => 'Vui lòng điền đầy đủ Họ tên, Số điện thoại và Địa chỉ.' ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => 'Sản phẩm không tồn tại.' ) );
		}

		// Nếu là sản phẩm biến thể, lấy biến thể đầu tiên hoặc khớp ni size
		$item_product = $product;
		if ( $product->is_type( 'variable' ) ) {
			$children = $product->get_children();
			if ( ! empty( $children ) ) {
				$item_product = wc_get_product( $children[0] );
				foreach ( $children as $cid ) {
					$var = wc_get_product( $cid );
					if ( $var && false !== strpos( implode( ' ', $var->get_attributes() ), $ni_size ) ) {
						$item_product = $var;
						break;
					}
				}
			}
		}

		$order = wc_create_order( array( 'customer_id' => get_current_user_id() ) );
		$order->add_product( $item_product, 1 );
		$order->set_address( array(
			'first_name' => $fullname,
			'last_name'  => '',
			'phone'      => $phone,
			'address_1'  => $address,
			'country'    => 'VN',
		), 'billing' );
		$order->set_address( $order->get_address( 'billing' ), 'shipping' );

		if ( ! empty( $coupon_code ) ) {
			$order->apply_coupon( strtoupper( trim( $coupon_code ) ) );
		}

		$pm = ( 'cod' === $payment_method ) ? 'cod' : 'bacs';
		$pm_title = ( 'cod' === $pm )
			? 'Thanh toán khi nhận hàng (Ship COD toàn quốc)'
			: 'Chuyển khoản ngân hàng (Quét mã QR VietQR 24/7)';

		$order->set_payment_method( $pm );
		$order->set_payment_method_title( $pm_title );
		$order->add_order_note( 'Đặt nhanh từ Landing Page • Ni vòng chọn: ' . $ni_size );
		$order->calculate_totals();
		$order->update_status( 'cod' === $pm ? 'processing' : 'on-hold', 'Đơn hàng khởi tạo qua biểu mẫu Đặt Nhanh & VietQR.' );

		$s      = self::get_settings();
		$total  = (int) round( $order->get_total() );
		$ref    = 'MNG' . $order->get_id();
		$qr_url = sprintf(
			'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
			rawurlencode( $s['bank_id'] ),
			rawurlencode( $s['bank_account'] ),
			$total,
			rawurlencode( $ref ),
			rawurlencode( $s['bank_holder'] )
		);

		wp_send_json_success( array(
			'order_id'        => $order->get_id(),
			'total'           => $total,
			'total_formatted' => number_format( $total, 0, ',', '.' ) . '₫',
			'ref'             => $ref,
			'ni_size'         => $ni_size,
			'payment_method'  => $pm,
			'qr_url'          => $qr_url,
		) );
	}

	public function render_checkout_vietqr_notice() {
		$s = self::get_settings();
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$total  = (int) round( WC()->cart->get_total( 'edit' ) );
		$qr_url = sprintf(
			'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
			rawurlencode( $s['bank_id'] ),
			rawurlencode( $s['bank_account'] ),
			$total,
			rawurlencode( 'MNGCHECKOUT' ),
			rawurlencode( $s['bank_holder'] )
		);
		?>
		<div class="mng-vietqr-box" style="margin-top:16px;padding:16px;grid-template-columns:150px 1fr;">
			<div class="mng-vietqr-img-wrap">
				<img src="<?php echo esc_url( $qr_url ); ?>" alt="Xem trước mã VietQR" style="max-width:130px;" />
			</div>
			<div class="mng-vietqr-info">
				<h3 style="font-size:1.1rem;margin-bottom:6px;">Hỗ trợ Quét Mã VietQR Sau Khi Bấm Đặt Hàng</h3>
				<p style="margin:0;font-size:0.86rem;">Nếu chọn <strong>Chuyển khoản ngân hàng (VietQR)</strong>, hệ thống sẽ cấp mã QR có sẵn số tiền <strong><?php echo esc_html( number_format( $total, 0, ',', '.' ) . '₫' ); ?></strong> và mã đơn hàng chính thức ở bước tiếp theo.</p>
			</div>
		</div>
		<?php
	}

	public function render_vietqr_thankyou( $order_id ) {
		if ( ! $order_id || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || 'bacs' !== $order->get_payment_method() ) {
			return;
		}
		$this->output_vietqr_markup( $order );
	}

	public function render_vietqr_order_details( $order ) {
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}
		if ( $order && 'bacs' === $order->get_payment_method() && ! $order->is_paid() ) {
			$this->output_vietqr_markup( $order );
		}
	}

	private function output_vietqr_markup( $order ) {
		$s      = self::get_settings();
		$amount = (int) round( $order->get_total() );
		$ref    = 'MNG' . $order->get_id();
		$qr_url = sprintf(
			'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
			rawurlencode( $s['bank_id'] ),
			rawurlencode( $s['bank_account'] ),
			$amount,
			rawurlencode( $ref ),
			rawurlencode( $s['bank_holder'] )
		);
		?>
		<div class="mng-vietqr-box">
			<div class="mng-vietqr-img-wrap">
				<img src="<?php echo esc_url( $qr_url ); ?>" alt="Mã VietQR thanh toán đơn hàng <?php echo esc_attr( $ref ); ?>" />
				<small style="display:block;margin-top:8px;color:#555;">Quét bằng App Ngân hàng / MoMo / VNPay</small>
			</div>
			<div class="mng-vietqr-info">
				<h3>Thanh toán nhanh qua VietQR (Miễn phí chuyển khoản 24/7)</h3>
				<p>Vui lòng quét mã QR bên cạnh hoặc chuyển khoản đúng nội dung để đơn hàng vòng ngọc được xác nhận tức thì:</p>
				<ul>
					<li><strong>Ngân hàng:</strong> <?php echo esc_html( $s['bank_name'] ); ?></li>
					<li><strong>Số tài khoản:</strong> <code><?php echo esc_html( $s['bank_account'] ); ?></code></li>
					<li><strong>Chủ tài khoản:</strong> <?php echo esc_html( $s['bank_holder'] ); ?></li>
					<li><strong>Số tiền:</strong> <strong style="color:#0B5D45;"><?php echo wp_kses_post( wc_price( $amount ) ); ?></strong></li>
					<li><strong>Nội dung CK:</strong> <code><?php echo esc_html( $ref ); ?></code></li>
				</ul>
				<p style="margin:0;font-size:0.9rem;color:#555;">Sau khi chuyển khoản, CSKH Zalo 0909.888.686 sẽ quay video cận cảnh chiếc vòng &amp; giấy kiểm định trước khi giao.</p>
			</div>
		</div>
		<?php
	}

	public function award_loyalty_points( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_mng_points_awarded' ) ) {
			return;
		}
		$user_id = $order->get_user_id();
		$points  = (int) floor( $order->get_total() / 10000 );
		if ( $user_id && $points > 0 ) {
			$current = (int) get_user_meta( $user_id, '_mng_loyalty_points', true );
			update_user_meta( $user_id, '_mng_loyalty_points', $current + $points );
			$order->update_meta_data( '_mng_points_awarded', $points );
			$order->save();
		}
	}

	public static function get_tier( $points ) {
		if ( $points >= 5000 ) {
			return array( 'Kim Cương (VIP Diamond)', 'Giảm 12% trọn đời + Kiểm định miễn phí + Đánh bóng trọn đời' );
		} elseif ( $points >= 2000 ) {
			return array( 'Vàng (VIP Gold)', 'Giảm 8% mọi đơn + Tặng hộp gấm & dây chuỗi dự phòng' );
		} elseif ( $points >= 500 ) {
			return array( 'Bạc (Silver)', 'Giảm 5% đơn tiếp theo + Freeship toàn quốc' );
		}
		return array( 'Thành viên Ngọc Mới', 'Tích 1 điểm cho mỗi 10.000₫ chi tiêu • Đổi ưu đãi lên tới 12%' );
	}

	public function render_account_loyalty_box() {
		$user_id = get_current_user_id();
		$points  = $user_id ? (int) get_user_meta( $user_id, '_mng_loyalty_points', true ) : 0;
		list( $tier_name, $tier_perk ) = self::get_tier( $points );
		?>
		<div class="mng-loyalty-card">
			<h3>Chương trình Khách hàng Thân thiết — Hà Trang Loyalty</h3>
			<p><span class="mng-badge-gold">Hạng hiện tại: <?php echo esc_html( $tier_name ); ?></span></p>
			<p>Số điểm tích lũy: <strong><?php echo number_format_i18n( $points ); ?> điểm</strong></p>
			<p style="margin-bottom:0;opacity:0.92;">Quyền lợi: <?php echo esc_html( $tier_perk ); ?>. Dùng mã <code>VIPNGOC5</code> khi thanh toán hoặc trên biểu mẫu Đặt nhanh.</p>
		</div>
		<?php
	}

	public function loyalty_shortcode() {
		if ( ! is_user_logged_in() ) {
			return '<div class="mng-loyalty-card"><h3>Hà Trang Loyalty Club — Đặc Quyền Hội Viên Ngọc</h3><p>Tích lũy <strong>1 điểm / 10.000₫</strong> chi tiêu để thăng hạng Bạc (giảm 5%), Vàng (giảm 8%), Kim Cương (giảm 12% + đánh bóng vòng ngọc miễn phí trọn đời).</p><p style="margin-bottom:0;"><span class="mng-badge-gold">Ưu đãi chào mừng: Nhập mã NGOCMOI100K giảm ngay 100.000₫</span></p></div>';
		}
		ob_start();
		$this->render_account_loyalty_box();
		return ob_get_clean();
	}

	public function track_view_item_event() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		?>
		<script>
			if (typeof gtag === 'function') {
				gtag('event', 'view_item', {
					currency: 'VND',
					value: <?php echo (int) $product->get_price(); ?>,
					items: [{
						item_id: '<?php echo esc_js( $product->get_sku() ? $product->get_sku() : $product->get_id() ); ?>',
						item_name: '<?php echo esc_js( $product->get_name() ); ?>',
						price: <?php echo (int) $product->get_price(); ?>
					}]
				});
			}
		</script>
		<?php
	}

	public function track_purchase_event( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		?>
		<script>
			if (typeof gtag === 'function') {
				gtag('event', 'purchase', {
					transaction_id: '<?php echo esc_js( $order->get_order_number() ); ?>',
					value: <?php echo (int) $order->get_total(); ?>,
					currency: 'VND'
				});
			}
		</script>
		<?php
	}
}

new MinhNgoc_Ecommerce_Suite();
