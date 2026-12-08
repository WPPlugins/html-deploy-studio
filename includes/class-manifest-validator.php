<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kiem tra manifest.json theo dung hop dong trong schema/manifest.schema.json.
 *
 * Nguyen tac: gom TOAN BO loi trong 1 lan chay roi tra ve mot the, KHONG dung o loi dau tien —
 * nguoi dung phai thay het nhung gi thieu/sai ngay lan kiem tra dau, khong phai sua-chay-sua-chay
 * tung loi mot (yeu cau ro trong spec: "Neu thieu file phai bao loi ro rang").
 *
 * validate() nhan them $extract_dir de doi chieu moi duong dan asset khai bao trong manifest voi
 * file THAT SU co trong zip da giai nen — day la buoc quan trong nhat, thieu no thi Deploy Engine
 * se fatal error giua chung khi cop file khong ton tai thay vi bao loi ro rang tu dau.
 */
class Manifest_Validator {

	const SUPPORTED_VERSION = '1.0';

	/** @var string[] */
	private $errors = array();

	/** @var string[] */
	private $warnings = array();

	private $extract_dir;

	/**
	 * @param array  $manifest    Manifest da json_decode (assoc = true).
	 * @param string $extract_dir Thu muc goc da giai nen landing.zip (de doi chieu asset paths).
	 * @return array { valid: bool, errors: string[], warnings: string[] }
	 */
	public function validate( $manifest, $extract_dir ) {
		$this->errors      = array();
		$this->warnings    = array();
		$this->extract_dir = untrailingslashit( $extract_dir );

		if ( ! is_array( $manifest ) ) {
			$this->errors[] = 'manifest.json không đọc được (không phải JSON hợp lệ hoặc rỗng).';
			return $this->result();
		}

		$this->check_required_top_level( $manifest );
		$this->check_version( $manifest );
		$this->check_site( $manifest );

		$page_keys    = $this->check_pages( $manifest );
		$section_keys = $this->check_sections( $manifest, $page_keys );
		$this->check_menu( $manifest, $page_keys, $section_keys );
		$this->check_forms( $manifest );
		$this->check_assets( $manifest );
		$this->check_html_markers( $manifest );

		return $this->result();
	}

