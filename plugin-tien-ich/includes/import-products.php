<?php
/**
 * TTHN3.14 — Nhập sản phẩm từ trang nguồn (xetaibushanoi.vn) vào WooCommerce local bằng WP-CLI.
 *
 * Dùng:
 *   wp tlpi import-products https://xetaibushanoi.vn/danh-muc/xe-tai-van --cat=xe-tai-van --brand=thaco-truck [--status=publish] [--limit=N] [--dry-run]
 *
 * Chạy lại KHÔNG tạo trùng: mỗi SP lưu meta `_tlpi_source_url`, lần sau chỉ cập nhật.
 * Quy tắc lấy dữ liệu (trang chi tiết nguồn):
 *   - Tiêu đề      ← h1[itemprop=name]
 *   - Mô tả ngắn   ← các câu đầu của `.scroll`, gom tới ≥ 250 ký tự rồi dừng ở cuối câu gần nhất
 *   - Mô tả        ← `.scroll` (bỏ mục lục, bỏ style Word, ảnh base64 → Media)
 *   - Thông số     ← div có nền #eeeeee, từng dòng "Nhãn: giá trị" → meta `_tlpi_spec_*` (không có thì để trống)
 *   - Ảnh          ← `.mySwiper .swiper-slide img` của CHÍNH trang đó: ảnh đầu = đại diện, còn lại = gallery
 *   - Giá          ← bỏ trống (nguồn ghi "Liên hệ")
 *
 * @package pl-tien-ich-tungleads
 */

defined( 'ABSPATH' ) || exit;

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	return;
}

/** Tải HTML của 1 URL (chỉ http/https). */
function tlpi_imp_fetch( string $url ): string {
	$res = wp_safe_remote_get( $url, array( 'timeout' => 60 ) );
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		WP_CLI::error( "Không tải được: {$url}" );
	}
	return wp_remote_retrieve_body( $res );
}

/** HTML → DOMDocument (UTF-8). */
function tlpi_imp_dom( string $html ): DOMDocument {
	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
	libxml_clear_errors();
	return $doc;
}

/** Chuẩn hoá khoảng trắng (gồm nbsp). */
function tlpi_imp_clean_text( string $s ): string {
	return trim( preg_replace( '/\s+/u', ' ', str_replace( "\xC2\xA0", ' ', $s ) ) );
}

/** Link SP trong trang danh mục nguồn: `.cars h3 a`. */
function tlpi_imp_product_links( string $category_url ): array {
	$xp    = new DOMXPath( tlpi_imp_dom( tlpi_imp_fetch( $category_url ) ) );
	$links = array();
	foreach ( $xp->query( '//*[contains(@class,"cars")]//h3/a[@href]' ) as $a ) {
		$links[] = $a->getAttribute( 'href' );
	}
	return array_values( array_unique( $links ) );
}

/** Nhãn → key meta, dựa trên tlpi_spec_fields(): so khớp theo nhãn đã bỏ phần ngoặc, viết thường. */
function tlpi_imp_label_key( string $label ): string {
	$norm = static function ( string $s ): string {
		return mb_strtolower( tlpi_imp_clean_text( preg_replace( '/\(.*?\)/u', '', $s ) ) );
	};
	$want = $norm( $label );
	// Nhãn nguồn khác tên trường local nhưng cùng nghĩa.
	$alias = array(
		'kiểu động cơ' => 'engine',
		'tên động cơ'  => 'engine',
	);
	if ( isset( $alias[ $want ] ) ) {
		return $alias[ $want ];
	}
	foreach ( tlpi_spec_fields() as $key => $def ) {
		if ( $norm( $def[0] ) === $want ) {
			return $key;
		}
	}
	return '';
}

/** Khối thông số (nền #eeeeee) → [ key => giá trị ]; dòng không khớp trường nào được ghi vào $unmatched. */
function tlpi_imp_specs( DOMXPath $xp, array &$unmatched ): array {
	$out  = array();
	$node = $xp->query( '//div[contains(translate(@style," ",""),"background:#eeeeee")]' )->item( 0 );
	if ( ! $node ) {
		return $out;
	}
	foreach ( $xp->query( './/br', $node ) as $br ) {
		$br->parentNode->replaceChild( $node->ownerDocument->createTextNode( "\n" ), $br );
	}
	foreach ( explode( "\n", $node->textContent ) as $line ) {
		$line = tlpi_imp_clean_text( $line );
		if ( false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $label, $value ) = array_map( 'tlpi_imp_clean_text', explode( ':', $line, 2 ) );
		if ( '' === $value ) {
			continue; // dòng tiêu đề "Thông số kỹ thuật:"
		}
		$key = tlpi_imp_label_key( $label );
		if ( '' === $key ) {
			$unmatched[] = $line;
		} else {
			$out[ $key ] = $value;
		}
	}
	return $out;
}

