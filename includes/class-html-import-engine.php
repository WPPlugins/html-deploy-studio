<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Luong Import don gian, KHONG can .zip+manifest.json viet tay — nhan 1 trong 2 dang:
 *  1) 1 file .html/.htm TU CHUA HOAN TOAN (CSS/JS nhung inline, anh dung URL ngoai/CDN).
 *  2) 1 file .zip goi 1 HOAC NHIEU trang HTML + cac thu muc asset RIENG (css/, js/, images/, fonts/) —
 *     kieu template HTML tai ve/mua san, hoac ca 1 du an nhieu trang AI xuat ra, KHONG co manifest.json
 *     va HTML KHONG danh dau data-wpds-*.
 *
 * NHIEU TRANG TRONG 1 ZIP (08-2026, theo yeu cau truc tiep "khách hàng upload nguyên cái dự án .html
 * có nhiều page .html thì phải import hết tự động") — TRUOC DAY nhanh .zip CHI nhan dung 1 file .html
 * (uu tien index.html), CAC FILE .html KHAC trong zip bi BO QUA AM THAM (khong loi, khong canh bao) —
 * day la nguyen nhan that khien khach hang upload ca du an nhieu trang nhung chi ra dung 1 trang. Gio
 * quet TAT CA file .html/.htm o goc zip (hoac trong 1 thu muc con duy nhat, giu nguyen quy uoc "khong
 * tu doan khi mo ho" cua ban truoc) — moi file la 1 phan tu manifest.pages[] rieng, cung qua CHINH 1
 * pipeline phan tich (Region_Classifier/Block_Detector/Manifest_Validator) da co, KHONG viet lai gi.
 *
 * Ca 2 nhanh deu tu dong sinh 1 manifest toi thieu (N trang, moi trang 1 section duy nhat boc TOAN BO
 * <body> cua CHINH trang do), roi tai su dung LAI CHINH Manifest_Validator + Deploy_Engine +
 * Render_Compiler da co — CA 2 lop nay tu truoc gio DA duoc thiet ke san cho $manifest['pages'] nhieu
 * phan tu (Deploy_Engine::deploy() da co san foreach($manifest['pages']...), chi CHUA TUNG duoc goi voi
 * >1 phan tu vi Engine nay chua bao gio tao ra qua 1 trang). editable_fields cua section nay KHONG con
 * luon rong nhu ban truoc — Block_Detector::detect() tu dong gan data-wpds-field len tieu de/doan van/
 * anh/nut TRUOC khi ghi file (xem duoi), nen trang van co field de sua qua Meta_Boxes ma khong can ai
 * gan tay markup nay.
 *
 * QUAN TRONG: khong co nhanh "doc lai markup data-wpds-section/data-wpds-field co san TU NGUOI DUNG" —
 * thu qua tung lam nhu vay bi loi (manifest tu sinh hardcode section key "main" trong khi file
 * that su co the co section key khac, Manifest_Validator se tu choi) — luong nay CHI phuc vu
 * dung 1 muc dich: HTML/zip THUAN, chua tung qua Engine nay (man hinh Import Landing (.zip) nhan
 * manifest.json viet tay da bi bo — day gio la duy nhat 1 duong nhap noi dung cua plugin).
 *
 * GIOI HAN CO CHU DICH cua ban nhieu-trang nay (chua lam trong lan nay, de sau — theo dung pham vi
 * yeu cau truc tiep "làm từng bước nhỏ"): link noi bo giua cac trang (vd href="gioi-thieu.html" tren
 * trang chu) CHUA duoc tu dong doi thanh URL WordPress that cua trang tuong ung — Region_Classifier::
 * classify_menu_href() hien coi MOI href KHONG tro ve CHINH trang dang xu ly la 'external', ke ca khi
 * no thuc ra tro ve 1 trang KHAC trong CUNG lan import nay. Viec "tu noi lien ket" la 1 buoc RIENG,
 * chua code trong ban nay.
 */
class Html_Import_Engine {

	const MAX_HTML_BYTES = 5242880;   // 5MB cho 1 file .html don (tu chua, khong asset rieng).
	const MAX_ZIP_BYTES   = 209715200; // 200MB — dung chung muc voi Import_Engine::MAX_UNCOMPRESSED_BYTES.

	/** @var array [ duoi_file => nhom_asset ] — dung de tu dong phan loai file quet duoc trong zip. */
	const ASSET_EXT_MAP = array(
		'woff'  => 'fonts', 'woff2' => 'fonts', 'ttf' => 'fonts', 'otf' => 'fonts', 'eot' => 'fonts',
		'png'   => 'images', 'jpg' => 'images', 'jpeg' => 'images', 'gif' => 'images', 'webp' => 'images', 'svg' => 'images', 'ico' => 'images', 'avif' => 'images',
		'mp4'   => 'videos', 'webm' => 'videos', 'ogg' => 'videos',
	);

	/**
	 * @param array  $file          1 phan tu $_FILES.
	 * @param bool   $as_front_page True: dat TRANG DAU TIEN (trang chu/index) lam trang chu website
	 *                               (page.template = 'front-page'); false: tao nhu 1 trang thuong —
	 *                               mac dinh AN TOAN, tranh am tham doi trang chu ngoai y muon. Voi
	 *                               zip nhieu trang, CHI trang dau tien (xem order_html_files()) duoc
	 *                               xet — khong the co 2 trang chu trong 1 lan import.
	 * @param string $custom_title  Tieu de nguoi dung tu nhap truoc khi kiem tra (tuy chon) — CHI ap
	 *                               dung cho TRANG DAU TIEN; cac trang con lai (zip nhieu trang) luon
	 *                               doc tu <title> cua CHINH file do (khong co o nhap rieng cho tung
	 *                               trang trong UI hien tai).
	 * @return array { success, errors, warnings, extract_dir, manifest, source: 'html' }.
	 */
	public function handle_upload( array $file, $as_front_page = false, $custom_title = '' ) {
		if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return $this->fail( array( 'Không nhận được file upload hợp lệ.' ) );
		}

		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( ! class_exists( '\DOMDocument' ) ) {
			return $this->fail( array( 'Máy chủ chưa bật extension PHP DOM/XML — không thể phân tích HTML an toàn. Hãy bật extension này rồi thử lại.' ) );
		}
		if ( $ext === 'zip' && ! class_exists( '\ZipArchive' ) ) {
			return $this->fail( array( 'Máy chủ chưa bật extension PHP ZipArchive — chưa thể nhập ZIP. Hãy tải file .html/.htm hoặc bật extension rồi thử lại.' ) );
		}

		if ( $ext === 'zip' ) {
			$prep = $this->prepare_from_zip( $file );
		} elseif ( in_array( $ext, array( 'html', 'htm' ), true ) ) {
			$prep = $this->prepare_from_html_file( $file );
		} else {
			return $this->fail( array( 'File upload phải có đuôi .html, .htm hoặc .zip.' ) );
		}

		if ( ! $prep['success'] ) {
			return $this->fail( $prep['errors'], isset( $prep['extract_dir'] ) ? $prep['extract_dir'] : null );
		}

		return $this->build_manifest_and_validate(
			$prep['extract_dir'],
			$prep['html_rel_paths'],
			$prep['scanned_assets'],
			$as_front_page,
			$custom_title,
			isset( $prep['skipped_js'] ) ? (int) $prep['skipped_js'] : 0,
			isset( $prep['skipped_css'] ) ? (int) $prep['skipped_css'] : 0,
			isset( $prep['sanitize_report'] ) ? $prep['sanitize_report'] : array()
		);
	}

	/**
	 * Nhanh 1: 1 file .html/.htm don, tu chua hoan toan — ghi thang vao 1 extract_dir moi, khong
	 * co asset nao khac ngoai chinh file HTML. LUON dung 1 trang (khong co khai niem "nhieu file"
	 * o nhanh nay — nguoi dung chon .html thi chi co the chon DUNG 1 file qua input type=file).
	 */
	private function prepare_from_html_file( array $file ) {
		$size = filesize( $file['tmp_name'] );
		if ( $size === false || $size > self::MAX_HTML_BYTES ) {
			return array( 'success' => false, 'errors' => array( 'File .html vượt quá ' . ( self::MAX_HTML_BYTES / 1048576 ) . 'MB hoặc không đọc được dung lượng — kiểm tra lại đây có đúng là 1 trang landing tự chứa (không phải file khác đổi đuôi thành .html).' ) );
		}

		$raw = file_get_contents( $file['tmp_name'], false, null, 0, self::MAX_HTML_BYTES + 1 );
		if ( $raw === false || trim( $raw ) === '' ) {
			return array( 'success' => false, 'errors' => array( 'Không đọc được nội dung file .html (rỗng hoặc lỗi khi đọc).' ) );
		}

		$sanitized = Import_Sanitizer::markup( $raw, 'html' );
		if ( is_wp_error( $sanitized ) ) {
			return array( 'success' => false, 'errors' => array( $sanitized->get_error_message() ) );
		}
		$clean_html = $sanitized['content'];

		$extract_dir = $this->make_extract_dir();
		if ( is_wp_error( $extract_dir ) ) {
			return array( 'success' => false, 'errors' => array( $extract_dir->get_error_message() ) );
		}

		if ( file_put_contents( trailingslashit( $extract_dir ) . 'index.html', $clean_html ) !== strlen( $clean_html ) ) {
			return array( 'success' => false, 'errors' => array( 'Không ghi được file tạm trên server.' ), 'extract_dir' => $extract_dir );
		}

		return array(
			'success'        => true,
			'extract_dir'    => $extract_dir,
			'html_rel_paths' => array( 'index.html' ),
			'sanitize_report' => $sanitized['report'],
			'scanned_assets' => array( 'css' => array(), 'js' => array(), 'fonts' => array(), 'images' => array(), 'videos' => array() ),
		);
	}

	/**
	 * Nhanh 2: 1 file .zip goi 1 HOAC NHIEU trang HTML + asset rieng (css/js/images/fonts...), KHONG
	 * co manifest.json — giai nen AN TOAN (tai su dung dung co che quet zip bomb/duoi file cua
	 * Import_Engine), tim TAT CA file HTML (xem locate_html_files()), roi QUET TOAN BO cac file con
	 * lai trong zip theo duoi de tu dong dien manifest.assets (khong can nguoi dung tu liet ke tung file).
	 */
	private function prepare_from_zip( array $file ) {
		$size = filesize( $file['tmp_name'] );
		if ( $size === false || $size > self::MAX_ZIP_BYTES ) {
			return array( 'success' => false, 'errors' => array( 'File .zip vượt quá ' . ( self::MAX_ZIP_BYTES / 1048576 ) . 'MB hoặc không đọc được dung lượng.' ) );
		}

		$extract_dir = $this->make_extract_dir();
		if ( is_wp_error( $extract_dir ) ) {
			return array( 'success' => false, 'errors' => array( $extract_dir->get_error_message() ) );
		}

		$zip  = new \ZipArchive();
		$open = $zip->open( $file['tmp_name'] );
		if ( $open !== true ) {
			return array( 'success' => false, 'errors' => array( 'File zip bị hỏng hoặc không mở được (mã lỗi ZipArchive: ' . $open . ').' ), 'extract_dir' => $extract_dir );
		}

		// Tai su dung DUNG co che quet an toan (chan zip bomb, path traversal, duoi file la) da
		// co o Import_Engine — khong viet lai 1 phien ban khac co the sai lech.
		$safety_scanner = new Import_Engine();
		$scan = $safety_scanner->scan_zip_safety( $zip );
		if ( ! empty( $scan['errors'] ) ) {
			$zip->close();
			return array( 'success' => false, 'errors' => $scan['errors'], 'extract_dir' => $extract_dir );
		}

		// Giai nen theo tung khuc + dem BYTE THAT (khong tin con so zip tu khai) — xem
		// Import_Engine::extract_with_limit(). Vuot tran thi dung ngay va xoa sach thu muc dang do.
		$extracted   = $safety_scanner->extract_with_limit( $zip, $extract_dir );
		$zip->close();
		$skipped_js  = isset( $extracted['skipped_js'] ) ? (int) $extracted['skipped_js'] : 0;
		$skipped_css = isset( $extracted['skipped_css'] ) ? (int) $extracted['skipped_css'] : 0;
		if ( ! empty( $extracted['errors'] ) ) {
			$this->rrmdir( $extract_dir );
			return array( 'success' => false, 'errors' => $extracted['errors'] );
		}

		$html_paths = $this->locate_html_files( $extract_dir );
		if ( empty( $html_paths ) ) {
			return array( 'success' => false, 'errors' => array( 'Không tìm thấy file .html nào trong zip — cần có ít nhất 1 file .html/.htm ở gốc zip hoặc trong 1 thư mục con duy nhất.' ), 'extract_dir' => $extract_dir );
		}
		// Neu zip nen tu 1 thu muc con (vd "vivian-crochet/index.html"), real_root != extract_dir
		// goc — tu day tro di coi real_root la goc thuc su. TAT CA file HTML tim duoc (locate_html_files())
		// LUON cung nam trong 1 thu muc DUY NHAT (real_root) — khong bao gio hon hop nhieu cap.
		$real_root      = dirname( $html_paths[0] );
		$html_rel_paths = array_map( 'basename', $html_paths );

		$scanned = $this->scan_asset_files( $real_root, $html_rel_paths );

		return array(
			'success'        => true,
			'extract_dir'    => $real_root,
			'html_rel_paths' => $html_rel_paths,
			'scanned_assets' => $scanned,
			'skipped_js'     => $skipped_js,
			'skipped_css'    => $skipped_css,
			'sanitize_report' => $extracted['sanitize_report'],
		);
	}

	/**
	 * Xu ly CHUNG cho ca 2 nhanh: voi MOI file trong $html_rel_paths — parse HTML, boc <body> thanh
	 * cac section rieng (Region_Classifier), sinh 1 manifest.pages[] cho trang do — roi gop TAT CA
	 * lai thanh 1 manifest DUY NHAT, validate 1 lan qua Manifest_Validator nhu cu.
	 *
	 * @param array $html_rel_paths Danh sach ten file (KHONG phai duong dan tuyet doi) — phan tu DAU
	 *                               TIEN la trang duoc coi la "trang chu" cua lan import nay (nhan
	 *                               $as_front_page/$custom_title, xem order_html_files()).
	 */
	private function build_manifest_and_validate( $extract_dir, array $html_rel_paths, array $scanned_assets, $as_front_page, $custom_title = '', $skipped_js = 0, $skipped_css = 0, array $early_report = array() ) {
		$pages          = array();
		$sections_all   = array();
		$manifest_menu  = array();
		$manifest_forms = array();
		$site_title     = '';
		$site_lang      = 'vi';
		$sanitize_report = array( 'scripts' => 0, 'handlers' => 0, 'js_urls' => 0, 'iframes' => 0, 'styles' => 0, 'stylesheets' => 0, 'markup' => 0 );

		foreach ( $sanitize_report as $key => $value ) {
			$sanitize_report[ $key ] += isset( $early_report[ $key ] ) ? (int) $early_report[ $key ] : 0;
		}

		foreach ( $html_rel_paths as $i => $html_rel_path ) {
			$html_path = trailingslashit( $extract_dir ) . $html_rel_path;
			$raw       = file_exists( $html_path ) ? file_get_contents( $html_path ) : false;
			if ( $raw === false || trim( $raw ) === '' ) {
				return $this->fail( array( "Không đọc được nội dung file \"{$html_rel_path}\"." ), $extract_dir );
			}

			// ===== CHỐT AN NINH SỐ 1: TỪ CHỐI FILE HTML CÓ CHỨA MÃ PHP =====
			//
			// Quét trên byte thô (kể cả trong comment hoặc thẻ) để từ chối mọi file chứa mã PHP
			// trước khi lưu/render dữ liệu JSON recipe. `<?xml` (khai báo XHTML) được giữ để DOM xử lý.
			if ( preg_match( '/<\?(?:php\b|=|(?!xml\b))/i', $raw ) ) {
				return $this->fail(
					array( "File \"{$html_rel_path}\" có chứa mã PHP (<?php …). Plugin chỉ chấp nhận nội dung HTML/CSS tĩnh và từ chối mọi file chứa mã PHP. Hãy gỡ toàn bộ mã PHP khỏi file rồi tải lại." ),
					$extract_dir
				);
			}

			$dom = Html_Utils::load( $raw );
			if ( ! $dom ) {
				return $this->fail( array( "File \"{$html_rel_path}\" không parse được (nội dung không hợp lệ)." ), $extract_dir );
			}

			// ===== CHOT AN NINH SO 2: GO JAVASCRIPT KHOI HTML TAI LEN =====
			//
			// Chot so 1 o tren chi chan MA PHP. Con lai JavaScript: <script> inline, <script src> tro
			// CDN ngoai, on*= (onclick/onerror/onload...), href="javascript:", <iframe>/<object>/<embed>.
			// Tat ca deu song sot nguyen ven vao file .php duoc compile va chay tren site that —
			// nghia la plugin nay, dung ve chuc nang, la 1 "trinh chen JavaScript tuy y vao front-end".
			// Do CHINH la ly do WordPress.org tu choi ban submit dau tien ("script insertion plugin"):
			//   "We do not accept new plugins that allow arbitrary code insertion or execution."
			//   "HTML output is permitted, provided it is properly escaped and handled securely."
			// Day khong chi la chuyen chinh sach: file HTML mua tren marketplace / khach hang gui toi
			// hoan toan co the mang theo script doc, va trang deploy chay o CHINH origin cua site
			// (con duoc nhung vao wp-admin qua thumbnail/xem truoc/Live Canvas).
			//
			// VI SAO DAT DUNG O DAY (khong phai o Render_Compiler hay Region_Classifier):
			// day la DIEM THAT CO (choke point) DUY NHAT ma MOI file HTML cua MOI nhanh (.html don va
			// .zip nhieu trang) deu di qua, va no nam TRUOC tat ca cac buoc doc $dom ve sau —
			// Region_Classifier::classify(), Block_Detector::detect(), va nhat la $dom->saveHTML()
			// ghi DE len chinh $html_path ben duoi. Render_Compiler::generate_page_template() ve sau
			// doc LAI chinh file da ghi de do (Html_Utils::load(file_get_contents($html_path))), nen
			// khong con duong nao dua HTML THO chua loc vao file .php sinh ra.
			//
			// KHONG dat sau vong lap "chuyen <style>/<script> tu <head> sang wrapper main" ben duoi:
			// go truoc thi buoc do don gian khong con <script> nao de chuyen — dung y do.
			//
			// KHONG con dieu kien unfiltered_html nao ca — cung 1 nguyen tac ap dung dong bo cho MOI
			// nguon HTML trong plugin (Import, Source Editor): luon go script, bat ke
			// ai dang dung. WordPress.org tu choi ro rang viec gate theo quyen ("capability checks don't
			// validate code safety itself") nen khong con nhanh re nao giu lai script duoc nua.
			$stripped = Script_Sanitizer::strip( $dom );
			foreach ( $sanitize_report as $stat_key => $stat_val ) {
				$sanitize_report[ $stat_key ] = $stat_val + ( isset( $stripped[ $stat_key ] ) ? (int) $stripped[ $stat_key ] : 0 );
			}

			$bodies = $dom->getElementsByTagName( 'body' );
			if ( $bodies->length === 0 ) {
				return $this->fail( array( "File \"{$html_rel_path}\" thiếu thẻ <body> — không phải 1 trang HTML hoàn chỉnh." ), $extract_dir );
			}
			$first_body = $bodies->item( 0 );

			// Placeholder Detection (Region_Classifier): tach cac con TRUC TIEP cua <body> thanh NHIEU
			// vung ngu nghia (header/footer/faq/contact/blog/...), moi vung 1 <div data-wpds-section>
			// RIENG — khong danh dau thang len <body> (se long <body> ben trong <body> khac cua theme
			// sinh ra, HTML khong hop le). HTML loi co the co NHIEU the <body> lien tiep (libxml KHONG
			// tu gop lai) — gom con cua TAT CA body tim duoc truoc khi phan loai, khong chi cai dau tien,
			// tranh mat noi dung. Trang KHONG phat hien duoc vung nao van ra DUNG 1 wrapper "main" duy
			// nhat boc TOAN BO body — tuong thich nguoc 100% voi hanh vi truoc Region_Classifier.
			$top_level_children = array();
			foreach ( iterator_to_array( $bodies ) as $body_el ) {
				foreach ( iterator_to_array( $body_el->childNodes ) as $c ) {
					if ( $c instanceof \DOMElement ) {
						$top_level_children[] = $c;
					}
				}
			}
			$classified = Region_Classifier::classify( $dom, $top_level_children );

			// Giu lai thuoc tinh cua CHINH <body> dau tien (class/style/onload...) tren MOI wrapper —
			// nhieu trang dat CSS reset/dark-mode/background thang len <body> thay vi 1 div rieng; ap
			// dung dong nhat cho tat ca vung de khong vung nao vo tinh mat style toan cuc nay.
			$body_attrs = array();
			for ( $a = 0; $a < $first_body->attributes->length; $a++ ) {
				$attr                       = $first_body->attributes->item( $a );
				$body_attrs[ $attr->nodeName ] = $attr->nodeValue;
			}

			$main_wrapper = null;
			foreach ( $classified['wrappers'] as $w ) {
				foreach ( $body_attrs as $name => $value ) {
					$w['node']->setAttribute( $name, $value );
				}
				$w['node']->setAttribute( 'data-wpds-section', $w['key'] ); // dam bao khong bi attribute cua body ghi de.
				$first_body->appendChild( $w['node'] );
				if ( $w['key'] === 'main' ) {
					$main_wrapper = $w['node'];
				}
			}

			// Tieu de: custom_title (o nhap truoc khi upload) CHI ap dung cho TRANG DAU TIEN ($i===0)
			// — cac trang con lai (zip nhieu trang) LUON doc tu <title> cua CHINH file do, khong co o
			// nhap rieng cho tung trang trong UI hien tai.
			if ( $i === 0 && trim( (string) $custom_title ) !== '' ) {
				$page_title = trim( (string) $custom_title );
			} else {
				$title_node = $dom->getElementsByTagName( 'title' )->item( 0 );
				$page_title = $title_node && trim( $title_node->textContent ) !== '' ? trim( $title_node->textContent ) : 'Trang chủ';
			}
			if ( $i === 0 ) {
				$site_title = $page_title; // manifest.site.title (ten hien thi Giao dien) = tieu de trang DAU TIEN.
				$html_node  = $dom->getElementsByTagName( 'html' )->item( 0 );
				$site_lang  = $html_node && $html_node->getAttribute( 'lang' ) ? $html_node->getAttribute( 'lang' ) : 'vi';
			}

			// Tu dong gan data-wpds-field len tieu de/doan van/anh/nut (Block_Detector) — CHAY RIENG
			// CHO TUNG WRAPPER (moi vung Region_Classifier tach ra la 1 lan goi doc lap). Vung da duoc
			// tag_repeater() gan data-wpds-field="items" se TU DONG duoc Block_Detector bo qua (khong
			// danh dau lai) — xem Block_Detector::walk(). Mutate THANG len node cua tung wrapper (con
			// nam trong $dom) — cac thuoc tinh data-wpds-field vua gan se duoc ghi xuong file cung luc
			// voi saveHTML() ben duoi.
			$page_sections = array(); // CHI cua trang nay — thanh page['_sections'], xem ghi chu dau ham.
			$section_keys  = array();
			foreach ( $classified['wrappers'] as $w ) {
				$fields = Block_Detector::detect( $w['node'] );
				if ( in_array( $w['type'], Region_Classifier::REPEATER_TYPES, true ) ) {
					array_unshift( $fields, array(
						'field_key'            => 'items',
						'type'                 => 'repeater',
						'label'                => 'Danh sách',
						'repeater_item_fields' => Region_Classifier::repeater_item_field_defs( $w['type'] ),
					) );
				}
				$def                        = array( 'type' => $w['type'], 'editable_fields' => $fields );
				$page_sections[ $w['key'] ] = $def;
				$sections_all[ $w['key'] ]  = $def; // gop chung (xem ghi chu $sections_all o dau ham).
				$section_keys[]             = $w['key'];
			}

			// Xoa Processing Instruction ro ri tu "chieu XML encoding declaration" cua Html_Utils::load()
			// — CHI ro ri khi saveHTML() tren CA VAN BAN (khac saveHTML($node) tren 1 node, cach da
			// dung an toan o Render_Compiler) — khong xoa se ghi lan "<?xml encoding=..." vao dau file.
			foreach ( iterator_to_array( $dom->childNodes ) as $child ) {
				if ( $child->nodeType === XML_PI_NODE ) {
					$dom->removeChild( $child );
				}
			}

			$final_html = $dom->saveHTML();
			if ( file_put_contents( $html_path, $final_html ) !== strlen( $final_html ) ) {
				return $this->fail( array( "Không ghi lại được file \"{$html_rel_path}\" đã xử lý trên server." ), $extract_dir );
			}

			$slug = sanitize_title( $page_title );
			if ( $slug === '' ) {
				$slug = 'trang-' . ( $i + 1 );
			}

			// source_key PHAI la duy nhat cho MOI TRANG trong MOI LAN import — Deploy_Engine doi
			// chieu page GIUA CAC LAN DEPLOY qua _wpds_page_key = source_key (xem Deploy_Engine::
			// deploy()); neu dung 1 gia tri co dinh cho MOI lan upload, 2 ban import khong lien quan
			// se doi de len CUNG 1 trang WordPress. Random rieng cho TUNG file trong vong lap nay —
			// khong con tao lai duoc 2 lan giong het nhau du cung 1 vi tri trong mang.
			$source_key = 'html-' . wp_generate_password( 12, false, false );

			// Trich menu that tu <nav> trong header/footer da phan loai — CHI lay tu TRANG DAU TIEN
			// ($i===0): thuc te header/footer cac trang trong CUNG 1 du an thuong giong het nhau, lay
			// 1 lan duy nhat tranh menu "nhay" theo trang dang xem (chua co co che dong bo nhieu menu
			// khac nhau). Cac trang khac (i>0) van co the co header/footer RIENG trong HTML cua no —
			// PHAN NOI DUNG do van deploy binh thuong (section 'header'/'footer' rieng cua trang do),
			// chi RIENG manifest.menu (dung cho Site_Menu_Builder/nav dong) la lay 1 lan tu trang dau.
			if ( $i === 0 ) {
				$manifest_menu = Region_Classifier::extract_menu( $classified['wrappers'], $source_key, $html_rel_path );
			}
			$manifest_forms = array_merge( $manifest_forms, $classified['forms'] );

			$pages[] = array(
				'source_key' => $source_key,
				'title'      => $page_title,
				'slug'       => $slug,
				// as_front_page CHI co tac dung o trang DAU TIEN — khong the co 2 trang chu.
				'template'   => ( $i === 0 && $as_front_page ) ? 'front-page' : 'page',
				'html_file'  => $html_rel_path,
				'sections'   => $section_keys,
				// '_sections': ban RIENG cua CHINH trang nay — xem ghi chu chi tiet tai
				// Render_Compiler::generate_page_template()/Manifest_Validator::check_html_markers()
				// ve ly do can gan kem, KHONG the chi dung $manifest['sections'] dung chung khi co
				// >1 trang (2 trang khac nhau trong CUNG 1 lan import rat co the cung dat ten 1 vung
				// la "main"/"header"/"footer"..., Region_Classifier dat ten THEO LOAI cho TUNG FILE
				// doc lap, khong biet gi ve cac file khac trong cung 1 lan import).
				'_sections'  => $page_sections,
			);
		}

		$asset_strip    = Script_Sanitizer::strip_js_assets( $scanned_assets );
		$scanned_assets = $asset_strip['assets'];

		// Loc file .svg di kem (go script/style/on*) truoc khi deploy.
		$svg_removed = isset( $early_report['svg_removed'] ) ? (int) $early_report['svg_removed'] : 0;
		foreach ( (array) $scanned_assets['images'] as $img_entry ) {
			if ( 'svg' === strtolower( pathinfo( $img_entry['path'], PATHINFO_EXTENSION ) ) ) {
				$svg_removed += Svg_Sanitizer::sanitize_file( trailingslashit( $extract_dir ) . $img_entry['path'] );
			}
		}

		$manifest = array(
			'manifest_version' => '1.0',
			'generator'        => array( 'name' => 'WPDS Auto (Import HTML)', 'version' => WPDS_VERSION ),
			'site'             => array( 'title' => $site_title, 'language' => $site_lang ),
			'pages'            => $pages,
			'sections'         => $sections_all,
			'menu'             => $manifest_menu,
			'forms'            => $manifest_forms,
			'assets'           => array(
				'css'    => $scanned_assets['css'],
				'js'     => $scanned_assets['js'],
				'fonts'  => $scanned_assets['fonts'],
				'images' => $scanned_assets['images'],
				'videos' => $scanned_assets['videos'],
			),
		);

		// Tai su dung DUNG Manifest_Validator da co — Deploy_Engine/Render_Compiler ve sau khong
		// can biet gi khac giua luong nay va luong .zip+manifest.json viet tay.
		$validator = new Manifest_Validator();
		$result    = $validator->validate( $manifest, $extract_dir );

		// Bao CHINH XAC da go di nhung gi (chot an ninh so 2 + so 3) — dung lai dung khoi "Cảnh báo
		// (không chặn deploy)" da co san o man Ket qua kiem tra (Admin_Pages::render_deploy_wizard()),
		// khong them co che thong bao moi. Dat len DAU danh sach vi day la thay doi DUY NHAT lam noi
		// dung trang khac voi file goc — nguoi dung phai thay ngay, khong phai doan tai sao slider/
		// popup cua template khong chay nua.
		$warnings = isset( $result['warnings'] ) ? (array) $result['warnings'] : array();
		$notice   = $this->sanitize_notice(
			$sanitize_report,
			(int) $asset_strip['removed'] + (int) $skipped_js,
			(int) $asset_strip['removed_css'] + (int) $skipped_css,
			$svg_removed
		);
		if ( $notice !== '' ) {
			array_unshift( $warnings, $notice );
		}

		return array(
			'success'     => $result['valid'],
			'errors'      => $result['errors'],
			'warnings'    => $warnings,
			'extract_dir' => $extract_dir,
			'manifest'    => $result['valid'] ? $manifest : null,
			'source'      => 'html',
		);
	}

	/**
	 * 1 dong tieng Viet mo ta nhung gi bo loc da go — chuoi rong neu khong go gi.
	 */
	private function sanitize_notice( array $report, $js_files_removed, $css_files_removed = 0, $svg_removed = 0 ) {
		$parts = array();
		if ( ! empty( $report['scripts'] ) ) {
			$parts[] = $report['scripts'] . ' thẻ script';
		}
		if ( ! empty( $report['handlers'] ) ) {
			$parts[] = $report['handlers'] . ' thuộc tính sự kiện (onclick, onload…)';
		}
		if ( ! empty( $report['js_urls'] ) ) {
			$parts[] = $report['js_urls'] . ' liên kết javascript:';
		}
		if ( ! empty( $report['iframes'] ) ) {
			$parts[] = $report['iframes'] . ' thẻ nhúng (iframe/object/embed)';
		}
		if ( $js_files_removed > 0 ) {
			$parts[] = $js_files_removed . ' file .js đi kèm (không được giải nén)';
		}
		$notice = '';
		if ( ! empty( $parts ) ) {
			$notice = 'Đã gỡ JavaScript khỏi nội dung tải lên: ' . implode( ', ', $parts ) . '. '
				. 'Trang vẫn deploy bình thường nhưng các hiệu ứng chạy bằng JavaScript (slider, popup, menu xổ xuống…) sẽ không hoạt động. '
				. 'Lý do: plugin chỉ nhận nội dung tĩnh (HTML + ảnh/font/video), không nạp mã JavaScript từ file tải lên.';
		}
		$css_parts = array();
		if ( ! empty( $report['styles'] ) ) {
			$css_parts[] = $report['styles'] . ' khối style nội tuyến';
		}
		if ( ! empty( $report['stylesheets'] ) ) {
			$css_parts[] = $report['stylesheets'] . ' thẻ liên kết stylesheet';
		}
		if ( $css_files_removed > 0 ) {
			$css_parts[] = $css_files_removed . ' file .css (không được giải nén)';
		}
		if ( $svg_removed > 0 ) {
			$css_parts[] = $svg_removed . ' thuộc tính/thẻ không an toàn trong SVG';
		}
		if ( ! empty( $css_parts ) ) {
			$notice .= ( '' !== $notice ? ' ' : '' ) . 'Đã gỡ CSS tùy chỉnh khỏi file tải lên: ' . implode( ', ', $css_parts ) . '. '
				. 'Nếu cần bổ sung CSS, vui lòng dùng trình Tùy biến (Appearance → Customize → Additional CSS) có sẵn của WordPress.';
		}
		if ( ! empty( $report['markup'] ) ) {
			$notice .= ( '' !== $notice ? ' ' : '' ) . 'Một số thẻ hoặc thuộc tính ngoài danh sách HTML an toàn cũng đã được loại bỏ trước khi lưu.';
		}
		return $notice;
	}

	/** Quet de quy 1 thu muc, phan loai file theo duoi vao dung nhom manifest.assets — bo qua file khong nam trong allowlist (README.txt...) va file duoc loai tru tuong minh (vd chinh cac file HTML). */
	private function scan_asset_files( $dir, array $exclude_rel_paths ) {
		$groups = array( 'css' => array(), 'js' => array(), 'fonts' => array(), 'images' => array(), 'videos' => array() );
		$dir    = untrailingslashit( $dir );
		if ( ! is_dir( $dir ) ) {
			return $groups;
		}

		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS )
		);
		foreach ( $iterator as $file ) {
			if ( $file->isDir() ) {
				continue;
			}
			$rel = str_replace( '\\', '/', ltrim( substr( $file->getPathname(), strlen( $dir ) ), '/' ) );
			if ( in_array( $rel, $exclude_rel_paths, true ) ) {
				continue;
			}
			$ext = strtolower( pathinfo( $rel, PATHINFO_EXTENSION ) );
			if ( ! isset( self::ASSET_EXT_MAP[ $ext ] ) ) {
				continue;
			}
			$groups[ self::ASSET_EXT_MAP[ $ext ] ][] = array( 'path' => $rel );
		}
		return $groups;
	}

	/**
	 * Tim TAT CA file .html/.htm trong 1 thu muc da giai nen (08-2026, mo rong tu locate_html_file()
	 * cu — CHI tim dung 1 file — de ho tro zip nhieu trang). Cung 1 nguyen tac "khong tu doan khi mo
	 * ho" voi ban cu: neu co file .html/.htm o GOC thi dung TOAN BO cac file do (khong quet sau hon);
	 * neu goc RONG thi quet 1 cap thu muc con — CHI chap nhan neu DUY NHAT 1 thu muc con co it nhat 1
	 * file .html/.htm (nhieu thu muc con deu co la MO HO, tra ve mang rong — bao loi ro rang thay vi
	 * tu doan nham, giong het ly do cua ban cu).
	 *
	 * @return array Duong dan TUYET DOI, da sap theo order_html_files() — rong = khong tim thay/mo ho.
	 */
	private function locate_html_files( $dir ) {
		$dir = untrailingslashit( $dir );

		$root_files = array_merge(
			glob( trailingslashit( $dir ) . '*.html' ),
			glob( trailingslashit( $dir ) . '*.htm' )
		);
		if ( ! empty( $root_files ) ) {
			return $this->order_html_files( $root_files );
		}

		$sub_candidates = array();
		foreach ( glob( trailingslashit( $dir ) . '*', GLOB_ONLYDIR ) as $sub ) {
			$sub_files = array_merge(
				glob( trailingslashit( $sub ) . '*.html' ),
				glob( trailingslashit( $sub ) . '*.htm' )
			);
			if ( ! empty( $sub_files ) ) {
				$sub_candidates[] = $sub_files;
			}
		}
		if ( count( $sub_candidates ) === 1 ) {
			return $this->order_html_files( $sub_candidates[0] );
		}
		return array(); // rong (khong tim thay gi) HOAC nhieu thu muc con deu co html — mo ho, khong tu doan.
	}

	/**
	 * index.html/index.htm (neu co trong danh sach) LUON dung DAU — day la trang duoc coi la "trang
	 * chu" cua lan import (nhan $as_front_page/$custom_title, xem build_manifest_and_validate()). Cac
	 * file con lai sap theo TEN (khong phai thu tu glob() tra ve — khac nhau giua he dieu hanh/
	 * filesystem, ket qua se KHONG on dinh giua 2 lan import cung 1 zip neu dua vao thu tu do).
	 */
	private function order_html_files( array $files ) {
		usort( $files, function ( $a, $b ) {
			$a_is_index = in_array( strtolower( basename( $a ) ), array( 'index.html', 'index.htm' ), true );
			$b_is_index = in_array( strtolower( basename( $b ) ), array( 'index.html', 'index.htm' ), true );
			if ( $a_is_index !== $b_is_index ) {
				return $a_is_index ? -1 : 1;
			}
			return strcasecmp( basename( $a ), basename( $b ) );
		} );
		return $files;
	}

	/** @return string|\WP_Error Duong dan 1 thu muc rong moi tao trong uploads/html-deploy-studio/imports/, hoac WP_Error neu khong tao duoc. */
	private function make_extract_dir() {
		$upload_dir = wp_upload_dir();
		$base_dir   = trailingslashit( $upload_dir['basedir'] ) . 'html-deploy-studio/imports';
		wp_mkdir_p( $base_dir );
		// File index.html rong chan liet ke thu muc; plugin khong ghi file PHP nao vao uploads/.
		if ( ! file_exists( trailingslashit( dirname( $base_dir ) ) . 'index.html' ) ) {
			file_put_contents( trailingslashit( dirname( $base_dir ) ) . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- file rong chan liet ke thu muc, trong uploads/ cua plugin.
		}
		if ( ! file_exists( trailingslashit( $base_dir ) . '.htaccess' ) ) {
			file_put_contents( trailingslashit( $base_dir ) . '.htaccess', "# HTML Deploy Studio — chan truy cap truc tiep qua URL.\n"
				. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" );
		}

		$import_id   = gmdate( 'Ymd-His' ) . '-' . wp_generate_password( 6, false, false );
		$extract_dir = trailingslashit( $base_dir ) . $import_id;
		if ( ! wp_mkdir_p( $extract_dir ) ) {
			return new \WP_Error( 'wpds_mkdir_failed', 'Không tạo được thư mục xử lý trên server (kiểm tra quyền ghi uploads/).' );
		}
		return $extract_dir;
	}

	/** Xoa de quy 1 thu muc tam — dung khi phai huy giua chung (zip bomb, ghi loi). */
	private function rrmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $items as $item ) {
			if ( $item->isDir() ) {
				rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- thu muc tam cua chinh plugin trong uploads/, khong phai file core/theme/plugin can WP_Filesystem.
			} else {
				wp_delete_file( $item->getPathname() );
			}
		}
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- xem tren.
	}

	private function fail( array $errors, $extract_dir = null ) {
		return array(
			'success'     => false,
			'errors'      => $errors,
			'warnings'    => array(),
			'extract_dir' => $extract_dir,
			'manifest'    => null,
			'source'      => 'html',
		);
	}
}