	/**
	 * Doi chieu manifest voi CHINH HTML that su: moi section ma 1 trang khai bao trong
	 * page.sections[] phai co 1 phan tu [data-wpds-section="key"] trong dung file html_file
	 * cua trang do — day la buoc kiem tra quan trong nhat cua kien truc "manifest la hop dong
	 * cung", neu bo qua thi Render_Compiler se cat section rong ma khong ai biet tai sao.
	 */
	private function check_html_markers( $manifest ) {
		if ( empty( $manifest['pages'] ) || ! is_array( $manifest['pages'] ) ) {
			return;
		}
		foreach ( $manifest['pages'] as $page ) {
			if ( empty( $page['html_file'] ) || empty( $page['sections'] ) || ! is_array( $page['sections'] ) ) {
				continue;
			}
			$full = $this->extract_dir . '/' . ltrim( $page['html_file'], '/' );
			if ( ! file_exists( $full ) ) {
				continue; // da bao loi o check_pages() roi, khong lap lai.
			}

			$dom = Html_Utils::load( file_get_contents( $full ) );
			if ( ! $dom ) {
				$this->errors[] = "Không parse được HTML \"{$page['html_file']}\" (file rỗng hoặc lỗi nghiêm trọng).";
				continue;
			}
			$xpath = new \DOMXPath( $dom );
			$label = isset( $page['source_key'] ) ? $page['source_key'] : $page['html_file'];

			foreach ( $page['sections'] as $sec_key ) {
				$nodes = $xpath->query( '//*[@data-wpds-section="' . $sec_key . '"]' );
				if ( ! $nodes || $nodes->length === 0 ) {
					$this->errors[] = "Trang \"{$label}\": không tìm thấy phần tử data-wpds-section=\"{$sec_key}\" trong \"{$page['html_file']}\" (section khai báo trong manifest nhưng không có trong HTML).";
				} elseif ( $nodes->length > 1 ) {
					$this->warnings[] = "Trang \"{$label}\": có {$nodes->length} phần tử cùng data-wpds-section=\"{$sec_key}\" — Engine sẽ chỉ lấy phần tử đầu tiên.";
				}
			}

			// Doi chieu MOI editable_field (khong rieng repeater) voi data-wpds-field that su trong
			// HTML — thieu field nao la Render_Compiler se am tham bo qua field do (seed rong),
			// nen phai bao loi ro ngay tu buoc validate, dung de den luc xem site moi phat hien.
			//
			// $page['_sections']: uu tien doc ban RIENG cua trang nay neu co (xem cung 1 ghi chu chi
			// tiet tai Render_Compiler::generate_page_template() — trang khac trong CUNG 1 manifest
			// nhieu-trang co the trung ten section vd "main", ban $manifest['sections'] dung chung se
			// bi trang sau de len trang truoc). Manifest 1-trang (tu truoc gio) khong co key nay, roi
			// ve dung $manifest['sections'] nhu cu — KHONG doi hanh vi gi.
			foreach ( $page['sections'] as $sec_key ) {
				$section_def = isset( $page['_sections'][ $sec_key ] )
					? $page['_sections'][ $sec_key ]
					: ( isset( $manifest['sections'][ $sec_key ] ) ? $manifest['sections'][ $sec_key ] : null );
				if ( ! is_array( $section_def ) || empty( $section_def['editable_fields'] ) ) {
					continue;
				}
				$section_node = $xpath->query( '//*[@data-wpds-section="' . $sec_key . '"]' )->item( 0 );
				if ( ! $section_node ) {
					continue; // da bao loi thieu section o tren.
				}

				foreach ( $section_def['editable_fields'] as $field ) {
					if ( empty( $field['field_key'] ) ) {
						continue;
					}
					$field_node = $xpath->query( './/*[@data-wpds-field="' . $field['field_key'] . '"]', $section_node )->item( 0 );
					if ( ! $field_node ) {
						$this->errors[] = "Section \"{$sec_key}\": field \"{$field['field_key']}\" khai báo trong manifest nhưng không tìm thấy data-wpds-field=\"{$field['field_key']}\" trong HTML.";
						continue;
					}
					if ( empty( $field['type'] ) || $field['type'] !== 'repeater' ) {
						continue;
					}
					$items = $xpath->query( './/*[@data-wpds-repeater-item]', $field_node );
					if ( ! $items || $items->length === 0 ) {
						$this->warnings[] = "Section \"{$sec_key}\", field \"{$field['field_key']}\": không có phần tử data-wpds-repeater-item nào bên trong — repeater sẽ được deploy rỗng.";
					}
				}
			}
		}
	}

	private function result() {
		return array(
			'valid'    => empty( $this->errors ),
			'errors'   => $this->errors,
			'warnings' => $this->warnings,
		);
	}

	private function check_required_top_level( $manifest ) {
		foreach ( array( 'manifest_version', 'generator', 'site', 'pages', 'sections', 'assets' ) as $key ) {
			if ( ! array_key_exists( $key, $manifest ) ) {
				$this->errors[] = "Thiếu field bắt buộc cấp cao nhất trong manifest.json: \"{$key}\".";
			}
		}
	}

	private function check_version( $manifest ) {
		if ( empty( $manifest['manifest_version'] ) ) {
			return;
		}
		if ( (string) $manifest['manifest_version'] !== self::SUPPORTED_VERSION ) {
			$this->errors[] = sprintf(
				'manifest_version "%s" không được hỗ trợ — Engine hiện chỉ đọc được version "%s".',
				esc_html( $manifest['manifest_version'] ),
				self::SUPPORTED_VERSION
			);
		}
	}

