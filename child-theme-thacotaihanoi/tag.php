<?php
/**
 * TTHN5.3 — Trang THẺ (lưu trữ theo tag) — `/the/<slug>/` (tag base = `the`, option `tag_base`).
 *
 * Trước TTHN5.3 trang thẻ rơi vào `archive.php` của theme cha: `main.tl-main.tl-container` (không
 * `.tthn-container`), **không hero, không breadcrumb, không cột phải**, danh sách là `.tl-post-card`
 * (không ảnh) — đo 2026-09-16: 0 thẻ `.tthn-news-card` / 10 `.tl-post-card` → lệch hẳn skin Thaco Tải Hà Nội.
 *
 * Nay dùng CHUNG thân trang với chuyên mục (`template-parts/news-archive.php`): hero `.tthn-pagehero`
 * + lưới 2 cột `.tthn-news-layout` + `.tthn-news-card` + sidebar. Khác biệt của trang thẻ nằm trong
 * partial (`$tthn_is_tag`): breadcrumb "Trang chủ / Tin tức / Từ khoá: …", câu rỗng "Thẻ này chưa có
 * bài viết nào." và hộp cột phải thêm "Từ khoá phổ biến" (`tthn_news_tags_box()`, `inc/news.php`).
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/news-archive' );
get_footer();
