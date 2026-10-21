<?php
/**
 * WCL5.3 — Trang THẺ (lưu trữ theo tag) — `/the/<slug>/` (tag base = `the`, option `tag_base`).
 *
 * Trước WCL5.3 trang thẻ rơi vào `archive.php` của theme cha: `main.tl-main.tl-container` (không
 * `.wcl-container`), **không hero, không breadcrumb, không cột phải**, danh sách là `.tl-post-card`
 * (không ảnh) — đo 2026-09-16: 0 thẻ `.wcl-news-card` / 10 `.tl-post-card` → lệch hẳn skin Bếp Công Nghiệp Wildcool.
 *
 * Nay dùng CHUNG thân trang với chuyên mục (`template-parts/news-archive.php`): hero `.wcl-pagehero`
 * + lưới 2 cột `.wcl-news-layout` + `.wcl-news-card` + sidebar. Khác biệt của trang thẻ nằm trong
 * partial (`$wcl_is_tag`): breadcrumb "Trang chủ / Tin tức / Từ khoá: …", câu rỗng "Thẻ này chưa có
 * bài viết nào." và hộp cột phải thêm "Từ khoá phổ biến" (`wcl_news_tags_box()`, `inc/news.php`).
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'template-parts/news-archive' );
get_footer();