/** Tải 1 ảnh (URL hoặc data URI) vào Media; trả attachment id. Cùng nguồn ⇒ dùng lại ảnh đã có. */
function tlpi_imp_image( string $src, string $base_name, int $post_id = 0 ): int {
	$is_data = 0 === strpos( $src, 'data:' );
	$key     = $is_data ? 'data:' . md5( $src ) : $src;
	$found   = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'any',
			'meta_key'    => '_tlpi_source_img', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}

	if ( $is_data ) {
		if ( ! preg_match( '#^data:image/(png|jpe?g|gif|webp);base64,(.+)$#s', $src, $m ) ) {
			return 0;
		}
		$tmp = wp_tempnam( 'tlpi' );
		file_put_contents( $tmp, base64_decode( $m[2] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$name = $base_name . '.' . ( 'jpeg' === $m[1] ? 'jpg' : $m[1] );
	} else {
		$tmp  = download_url( str_replace( ' ', '%20', $src ), 60 );
		$name = rawurldecode( basename( wp_parse_url( $src, PHP_URL_PATH ) ) );
		if ( ! preg_match( '/\.(jpe?g|png|gif|webp)$/i', $name ) ) {
			$name .= '.jpg';
		}
	}
	if ( is_wp_error( $tmp ) ) {
		WP_CLI::warning( "Không tải được ảnh {$src}: " . $tmp->get_error_message() );
		return 0;
	}
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $post_id );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		WP_CLI::warning( "Không nhập được ảnh {$src}: " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_tlpi_source_img', $key );
	return (int) $id;
}

/**
 * `.scroll` → HTML sạch: bỏ mục lục, bỏ style/class Word, mở thẻ span/font, ảnh base64 + ảnh của site nguồn → Media.
 * Trả [ html, doạn_văn_bản[] ] (danh sách đoạn chữ để cắt mô tả ngắn).
 */
function tlpi_imp_description( DOMDocument $doc, DOMXPath $xp, string $slug, string $host, string $name ): array {
	$scroll = $xp->query( '//div[@class="scroll"]' )->item( 0 );
	if ( ! $scroll ) {
		return array( '', array() );
	}
	foreach ( $xp->query( './/*[@id="tableOfContents"] | .//*[@id="main-toc"]', $scroll ) as $n ) {
		$n->parentNode->removeChild( $n );
	}
	// Mở thẻ span/font (chỉ chứa style Word) — lặp ngược để không làm hỏng danh sách đang duyệt.
	$wrappers = iterator_to_array( $xp->query( './/span | .//font', $scroll ) );
	foreach ( array_reverse( $wrappers ) as $w ) {
		while ( $w->firstChild ) {
			$w->parentNode->insertBefore( $w->firstChild, $w );
		}
		$w->parentNode->removeChild( $w );
	}
	$i = 0;
	foreach ( $xp->query( './/*', $scroll ) as $el ) {
		foreach ( array( 'style', 'class', 'width', 'height', 'align', 'cellspacing', 'cellpadding', 'id', 'name', 'onclick', 'border' ) as $attr ) {
			$el->removeAttribute( $attr );
		}
		if ( 'img' !== $el->nodeName ) {
			continue;
		}
		$src = $el->getAttribute( 'src' );
		if ( 0 === strpos( $src, '/' ) ) {
			$src = 'https://' . $host . $src;
		}
		$ok = 0 === strpos( $src, 'data:' ) || $host === wp_parse_url( $src, PHP_URL_HOST );
		$id = $ok ? tlpi_imp_image( $src, $slug . '-mo-ta-' . ( ++$i ), 0 ) : 0;
		if ( ! $id ) {
			$el->parentNode->removeChild( $el );
			continue;
		}
		$el->setAttribute( 'src', wp_get_attachment_url( $id ) );
		$el->setAttribute( 'class', 'wp-image-' . $id );
		// Alt do Word/AI tự sinh ("AI-generated content may be incorrect.") → dùng tên sản phẩm.
		$el->setAttribute( 'alt', $name );
	}
	$html = '';
	foreach ( $scroll->childNodes as $c ) {
		$html .= $doc->saveHTML( $c );
	}
	$html = wp_kses_post( $html );
	// Bỏ đoạn rỗng (chỉ còn &nbsp;) do Word để lại.
	$html = preg_replace( '#<p>(\s|&nbsp;|\xC2\xA0)*</p>#iu', '', $html );

	$paras = array();
	foreach ( $xp->query( './/p', $scroll ) as $p ) {
		$t = tlpi_imp_clean_text( $p->textContent );
		if ( mb_strlen( $t ) > 40 ) {
			$paras[] = $t;
		}
	}
	return array( trim( $html ), $paras );
}

/** Mô tả ngắn: gom từng câu từ đoạn văn đầu cho tới khi ≥ $min ký tự; luôn kết thúc ở cuối câu. */
function tlpi_imp_short( array $paras, int $min = 250 ): string {
	$out = '';
	foreach ( $paras as $p ) {
		foreach ( preg_split( '/(?<=[.!?])\s+/u', $p ) as $sentence ) {
			if ( mb_strlen( $out ) >= $min ) {
				return $out;
			}
			$out = trim( $out . ' ' . $sentence );
		}
		if ( mb_strlen( $out ) >= $min ) {
			return $out;
		}
	}
	return $out;
}

/** Nhập 1 sản phẩm từ trang chi tiết nguồn. Trả [ post_id, 'created'|'updated' ]. */
function tlpi_imp_one( string $url, int $cat_id, int $brand_id, string $status ): array {
	$doc  = tlpi_imp_dom( tlpi_imp_fetch( $url ) );
	$xp   = new DOMXPath( $doc );
	$h1   = $xp->query( '//h1[@itemprop="name"]' )->item( 0 );
	$name = $h1 ? tlpi_imp_clean_text( $h1->textContent ) : '';
	if ( '' === $name ) {
		WP_CLI::error( "Không thấy h1[itemprop=name] ở {$url}" );
	}
	$slug = sanitize_title( basename( wp_parse_url( $url, PHP_URL_PATH ) ) );
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );

	$unmatched = array();
	$specs     = tlpi_imp_specs( $xp, $unmatched );
	foreach ( $unmatched as $line ) {
		WP_CLI::warning( "  Dòng thông số không có trường tương ứng (bỏ qua): {$line}" );
	}
	list( $content, $paras ) = tlpi_imp_description( $doc, $xp, $slug, $host, $name );

	// Ảnh của đúng trang: trùng URL trong gallery thì chỉ lấy 1 lần.
	$imgs = array();
	foreach ( $xp->query( '//*[contains(@class,"mySwiper")]//*[contains(@class,"swiper-slide")]//img[@src]' ) as $img ) {
		$imgs[] = $img->getAttribute( 'src' );
	}
	$imgs = array_values( array_unique( $imgs ) );

	$existing = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'any',
			'meta_key'    => '_tlpi_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $url, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	$product = new WC_Product_Simple( $existing ? (int) $existing[0] : 0 );
	$product->set_name( $name );
	$product->set_slug( $slug );
	$product->set_status( $status );
	$product->set_description( $content );
	$product->set_short_description( tlpi_imp_short( $paras ) );
	$product->set_category_ids( array( $cat_id ) );
	$product->set_regular_price( '' );
	$product->save(); // cần có ID trước khi gắn ảnh

	$ids = array();
	foreach ( $imgs as $src ) {
		$id = tlpi_imp_image( $src, $slug, $product->get_id() );
		if ( $id ) {
			$ids[] = $id;
		}
	}
	$product->set_image_id( $ids ? $ids[0] : 0 );
	$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
	foreach ( array_keys( tlpi_spec_fields() ) as $key ) {
		$product->update_meta_data( "_tlpi_spec_{$key}", $specs[ $key ] ?? '' );
	}
	$product->update_meta_data( '_tlpi_source_url', $url );
	$product->save();
	wp_set_object_terms( $product->get_id(), array( $brand_id ), 'product_brand' );

	WP_CLI::log( sprintf( '  %s — %d ảnh, %d/%d thông số', $name, count( $ids ), count( $specs ), count( tlpi_spec_fields() ) ) );
	return array( $product->get_id(), $existing ? 'updated' : 'created' );
}

