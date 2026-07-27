<?php
/**
 * Template Name: LSY Boutique Homepage v2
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

/* === 0. 頁面淡入 === */
body { animation: pageFadeIn 0.7s ease both; }
@keyframes pageFadeIn { from { opacity: 0; } to { opacity: 1; } }

/* === 1. 基礎環境鎖死 === */
* { box-sizing: border-box; }
#masthead, .site-header, #tahefobu-header, .ast-mobile-header-wrap, .main-header-bar-navigation { display: none !important; }
.site-content { padding: 0 !important; margin: 0 !important; }
.site-content > .ast-container { max-width: 100% !important; padding: 0 !important; display: block !important; }
body, html { margin: 0; padding: 0; background: #ffffff; font-family: "DM Sans", "Noto Sans TC", sans-serif; overflow-x: hidden; width: 100%; scroll-behavior: smooth; }

/* === 2. 頂部黑色區域 === */
.lsy-top-black { background-color: #2a2520; width: 100%; position: relative; text-align: center; padding: 12px 0; z-index: 2000; }
.lsy-logo img { height: 80px; width: auto; display: inline-block; vertical-align: middle; }
.lsy-top-links { position: absolute; right: 40px; top: 50%; transform: translateY(-50%); }
.lsy-top-links a { color: #aaaaaa; font-size: 16px; margin-left: 25px; text-decoration: none; transition: 0.3s; }
.lsy-top-links a:hover { color: #ffffff; }

/* === 3. 白色導覽列 + Sticky === */
.lsy-nav-white { background-color: #ffffff; width: 100%; position: relative; z-index: 1500; border-bottom: 1px solid #eee; transition: box-shadow 0.3s; }
.lsy-nav-white.is-sticky { position: fixed; top: 0; left: 0; z-index: 9000; box-shadow: 0 4px 24px rgba(0,0,0,0.13); }
.lsy-nav-spacer { display: none; }
.lsy-nav-spacer.active { display: block; }

.lsy-nav-container { max-width: 1400px; margin: 0 auto; display: flex; align-items: center; justify-content: center; position: relative; }

.lsy-mega-menu { display: flex; list-style: none; margin: 0; padding: 0; }
.lsy-mega-menu > li { position: relative; margin: 0 15px; display: flex; align-items: center; }

.lsy-mega-menu > li > a,
.lsy-mega-menu > li > button.lsy-menu-btn {
    display: block; color: #333; font-size: 16px; font-weight: 600; text-decoration: none;
    padding: 14px 0; transition: 0.3s;
    background: none; border: none; cursor: pointer; font-family: inherit;
    width: auto; margin: 0;
}
.lsy-mega-menu > li:hover > a,
.lsy-mega-menu > li:hover > button.lsy-menu-btn { color: #c8a96e; }

@media (min-width: 769px) {
    .lsy-mega-menu > li > .sub-menu {
        position: absolute; top: 100%; left: 50%; transform: translateX(-50%);
        background-color: #f5f5f5; padding: 30px 40px; box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        display: flex; gap: 60px; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 10000; list-style: none; margin: 0;
    }
    .lsy-mega-menu > li:hover > .sub-menu { opacity: 1 !important; visibility: visible !important; }
}

.lsy-mega-menu .sub-menu > li { min-width: 120px; list-style: none; text-align: left; }
.lsy-mega-menu .sub-menu > li > a,
.lsy-mega-menu .sub-menu > li > button.lsy-menu-btn {
    display: block; font-size: 16px; font-weight: 600; color: #555;
    padding: 0 0 12px; margin-bottom: 15px;
    border-top: none; border-left: none; border-right: none;
    border-bottom: 3px double #999 !important;
    text-decoration: none; background: none;
    cursor: pointer; font-family: inherit; width: 100%; text-align: left;
}
.lsy-mega-menu .sub-menu-inner { list-style: none; padding: 0; margin: 0; }
.lsy-mega-menu .sub-menu-inner a { display: block; padding: 8px 0; color: #666; font-size: 14px; text-decoration: none; transition: 0.2s; }
.lsy-mega-menu .sub-menu-inner a:hover { color: #c8a96e; padding-left: 5px; }

.lsy-nav-icons { position: absolute; right: 30px; top: 50%; transform: translateY(-50%); display: flex; gap: 20px; }
.lsy-nav-line { position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 1400px; border-top: 1px solid #000; border-bottom: 2px solid #000; height: 2px; }

/* === 4. 幻燈片 — Grid 堆疊 + fade + Ken Burns === */
.lsy-slider-wrapper { position: relative; width: 100%; overflow: hidden; background: #2a2520; }
.lsy-slider-track { display: grid; width: 100%; }
.lsy-slide {
    grid-area: 1 / 1;
    width: 100%;
    opacity: 0;
    transition: opacity 0.8s ease;
    pointer-events: none;
}
.lsy-slide.active { opacity: 1; pointer-events: auto; }
.lsy-slide img { width: 100%; height: auto; display: block; transform-origin: center center; }

/* Ken Burns：只在 active 時才執行，切換時由 JS 重置 */
.lsy-slide.active img { animation: kenBurns 8s ease-out forwards; }
@keyframes kenBurns {
    0%   { transform: scale(1)    translate(0, 0); }
    100% { transform: scale(1.07) translate(-0.5%, -0.5%); }
}

/* 幻燈片底部 CTA */
.lsy-slide-cta {
    position: absolute; bottom: 70px; left: 50%; transform: translateX(-50%);
    z-index: 5; white-space: nowrap;
}
.lsy-slide-cta a {
    display: inline-block; color: #fff; text-decoration: none;
    border: 1px solid rgba(255,255,255,0.75);
    padding: 13px 42px; font-size: 14px; letter-spacing: 3px;
    backdrop-filter: blur(4px); background: rgba(0,0,0,0.18);
    transition: background 0.35s, border-color 0.35s, transform 0.35s;
}
.lsy-slide-cta a:hover { background: #c8a96e; border-color: #c8a96e; transform: translateY(-2px); }

/* 箭頭 */
.lsy-arrow {
    cursor: pointer; position: absolute; top: 50%; transform: translateY(-50%);
    width: 45px; height: 70px; background: rgba(0,0,0,0.18); color: #fff;
    font-size: 30px; text-align: center; line-height: 70px; z-index: 10; transition: 0.3s;
    border: none; padding: 0; font-family: inherit;
}
.lsy-arrow:hover { background: rgba(0,0,0,0.6); }
.lsy-next { right: 0; } .lsy-prev { left: 0; }

.lsy-dots-container { position: absolute; bottom: 22px; width: 100%; text-align: center; z-index: 10; }
.lsy-dot {
    cursor: pointer; height: 8px; width: 8px; margin: 0 6px;
    background-color: rgba(255,255,255,0.4); border-radius: 50%;
    display: inline-block; border: none; transition: background 0.4s, transform 0.4s;
}
.lsy-dot.active { background-color: #ffffff; transform: scale(1.5); }

/* === 5. Scroll Reveal === */
.reveal {
    opacity: 0;
    transform: translateY(48px);
    transition: opacity 0.9s ease, transform 0.9s ease;
}
.reveal.visible { opacity: 1; transform: translateY(0); }
.reveal-d1 { transition-delay: 0.13s; }
.reveal-d2 { transition-delay: 0.26s; }

/* === 5.5 品牌 USP === */
.lsy-usp {
    display: grid; grid-template-columns: repeat(4, 1fr);
    background: #faf8f5; border-bottom: 1px solid #ece8e2;
}
.lsy-usp-item {
    display: flex; flex-direction: column; align-items: center;
    padding: 36px 20px; text-align: center;
    border-right: 1px solid #ece8e2;
}
.lsy-usp-item:last-child { border-right: none; }
.lsy-usp-icon {
    width: 40px; height: 40px; margin-bottom: 14px;
    color: #c8a96e;
}
.lsy-usp-title {
    font-size: 0.72rem; font-weight: 500; letter-spacing: 0.14em;
    color: #1a1a1a; text-transform: uppercase; margin-bottom: 6px;
}
.lsy-usp-desc {
    font-size: 0.68rem; color: #888; letter-spacing: 0.04em; line-height: 1.7;
}
@media (max-width: 768px) {
    .lsy-usp { grid-template-columns: repeat(2, 1fr); }
    .lsy-usp-item { padding: 24px 14px; border-bottom: 1px solid #ece8e2; }
    .lsy-usp-item:nth-child(2) { border-right: none; }
}
@media (max-width: 480px) {
    .lsy-usp-title { font-size: 0.65rem; }
    .lsy-usp-desc  { font-size: 0.6rem; }
}

/* === 6. 產品海報 — 橫排三欄 === */
.lsy-products {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    width: 100%; margin: 0; padding: 6px 0;
    background: #2a2520;
}
.lsy-products a {
    display: block; position: relative; overflow: hidden;
    aspect-ratio: 3 / 2;
}
.lsy-products img {
    width: 100% !important; height: 100% !important;
    max-width: none !important; object-fit: cover;
    display: block;
    transition: transform 0.6s cubic-bezier(0.25,0.46,0.45,0.94);
}
.lsy-products a:hover img { transform: scale(1.06); }

.hover-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(10,8,5,0.88) 0%, rgba(10,8,5,0.32) 50%, rgba(10,8,5,0.05) 100%);
    display: flex; flex-direction: column; justify-content: flex-end;
    align-items: center; text-align: center;
    padding: 22px 20px 14px;
    transition: background 0.4s;
    pointer-events: none;
}
.lsy-products a:hover .hover-overlay {
    background: linear-gradient(to top, rgba(10,8,5,0.95) 0%, rgba(10,8,5,0.48) 55%, rgba(10,8,5,0.08) 100%);
}
.lsy-card-cat {
    font-size: 0.7rem; letter-spacing: 0.2em; font-weight: 500;
    color: #c8a96e; text-transform: uppercase; margin-bottom: 7px;
    text-shadow: 0 1px 4px rgba(0,0,0,0.6);
}
.lsy-card-name {
    font-size: 0.82rem; font-weight: 400;
    letter-spacing: 0.05em; color: #f0e8d8; margin-bottom: 12px;
    text-shadow: 0 1px 6px rgba(0,0,0,0.65);
}
.lsy-card-cta {
    font-size: 0.62rem; letter-spacing: 0.16em; color: #c8a96e;
    border: 1px solid rgba(200,169,110,0.55); padding: 7px 18px;
    opacity: 0; transform: translateY(8px);
    transition: opacity 0.3s, transform 0.3s;
}
.lsy-card-cta::after { content: ' →'; }
.lsy-products a:hover .lsy-card-cta { opacity: 1; transform: translateY(0); }

@media (max-width: 1024px) {
    .lsy-products { grid-template-columns: repeat(2, 1fr); }
    .lsy-products a:nth-child(3) { grid-column: 1 / -1; aspect-ratio: 3 / 1; }
}
@media (max-width: 768px) {
    .lsy-products { grid-template-columns: 1fr; gap: 2px; }
    .lsy-products a,
    .lsy-products a:nth-child(3) { aspect-ratio: 3 / 2; grid-column: auto; }
    /* 手機無 hover，直接顯示按鈕 */
    .lsy-card-cta { opacity: 1; transform: translateY(0); }
    .lsy-card-name { font-size: 0.85rem; }
    .lsy-card-cat { font-size: 0.5rem; letter-spacing: 0.14em; }
}

/* === 7. EVENT 標題 === */
.lsy-event-heading {
    text-align: center; margin: 64px 0 32px;
}
.lsy-event-heading .eyebrow {
    display: block; font-size: 0.62rem; letter-spacing: 0.2em;
    color: #c8a96e; text-transform: uppercase; margin-bottom: 14px; font-weight: 500;
}
.lsy-event-heading h2 {
    font-size: 0.85rem; color: #1a1a1a; letter-spacing: 0.2em; font-weight: 400;
    margin: 0;
}
.lsy-event-heading h2::after {
    content: ''; display: block; width: 28px; height: 1px;
    background: #c8a96e; margin: 14px auto 0;
}

/* EVENT 圖片 */
.lsy-events { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; max-width: 100%; margin: 0; padding: 0 0 6px; background: #2a2520; }
.lsy-events a { display: block; overflow: hidden; position: relative; aspect-ratio: 16/9; }
.lsy-events img { width: 100%; height: 100%; object-fit: cover; object-position: center center; display: block; transition: transform 0.6s cubic-bezier(0.25,0.46,0.45,0.94); }
.lsy-events a:hover img { transform: scale(1.05); }
/* 暖色濾鏡：統一色溫至品牌金棕調 */
.lsy-events a::before {
    content: ""; position: absolute; inset: 0; z-index: 1; pointer-events: none;
    background: rgba(180,140,60,0.13);
    mix-blend-mode: multiply;
}
.lsy-events .event-overlay {
    position: absolute; inset: 0; z-index: 2;
    background: linear-gradient(to top, rgba(10,8,5,0.82) 0%, transparent 55%);
    display: flex; flex-direction: column; justify-content: flex-end;
    padding: 22px 20px; pointer-events: none; transition: background 0.4s;
}
.lsy-events a:hover .event-overlay {
    background: linear-gradient(to top, rgba(10,8,5,0.92) 0%, rgba(10,8,5,0.3) 70%, transparent 100%);
}
.lsy-events .event-cat { font-size: 0.62rem; letter-spacing: 0.2em; color: #c8a96e; text-transform: uppercase; margin-bottom: 6px; font-weight: 500; }
.lsy-events .event-name { font-size: 0.88rem; font-weight: 400; letter-spacing: 0.05em; color: #ffffff; text-shadow: 0 1px 6px rgba(0,0,0,0.7); }
@media (max-width: 768px) {
    .lsy-events { grid-template-columns: 1fr; }
    .lsy-events img { height: auto; }
}

/* === 8. 影片區塊（移除三角分隔、深色背景） === */
.lsy-fancy-divider { display: none; }
.lsy-video-section { background-color: #2a2520; padding: 80px 20px 100px; }
.lsy-video-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1.6fr; gap: 60px; align-items: center; }
.lsy-video-text h2 { color: #e8d5a0; font-size: 1.8rem; margin-bottom: 20px; font-weight: 400; letter-spacing: 0.06em; }
.lsy-video-text p { color: rgba(232,213,160,0.65); font-size: 0.85rem; letter-spacing: 0.04em; line-height: 1.9; }
.lsy-video-line { border: 0; border-top: 1px solid rgba(200,169,110,0.4); margin: 24px 0; width: 48px; }

/* YouTube Facade */
.lsy-yt-facade {
    position: relative; padding-bottom: 56.25%; height: 0;
    cursor: pointer; overflow: hidden;
    box-shadow: 0 20px 50px rgba(0,0,0,0.18);
}
.lsy-yt-facade img {
    position: absolute; top: 0; left: 0; width: 100%; height: 100%;
    object-fit: cover; opacity: 0.85; transition: opacity 0.3s, transform 0.5s;
}
.lsy-yt-facade:hover img { opacity: 1; transform: scale(1.03); }
.lsy-yt-play {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
    width: 68px; height: 48px; background: rgba(212,0,0,0.9); border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    transition: background 0.2s, transform 0.2s; pointer-events: none;
}
.lsy-yt-facade:hover .lsy-yt-play { background: #d40000; transform: translate(-50%, -50%) scale(1.1); }
.lsy-yt-play::after {
    content: ''; border-style: solid;
    border-width: 11px 0 11px 19px;
    border-color: transparent transparent transparent #fff;
    margin-left: 3px;
}
.lsy-yt-facade iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }

/* =============================================
   手機版 (768px 以下)
   ============================================= */
@media (max-width: 768px) {
    .lsy-top-black { padding: 15px 0; height: auto; }
    .lsy-logo img { height: 65px; margin-bottom: 10px; }
    .lsy-top-links { position: static; transform: none; display: flex; justify-content: center; gap: 12px; padding: 0 10px; }
    .lsy-top-links a { margin: 0; font-size: 13px; }

    .lsy-nav-white { padding: 10px 0; }
    .lsy-nav-container { flex-direction: column; height: auto; padding: 0; position: static; }

    .lsy-mega-menu { flex-wrap: wrap; justify-content: center; gap: 6px; width: 100%; padding: 0 10px !important; position: static; }
    .lsy-mega-menu > li { margin: 2px; position: static; }
    .lsy-mega-menu > li > a,
    .lsy-mega-menu > li > button.lsy-menu-btn {
        padding: 8px 14px; font-size: 13px;
        background: #f2f2f2 !important; border-radius: 4px;
        width: auto; text-align: center;
    }
    .lsy-mega-menu > li > .sub-menu {
        display: none !important;
        position: absolute !important; left: 0 !important; top: 100% !important;
        width: 100vw !important; background: #fdfdfd !important;
        border-top: 1px solid #ddd; border-bottom: 3px solid #c8a96e;
        padding: 30px 20px !important;
        flex-direction: row !important; flex-wrap: wrap !important;
        justify-content: center !important; gap: 30px !important;
        z-index: 999999 !important; box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }
    .lsy-mega-menu > li.active-mobile > .sub-menu { display: flex !important; }
    .lsy-mega-menu .sub-menu > li > button.lsy-menu-btn { font-size: 15px; pointer-events: auto !important; }

    .lsy-nav-icons { position: static; transform: none; justify-content: center; margin-top: 15px; width: 100%; }
    .lsy-nav-line { display: none; }

    .lsy-slide-cta { bottom: 28px; }
    .lsy-slide-cta a { padding: 10px 24px; font-size: 12px; letter-spacing: 2px; }

    .lsy-video-container { grid-template-columns: 1fr; text-align: center; }
}

/* === 超小螢幕 (480px 以下) === */
@media (max-width: 480px) {
    .lsy-logo img { height: 52px; }
    .lsy-top-links a { font-size: 11px; }

    .lsy-mega-menu > li > a,
    .lsy-mega-menu > li > button.lsy-menu-btn { padding: 6px 10px; font-size: 12px; }

    .lsy-card-name { font-size: 0.85rem; }
    .lsy-card-cat  { font-size: 0.5rem; letter-spacing: 0.12em; }

    .lsy-events img { height: auto; }
    .lsy-events .event-name { font-size: 0.78rem; }

    .lsy-event-heading { margin: 40px 0 20px; }
    .lsy-event-heading h2 { font-size: 0.75rem; letter-spacing: 0.14em; }

    .lsy-video-text h2 { font-size: 1.4rem; }
    .lsy-video-section { padding: 50px 16px 70px; }

    .lsy-footer { padding: 40px 16px 0; }
    .lsy-footer-cols { grid-template-columns: 1fr 1fr; gap: 14px; }
    .lsy-float-contact a { width: 38px; height: 38px; }
}

/* === 9. Footer 聯絡資訊 === */
.lsy-footer {
    background: #2a2520; color: #ccc; padding: 60px 30px 0;
    font-size: 14px; line-height: 1.8;
}
.lsy-footer-social {
    text-align: center; margin-bottom: 50px;
    display: flex; justify-content: center; gap: 22px;
}
.lsy-footer-social a {
    display: inline-flex; align-items: center; justify-content: center;
    width: 44px; height: 44px; border-radius: 50%;
    border: 1px solid rgba(255,255,255,0.25);
    color: #ccc; text-decoration: none; transition: 0.3s;
}
.lsy-footer-social a:hover { border-color: #c8a96e; color: #c8a96e; background: rgba(200,169,110,0.12); }
.lsy-footer-cols {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 30px;
    max-width: 1200px; margin: 0 auto 50px;
}
.lsy-footer-col h4 {
    color: #fff; font-size: 15px; font-weight: 700;
    margin: 0 0 18px; letter-spacing: 1px;
}
.lsy-footer-col ul { list-style: none; margin: 0; padding: 0; }
.lsy-footer-col ul li { margin-bottom: 8px; }
.lsy-footer-col ul li a {
    color: #aaa; text-decoration: none; font-size: 13px;
    transition: color 0.2s, padding-left 0.2s;
    display: inline-block;
}
.lsy-footer-col ul li a::before { content: "+ "; color: #c8a96e; }
.lsy-footer-col ul li a:hover { color: #fff; padding-left: 4px; }
.lsy-footer-service { font-size: 13px; color: #888; line-height: 2; }
.lsy-footer-service strong { color: #ccc; }
.lsy-footer-copyright {
    border-top: 1px solid rgba(255,255,255,0.08);
    padding: 22px 0; text-align: center;
    font-size: 12px; color: #666; letter-spacing: 1px;
}

/* 右側浮動聯絡鈕 */
.lsy-float-contact {
    position: fixed; right: 18px; top: 50%; transform: translateY(-50%);
    display: flex; flex-direction: column; gap: 10px; z-index: 8000;
}
.lsy-float-contact a {
    display: flex; align-items: center; justify-content: center;
    width: 52px; height: 52px; border-radius: 50%;
    text-decoration: none; color: #fff;
    box-shadow: 0 3px 10px rgba(0,0,0,0.25);
    transition: transform 0.2s, box-shadow 0.2s;
}
.lsy-float-contact a:hover { transform: scale(1.12); box-shadow: 0 6px 18px rgba(0,0,0,0.35); }
.lsy-float-email   { background: #2563eb; }
.lsy-float-fb      { background: #0d77f2; }
.lsy-float-phone   { background: #16a34a; }
.lsy-float-line    { background: #06c755; }

@media (max-width: 768px) {
    .lsy-footer-cols { grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .lsy-float-contact { right: 10px; }
    .lsy-float-contact a { width: 44px; height: 44px; }
}

/* === 顧客評價 === */
.lsy-reviews {
    background: #faf8f5; padding: 72px 30px;
}
.lsy-reviews-heading {
    text-align: center; margin-bottom: 48px;
}
.lsy-reviews-heading .eyebrow {
    display: block; font-size: 0.62rem; letter-spacing: 0.2em; font-weight: 500;
    color: #c8a96e; text-transform: uppercase; margin-bottom: 12px;
}
.lsy-reviews-heading h2 {
    font-size: 0.85rem; color: #1a1a1a; letter-spacing: 0.2em; font-weight: 400; margin: 0;
}
.lsy-reviews-heading h2::after {
    content: ''; display: block; width: 28px; height: 1px;
    background: #c8a96e; margin: 14px auto 0;
}
.lsy-reviews-grid {
    display: grid; grid-template-columns: repeat(3, 1fr);
    gap: 24px; max-width: 1100px; margin: 0 auto;
}
.lsy-review-card {
    background: #fff; padding: 32px 28px;
    border: 1px solid #ece8e2;
    display: flex; flex-direction: column; gap: 14px;
}
.lsy-review-stars { color: #c8a96e; font-size: 0.9rem; letter-spacing: 2px; }
.lsy-review-text {
    font-size: 0.82rem; color: #555; line-height: 1.9;
    letter-spacing: 0.03em; flex: 1;
}
.lsy-review-text::before { content: '\201C'; color: #c8a96e; font-size: 1.4rem; line-height: 0; vertical-align: -0.4em; margin-right: 2px; }
.lsy-review-author {
    font-size: 0.68rem; color: #999; letter-spacing: 0.1em;
    border-top: 1px solid #ece8e2; padding-top: 14px;
}
.lsy-review-author strong { color: #333; display: block; margin-bottom: 3px; font-weight: 500; }
@media (max-width: 768px) {
    .lsy-reviews { padding: 48px 20px; }
    .lsy-reviews-grid { grid-template-columns: 1fr; gap: 16px; max-width: 480px; }
}
@media (max-width: 480px) {
    .lsy-review-card { padding: 24px 20px; }
    .lsy-review-text { font-size: 0.78rem; }
}

/* === 區塊分隔線 === */
.lsy-divider {
    width: 100%; height: 1px;
    background: linear-gradient(to right, transparent 0%, rgba(200,169,110,0.35) 20%, rgba(200,169,110,0.35) 80%, transparent 100%);
}
.lsy-divider-dark {
    background: linear-gradient(to right, transparent 0%, rgba(200,169,110,0.2) 20%, rgba(200,169,110,0.2) 80%, transparent 100%);
}

/* === EVENT CTA === */
.lsy-event-cta-wrap { background: #fff; text-align: center; padding: 36px 20px; }
.lsy-event-cta-btn {
    display: inline-block; font-size: 0.65rem; letter-spacing: 0.22em;
    color: #1a1a1a; text-transform: uppercase; text-decoration: none;
    border: 1px solid #1a1a1a; padding: 13px 40px;
    transition: background 0.3s, color 0.3s;
}
.lsy-event-cta-btn:hover { background: #1a1a1a; color: #fff; }
@media (max-width: 480px) {
    .lsy-event-cta-btn { padding: 11px 28px; font-size: 0.6rem; }
}

/* === 公告跑馬燈 === */
.lsy-marquee-bar {
    background: #2a2520; overflow: hidden; white-space: nowrap;
    border-top: 1px solid rgba(200,169,110,0.2);
    border-bottom: 1px solid rgba(200,169,110,0.2);
    padding: 10px 0;
}
.lsy-marquee-track {
    display: inline-flex; animation: marqueeScroll 28s linear infinite;
}
.lsy-marquee-bar:hover .lsy-marquee-track { animation-play-state: paused; }
@keyframes marqueeScroll {
    0%   { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}
.lsy-marquee-item {
    display: inline-flex; align-items: center; gap: 10px;
    font-size: 0.68rem; letter-spacing: 0.18em; color: #c8a96e;
    text-transform: uppercase; padding: 0 48px;
}
.lsy-marquee-item .dot {
    width: 4px; height: 4px; border-radius: 50%;
    background: rgba(200,169,110,0.5); flex-shrink: 0;
}
@media (max-width: 768px) {
    .lsy-marquee-item { font-size: 0.6rem; letter-spacing: 0.12em; padding: 0 28px; }
    .lsy-marquee-track { animation-duration: 20s; }
}
@media (max-width: 480px) {
    .lsy-marquee-item { font-size: 0.55rem; padding: 0 20px; }
    .lsy-marquee-bar { padding: 8px 0; }
}

/* === 捲動進度條 === */
.promo-scroll-bar {
    position: fixed; top: 0; left: 0; height: 3px;
    background: linear-gradient(90deg, #c8a96e, #c8a96e, #c8a96e); background-size: 200% 100%;
    animation: shimmerBar 2s linear infinite; z-index: 99999; width: 0%; transition: width 0.08s linear;
    box-shadow: 0 0 8px rgba(200,169,110,0.6);
}
@keyframes shimmerBar { 0% { background-position: 0% 0; } 100% { background-position: 200% 0; } }
</style>

<div class="promo-scroll-bar" id="promo-scroll-bar"></div>

<!-- 頂部黑色區域 -->
<div class="lsy-top-black">
    <a href="/" class="lsy-logo">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/04/白.png" alt="LSY 其仙值">
    </a>
    <div class="lsy-top-links">
        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">會員中心</a>
            <a href="<?php echo esc_url( wc_get_cart_url() ); ?>">購物車</a>
        <?php endif; ?>
        <a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>">登出</a>
    </div>
</div>

<!-- 公告跑馬燈 -->
<div class="lsy-marquee-bar">
    <div class="lsy-marquee-track">
        <?php
        $items = [
            '天然植萃・溫和無負擔',
            '資深顧問 1v1 線上服務',
            '滿 $1,000 免運費',
            '新品上市・純臻顏系列',
            '購物滿額享好禮',
            '台灣製造・品質保證',
            '天然植萃・溫和無負擔',
            '資深顧問 1v1 線上服務',
            '滿 $1,000 免運費',
            '新品上市・純臻顏系列',
            '購物滿額享好禮',
            '台灣製造・品質保證',
        ];
        foreach ( $items as $item ) : ?>
            <span class="lsy-marquee-item"><span class="dot"></span><?php echo esc_html( $item ); ?></span>
        <?php endforeach; ?>
    </div>
</div>

<!-- 白色導覽列 -->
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
            <li><a href="/category/new/">最新消息</a></li>
        </ul>
        <div class="lsy-nav-icons">
            <a href="/cart/" aria-label="購物車" style="position:relative; color:#333;">
                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
            </a>
        </div>
    </div>
    <div class="lsy-nav-line"></div>
</div>
<div class="lsy-nav-spacer" id="lsy-nav-spacer"></div>

<!-- 幻燈片（Grid + fade + Ken Burns） -->
<div class="lsy-slider-wrapper">
    <div class="lsy-slider-track">
        <div class="lsy-slide active">
            <img src="<?php echo esc_url( $base_url ); ?>/2026/04/其仙值純臻顏系列.jpg" alt="其仙值純臻顏系列" loading="eager" fetchpriority="high">
        </div>
        <div class="lsy-slide">
            <img src="<?php echo esc_url( $base_url ); ?>/2026/04/超彈潤美容液.jpg" alt="超彈潤美容液">
        </div>
        <div class="lsy-slide">
            <img src="<?php echo esc_url( $base_url ); ?>/2026/04/周年鉅獻.jpg" alt="周年鉅獻">
        </div>
    </div>
    <div class="lsy-slide-cta">
        <a href="/shop/">立即探索</a>
    </div>
    <button class="lsy-arrow lsy-prev" aria-label="上一張" onclick="manualMove(-1)">&#10094;</button>
    <button class="lsy-arrow lsy-next" aria-label="下一張" onclick="manualMove(1)">&#10095;</button>
    <div class="lsy-dots-container">
        <span class="lsy-dot active" onclick="manualJump(1)"></span>
        <span class="lsy-dot" onclick="manualJump(2)"></span>
        <span class="lsy-dot" onclick="manualJump(3)"></span>
    </div>
</div>

<!-- 品牌 USP -->
<div class="lsy-usp">
    <div class="lsy-usp-item reveal">
        <svg class="lsy-usp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
            <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/>
        </svg>
        <div class="lsy-usp-title">台灣在地品牌</div>
        <div class="lsy-usp-desc">創立於 1993 年<br>深耕美容保養三十年</div>
    </div>
    <div class="lsy-usp-item reveal reveal-d1">
        <svg class="lsy-usp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
        </svg>
        <div class="lsy-usp-title">天然植萃配方</div>
        <div class="lsy-usp-desc">嚴選大自然植物精萃<br>溫和安心零負擔</div>
    </div>
    <div class="lsy-usp-item reveal reveal-d2">
        <svg class="lsy-usp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        <div class="lsy-usp-title">資深顧問服務</div>
        <div class="lsy-usp-desc">1v1 專業線上諮詢<br>精準解答肌膚問題</div>
    </div>
    <div class="lsy-usp-item reveal reveal-d2">
        <svg class="lsy-usp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
            <rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
        </svg>
        <div class="lsy-usp-title">滿額免運到府</div>
        <div class="lsy-usp-desc">訂單滿 $1,000<br>全台免運費配送</div>
    </div>
</div>

<div class="lsy-divider"></div>
<!-- 產品海報 — 橫排三欄 -->
<div class="lsy-products">
    <a href="/product-category/maintenance/" class="reveal" aria-label="前往保養系列">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/06/安瓶-2026.png" alt="賦活精純安瓶" loading="lazy">
        <div class="hover-overlay">
            <div class="lsy-card-cat">Skincare</div>
            <div class="lsy-card-name">賦活精純安瓶</div>
            <div class="lsy-card-cta">立即探索</div>
        </div>
    </a>
    <a href="/product-category/make-up/" class="reveal reveal-d1" aria-label="前往彩妝系列">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/06/彩妝系列-2026.png" alt="彩妝系列" loading="lazy">
        <div class="hover-overlay">
            <div class="lsy-card-cat">Make Up</div>
            <div class="lsy-card-name">彩妝系列</div>
            <div class="lsy-card-cta">立即探索</div>
        </div>
    </a>
    <a href="/product/基礎三部曲/" class="reveal reveal-d2" aria-label="前往基礎三部曲商品頁">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/06/基礎三部曲-2026.jpg" alt="基礎三部曲" loading="lazy">
        <div class="hover-overlay">
            <div class="lsy-card-cat">Bestseller</div>
            <div class="lsy-card-name">基礎三部曲</div>
            <div class="lsy-card-cta">立即探索</div>
        </div>
    </a>
</div>

<div class="lsy-divider"></div>
<!-- EVENT 區塊 -->
<div class="lsy-event-heading reveal">
    <span class="eyebrow">Special Offer</span>
    <h2>EVENT 活動</h2>
</div>
<div class="lsy-events">
    <a href="/product-category/discount-group/" class="reveal" aria-label="前往線上特惠">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/06/event-product-1-2026.png" alt="其仙值精純系列" loading="lazy">
        <div class="event-overlay">
            <div class="event-cat">Special Offer</div>
            <div class="event-name">精純系列套組</div>
        </div>
    </a>
    <a href="/product-category/discount-group/" class="reveal reveal-d1" aria-label="前往線上特惠">
        <img src="<?php echo esc_url( $base_url ); ?>/2026/06/event-product-2-2026.jpg" alt="其仙值精純霜系列" loading="lazy">
        <div class="event-overlay">
            <div class="event-cat">Special Offer</div>
            <div class="event-name">精純霜系列套組</div>
        </div>
    </a>
</div>

<!-- EVENT CTA -->
<div class="lsy-event-cta-wrap">
    <a href="/product-category/discount-group/" class="lsy-event-cta-btn">查看全部活動</a>
</div>

<!-- 顧客評價（暫隱藏，待補真實評價後移除 style） -->
<div class="lsy-reviews" style="display:none">
    <div class="lsy-reviews-heading reveal">
        <span class="eyebrow">Customer Reviews</span>
        <h2>顧客真實心得</h2>
    </div>
    <div class="lsy-reviews-grid">
        <div class="lsy-review-card reveal">
            <div class="lsy-review-stars">★★★★★</div>
            <div class="lsy-review-text">用了純臻顏系列快三個月，膚質明顯變得細緻，上妝前的保濕感非常好。顧問推薦的組合真的很適合我的膚況，下次還會繼續購買。</div>
            <div class="lsy-review-author">
                <strong>陳小姐</strong>購買・純臻顏保濕系列
            </div>
        </div>
        <div class="lsy-review-card reveal reveal-d1">
            <div class="lsy-review-stars">★★★★★</div>
            <div class="lsy-review-text">之前對台灣保養品牌有點猶豫，透過線上顧問諮詢後才了解成分和適合我的產品。卸妝蜜溫和不刺激，敏感肌也能安心使用。</div>
            <div class="lsy-review-author">
                <strong>林小姐</strong>購買・臉部深層卸妝蜜
            </div>
        </div>
        <div class="lsy-review-card reveal reveal-d2">
            <div class="lsy-review-stars">★★★★★</div>
            <div class="lsy-review-text">基礎三部曲是我的日常必備，化妝水和乳液的質地非常清爽。1v1 顧問服務讓我更了解怎麼保養，感覺整個品牌很用心。</div>
            <div class="lsy-review-author">
                <strong>王小姐</strong>購買・基礎三部曲
            </div>
        </div>
    </div>
</div>

<div class="lsy-divider"></div>
<!-- 影片區塊 -->
<div class="lsy-fancy-divider">
    <svg preserveAspectRatio="none" viewBox="0 0 100 100" version="1.1" xmlns="http://www.w3.org/2000/svg">
        <path d="M0 100 L50 2 L100 100 Z" style="fill: #e7e7e7;"></path>
    </svg>
</div>
<div class="lsy-video-section">
    <div class="lsy-video-container reveal">
        <div class="lsy-video-text">
            <h2>天然溫和卸妝</h2>
            <hr class="lsy-video-line">
            <p style="font-size:18px; color:#666; margin-bottom:15px;">【臉部深層卸妝蜜】自然植萃</p>
            <p>取自大自然植物精萃，溫和卸妝完全無負擔。</p>
        </div>
        <div class="lsy-yt-facade" id="lsy-yt" data-vid="DwKABXoGmd8">
            <img src="https://img.youtube.com/vi/DwKABXoGmd8/hqdefault.jpg" alt="天然溫和卸妝影片" loading="lazy">
            <div class="lsy-yt-play"></div>
        </div>
    </div>
</div>

<!-- Footer 聯絡資訊 -->
<div class="lsy-footer">
    <!-- 社群圖示 -->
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

    <!-- 連結欄 -->
    <div class="lsy-footer-cols">
        <div class="lsy-footer-col">
            <h4>關於其仙值</h4>
            <ul>
                <li><a href="/story/">品牌故事</a></li>
            </ul>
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
            <ul>
                <li><a href="/contact/">聯絡我們</a></li>
            </ul>
            <div class="lsy-footer-service">
                服務時間 周一至周五<br>
                （不含國定例假日）<br>
                <strong>上午 10:00~12:00</strong><br>
                <strong>下午 13:30~18:00</strong>
            </div>
        </div>
    </div>

    <div class="lsy-footer-copyright">
        © 2026 安隄美容 | All Rights Reserved | Crafted by Echo & Ragnar ✦
    </div>
</div><!-- .lsy-footer -->

<!-- 右側浮動聯絡鈕 -->
<div class="lsy-float-contact">
    <a href="mailto:lsy.fan@msa.hinet.net" class="lsy-float-email" aria-label="Email 客服">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
    </a>
    <a href="https://m.me/qixianzoelsy1993" target="_blank" rel="noopener" class="lsy-float-fb" aria-label="Facebook Messenger">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M12 0C5.374 0 0 4.975 0 11.111c0 3.497 1.745 6.616 4.472 8.652V24l4.086-2.242c1.09.301 2.246.464 3.442.464 6.626 0 12-4.974 12-11.111C24 4.975 18.626 0 12 0zm1.191 14.963l-3.055-3.26-5.963 3.26L10.732 8l3.131 3.259L19.752 8l-6.561 6.963z"/></svg>
    </a>
    <a href="tel:+886227786403" class="lsy-float-phone" aria-label="電話客服">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.24h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.78a16 16 0 0 0 6.29 6.29l.95-.95a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
    </a>
    <a href="https://lin.ee/W3vEJLlF" target="_blank" rel="noopener" class="lsy-float-line" aria-label="LINE 客服">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596a.599.599 0 0 1-.683-.179l-2.162-2.945v2.527c0 .346-.283.628-.63.628-.345 0-.63-.282-.63-.628V8.108c0-.27.174-.51.432-.596a.6.6 0 0 1 .684.179l2.162 2.944V8.108c0-.346.283-.628.63-.628.346 0 .629.282.629.628v4.771zm-5.741 0c0 .346-.284.629-.63.629-.346 0-.628-.283-.628-.629V8.108c0-.345.282-.63.628-.63.346 0 .63.285.63.63v4.771zm-2.466.629H4.917c-.345 0-.63-.283-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .346-.281.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
    </a>
</div>

<script>
/* === 幻燈片 === */
let currentIdx = 0;
let autoTimer;

function updateSlides(n) {
    const slides = document.querySelectorAll(".lsy-slide");
    const dots   = document.querySelectorAll(".lsy-dot");
    if (n >= slides.length) currentIdx = 0;
    else if (n < 0) currentIdx = slides.length - 1;
    else currentIdx = n;

    slides.forEach(function(s) { s.classList.remove("active"); });
    dots.forEach(function(d) { d.classList.remove("active"); });

    /* Ken Burns 重置：強制瀏覽器重新觸發 animation */
    var nextImg = slides[currentIdx].querySelector("img");
    nextImg.style.animation = "none";
    nextImg.offsetHeight; /* reflow */
    nextImg.style.animation = "";

    slides[currentIdx].classList.add("active");
    dots[currentIdx].classList.add("active");
}

function startAuto() {
    autoTimer = setInterval(function() { updateSlides(currentIdx + 1); }, 6000);
}
function manualMove(n) { clearInterval(autoTimer); updateSlides(currentIdx + n); startAuto(); }
function manualJump(n) { clearInterval(autoTimer); updateSlides(n - 1); startAuto(); }

document.addEventListener("DOMContentLoaded", startAuto);

/* === Scroll Reveal（Intersection Observer，無需任何 library） === */
var revealObserver = new IntersectionObserver(function(entries) {
    entries.forEach(function(entry) {
        if (entry.isIntersecting) {
            entry.target.classList.add("visible");
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.12 });

document.querySelectorAll(".reveal").forEach(function(el) {
    revealObserver.observe(el);
});

/* === Sticky Nav === */
document.addEventListener("DOMContentLoaded", function() {
    var nav    = document.getElementById("lsy-nav");
    var spacer = document.getElementById("lsy-nav-spacer");
    var topBar = document.querySelector(".lsy-top-black");

    window.addEventListener("scroll", function() {
        var threshold = topBar ? topBar.offsetHeight : 160;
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

/* === Scroll Progress === */
var sb = document.getElementById("promo-scroll-bar");
if (sb) { window.addEventListener("scroll", function() { var d = document.body.scrollHeight - window.innerHeight; sb.style.width = (d > 0 ? (window.scrollY / d) * 100 : 0) + "%"; }, { passive: true }); }

/* === YouTube Facade === */
document.getElementById("lsy-yt").addEventListener("click", function() {
    var vid = this.dataset.vid;
    this.innerHTML = '<iframe src="https://www.youtube.com/embed/' + vid
        + '?autoplay=1" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>';
});

/* === 手機版選單 === */
document.querySelectorAll(".lsy-mega-menu > li").forEach(function(item) {
    item.addEventListener("click", function(e) {
        if (window.innerWidth <= 768 && this.classList.contains("has-child-mobile")) {
            e.stopPropagation();
            var isActive = this.classList.contains("active-mobile");
            document.querySelectorAll(".lsy-mega-menu > li").forEach(function(el) {
                el.classList.remove("active-mobile");
            });
            if (!isActive) this.classList.add("active-mobile");
        }
    });
});
document.addEventListener("click", function() {
    document.querySelectorAll(".lsy-mega-menu > li").forEach(function(el) {
        el.classList.remove("active-mobile");
    });
});
</script>


<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "name": "其仙值 QIXIANZOE-LSY",
      "alternateName": "LSY 其仙值",
      "url": "<?php echo esc_url( home_url() ); ?>",
      "logo": "<?php echo esc_url( $base_url ); ?>/2026/04/白.png",
      "contactPoint": {
        "@type": "ContactPoint",
        "telephone": "+886-2-2778-6403",
        "contactType": "customer service",
        "availableLanguage": "Chinese"
      },
      "sameAs": [
        "https://www.facebook.com/qixianzoelsy1993/",
        "https://www.instagram.com/lsylsy_official",
        "https://www.youtube.com/@qixianzoe-lsy7563",
        "https://lin.ee/W3vEJLlF"
      ]
    },
    {
      "@type": "WebSite",
      "url": "<?php echo esc_url( home_url() ); ?>",
      "name": "其仙值 QIXIANZOE-LSY",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "<?php echo esc_url( home_url() ); ?>/?s={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    }
  ]
}
</script>

<?php get_footer(); ?>
