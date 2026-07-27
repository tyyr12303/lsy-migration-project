<?php
/**
 * Plugin Name: LSY WooCommerce 美化
 * Description: 商品分類頁 Banner + 卡片樣式現代化
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ── 1. 隱藏預設過大的 WooCommerce archive 標題 ─────────────── */
add_filter( 'woocommerce_show_page_title', '__return_false' );

/* ── 2. 分類頁：保留側欄，加上識別 class 供 CSS 使用 ────────── */
add_filter( 'body_class', function( $classes ) {
    if ( is_product_category() || is_shop() ) {
        $classes[] = 'lsy-shop-page';
    }
    return $classes;
} );

/* ── 3. Banner：插在商品列表正上方 ─────────────────────────── */
add_action( 'woocommerce_before_shop_loop', 'lsy_shop_category_banner', 5 );
function lsy_shop_category_banner() {
    if ( ! is_product_category() && ! is_shop() ) return;

    if ( is_product_category() ) {
        $term      = get_queried_object();
        $name      = esc_html( $term->name );
        $desc      = $term->description;
        $thumb_id  = get_term_meta( $term->term_id, 'thumbnail_id', true );
        $thumb_url = $thumb_id ? wp_get_attachment_url( $thumb_id ) : '';
    } else {
        $name      = '全部商品';
        $desc      = '';
        $thumb_url = '';
    }

    $bg = $thumb_url
        ? 'style="--lsy-banner-img:url(' . esc_url($thumb_url) . ')"'
        : '';

    echo '<div class="lsy-shop-banner" ' . $bg . '>
        <div class="lsy-shop-banner-inner">
            <span class="lsy-shop-banner-tag">QIXIANZOE · LSY</span>
            <h2 class="lsy-shop-banner-title">' . $name . '</h2>';
    if ( $desc ) {
        echo '<p class="lsy-shop-banner-desc">' . wp_kses_post( $desc ) . '</p>';
    }
    echo    '</div>
    </div>';
}