	private function check_site( $manifest ) {
		if ( empty( $manifest['site'] ) || ! is_array( $manifest['site'] ) ) {
			return;
		}
		foreach ( array( 'title', 'language' ) as $key ) {
			if ( empty( $manifest['site'][ $key ] ) ) {
				$this->errors[] = "site.{$key} bị thiếu hoặc rỗng.";
			}
		}
		foreach ( array( 'favicon', 'logo', 'og_image' ) as $key ) {
			if ( ! empty( $manifest['site'][ $key ] ) ) {
				$this->assert_asset_file_exists( $manifest['site'][ $key ], "site.{$key}" );
			}
		}
	}

	/**
	 * @return string[] Danh sach source_key hop le cua tat ca pages.
	 */
	private function check_pages( $manifest ) {
		$keys = array();
		if ( empty( $manifest['pages'] ) || ! is_array( $manifest['pages'] ) ) {
			$this->errors[] = 'manifest.pages phải là 1 mảng và có ít nhất 1 trang.';
			return $keys;
		}

		$seen_slugs       = array();
		$seen_source_keys = array();
		foreach ( $manifest['pages'] as $i => $page ) {
			$label = isset( $page['source_key'] ) ? $page['source_key'] : "pages[{$i}]";

			foreach ( array( 'source_key', 'title', 'slug', 'template', 'html_file', 'sections' ) as $field ) {
				if ( empty( $page[ $field ] ) && ( $field !== 'sections' || ! isset( $page[ $field ] ) ) ) {
					$this->errors[] = "Trang \"{$label}\" thiếu field \"{$field}\".";
				}
			}

			if ( ! empty( $page['template'] ) && ! in_array( $page['template'], array( 'front-page', 'page' ), true ) ) {
				$this->errors[] = "Trang \"{$label}\" có template không hợp lệ: \"{$page['template']}\" (chỉ nhận front-page|page).";
			}

			if ( ! empty( $page['html_file'] ) ) {
				$this->assert_asset_file_exists( $page['html_file'], "Trang \"{$label}\" (html_file)" );
			}

			if ( ! empty( $page['slug'] ) ) {
				if ( isset( $seen_slugs[ $page['slug'] ] ) ) {
					$this->errors[] = "Slug \"{$page['slug']}\" bị trùng giữa nhiều trang.";
				}
				$seen_slugs[ $page['slug'] ] = true;
			}

			if ( ! empty( $page['sections'] ) && ! is_array( $page['sections'] ) ) {
				$this->errors[] = "Trang \"{$label}\": field sections phải là 1 mảng danh sách source_key.";
			}

			if ( ! empty( $page['source_key'] ) ) {
				// source_key la khoa duy nhat Deploy_Engine dung de doi chieu page GIUA CAC LAN
				// DEPLOY (_wpds_page_key, xem Deploy_Engine::deploy() buoc 5) — VA trong CUNG 1 lan
				// deploy de gan sections/menu dung trang. Trung source_key giua 2 page trong CUNG
				// manifest se khien Deploy_Engine ghi de page nay len page kia giua chung 1 lan
				// deploy (get_posts() tim thay chinh page vua insert o buoc truoc do), am tham mat
				// noi dung 1 trong 2 — phai chan tu buoc validate, khong de Deploy_Engine tu xu ly.
				if ( isset( $seen_source_keys[ $page['source_key'] ] ) ) {
					$this->errors[] = "source_key \"{$page['source_key']}\" bị trùng giữa nhiều trang.";
				}
				$seen_source_keys[ $page['source_key'] ] = true;
				$keys[] = $page['source_key'];
			}
		}

		return $keys;
	}