/**
 * Nhập sản phẩm từ 1 trang danh mục của site nguồn.
 *
 * ## OPTIONS
 *
 * <category_url>
 * : URL trang danh mục nguồn (VD https://xetaibushanoi.vn/danh-muc/xe-tai-van).
 *
 * --cat=<slug>
 * : Slug danh mục sản phẩm đích (product_cat) — phải tồn tại.
 *
 * --brand=<slug>
 * : Slug thương hiệu đích (product_brand) — phải tồn tại.
 *
 * [--status=<status>]
 * : Trạng thái bài. Mặc định publish.
 *
 * [--limit=<n>]
 * : Chỉ nhập n sản phẩm đầu (để chạy thử).
 *
 * [--dry-run]
 * : Chỉ liệt kê link tìm được, không ghi gì.
 */
WP_CLI::add_command(
	'tlpi import-products',
	static function ( array $args, array $assoc ): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$cat   = get_term_by( 'slug', (string) $assoc['cat'], 'product_cat' );
		$brand = get_term_by( 'slug', (string) $assoc['brand'], 'product_brand' );
		if ( ! $cat || ! $brand ) {
			WP_CLI::error( 'Không thấy danh mục (--cat) hoặc thương hiệu (--brand) với slug đã cho.' );
		}
		$links = tlpi_imp_product_links( $args[0] );
		if ( ! empty( $assoc['limit'] ) ) {
			$links = array_slice( $links, 0, (int) $assoc['limit'] );
		}
		WP_CLI::log( sprintf( 'Tìm thấy %d sản phẩm:', count( $links ) ) );
		if ( isset( $assoc['dry-run'] ) ) {
			WP_CLI::log( implode( "\n", $links ) );
			return;
		}
		$status = $assoc['status'] ?? 'publish';
		foreach ( $links as $url ) {
			WP_CLI::log( $url );
			list( $id, $act ) = tlpi_imp_one( $url, (int) $cat->term_id, (int) $brand->term_id, $status );
			WP_CLI::log( "  → #{$id} {$act}" );
		}
		WP_CLI::success( 'Xong.' );
	}
);
