<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dieu phoi toan bo qua trinh deploy: sideload anh -> voi TUNG trang trong manifest, bien dich
 * noi dung thanh recipe JSON (page.json, xem Page_Recipe) va copy asset tinh vao thu muc version moi
 * cua trang do (uploads/html-deploy-studio/) -> tao/cap nhat post + gan seed meta -> don dep phien
 * ban cu vuot quota CUA TRANG DO -> ghi log vao bang wp_wpds_deploys.
 *
 * Deploy 1 trang la thao tac hoan toan CUC BO cho trang do: khong dong cham gi den theme/trang khac
 * cua site (xem class-render-compiler.php + class-page-renderer.php + class-front-renderer.php).
 *
 * An toan deploy: moi lan deploy ghi vao MOT THU MUC VERSION MOI (Version_Manager::generate_version()
 * dam bao chua ton tai) — khong bao gio ghi de len thu muc version dang duoc trang hien thi. Trang
 * chi tro toi version moi (postmeta _wpds_render_version) SAU KHI bien dich xong that; neu bien dich
 * loi giua chung thi thu muc do bi xoa, noi dung dang hien thi that tren site khong bi anh huong.
 */
class Deploy_Engine {

	/**
	 * $deploy_mode/$deploy_options/$deploy_option_config: luu vao cot deploy_mode/deploy_options_json/
	 * deploy_option_config_json cua {prefix}wpds_deploys ben duoi, VA truyen tiep vao
	 * Render_Compiler::generate_page() de section co type khop 1 Deploy Option DA CHON duoc bien
	 * dich thanh shortcode dong (xem Render_Compiler::render_dynamic_section()/render_swap_section(),
	 * Deploy_Options::SECTION_TYPE_TO_OPTION) — khong chon gi (deploy_options rong) thi ket qua
	 * bien dich/render giong HOAN TOAN nhu khong truyen gi ("HTML First, Dynamic Optional").
	 */
	public function deploy( array $manifest, $extract_dir, $author_id, $deploy_mode = 'landing_page', array $deploy_options = array(), array $deploy_option_config = array() ) {
		$start_time = microtime( true );
		$warnings   = array();

		$this->ensure_storage_dirs();

		// 1) Sideload anh vao Media Library TRUOC khi bien dich — Render_Compiler can URL that su
		// nay de ghi vao template, khong the sinh template roi sideload sau. Dung chung cho TAT CA
		// trang trong manifest (thuc te hien tai luon dung 1 trang, xem Html_Import_Engine).
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$image_map   = array();
		$image_count = 0;
		if ( ! empty( $manifest['assets']['images'] ) ) {
			foreach ( $manifest['assets']['images'] as $img ) {
				$rel  = ltrim( $img['path'], '/' );
				$full = trailingslashit( $extract_dir ) . $rel;
				if ( ! file_exists( $full ) ) {
					$warnings[] = "Ảnh \"{$rel}\" không tồn tại, bỏ qua.";
					continue;
				}
				$attachment_id = $this->sideload_image( $full, isset( $img['alt'] ) ? $img['alt'] : '' );
				if ( is_wp_error( $attachment_id ) ) {
					$wpds_warn = "Sideload ảnh \"{$rel}\" thất bại: " . $attachment_id->get_error_message();
					// WordPress core KHONG cho tai len .svg o bat ky ban nao (co chu dich: SVG la XML, co the
					// nhung <script>/onload=... chay duoc). media_handle_sideload() -> wp_check_filetype_and_ext()
					// doi chieu voi get_allowed_mime_types(). Nhan dien qua DUOI FILE (dang tin cay hon parse
					// chuoi loi — thong diep loi doi theo ngon ngu site). Plugin KHONG tu mo khoa bang filter
					// upload_mimes: mo lai dung lo hong core co tinh chan.
					if ( strtolower( pathinfo( $rel, PATHINFO_EXTENSION ) ) === 'svg' ) {
						$wpds_warn .= ' — WordPress mặc định KHÔNG cho phép tải lên định dạng .svg (chủ đích bảo mật: SVG có thể chứa mã script ẩn). Ảnh này được bỏ qua; nếu cần dùng SVG, hãy dùng ảnh PNG/WebP hoặc cài một plugin chuyên hỗ trợ tải SVG an toàn rồi deploy lại trang.';
					}
					$warnings[] = $wpds_warn;
					continue;
				}
				$image_map[ $rel ] = wp_get_attachment_url( $attachment_id );
				$image_count++;
			}
		}

		$render_compiler = new Render_Compiler();
		$page_id_by_key  = array();
		$deploy_ids      = array();
		$all_errors      = array();

		foreach ( $manifest['pages'] as $page ) {
			// Rieng cho TUNG trang — KHONG dung $start_time chung (moi trang 1 deploy_id/DB row
			// rieng, duration_ms cua row do phai la thoi gian xu ly DUNG trang do, khong cong don
			// thoi gian cac trang xu ly TRUOC no trong cung 1 lan goi deploy() — bug that da gap
			// khi manifest co nhieu hon 1 trang).
			$page_start_time = microtime( true );
			$page_key        = $page['source_key'];
			$version         = Version_Manager::generate_version( $page_key );

			$deploy_id    = DB::insert( array(
				'version'                   => $version,
				'status'                    => 'pending',
				'author_id'                 => (int) $author_id,
				'page_key'                  => $page_key,
				'deploy_mode'               => $deploy_mode,
				'deploy_options_json'       => wp_json_encode( $deploy_options ),
				'deploy_option_config_json' => wp_json_encode( $deploy_option_config ),
				'manifest_json'             => wp_json_encode( $manifest ),
				'created_at'                => current_time( 'mysql' ),
			) );
			$deploy_ids[] = $deploy_id;

			// 2) Bien dich thang vao thu muc version MOI (chua ton tai, chua trang nao tro toi).
			$paths = Version_Manager::version_dir_paths( $page_key, $version );
			wp_mkdir_p( $paths['render'] );
			wp_mkdir_p( $paths['assets'] );

			$render_compiler->generate_page( $manifest, $page, $extract_dir, $paths['render'], $paths['assets'], $page_key, $version, $image_map, $deploy_options, $deploy_option_config );
			$gen_errors = $render_compiler->get_errors();

			if ( ! empty( $gen_errors ) ) {
				$this->discard_version_dirs( $paths );
				$all_errors = array_merge( $all_errors, $gen_errors );
				DB::update( $deploy_id, array(
					'status'      => 'failed',
					'errors_json' => wp_json_encode( $gen_errors ),
					'duration_ms' => (int) round( ( microtime( true ) - $page_start_time ) * 1000 ),
				) );
				continue;
			}

			// 3) Bien dich tren dia da xac nhan OK — GIO moi tao/cap nhat post. Tai su dung page CU
			// (khop theo _wpds_page_key) neu source_key nay da tung deploy truoc do, thay vi tao page
			// TRUNG MOI LAN redeploy — post ID giu nguyen nen giu duoc lich su comment/attachment, VA
			// quan trong hon: giu nguyen noi dung admin da tu sua qua man hinh Content Editor (Meta_Boxes)
			// thay vi de seed cua lan deploy nay ghi de mat.
			$existing_ids = get_posts( array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'meta_key'       => '_wpds_page_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, tra 1 post duy nhat theo page_key de tai su dung page cu khi redeploy.
				'meta_value'     => $page_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			) );

			if ( ! empty( $existing_ids ) ) {
				$post_id = (int) $existing_ids[0];
				// KHONG ep post_status='publish' o day — trang REUSE co the da bi admin chu dong
				// chuyen sang draft/private (dang sua lai noi dung, tam an bot...) qua man hinh WP
				// binh thuong; 1 redeploy KHONG lien quan (vd sua trang khac trong cung manifest)
				// khong duoc am tham cong khai lai 1 trang admin co y giau di. Giu nguyen status hien tai.
				$updated = wp_update_post( array(
					'ID'         => $post_id,
					'post_title' => $page['title'],
					'post_name'  => $page['slug'],
				), true );
				if ( is_wp_error( $updated ) ) {
					$warnings[] = "Không cập nhật được trang \"{$page['title']}\": " . $updated->get_error_message();
					$this->discard_version_dirs( $paths );
					DB::update( $deploy_id, array( 'status' => 'failed', 'errors_json' => wp_json_encode( array( $updated->get_error_message() ) ), 'duration_ms' => (int) round( ( microtime( true ) - $page_start_time ) * 1000 ) ) );
					continue;
				}
			} else {
				$post_id = wp_insert_post( array(
					'post_title'  => $page['title'],
					'post_name'   => $page['slug'],
					'post_status' => 'publish',
					'post_type'   => 'page',
				), true );

				if ( is_wp_error( $post_id ) ) {
					$warnings[] = "Không tạo được trang \"{$page['title']}\": " . $post_id->get_error_message();
					$this->discard_version_dirs( $paths );
					DB::update( $deploy_id, array( 'status' => 'failed', 'errors_json' => wp_json_encode( array( $post_id->get_error_message() ) ), 'duration_ms' => (int) round( ( microtime( true ) - $page_start_time ) * 1000 ) ) );
					continue;
				}
				update_post_meta( $post_id, '_wpds_page_key', $page_key );
			}

			$page_id_by_key[ $page_key ] = $post_id;

			update_post_meta( $post_id, '_wpds_managed', '1' );
			update_post_meta( $post_id, '_wpds_source_path', isset( $page['html_file'] ) ? $page['html_file'] : '' );
			update_post_meta( $post_id, '_wpds_deploy_id', $deploy_id );
			update_post_meta( $post_id, '_wpds_render_version', $version );

			$field_schema = $render_compiler->field_schema;
			update_post_meta( $post_id, '_wpds_field_schema', wp_slash( wp_json_encode( $field_schema ) ) );

			// add_post_meta(..., $unique = true): CHI ghi neu key nay CHUA co — lan deploy dau
			// tien seed gia tri tinh trich xuat tu HTML, cac lan redeploy sau (cung page_key) se
			// KHONG ghi de gia tri admin da tung sua qua Meta_Boxes. Field/section MOI xuat hien o
			// ban manifest nay (chua tung co key do) van duoc seed binh thuong.
			// ===== CHOT AN NINH SO 2: LAM SACH SEED TRUOC KHI GHI =====
			//
			// $seed_meta la HTML NGUYEN VAN cat ra tu file nguoi dung tai len
			// (Render_Compiler::extract_field_value() chup innerHTML khong loc gi). Truoc day no di
			// thang vao post-meta, roi Field_REST_Controller tra ra nguyen trang, va
			// wpds-canvas-editor.js gan bang `box.innerHTML = html` NGAY TREN DOM CHINH CUA WP-ADMIN.
			//
			// Nghia la 1 file HTML chua `<p>Xin chao <img src=x onerror="..."></p>` se chay ma trong
			// PHIEN DANG NHAP CUA ADMIN, ngay khi admin mo tab "Sửa nội dung" — du chua bam gi. Tao
			// user Administrator moi la mot lenh fetch(). `<iframe sandbox>` KHONG cuu duoc vi day
			// khong phai iframe, day la document chinh cua wp-admin.
			//
			// Dung CHUNG Meta_Boxes::sanitize_value() voi duong ghi cua nguoi dung — hai duong vao
			// cung 1 o du lieu ma lam sach khac nhau la mam mong lo hong.
			$type_by_meta_key = array();
			foreach ( $field_schema as $schema_field ) {
				if ( ! empty( $schema_field['meta_key'] ) ) {
					$type_by_meta_key[ $schema_field['meta_key'] ] = isset( $schema_field['type'] ) ? $schema_field['type'] : 'text';
					if ( ! empty( $schema_field['repeater_item_fields'] ) ) {
						foreach ( $schema_field['repeater_item_fields'] as $sub ) {
							if ( ! empty( $sub['field_key'] ) ) {
								$type_by_meta_key[ $schema_field['meta_key'] . '::' . $sub['field_key'] ] = isset( $sub['type'] ) ? $sub['type'] : 'text';
							}
						}
					}
				}
			}

			$seed_meta = $render_compiler->seed_meta;
			foreach ( $seed_meta as $meta_key => $meta_val ) {
				$type = isset( $type_by_meta_key[ $meta_key ] ) ? $type_by_meta_key[ $meta_key ] : 'text';
				if ( is_array( $meta_val ) ) {
					// Repeater: mang cac dong, moi dong la [ field_key => gia tri ] — lam sach TUNG O
					// theo dung kieu cua no, khong ep ca mang thanh chuoi (sanitize_value() tra '' cho
					// moi thu khong-scalar, dung thang se XOA SACH du lieu repeater).
					foreach ( $meta_val as $row_i => $row ) {
						if ( ! is_array( $row ) ) {
							unset( $meta_val[ $row_i ] );
							continue;
						}
						foreach ( $row as $sub_key => $sub_val ) {
							$sub_type = isset( $type_by_meta_key[ $meta_key . '::' . $sub_key ] ) ? $type_by_meta_key[ $meta_key . '::' . $sub_key ] : 'text';
							$meta_val[ $row_i ][ $sub_key ] = Meta_Boxes::sanitize_value( $sub_val, $sub_type );
						}
					}
				} else {
					$meta_val = Meta_Boxes::sanitize_value( $meta_val, $type );
				}
				add_post_meta( $post_id, '_wpds_' . $meta_key, $meta_val, true );
			}

			if ( ! empty( $page['seo'] ) && is_array( $page['seo'] ) ) {
				foreach ( array( 'title', 'description', 'og_title', 'og_description', 'canonical', 'robots' ) as $seo_key ) {
					if ( ! empty( $page['seo'][ $seo_key ] ) ) {
						add_post_meta( $post_id, '_wpds_seo_' . $seo_key, $page['seo'][ $seo_key ], true );
					}
				}
			}

			// Danh sach duong dan asset TUONG DOI (khong phai URL tuyet doi — doi domain/https
			// khong lam hong) de Front_Renderer::enqueue_page_assets() doc lai va wp_enqueue_style()/
			// wp_enqueue_script() dung luc render, xem wpds_asset_url().
			update_post_meta( $post_id, '_wpds_assets', wp_slash( wp_json_encode( array(
				'css' => isset( $manifest['assets']['css'] ) ? wp_list_pluck( $manifest['assets']['css'], 'path' ) : array(),
				'js'  => isset( $manifest['assets']['js'] ) ? wp_list_pluck( $manifest['assets']['js'], 'path' ) : array(),
			) ) ) );

			// Danh sach field cua tung form phat hien duoc (Region_Classifier, manifest['forms'][]) —
			// dung boi Shortcode_Engine::render_contact() de biet render dung field gi (thay cho
			// name/email/message co dinh) — key theo DUNG section_key cua form do.
			if ( ! empty( $manifest['forms'] ) && is_array( $manifest['forms'] ) ) {
				$forms_schema = array();
				foreach ( $manifest['forms'] as $form ) {
					if ( ! empty( $form['source_key'] ) ) {
						$forms_schema[ $form['source_key'] ] = isset( $form['fields'] ) ? $form['fields'] : array();
					}
				}
				update_post_meta( $post_id, '_wpds_forms_schema', wp_slash( wp_json_encode( $forms_schema ) ) );
			}

			if ( $page['template'] === 'front-page' ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $post_id );
			}
			// Khong con file page-{slug}.php nao de tro toi nua (Front_Renderer tu quyet dinh render
			// qua template_include dua vao _wpds_managed, khong doc _wp_page_template) — 'default'
			// la quy uoc chuan cua WordPress cho "khong chon template rieng", giu dropdown Page
			// Attributes trung thuc thay vi tro toi 1 file khong con ton tai.
			update_post_meta( $post_id, '_wp_page_template', 'default' );