	/**
	 * @return string[] Danh sach source_key hop le cua tat ca sections.
	 */
	private function check_sections( $manifest, $page_keys ) {
		$section_keys = array();
		if ( empty( $manifest['sections'] ) || ! is_array( $manifest['sections'] ) ) {
			$this->errors[] = 'manifest.sections phải là 1 object (dictionary theo source_key).';
			return $section_keys;
		}

		$valid_types = array(
			'header', 'hero', 'about', 'services', 'pricing', 'faq', 'cta', 'contact',
			'footer', 'gallery', 'team', 'portfolio', 'testimonials', 'statistics',
			'timeline', 'clients', 'blog', 'video', 'popup', 'newsletter', 'map', 'custom',
			'products', // them cho Region_Classifier/Deploy_Options (WooCommerce) — xem class-region-classifier.php.
		);

		foreach ( $manifest['sections'] as $key => $section ) {
			$section_keys[] = $key;

			if ( empty( $section['type'] ) ) {
				$this->errors[] = "Section \"{$key}\" thiếu field \"type\".";
			} elseif ( ! in_array( $section['type'], $valid_types, true ) ) {
				$this->errors[] = "Section \"{$key}\" có type không hợp lệ: \"{$section['type']}\".";
			}

			if ( ! isset( $section['editable_fields'] ) || ! is_array( $section['editable_fields'] ) ) {
				$this->errors[] = "Section \"{$key}\" thiếu field \"editable_fields\" (có thể để mảng rỗng nếu section không có gì cho khách chỉnh).";
				continue;
			}

			foreach ( $section['editable_fields'] as $fi => $field ) {
				$flabel = isset( $field['field_key'] ) ? $field['field_key'] : "editable_fields[{$fi}]";
				foreach ( array( 'field_key', 'type', 'label' ) as $req ) {
					if ( empty( $field[ $req ] ) ) {
						$this->errors[] = "Section \"{$key}\", field \"{$flabel}\" thiếu \"{$req}\".";
					}
				}
				if ( ! empty( $field['type'] ) && ! in_array( $field['type'], array( 'text', 'richtext', 'image', 'url', 'repeater' ), true ) ) {
					$this->errors[] = "Section \"{$key}\", field \"{$flabel}\" có type không hợp lệ: \"{$field['type']}\".";
				}
				if ( ! empty( $field['type'] ) && $field['type'] === 'repeater' ) {
					if ( empty( $field['repeater_item_fields'] ) || ! is_array( $field['repeater_item_fields'] ) ) {
						$this->errors[] = "Section \"{$key}\", field \"{$flabel}\" là repeater nhưng thiếu \"repeater_item_fields\" — Engine không biết mỗi phần tử lặp có những field con nào.";
					}
				}
			}
		}

		// Đối chiếu: mọi section được page tham chiếu phải thực sự tồn tại trong sections{}.
		if ( ! empty( $manifest['pages'] ) && is_array( $manifest['pages'] ) ) {
			foreach ( $manifest['pages'] as $page ) {
				if ( empty( $page['sections'] ) || ! is_array( $page['sections'] ) ) {
					continue;
				}
				foreach ( $page['sections'] as $sec_key ) {
					if ( ! in_array( $sec_key, $section_keys, true ) ) {
						$plabel = isset( $page['source_key'] ) ? $page['source_key'] : '?';
						$this->errors[] = "Trang \"{$plabel}\" tham chiếu tới section \"{$sec_key}\" nhưng section này không tồn tại trong manifest.sections.";
					}
				}
			}
		}

		return $section_keys;
	}

	private function check_menu( $manifest, $page_keys, $section_keys ) {
		if ( empty( $manifest['menu'] ) ) {
			$this->warnings[] = 'manifest.menu rỗng — sẽ không có menu điều hướng nào được tạo.';
			return;
		}
		$this->check_menu_items( $manifest['menu'], $page_keys, $section_keys );
	}

