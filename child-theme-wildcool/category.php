<?php
/**
 * WCL5.1 — Trang danh mục tin tức (lưu trữ chuyên mục bài viết).
 *
 * Override của child CHỈ áp cho chuyên mục (category). Các lưu trữ khác: thẻ → `tag.php` (WCL5.3),
 * tác giả / ngày / định dạng → `archive.php` của theme cha.
 *
 * Thân trang nằm ở `template-parts/news-archive.php` (**dùng chung với trang thẻ — WCL5.3**);
 * khối hiển thị nằm ở `inc/news.php` (tag `// WCL5.1`).
 * Trước WCL5.1 trang này dùng `archive.php` của theme cha: không có `.wcl-container`, không hero,
 * danh sách là `.tl-post-card` (không ảnh) → lệch hẳn skin Bếp Công Nghiệp Wildcool.
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/news-archive' );
get_footer();