/* ── 4. 所有 WooCommerce 頁面注入 CSS ───────────────────────── */
add_action( 'wp_head', function() {
    if ( ! is_woocommerce() && ! is_cart() && ! is_checkout() ) return;
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">' . "\n";
}, 1 );
add_action( 'wp_head', 'lsy_shop_styles', 99 );
function lsy_shop_styles() {
    if ( ! is_woocommerce() && ! is_cart() && ! is_checkout() ) return;
    ?>
<style id="lsy-shop-css">

/* ══ 側欄品牌化（黑底金字） ══ */
body.lsy-shop-page #secondary,
body.lsy-shop-page .widget-area {
    background: #111 !important;
    border-right: 1px solid rgba(200,169,110,0.2);
    padding: 32px 20px !important;
}
body.lsy-shop-page #secondary .widget-title,
body.lsy-shop-page .widget-area .widget-title {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.7rem;
    letter-spacing: 0.3em;
    color: #c8a96e;
    text-transform: uppercase;
    border-bottom: 1px solid rgba(200,169,110,0.25);
    padding-bottom: 10px;
    margin-bottom: 14px;
}
body.lsy-shop-page #secondary a,
body.lsy-shop-page .widget-area a {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.78rem;
    letter-spacing: 0.06em;
    color: #bbb !important;
    text-decoration: none;
    transition: color 0.2s, padding-left 0.2s;
    display: block;
    padding: 5px 0;
}
body.lsy-shop-page #secondary a:hover,
body.lsy-shop-page .widget-area a:hover,
body.lsy-shop-page #secondary .current-cat > a,
body.lsy-shop-page .widget-area .current-cat > a {
    color: #e8d5a0 !important;
    padding-left: 6px;
}
body.lsy-shop-page #secondary .product-categories,
body.lsy-shop-page .widget-area .product-categories {
    list-style: none;
    margin: 0; padding: 0;
}
body.lsy-shop-page #secondary .product-categories li,
body.lsy-shop-page .widget-area .product-categories li {
    border-bottom: 1px solid rgba(255,255,255,0.05);
}
/* 子分類縮排 */
body.lsy-shop-page #secondary .children,
body.lsy-shop-page .widget-area .children {
    padding-left: 12px;
    list-style: none;
}
body.lsy-shop-page #secondary .children a,
body.lsy-shop-page .widget-area .children a {
    font-size: 0.72rem;
    color: #888 !important;
}
/* 側欄商品數量小字 */
body.lsy-shop-page #secondary .count,
body.lsy-shop-page .widget-area .count {
    color: rgba(200,169,110,0.5);
    font-size: 0.65rem;
    margin-left: 4px;
}

/* 隱藏預設大標題 */
.woocommerce-products-header,
.woocommerce-products-header__title,
h1.woocommerce-products-header__title,
.ast-woo-shop-archive .entry-title { display: none !important; }

/* ══ Banner ══ */
.lsy-shop-banner {
    position: relative;
    overflow: hidden;
    background:
        var(--lsy-banner-img, none),
        linear-gradient(120deg, #111 0%, #1e1a12 60%, #2d2417 100%);
    background-size: cover;
    background-position: center;
    padding: 56px 60px;
    margin-bottom: 48px;
    border-bottom: 1px solid rgba(200,169,110,0.3);
}
.lsy-shop-banner::before {
    content: "";
    position: absolute; inset: 0;
    background: linear-gradient(90deg,
        rgba(15,12,8,0.96) 0%,
        rgba(15,12,8,0.82) 55%,
        rgba(15,12,8,0.4) 100%);
}
/* 右側裝飾紋 */
.lsy-shop-banner::after {
    content: "";
    position: absolute;
    right: 60px; top: 50%;
    transform: translateY(-50%);
    width: 180px; height: 180px;
    border: 1px solid rgba(200,169,110,0.18);
    border-radius: 50%;
    box-shadow: 0 0 0 32px rgba(200,169,110,0.06),
                0 0 0 64px rgba(200,169,110,0.03);
}
.lsy-shop-banner-inner {
    position: relative; z-index: 1;
    max-width: 480px;
}
.lsy-shop-banner-tag {
    display: block;
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.68rem;
    letter-spacing: 0.35em;
    color: #c8a96e;
    text-transform: uppercase;
    margin-bottom: 14px;
}
.lsy-shop-banner-title {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: clamp(1.8rem, 3.5vw, 2.6rem);
    font-weight: 300;
    letter-spacing: 0.22em;
    color: #f0e6c8;
    margin: 0 0 16px;
    line-height: 1.2;
}
.lsy-shop-banner-title::after {
    content: "";
    display: block;
    width: 36px; height: 1px;
    background: linear-gradient(90deg, #c8a96e, transparent);
    margin-top: 18px;
}
.lsy-shop-banner-desc {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.82rem;
    color: rgba(240,230,200,0.55);
    letter-spacing: 0.1em;
    line-height: 1.8;
    margin: 0;
}

/* ══ 工具列（結果數 + 排序） ══ */
.woocommerce-ordering,
.woocommerce-result-count {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.78rem;
    letter-spacing: 0.06em;
}
.woocommerce-result-count { color: #999; }
.woocommerce-ordering select {
    border: 1px solid rgba(200,169,110,0.35);
    border-radius: 2px;
    background: #fff;
    color: #444;
    padding: 5px 28px 5px 10px;
    font-size: 0.78rem;
    font-family: inherit;
    appearance: auto;
}

/* ══ 商品格線：4欄 ══ */
ul.products.columns-3 { column-count: unset !important; }
@media (min-width: 1025px) {
    ul.products { display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 2px !important; }
}
@media (min-width: 769px) and (max-width: 1024px) {
    ul.products { display: grid !important;
        grid-template-columns: repeat(3, 1fr) !important;
        gap: 2px !important; }
}
@media (max-width: 768px) {
    ul.products { display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 1px !important; }
}

/* ══ 商品卡片 ══ */
ul.products li.product {
    margin: 0 !important;
    padding: 0 !important;
    background: #fff;
    position: relative;
    overflow: hidden;
    border: none !important;
    border-radius: 0 !important;
    font-family: "DM Sans", "Noto Sans TC", sans-serif !important;
}

/* 圖片區 */
ul.products li.product a.woocommerce-LoopProduct-link {
    display: block;
    overflow: hidden;
    aspect-ratio: 1 / 1;
    background: #f8f6f2;
}
ul.products li.product a.woocommerce-LoopProduct-link img {
    width: 100%; height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.55s cubic-bezier(0.25,0.46,0.45,0.94),
                opacity 0.4s ease;
}
ul.products li.product:hover a.woocommerce-LoopProduct-link img {
    transform: scale(1.06);
    opacity: 0.88;
}

/* Hover overlay */
ul.products li.product::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(to top,
        rgba(15,12,8,0.72) 0%,
        rgba(15,12,8,0.12) 45%,
        transparent 70%);
    opacity: 0;
    transition: opacity 0.4s ease;
    pointer-events: none;
    z-index: 1;
}
ul.products li.product:hover::after { opacity: 1; }

/* 卡片下方文字區 */
ul.products li.product .ast-woo-product-category,
ul.products li.product .ast-woo-product-category a {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.65rem;
    letter-spacing: 0.14em;
    color: #aaa !important;
    padding: 14px 20px 0 !important;
    display: block;
    text-transform: uppercase;
}
ul.products li.product .woocommerce-loop-product__title {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.82rem;
    font-weight: 400;
    letter-spacing: 0.05em;
    color: #1a1a1a;
    padding: 6px 20px 2px !important;
    margin: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

ul.products li.product .price {
    display: block;
    padding: 2px 20px 14px !important;
    font-size: 0.82rem;
    font-weight: 500;
    color: #c8a96e;
}
ul.products li.product .price del {
    color: #ccc;
    font-size: 0.72rem;
    margin-right: 4px;
}
ul.products li.product .price ins {
    text-decoration: none;
}

/* 特價角標 */
ul.products li.product .ast-on-card-button.ast-onsale-card,
ul.products li.product .onsale {
    background: #c8a96e !important;
    color: #fff !important;
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.68rem !important;
    letter-spacing: 0.12em;
    border-radius: 1px !important;
    padding: 3px 8px !important;
    top: 10px !important; left: 10px !important;
    right: auto !important;
    min-height: unset !important; min-width: unset !important;
    border: none !important;
    z-index: 3;
}

/* 加入購物車按鈕：沿用 Astra hover 行為，只改品牌樣式 */
ul.products li.product .ast-on-card-button.add_to_cart_button .ahfb-svg-iconset,
ul.products li.product .button.add_to_cart_button .ahfb-svg-iconset {
    background: #c8a96e !important;
    color: #fff !important;
}
ul.products li.product .ast-on-card-button.add_to_cart_button:hover .ahfb-svg-iconset {
    background: #1a1a1a !important;
}

/* ══ 分頁 ══ */
.woocommerce-pagination {
    margin-top: 48px;
    text-align: center;
}
.woocommerce-pagination ul { display: inline-flex; gap: 4px; list-style: none; margin: 0; padding: 0; }
.woocommerce-pagination ul li a,
.woocommerce-pagination ul li span {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.78rem;
    letter-spacing: 0.06em;
    display: inline-flex; align-items: center; justify-content: center;
    width: 36px; height: 36px;
    border: 1px solid rgba(200,169,110,0.3);
    color: #c8a96e;
    text-decoration: none;
    transition: background 0.2s, color 0.2s;
}
.woocommerce-pagination ul li a:hover { background: #c8a96e; color: #fff; border-color: #c8a96e; }
.woocommerce-pagination ul li span.current {
    background: #1a1a1a;
    color: #e8d5a0;
    border-color: #1a1a1a;
}

/* ══ 手機版 ══ */
@media (max-width: 768px) {
    .lsy-shop-banner { padding: 36px 24px; }
    .lsy-shop-banner::after { display: none; }
    .lsy-shop-banner-title { font-size: 1.5rem; }
}

/* ══ 手機版購物車 / 結帳：防止橫向溢出偏移 ══ */
/* alignwide 在手機上產生負 margin 導致左偏，修正並置中 */
@media (max-width: 768px) {
    .wp-block-woocommerce-cart.alignwide,
    .wp-block-woocommerce-checkout.alignwide {
        margin-left: auto !important;
        margin-right: auto !important;
        width: calc(100% - 32px) !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }
}

@media (max-width: 768px) {
    body.woocommerce-cart,
    body.woocommerce-checkout {
        overflow-x: hidden;
    }
    /* 購物車 cross-sell、單品頁相關商品格線限制在容器內 */
    body.woocommerce-cart ul.products,
    body.single-product ul.products {
        grid-template-columns: repeat(2, 1fr) !important;
        width: 100% !important;
        max-width: 100% !important;
    }
    /* 結帳表單不超寬 */
    .wc-block-checkout__form,
    .woocommerce-checkout #customer_details {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }
    /* 購物車表格強制 100% 寬 */
    .woocommerce-cart table.cart,
    .woocommerce-cart table.cart td,
    .woocommerce-cart table.cart th,
    .wc-block-cart {
        max-width: 100% !important;
        box-sizing: border-box !important;
    }
}

/* ════════════════════════════════════════
   單品頁（Single Product）品牌化
   ════════════════════════════════════════ */

/* ── 側欄（與分類頁一致） ── */
body.single-product #secondary,
body.single-product .widget-area {
    background: #111 !important;
    border-right: 1px solid rgba(200,169,110,0.2);
    padding: 32px 20px !important;
}
body.single-product #secondary .widget-title,
body.single-product .widget-area .widget-title {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.7rem;
    letter-spacing: 0.3em;
    color: #c8a96e;
    text-transform: uppercase;
    border-bottom: 1px solid rgba(200,169,110,0.25);
    padding-bottom: 10px;
    margin-bottom: 14px;
}
body.single-product #secondary a,
body.single-product .widget-area a {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.78rem;
    color: #bbb !important;
    text-decoration: none;
    transition: color 0.2s, padding-left 0.2s;
    display: block;
    padding: 5px 0;
}
body.single-product #secondary a:hover,
body.single-product .widget-area a:hover {
    color: #e8d5a0 !important;
    padding-left: 6px;
}

/* ── 麵包屑 ── */
.woocommerce-breadcrumb {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.72rem;
    letter-spacing: 0.1em;
    color: #aaa;
    margin-bottom: 28px !important;
}
.woocommerce-breadcrumb a {
    color: #c8a96e !important;
    text-decoration: none;
}
.woocommerce-breadcrumb a:hover { text-decoration: underline; }

/* ── 商品圖片 gallery ── */
.woocommerce-product-gallery__image {
    border: none !important;
    background: #f8f6f2;
}
.woocommerce-product-gallery__image img {
    border-radius: 2px;
}
.flex-control-thumbs li img {
    border: 2px solid transparent;
    border-radius: 2px;
    transition: border-color 0.2s;
    opacity: 0.7;
}
.flex-control-thumbs li img:hover,
.flex-control-thumbs li img.flex-active {
    border-color: #c8a96e;
    opacity: 1;
}

/* ── 商品分類標籤 ── */
.posted_in, .tagged_as {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.72rem;
    letter-spacing: 0.08em;
    color: #aaa;
}
.posted_in a, .tagged_as a {
    color: #c8a96e !important;
    text-decoration: none;
}

/* ── 商品標題 ── */
h1.product_title.entry-title {
    font-family: "DM Sans", "Noto Sans TC", sans-serif !important;
    font-size: clamp(1.3rem, 2.5vw, 1.8rem) !important;
    font-weight: 400 !important;
    letter-spacing: 0.12em !important;
    color: #1a1a1a !important;
    text-transform: none !important;
    margin-bottom: 16px !important;
    line-height: 1.4 !important;
}
h1.product_title.entry-title::after {
    content: "";
    display: block;
    width: 32px; height: 1px;
    background: #c8a96e;
    margin-top: 14px;
}

/* ── 價格 ── */
.woocommerce div.product p.price,
.woocommerce div.product span.price {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 1.2rem !important;
    color: #c8a96e !important;
    letter-spacing: 0.06em;
    margin-bottom: 20px !important;
}
.woocommerce div.product p.price del,
.woocommerce div.product span.price del {
    color: #ccc !important;
    font-size: 0.85rem;
    margin-right: 8px;
}
.woocommerce div.product p.price ins,
.woocommerce div.product span.price ins {
    text-decoration: none;
    font-weight: 600;
}

/* ── 加入購物車按鈕 ── */
.woocommerce div.product .cart .single_add_to_cart_button,
.woocommerce #respond input#submit.alt,
.woocommerce a.button.alt,
.woocommerce button.button.alt {
    background: #1a1a1a !important;
    color: #e8d5a0 !important;
    border: 1px solid #c8a96e !important;
    border-radius: 2px !important;
    font-family: "DM Sans", "Noto Sans TC", sans-serif !important;
    font-size: 0.82rem !important;
    letter-spacing: 0.16em !important;
    text-transform: none !important;
    padding: 14px 36px !important;
    transition: background 0.25s, color 0.25s !important;
}
.woocommerce div.product .cart .single_add_to_cart_button:hover {
    background: #c8a96e !important;
    color: #fff !important;
}

/* 數量選擇器 */
.woocommerce div.product form.cart .quantity input.qty {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    border: 1px solid rgba(200,169,110,0.4) !important;
    border-radius: 2px !important;
    color: #1a1a1a;
    font-size: 0.9rem;
    text-align: center;
}

/* ── 免運標籤 ── */
.ast-shipping-text {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.72rem;
    letter-spacing: 0.1em;
    color: #c8a96e;
}

/* ── Tab（商品描述 / 評價） ── */
.woocommerce-tabs .tabs {
    border-bottom: 1px solid rgba(200,169,110,0.25) !important;
    margin-bottom: 0 !important;
}
.woocommerce-tabs .tabs li {
    border: none !important;
    background: transparent !important;
    border-radius: 0 !important;
}
.woocommerce-tabs .tabs li a {
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.8rem;
    letter-spacing: 0.1em;
    color: #888 !important;
    background: transparent !important;
    border: none !important;
    padding: 12px 20px !important;
    transition: color 0.2s;
}
.woocommerce-tabs .tabs li.active a,
.woocommerce-tabs .tabs li a:hover {
    color: #c8a96e !important;
    border-bottom: 2px solid #c8a96e !important;
}
.woocommerce-tabs .panel {
    border: none !important;
    padding: 28px 0 !important;
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.88rem;
    line-height: 1.9;
    color: #444;
}
.woocommerce-tabs h2 {
    font-family: "DM Sans", "Noto Sans TC", sans-serif !important;
    font-size: 0.9rem !important;
    letter-spacing: 0.14em !important;
    color: #1a1a1a !important;
    text-transform: none !important;
    font-weight: 500 !important;
    margin-bottom: 16px !important;
}

/* ── Related Products ── */
.related.products > h2,
.upsells.products > h2 {
    font-family: "DM Sans", "Noto Sans TC", sans-serif !important;
    font-size: 0.82rem !important;
    letter-spacing: 0.28em !important;
    color: #c8a96e !important;
    text-transform: uppercase !important;
    font-weight: 400 !important;
    border-bottom: 1px solid rgba(200,169,110,0.2);
    padding-bottom: 14px;
    margin-bottom: 28px !important;
}

/* ── 特價角標 ── */
.woocommerce span.onsale {
    background: #c8a96e !important;
    border-radius: 2px !important;
    font-family: "DM Sans", "Noto Sans TC", sans-serif;
    font-size: 0.72rem !important;
    letter-spacing: 0.08em;
    min-width: unset !important;
    min-height: unset !important;
    padding: 4px 10px !important;
    line-height: 1.4 !important;
}

/* ── 手機版調整 ── */
@media (max-width: 768px) {
    h1.product_title.entry-title { font-size: 1.2rem !important; }
    .woocommerce div.product p.price { font-size: 1rem !important; }
}
</style>
    <?php
}
