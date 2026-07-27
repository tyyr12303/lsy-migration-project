<?php
/**
 * Template: 最新消息列表 (/category/new/)
 * WordPress 自動對 /category/new/ 套用此模板
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'wp_head', function() {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500&display=swap">' . "\n";
}, 1 );

get_header();
$upload_dir = wp_get_upload_dir();
$base_url   = $upload_dir['baseurl'];
?>

<style>
/* === 頁面淡入 === */
body { animation: pageFadeIn 0.7s ease both; }
@keyframes pageFadeIn { from { opacity: 0; } to { opacity: 1; } }

/* === 基礎 === */
* { box-sizing: border-box; }
#masthead, .site-header, #tahefobu-header, .ast-mobile-header-wrap, .main-header-bar-navigation { display: none !important; }
.site-content { padding: 0 !important; margin: 0 !important; }
.site-content > .ast-container { max-width: 100% !important; padding: 0 !important; display: block !important; }
body, html { margin: 0; padding: 0; background: #fff; font-family: "DM Sans", "Noto Sans TC", sans-serif; overflow-x: hidden; width: 100%; scroll-behavior: smooth; }

/* === 黑色頂部 === */
.lsy-top-black { background: #2a2520; width: 100%; position: relative; text-align: center; padding: 12px 0; z-index: 2000; }
.lsy-logo img { height: 80px; width: auto; display: inline-block; vertical-align: middle; }
.lsy-top-links { position: absolute; right: 40px; top: 50%; transform: translateY(-50%); }
.lsy-top-links a { color: #aaa; font-size: 16px; margin-left: 25px; text-decoration: none; transition: 0.3s; }
.lsy-top-links a:hover { color: #fff; }

/* === 導覽列 === */
.lsy-nav-white { background: #fff; width: 100%; position: relative; z-index: 1500; border-bottom: 1px solid #eee; transition: box-shadow 0.3s; }
.lsy-nav-white.is-sticky { position: fixed; top: 0; left: 0; z-index: 9000; box-shadow: 0 4px 24px rgba(0,0,0,0.13); }
.lsy-nav-spacer { display: none; }
.lsy-nav-spacer.active { display: block; }
.lsy-nav-container { max-width: 1400px; margin: 0 auto; display: flex; align-items: center; justify-content: center; position: relative; }
.lsy-mega-menu { display: flex; list-style: none; margin: 0; padding: 0; }
.lsy-mega-menu > li { position: relative; margin: 0 15px; display: flex; align-items: center; }
.lsy-mega-menu > li > a,
.lsy-mega-menu > li > button.lsy-menu-btn {
    display: block; color: #333; font-size: 16px; font-weight: 600; text-decoration: none;
    padding: 14px 0; transition: 0.3s; background: none; border: none; cursor: pointer; font-family: inherit; width: auto; margin: 0;
}
.lsy-mega-menu > li > a.current-page,
.lsy-mega-menu > li > a:hover,
.lsy-mega-menu > li:hover > button.lsy-menu-btn { color: #c8a96e; }
@media (min-width: 769px) {
    .lsy-mega-menu > li > .sub-menu {
        position: absolute; top: 100%; left: 50%; transform: translateX(-50%);
        background: #f5f5f5; padding: 30px 40px; box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        display: flex; gap: 60px; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 10000; list-style: none; margin: 0;
    }
    .lsy-mega-menu > li:hover > .sub-menu { opacity: 1 !important; visibility: visible !important; }
}
.lsy-mega-menu .sub-menu > li { min-width: 120px; list-style: none; }
.lsy-mega-menu .sub-menu > li > button.lsy-menu-btn {
    display: block; font-size: 16px; font-weight: 600; color: #555;
    padding: 0 0 12px; margin-bottom: 15px;
    border-bottom: 3px double #999 !important; border-top: none; border-left: none; border-right: none;
    text-decoration: none; background: none; cursor: pointer; font-family: inherit; width: 100%; text-align: left;
}
.lsy-mega-menu .sub-menu-inner { list-style: none; padding: 0; margin: 0; }
.lsy-mega-menu .sub-menu-inner a { display: block; padding: 8px 0; color: #666; font-size: 14px; text-decoration: none; transition: 0.2s; }
.lsy-mega-menu .sub-menu-inner a:hover { color: #c8a96e; padding-left: 5px; }
.lsy-nav-icons { position: absolute; right: 30px; top: 50%; transform: translateY(-50%); display: flex; gap: 20px; }
.lsy-nav-line { position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 1400px; border-top: 1px solid #000; border-bottom: 2px solid #000; height: 2px; }

/* === Hero Banner === */
.lsy-news-hero {
    position: relative; width: 100%; height: 240px; overflow: hidden;
    background: #0d0905;
    display: flex; align-items: center; justify-content: center;
}
.lsy-news-hero::before {
    content: ""; position: absolute; inset: 0;
    background-image: repeating-linear-gradient(
        -55deg, transparent, transparent 60px,
        rgba(200,169,110,0.035) 60px, rgba(200,169,110,0.035) 61px
    );
    pointer-events: none;
}
.lsy-news-hero::after {
    content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 2px;
    background: linear-gradient(90deg, transparent, rgba(200,169,110,0.6) 30%, rgba(200,169,110,0.9) 50%, rgba(200,169,110,0.6) 70%, transparent);
}
.lsy-news-hero-overlay {
    position: absolute; inset: 0;
    background: radial-gradient(ellipse 60% 80% at 50% 100%, rgba(200,169,110,0.22) 0%, transparent 70%),
                radial-gradient(ellipse at center, rgba(200,169,110,0.10) 0%, rgba(0,0,0,0.82) 100%);
}
.lsy-news-hero-content { position: relative; z-index: 2; text-align: center; color: #fff; animation: heroFadeUp 1s ease both; }
@keyframes heroFadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.lsy-news-hero-eyebrow { display: block; font-size: 11px; letter-spacing: 8px; color: #c8a96e; text-transform: uppercase; margin-bottom: 12px; }
.lsy-news-hero h1 { font-size: 52px; font-weight: 300; letter-spacing: 10px; color: #fff; margin: 0 0 12px; text-shadow: 0 2px 30px rgba(200,169,110,0.4); }
.lsy-news-hero-line { width: 80px; height: 1px; background: linear-gradient(90deg, transparent, #c8a96e, transparent); margin: 0 auto; }
.lsy-breadcrumbs { position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%); font-size: 12px; color: rgba(255,255,255,0.35); white-space: nowrap; }
.lsy-breadcrumbs a { color: #c8a96e; text-decoration: none; }
.lsy-breadcrumbs span { margin: 0 8px; }

/* === Scroll Reveal === */
.reveal { opacity: 0; transform: translateY(28px); transition: opacity 0.8s ease, transform 0.8s ease; }
.reveal.visible { opacity: 1; transform: translateY(0); }
.reveal-d1 { transition-delay: 0.08s; }
.reveal-d2 { transition-delay: 0.16s; }
.reveal-d3 { transition-delay: 0.24s; }

/* === 文章列表區 === */
.lsy-news-section { background: #faf8f4; padding: 60px 40px 70px; }
.lsy-news-header { text-align: center; margin-bottom: 48px; }
.lsy-news-header .eyebrow { display: block; font-size: 11px; letter-spacing: 7px; color: #c8a96e; text-transform: uppercase; margin-bottom: 10px; }
.lsy-news-header h2 { font-size: 38px; font-weight: 300; color: #1a1a1a; letter-spacing: 6px; margin: 0 0 16px; }
.lsy-news-deco { display: flex; align-items: center; justify-content: center; gap: 16px; }
.lsy-news-deco span { display: block; height: 1px; width: 60px; background: #c8a96e; }
.lsy-news-deco i { display: block; width: 5px; height: 5px; background: #c8a96e; transform: rotate(45deg); }

/* === 卡片 Grid === */
.lsy-news-grid { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; }

/* === 單張卡片 === */
.lsy-news-card {
    background: #fff; border-radius: 2px;
    border-top: 2px solid #c8a96e;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex; flex-direction: column;
}
.lsy-news-card:hover { transform: translateY(-6px); box-shadow: 0 12px 32px rgba(0,0,0,0.12); }
.lsy-news-card:hover .lsy-card-thumb img { transform: scale(1.05); }

/* 縮圖 */
.lsy-card-thumb { position: relative; width: 100%; padding-top: 62%; overflow: hidden; background: #eee; flex-shrink: 0; }
.lsy-card-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
.lsy-card-thumb .lsy-card-no-img {
    position: absolute; inset: 0;
    background: linear-gradient(135deg, #1a1008 0%, #3a2a10 100%);
    display: flex; align-items: center; justify-content: center;
}
.lsy-card-thumb .lsy-card-no-img span { font-size: 11px; letter-spacing: 4px; color: rgba(200,169,110,0.6); text-transform: uppercase; }

/* 日期 badge */
.lsy-card-date {
    position: absolute; top: 14px; left: 14px;
    background: rgba(0,0,0,0.65); backdrop-filter: blur(4px);
    color: #c8a96e; font-size: 11px; letter-spacing: 1px;
    padding: 4px 10px; border-radius: 2px;
}

/* 卡片內容 */
.lsy-card-body { padding: 20px 22px 22px; flex: 1; display: flex; flex-direction: column; }
.lsy-card-title {
    font-size: 17px; font-weight: 700; color: #1a1a1a;
    line-height: 1.5; margin-bottom: 10px;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.lsy-card-excerpt {
    font-size: 14px; color: #888; line-height: 1.75;
    display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    flex: 1; margin-bottom: 18px;
}
.lsy-card-more {
    display: inline-block; align-self: flex-start;
    font-size: 12px; letter-spacing: 2px; color: #c8a96e;
    border-bottom: 1px solid rgba(200,169,110,0.4);
    text-decoration: none; padding-bottom: 2px;
    transition: color 0.2s, border-color 0.2s;
}
.lsy-card-more:hover { color: #c8a96e; border-color: #c8a96e; }

/* === 無文章提示 === */
.lsy-news-empty { text-align: center; padding: 80px 20px; color: #999; font-size: 16px; letter-spacing: 2px; }

/* === 分頁 === */
.lsy-pagination { max-width: 1200px; margin: 48px auto 0; display: flex; justify-content: center; }
.lsy-pagination .page-numbers {
    display: inline-flex; align-items: center; justify-content: center;
    width: 40px; height: 40px; margin: 0 4px;
    border: 1px solid #ddd; color: #666; font-size: 14px;
    text-decoration: none; transition: 0.2s;
}
.lsy-pagination .page-numbers.current,
.lsy-pagination .page-numbers:hover { background: #c8a96e; border-color: #c8a96e; color: #fff; }
.lsy-pagination .page-numbers.dots { border: none; cursor: default; }

/* === Footer === */
.lsy-footer { background: #2a2520; color: #ccc; padding: 60px 30px 0; font-size: 14px; line-height: 1.8; }
.lsy-footer-social { text-align: center; margin-bottom: 50px; display: flex; justify-content: center; gap: 22px; }
.lsy-footer-social a { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 50%; border: 1px solid rgba(255,255,255,0.25); color: #ccc; text-decoration: none; transition: 0.3s; }
.lsy-footer-social a:hover { border-color: #c8a96e; color: #c8a96e; background: rgba(200,169,110,0.12); }
.lsy-footer-cols { display: grid; grid-template-columns: repeat(5, 1fr); gap: 30px; max-width: 1200px; margin: 0 auto 50px; }
.lsy-footer-col h4 { color: #fff; font-size: 15px; font-weight: 700; margin: 0 0 18px; letter-spacing: 1px; }
.lsy-footer-col ul { list-style: none; margin: 0; padding: 0; }
.lsy-footer-col ul li { margin-bottom: 8px; }
.lsy-footer-col ul li a { color: #aaa; text-decoration: none; font-size: 13px; transition: color 0.2s, padding-left 0.2s; display: inline-block; }
.lsy-footer-col ul li a::before { content: "+ "; color: #c8a96e; }
.lsy-footer-col ul li a:hover { color: #fff; padding-left: 4px; }
.lsy-footer-service { font-size: 13px; color: #888; line-height: 2; }
.lsy-footer-service strong { color: #ccc; }
.lsy-footer-copyright { border-top: 1px solid rgba(255,255,255,0.08); padding: 22px 0; text-align: center; font-size: 12px; color: #666; letter-spacing: 1px; }

/* === 浮動聯絡鈕 === */
.lsy-float-contact { position: fixed; right: 18px; top: 50%; transform: translateY(-50%); display: flex; flex-direction: column; gap: 10px; z-index: 8000; }
.lsy-float-contact a { display: flex; align-items: center; justify-content: center; width: 52px; height: 52px; border-radius: 50%; text-decoration: none; color: #fff; box-shadow: 0 3px 10px rgba(0,0,0,0.25); transition: transform 0.2s, box-shadow 0.2s; }
.lsy-float-contact a:hover { transform: scale(1.12); box-shadow: 0 6px 18px rgba(0,0,0,0.35); }
.lsy-float-email { background: #2563eb; } .lsy-float-fb { background: #0d77f2; }
.lsy-float-phone { background: #16a34a; } .lsy-float-line { background: #06c755; }

/* === 手機版 === */
@media (max-width: 1024px) {
    .lsy-news-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
    .lsy-top-black { padding: 10px 0; }
    .lsy-logo img { height: 60px; }
    .lsy-top-links { position: static; transform: none; display: flex; justify-content: center; gap: 12px; padding: 4px 10px 0; }
    .lsy-top-links a { margin: 0; font-size: 13px; }
    .lsy-nav-white { padding: 8px 0; }
    .lsy-nav-container { flex-direction: column; height: auto; padding: 0; position: static; }
    .lsy-mega-menu { flex-wrap: wrap; justify-content: center; gap: 4px; width: 100%; padding: 0 10px !important; position: static; }
    .lsy-mega-menu > li { margin: 2px; position: static; }
    .lsy-mega-menu > li > a,
    .lsy-mega-menu > li > button.lsy-menu-btn { padding: 7px 12px; font-size: 13px; background: #f2f2f2 !important; border-radius: 4px; }
    .lsy-mega-menu > li > .sub-menu {
        display: none !important; position: absolute !important; left: 0 !important; top: 100% !important;
        width: 100vw !important; background: #fdfdfd !important;
        border-top: 1px solid #ddd; border-bottom: 3px solid #c8a96e;
        padding: 24px 20px !important; flex-direction: row !important; flex-wrap: wrap !important;
        justify-content: center !important; gap: 24px !important;
        z-index: 999999 !important; box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }
    .lsy-mega-menu > li.active-mobile > .sub-menu { display: flex !important; }
    .lsy-nav-icons { position: static; transform: none; justify-content: center; margin-top: 12px; width: 100%; }
    .lsy-nav-line { display: none; }

    .lsy-news-hero { height: 180px; }
    .lsy-news-hero h1 { font-size: 34px; letter-spacing: 5px; }
    .lsy-news-section { padding: 40px 20px 50px; }
    .lsy-news-grid { grid-template-columns: 1fr; gap: 20px; }
    .lsy-footer-cols { grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .lsy-float-contact { right: 10px; }
    .lsy-float-contact a { width: 44px; height: 44px; }
}
@media (max-width: 480px) {
    .lsy-logo img { height: 52px; }
    .lsy-top-links a { font-size: 11px; }
    .lsy-mega-menu > li > a,
    .lsy-mega-menu > li > button.lsy-menu-btn { padding: 6px 10px; font-size: 12px; }
    .lsy-news-hero h1 { font-size: 28px; letter-spacing: 4px; }
    .lsy-news-section { padding: 30px 14px 40px; }
    .lsy-news-header h2 { font-size: 28px; }
    .lsy-footer { padding: 40px 16px 0; }
    .lsy-float-contact a { width: 38px; height: 38px; }
}
</style>

<!-- 黑色頂部 -->
<div class="lsy-top-black">
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="lsy-logo">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/04/白.png" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
    </a>
    <div class="lsy-top-links">
        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">會員中心</a>
            <a href="<?php echo esc_url( wc_get_cart_url() ); ?>">購物車</a>
        <?php endif; ?>
        <a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>">登出</a>
    </div>
</div>

<!-- 導覽列 -->
<div class="lsy-nav-white" id="lsy-nav">
    <div class="lsy-nav-container">
        <ul class="lsy-mega-menu">
            <li class="has-child-mobile">
                <button type="button" class="lsy-menu-btn">彩妝</button>
                <ul class="sub-menu">
                    <li>
                        <button type="button" class="lsy-menu-btn">臉部妝容</button>
                        <div class="sub-menu-inner">
                            <a href="/product-category/make-up/make-up-face/foundation/">粉底</a>
                        </div>
                    </li>
                    <li>
                        <button type="button" class="lsy-menu-btn">唇部妝容</button>
                        <div class="sub-menu-inner">
                            <a href="/product-category/make-up/make-up-lips/lipsbase/">唇妝打底</a>
                            <a href="/product-category/make-up/make-up-lips/lipstick/">唇膏</a>
                        </div>
                    </li>
                </ul>
            </li>
            <li class="has-child-mobile">
                <button type="button" class="lsy-menu-btn">保養</button>
                <ul class="sub-menu">
                    <li>
                        <button type="button" class="lsy-menu-btn">產品類別</button>
                        <div class="sub-menu-inner">
                            <a href="/product-category/maintenance/clean/">清潔</a>
                            <a href="/product-category/maintenance/water/">化妝水</a>
                            <a href="/product-category/maintenance/precision-spot-treatment/">精純液</a>
                            <a href="/product-category/maintenance/lotion/">乳液</a>
                            <a href="/product-category/maintenance/absolute-cream/">精純霜</a>
                            <a href="/product-category/maintenance/care/">眼唇護理</a>
                            <a href="/product-category/maintenance/mask/">面膜</a>
                            <a href="/product-category/maintenance/oil/">精油</a>
                        </div>
                    </li>
                </ul>
            </li>
            <li><a href="/product-category/discount-group/">線上特惠</a></li>
            <li><a href="/story/">品牌故事</a></li>
            <li><a href="/new-products/">新品上市</a></li>
            <li><a href="/best-sellers/">銷售排行</a></li>
            <li><a href="/promotion/">熱銷活動</a></li>
            <li><a href="/category/new/" class="current-page">最新消息</a></li>
        </ul>
        <div class="lsy-nav-icons">
            <a href="/cart/" aria-label="購物車" style="color:#333;">
                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none">
                    <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
            </a>
        </div>
    </div>
    <div class="lsy-nav-line"></div>
</div>
<div class="lsy-nav-spacer" id="lsy-nav-spacer"></div>

<!-- Hero -->
<section class="lsy-news-hero">
    <div class="lsy-news-hero-overlay"></div>
    <div class="lsy-news-hero-content">
        <span class="lsy-news-hero-eyebrow">Latest News</span>
        <h1>最 新 消 息</h1>
        <div class="lsy-news-hero-line"></div>
    </div>
    <div class="lsy-breadcrumbs">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">首頁</a><span>/</span>最新消息
    </div>
</section>

<!-- 文章列表 -->
<section class="lsy-news-section">
    <div class="lsy-news-header reveal">
        <span class="eyebrow">News &amp; Updates</span>
        <h2>最新消息</h2>
        <div class="lsy-news-deco"><span></span><i></i><span></span></div>
    </div>

    <?php if ( have_posts() ) : ?>
    <div class="lsy-news-grid">
        <?php
        $delay = 0;
        while ( have_posts() ) : the_post();
            $delay_class = $delay > 0 ? ' reveal-d' . min($delay, 3) : '';
            $thumb_id    = get_post_thumbnail_id();
            $has_thumb   = has_post_thumbnail();
            $post_date   = get_the_date( 'Y-m-d' );
            $excerpt     = get_the_excerpt();
            if ( mb_strlen( $excerpt ) > 65 ) {
                $excerpt = mb_substr( $excerpt, 0, 65 ) . '…';
            }
        ?>
        <article class="lsy-news-card reveal<?php echo esc_attr( $delay_class ); ?>">
            <a href="<?php the_permalink(); ?>" class="lsy-card-thumb">
                <?php if ( $has_thumb ) : ?>
                    <?php the_post_thumbnail( 'medium_large', [ 'alt' => get_the_title(), 'loading' => 'lazy' ] ); ?>
                <?php else : ?>
                    <div class="lsy-card-no-img"><span>QIXIANZOE</span></div>
                <?php endif; ?>
                <span class="lsy-card-date"><?php echo esc_html( $post_date ); ?></span>
            </a>
            <div class="lsy-card-body">
                <h3 class="lsy-card-title"><?php the_title(); ?></h3>
                <?php if ( $excerpt ) : ?>
                    <p class="lsy-card-excerpt"><?php echo esc_html( $excerpt ); ?></p>
                <?php endif; ?>
                <a href="<?php the_permalink(); ?>" class="lsy-card-more">閱讀更多 →</a>
            </div>
        </article>
        <?php
            $delay = ( $delay % 3 ) + 1;
        endwhile;
        ?>
    </div>

    <!-- 分頁 -->
    <div class="lsy-pagination">
        <?php
        the_posts_pagination( [
            'mid_size'  => 2,
            'prev_text' => '‹',
            'next_text' => '›',
        ] );
        ?>
    </div>

    <?php else : ?>
    <div class="lsy-news-empty">目前尚無消息，敬請期待。</div>
    <?php endif; ?>
</section>

<!-- Footer -->
<div class="lsy-footer">
    <div class="lsy-footer-social">
        <a href="https://lin.ee/W3vEJLlF" target="_blank" rel="noopener" aria-label="LINE">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596a.599.599 0 0 1-.683-.179l-2.162-2.945v2.527c0 .346-.283.628-.63.628-.345 0-.63-.282-.63-.628V8.108c0-.27.174-.51.432-.596a.6.6 0 0 1 .684.179l2.162 2.944V8.108c0-.346.283-.628.63-.628.346 0 .629.282.629.628v4.771zm-5.741 0c0 .346-.284.629-.63.629-.346 0-.628-.283-.628-.629V8.108c0-.345.282-.63.628-.63.346 0 .63.285.63.63v4.771zm-2.466.629H4.917c-.345 0-.63-.283-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .346-.281.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
        </a>
        <a href="https://www.facebook.com/qixianzoelsy1993/" target="_blank" rel="noopener" aria-label="Facebook">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
        </a>
        <a href="https://www.instagram.com/lsylsy_official" target="_blank" rel="noopener" aria-label="Instagram">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/></svg>
        </a>
        <a href="https://www.youtube.com/@qixianzoe-lsy7563" target="_blank" rel="noopener" aria-label="YouTube">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
        </a>
        <a href="https://weibo.com/lsylsy" target="_blank" rel="noopener" aria-label="微博">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M10.098 20.323c-3.977.391-7.414-1.406-7.672-4.02-.259-2.609 2.759-5.047 6.74-5.441 3.979-.394 7.413 1.404 7.671 4.018.259 2.6-2.759 5.049-6.74 5.443zm5.557-6.131c-.196-.54-.77-.78-1.286-.55-.516.226-.762.81-.566 1.34.19.53.736.77 1.248.58l.008-.004c.513-.215.779-.83.596-1.366zm-1.797-4.245c-3.023-.787-6.49.742-7.818 3.446-.347.706-.497 1.487-.416 2.264.081.779.412 1.516.964 2.101 1.104 1.163 2.742 1.668 4.395 1.44 1.653-.227 3.089-1.19 3.955-2.602.867-1.411 1.044-3.12.479-4.66a4.12 4.12 0 0 0-1.559-1.989zm2.044-4.04c-.238.104-.356.372-.264.61.09.237.348.356.585.266 1.96-.758 4.24-.205 5.66 1.358a4.724 4.724 0 0 1 1.024 4.274c-.053.208.07.417.277.47.209.052.418-.07.47-.277a5.666 5.666 0 0 0-1.225-5.118 6.23 6.23 0 0 0-6.527-1.583zm.99-2.416c-.178.077-.266.275-.198.454s.255.268.432.198c3.133-1.212 6.751-.33 9.055 2.175a7.54 7.54 0 0 1 1.637 6.823c-.052.21.069.42.277.471.21.052.42-.069.471-.277a8.484 8.484 0 0 0-1.844-7.686c-2.629-2.87-6.779-3.863-9.83-2.158zm-6.765 9.695c-.585.063-1.012.563-.953 1.112.059.55.577.949 1.163.886.585-.064 1.013-.563.954-1.112-.06-.549-.578-.949-1.164-.886z"/></svg>
        </a>
        <a href="https://www.wechat.com" target="_blank" rel="noopener" aria-label="微信">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M8.691 2.188C3.891 2.188 0 5.476 0 9.53c0 2.212 1.17 4.203 3.002 5.55a.59.59 0 0 1 .213.665l-.39 1.48c-.019.07-.048.141-.048.213 0 .163.13.295.29.295a.326.326 0 0 0 .167-.054l1.903-1.114a.864.864 0 0 1 .717-.098 10.16 10.16 0 0 0 2.837.403c.276 0 .543-.027.811-.05-.857-2.578.157-5.972 3.032-7.715.55-.34 1.139-.585 1.74-.766C13.23 4.195 11.11 2.188 8.691 2.188zm-2.46 3.479a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1zm4.921 0a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1zm5.448 1.99c-4.157 0-7.524 2.89-7.524 6.452 0 3.563 3.367 6.452 7.524 6.452a8.804 8.804 0 0 0 2.424-.337.713.713 0 0 1 .59.079l1.586.929a.272.272 0 0 0 .14.045.246.246 0 0 0 .242-.247c0-.06-.024-.12-.04-.176l-.324-1.233a.49.49 0 0 1 .177-.553C22.905 17.98 24 16.33 24 14.109c0-3.562-3.367-6.452-7.4-6.452zm-2.47 3.07a.878.878 0 1 1 0 1.756.878.878 0 0 1 0-1.756zm4.94 0a.878.878 0 1 1 0 1.756.878.878 0 0 1 0-1.756z"/></svg>
        </a>
    </div>
    <div class="lsy-footer-cols">
        <div class="lsy-footer-col">
            <h4>關於其仙值</h4>
            <ul><li><a href="/story/">品牌故事</a></li></ul>
        </div>
        <div class="lsy-footer-col">
            <h4>購物資訊</h4>
            <ul>
                <li><a href="/faq/">會員常見問題</a></li>
                <li><a href="/shopping-flow/">購物流程</a></li>
                <li><a href="/return/">退貨與退款</a></li>
                <li><a href="/shipping/">配送與取貨</a></li>
                <li><a href="/overseas/">海外會員購物</a></li>
            </ul>
        </div>
        <div class="lsy-footer-col">
            <h4>服務條款</h4>
            <ul>
                <li><a href="/privacy/">隱私權條款</a></li>
                <li><a href="/terms/">服務條款</a></li>
            </ul>
        </div>
        <div class="lsy-footer-col">
            <h4>海外連結</h4>
            <ul>
                <li><a href="https://m.tb.cn/h.RNlhzzEJABmYcOB" target="_blank">大陸區淘寶官網</a></li>
            </ul>
        </div>
        <div class="lsy-footer-col">
            <h4>客服中心</h4>
            <ul><li><a href="/contact/">聯絡我們</a></li></ul>
            <div class="lsy-footer-service">
                服務時間 周一至周五<br>（不含國定例假日）<br>
                <strong>上午 10:00~12:00</strong><br>
                <strong>下午 13:30~18:00</strong>
            </div>
        </div>
    </div>
    <div class="lsy-footer-copyright">© 2026 安隄美容 | All Rights Reserved | Crafted by Echo & Ragnar ✦</div>
</div><!-- .lsy-footer -->

<!-- 浮動聯絡鈕 -->
<div class="lsy-float-contact">
    <a href="mailto:lsy.fan@msa.hinet.net" class="lsy-float-email" aria-label="Email">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
    </a>
    <a href="https://m.me/qixianzoelsy1993" target="_blank" rel="noopener" class="lsy-float-fb" aria-label="Messenger">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M12 0C5.374 0 0 4.975 0 11.111c0 3.497 1.745 6.616 4.472 8.652V24l4.086-2.242c1.09.301 2.246.464 3.442.464 6.626 0 12-4.974 12-11.111C24 4.975 18.626 0 12 0zm1.191 14.963l-3.055-3.26-5.963 3.26L10.732 8l3.131 3.259L19.752 8l-6.561 6.963z"/></svg>
    </a>
    <a href="tel:+886227786403" class="lsy-float-phone" aria-label="電話">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.24h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.78a16 16 0 0 0 6.29 6.29l.95-.95a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
    </a>
    <a href="https://lin.ee/W3vEJLlF" target="_blank" rel="noopener" class="lsy-float-line" aria-label="LINE">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596a.599.599 0 0 1-.683-.179l-2.162-2.945v2.527c0 .346-.283.628-.63.628-.345 0-.63-.282-.63-.628V8.108c0-.27.174-.51.432-.596a.6.6 0 0 1 .684.179l2.162 2.944V8.108c0-.346.283-.628.63-.628.346 0 .629.282.629.628v4.771zm-5.741 0c0 .346-.284.629-.63.629-.346 0-.628-.283-.628-.629V8.108c0-.345.282-.63.628-.63.346 0 .63.285.63.63v4.771zm-2.466.629H4.917c-.345 0-.63-.283-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .346-.281.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
    </a>
</div>

<script>
/* === Sticky Nav === */
document.addEventListener("DOMContentLoaded", function() {
    var nav    = document.getElementById("lsy-nav");
    var spacer = document.getElementById("lsy-nav-spacer");
    var topBar = document.querySelector(".lsy-top-black");
    window.addEventListener("scroll", function() {
        var threshold = topBar ? topBar.offsetHeight : 100;
        if (window.scrollY > threshold) {
            if (!nav.classList.contains("is-sticky")) {
                spacer.style.height = nav.offsetHeight + "px";
                spacer.classList.add("active");
                nav.classList.add("is-sticky");
            }
        } else {
            nav.classList.remove("is-sticky");
            spacer.classList.remove("active");
        }
    }, { passive: true });
});

/* === Scroll Reveal === */
var revealObs = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
        if (e.isIntersecting) { e.target.classList.add("visible"); revealObs.unobserve(e.target); }
    });
}, { threshold: 0.06 });
document.querySelectorAll(".reveal").forEach(function(el) { revealObs.observe(el); });

/* === 手機版選單 === */
document.querySelectorAll(".lsy-mega-menu > li").forEach(function(item) {
    item.addEventListener("click", function(e) {
        if (window.innerWidth <= 768 && this.classList.contains("has-child-mobile")) {
            e.stopPropagation();
            var isActive = this.classList.contains("active-mobile");
            document.querySelectorAll(".lsy-mega-menu > li").forEach(function(el) { el.classList.remove("active-mobile"); });
            if (!isActive) this.classList.add("active-mobile");
        }
    });
});
document.addEventListener("click", function() {
    document.querySelectorAll(".lsy-mega-menu > li").forEach(function(el) { el.classList.remove("active-mobile"); });
});
</script>

<?php get_footer(); ?>