			// 5) Don dep cac phien ban cu vuot qua so luong giu lai CUA DUNG TRANG NAY — CHAY SAU
			// khi version moi da o dung vi tri, luon giu version vua deploy bat ke cu den dau.
			Version_Manager::cleanup_old_versions( $page_key, $deploy_id );

			DB::update( $deploy_id, array(
				'status'        => 'success',
				'counts_json'   => wp_json_encode( array(
					'images' => $image_count,
					'css'    => isset( $manifest['assets']['css'] ) ? count( $manifest['assets']['css'] ) : 0,
					'js'     => isset( $manifest['assets']['js'] ) ? count( $manifest['assets']['js'] ) : 0,
					'fonts'  => isset( $manifest['assets']['fonts'] ) ? count( $manifest['assets']['fonts'] ) : 0,
				) ),
				'warnings_json' => wp_json_encode( $warnings ),
				'duration_ms'   => (int) round( ( microtime( true ) - $page_start_time ) * 1000 ),
			) );
		}

		// Resolve only after every successful page exists; retain original field values for editing.
		Page_Link_Resolver::reset_cache();

		$duration_ms    = (int) round( ( microtime( true ) - $start_time ) * 1000 );
		$last_deploy_id = ! empty( $deploy_ids ) ? end( $deploy_ids ) : 0;

		// success = CO IT NHAT 1 trang deploy thanh cong (khong phai "khong trang nao loi") — 1
		// manifest nhieu trang, 1 trang loi khong duoc phep bao "That bai" trong khi trang khac da
		// thuc su len live (co post, co DB row status=success, dang duoc Front_Renderer phuc vu) —
		// bug that da gap va sua: aggregation cu coi CA LAN DEPLOY la that bai chi vi 1 trang loi,
		// che mat thong tin cac trang khac da thanh cong. $errors LUON co mat khi $all_errors khong
		// rong, BAT KE success hay khong, de nguoi goi (Plugin::handle_deploy_submit()) khong bao
		// gio mat dau vet loi cua trang that bai chi vi trang khac cung lan deploy thanh cong.
		$success = ! empty( $page_id_by_key );

		$result = array(
			'success'         => $success,
			'deploy_id'       => $last_deploy_id,
			'duration_ms'     => $duration_ms,
			'counts'          => array( 'pages' => count( $page_id_by_key ), 'images' => $image_count ),
			'warnings'        => $warnings,
			// page_key => post_id cua tung trang deploy thanh cong — nguoi goi dung de dung link
			// "Xem trang" ngay sau khi deploy (xem Plugin::handle_deploy_submit()), khong phai tu
			// query lai DB them lan nua chi de lay post_id.
			'page_id_by_key'  => $page_id_by_key,
		);
		if ( ! empty( $all_errors ) ) {
			$result['errors'] = $all_errors;
		} elseif ( ! $success ) {
			$result['errors'] = array( 'Không có trang nào được deploy — kiểm tra lại manifest.' );
		}

		return $result;
	}

	/**
	 * Tao 2 thu muc goc (idempotent, giong het pattern Import_Engine/Html_Import_Engine da dung
	 * cho uploads/html-deploy-studio/imports/) — versions/ (recipe JSON, chi doc noi bo, chan hoan
	 * toan qua HTTP) va deployed/ (asset tinh, PHAI phuc vu duoc qua URL nen KHONG dat rule Deny).
	 * File index.html rong chan liet ke thu muc; plugin khong ghi file PHP nao vao uploads/.
	 */
	private function ensure_storage_dirs() {
		$render_base = Version_Manager::render_base_dir();
		$assets_base = Version_Manager::assets_base_dir();
		wp_mkdir_p( $render_base );
		wp_mkdir_p( $assets_base );

		if ( ! file_exists( trailingslashit( $render_base ) . 'index.html' ) ) {
			file_put_contents( trailingslashit( $render_base ) . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- file rong chan liet ke thu muc, trong uploads/ cua plugin.
		}
		if ( ! file_exists( trailingslashit( $render_base ) . '.htaccess' ) ) {
			file_put_contents( trailingslashit( $render_base ) . '.htaccess', "# HTML Deploy Studio — chan truy cap truc tiep qua URL.\n" // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- rule chan truy cap, trong uploads/ cua plugin.
				. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" );
		}
		if ( ! file_exists( trailingslashit( $assets_base ) . 'index.html' ) ) {
			file_put_contents( trailingslashit( $assets_base ) . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- xem tren.
		}
	}

	/**
	 * Xoa thu muc render/ + assets/ cua 1 version vua tao dang do (loi giua chung) va thu muc cha
	 * {page_key}/{version}/ neu da rong — @rmdir() im lang bo qua neu con gi khac ben trong.
	 */
	private function discard_version_dirs( array $paths ) {
		$this->rrmdir( $paths['render'] );
		$this->rrmdir( $paths['assets'] );
		@rmdir( dirname( $paths['render'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors -- don thu muc rong cua chinh plugin trong uploads/, khong can WP_Filesystem cho thao tac cuc bo nay.
		@rmdir( dirname( $paths['assets'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors -- xem tren.
	}

	/**
	 * Sideload 1 file anh da co san tren dia (khong phai URL ngoai) vao Media Library, dung
	 * dung ham loi cua WordPress (khong tu viet lai logic tao thumbnail/attachment).
	 */
	private function sideload_image( $file_path, $alt_text = '' ) {
		$file_array = array(
			'name'     => basename( $file_path ),
			'tmp_name' => $file_path,
		);

		// media_handle_sideload() von danh cho $_FILES thuc su (se unlink tmp_name sau khi xong) —
		// copy ra 1 file tam de khong lam mat file goc trong thu muc import (co the con can doi
		// chieu lai neu deploy that bai giua chung).
		$tmp = wp_tempnam( basename( $file_path ) );
		copy( $file_path, $tmp );
		$file_array['tmp_name'] = $tmp;

		$attachment_id = media_handle_sideload( $file_array, 0 );

		if ( ! is_wp_error( $attachment_id ) && $alt_text !== '' ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
		}

		return $attachment_id;
	}

	/**
	 * Xoa de quy 1 thu muc — PHP khong co ham dung san cho viec nay. Dung truc tiep rmdir()/
	 * wp_delete_file() (khong qua WP_Filesystem) vi day LUON la thu muc/file cua chinh plugin
	 * trong wp-content/uploads/html-deploy-studio/ (thu muc version dang do, khong phai file core/theme/plugin can
	 * WP_Filesystem truu tuong hoa qua nhieu phuong thuc host) — goi lai nhieu lan (moi lan deploy)
	 * nen can nhanh, tranh chi phi khoi tao WP_Filesystem() (co the hoi thong tin FTP tren 1 so host).
	 */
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
				rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- xem docblock ham.
			} else {
				wp_delete_file( $item->getPathname() );
			}
		}
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- xem docblock ham.
	}
}