	private function check_menu_items( $items, $page_keys, $section_keys ) {
		if ( ! is_array( $items ) ) {
			$this->errors[] = 'manifest.menu phải là 1 mảng.';
			return;
		}
		foreach ( $items as $i => $item ) {
			$label = isset( $item['label'] ) ? $item['label'] : "menu[{$i}]";
			foreach ( array( 'source_key', 'label', 'link_type' ) as $req ) {
				if ( empty( $item[ $req ] ) ) {
					$this->errors[] = "Menu item \"{$label}\" thiếu \"{$req}\".";
				}
			}
			if ( ! empty( $item['link_type'] ) ) {
				if ( $item['link_type'] === 'page' && ( empty( $item['target'] ) || ! in_array( $item['target'], $page_keys, true ) ) ) {
					$this->errors[] = "Menu item \"{$label}\" link_type=page nhưng target \"" . ( $item['target'] ?? '' ) . "\" không khớp source_key trang nào.";
				}
				if ( $item['link_type'] === 'anchor' && ! empty( $item['target'] ) ) {
					$anchor_key = ltrim( $item['target'], '#' );
					if ( ! in_array( $anchor_key, $section_keys, true ) ) {
						$this->warnings[] = "Menu item \"{$label}\" trỏ anchor \"#{$anchor_key}\" không khớp section nào (vẫn cho qua, có thể là anchor thủ công).";
					}
				}
			}
			if ( ! empty( $item['children'] ) ) {
				$this->check_menu_items( $item['children'], $page_keys, $section_keys );
			}
		}
	}

	private function check_forms( $manifest ) {
		if ( empty( $manifest['forms'] ) ) {
			return;
		}
		if ( ! is_array( $manifest['forms'] ) ) {
			$this->errors[] = 'manifest.forms phải là 1 mảng.';
			return;
		}
		foreach ( $manifest['forms'] as $form ) {
			$label = isset( $form['source_key'] ) ? $form['source_key'] : '?';
			if ( empty( $form['source_key'] ) ) {
				$this->errors[] = 'Có form thiếu source_key.';
			}
			if ( empty( $form['fields'] ) || ! is_array( $form['fields'] ) ) {
				$this->errors[] = "Form \"{$label}\" thiếu danh sách fields.";
				continue;
			}
			foreach ( $form['fields'] as $field ) {
				if ( empty( $field['name'] ) || empty( $field['type'] ) ) {
					$this->errors[] = "Form \"{$label}\" có field thiếu name/type.";
				}
			}
		}
	}

	private function check_assets( $manifest ) {
		if ( empty( $manifest['assets'] ) || ! is_array( $manifest['assets'] ) ) {
			return;
		}
		foreach ( array( 'css', 'js', 'images', 'fonts' ) as $group ) {
			if ( ! isset( $manifest['assets'][ $group ] ) ) {
				$this->errors[] = "manifest.assets.{$group} bị thiếu (có thể để mảng rỗng nếu không có).";
			}
		}
		foreach ( $manifest['assets'] as $group => $entries ) {
			if ( ! is_array( $entries ) ) {
				continue;
			}
			foreach ( $entries as $entry ) {
				if ( empty( $entry['path'] ) ) {
					$this->errors[] = "Có asset trong nhóm \"{$group}\" thiếu field \"path\".";
					continue;
				}
				$this->assert_asset_file_exists( $entry['path'], "assets.{$group}" );
			}
		}
	}

	private function assert_asset_file_exists( $relative_path, $context ) {
		// Chặn path traversal ngay ở bước kiểm tra tồn tại — không cho "../" đi ra ngoài thư mục
		// đã giải nén (kể cả khi ZipArchive::extractTo() đã lọc phần lớn zip-slip từ trước).
		if ( strpos( $relative_path, '..' ) !== false ) {
			$this->errors[] = "{$context}: đường dẫn \"{$relative_path}\" chứa \"..\" — không hợp lệ.";
			return;
		}
		$full = $this->extract_dir . '/' . ltrim( $relative_path, '/' );
		if ( ! file_exists( $full ) ) {
			$this->errors[] = "{$context}: file khai báo \"{$relative_path}\" không tồn tại trong landing.zip.";
		}
	}
}
