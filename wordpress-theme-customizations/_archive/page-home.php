<?php
/**
 * Template Name: LSY Boutique Homepage
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header(); 
$upload_dir = wp_get_upload_dir();
$base_url = $upload_dir['baseurl'];
?>

<style>
/* === 1. 基礎環境鎖死 (不變動) === */
* { box-sizing: border-box; }
#masthead, .site-header, #tahefobu-header, .ast-mobile-header-wrap, .main-header-bar-navigation { display: none !important; }
.site-content { padding: 0 !important; margin: 0 !important; }
.site-content > .ast-container { max-width: 100% !important; padding: 0 !important; display: block !important; }
body, html { margin: 0; padding: 0; background: #ffffff; font-family: "Noto Sans TC", sans-serif; overflow-x: hidden; width: 100%; }

/* === 2. 頂部黑色區域 (電腦版) === */
.lsy-top-black { background-color: #000000; width: 100%; position: relative; text-align: center; padding: 30px 0; z-index: 2000; }
.lsy-logo img { height: 120px; width: auto; display: inline-block; vertical-align: middle; }
.lsy-top-links { position: absolute; right: 40px; top: 50%; transform: translateY(-50%); }
.lsy-top-links a { color: #aaaaaa; font-size: 16px; margin-left: 25px; text-decoration: none; transition: 0.3s; }
.lsy-top-links a:hover { color: #ffffff; }

/* === 3. 白色導覽列 (電腦版) === */
.lsy-nav-white { background-color: #ffffff; width: 100%; position: relative; z-index: 1500; border-bottom: 1px solid #eee; }
.lsy-nav-container { max-width: 1400px; margin: 0 auto; display: flex; align-items: center; justify-content: center; position: relative; }

.lsy-mega-menu { display: flex; list-style: none; margin: 0; padding: 0; }
.lsy-mega-menu > li { position: relative; margin: 0 15px; }
.lsy-mega-menu > li > a { display: block; color: #333; font-size: 16px; font-weight: 600; text-decoration: none; padding: 25px 0; transition: 0.3s; }
.lsy-mega-menu > li:hover > a { color: #9b8143; }

/* 電腦版彈窗邏輯 (大於 769px 生效) */
@media (min-width: 769px) {
    .lsy-mega-menu > li > .sub-menu {
        position: absolute; top: 100%; left: 50%; transform: translateX(-50%);
        background-color: #f5f5f5; padding: 30px 40px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); 
        display: flex; gap: 60px; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 10000; list-style: none; margin: 0;
    }
    .lsy-mega-menu > li:hover > .sub-menu { opacity: 1 !important; visibility: visible !important; }
}

/* 子分類通用樣式 (含雙實線) */
.lsy-mega-menu .sub-menu > li { min-width: 120px; list-style: none; text-align: left; }
.lsy-mega-menu .sub-menu > li > a {
    display: block; font-size: 16px; font-weight: 600; color: #555; 
    padding-bottom: 12px; margin-bottom: 15px; border-bottom: 3px double #999 !important; text-decoration: none;
}
.lsy-mega-menu .sub-menu-inner { list-style: none; padding: 0; margin: 0; }
.lsy-mega-menu .sub-menu-inner a { display: block; padding: 8px 0; color: #666; font-size: 14px; text-decoration: none; transition: 0.2s; }
.lsy-mega-menu .sub-menu-inner a:hover { color: #9b8143; padding-left: 5px; }

.lsy-nav-icons { position: absolute; right: 30px; top: 50%; transform: translateY(-50%); display: flex; gap: 20px; }
.lsy-nav-line { position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 1400px; border-top: 1px solid #000; border-bottom: 2px solid #000; height: 2px; }

/* === 4. 幻燈片 (修正卡住問題) === */
.lsy-slider-wrapper { position: relative; width: 100%; overflow: hidden; background: #eee; height: auto; }
.lsy-slide { display: none; width: 100%; }
.lsy-slide.active { display: block !important; } /* 強制顯示 active 圖片 */
.lsy-slide img { width: 100%; height: auto; display: block; }

.lsy-arrow { cursor: pointer; position: absolute; top: 50%; transform: translateY(-50%); width: 45px; height: 70px; background: rgba(0,0,0,0.2); color: #fff; font-size: 30px; text-align: center; line-height: 70px; z-index: 10; transition: 0.3s; }
.lsy-arrow:hover { background: rgba(0,0,0,0.6); }
.lsy-next { right: 0; } .lsy-prev { left: 0; }

.lsy-dots-container { position: absolute; bottom: 20px; width: 100%; text-align: center; z-index: 10; }
.lsy-dot { cursor: pointer; height: 12px; width: 12px; margin: 0 6px; background-color: #bbb; border-radius: 50%; display: inline-block; border: 2px solid #fff; transition: 0.3s; }
.lsy-dot.active { background-color: #333 !important; transform: scale(1.2); }

/* === 5. 海報與活動 (電腦版齊線) === */
.lsy-products { display: block; width: 100%; max-width: 1200px; margin: 60px auto; padding: 0 20px; }
.lsy-products a { display: block; width: 100%; margin-bottom: 40px; }
.lsy-products img { width: 100% !important; max-width: 1200px !important; height: auto !important; display: block; margin: 0 auto; transition: transform 0.3s; }
.lsy-products a:hover img { transform: translateY(-3px); }

.lsy-events { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; max-width: 1200px; margin: 0 auto 60px; padding: 0 20px; }
.lsy-events img { width: 100%; display: block; }

/* === 6. 影片區塊 === */
.lsy-fancy-divider { width: 100%; height: 60px; line-height: 0; background: #ffffff; }
.lsy-fancy-divider svg { width: 100%; height: 100%; }
.lsy-video-section { background-color: #e7e7e7; padding: 50px 20px 100px; }
.lsy-video-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
.lsy-video-text h2 { color: #9b8143; font-size: 36px; margin-bottom: 20px; font-weight: 500; }
.lsy-video-line { border: 0; border-top: 3px double #9b8143; margin: 25px 0; width: 60%; }
.lsy-video-iframe { position: relative; padding-bottom: 56.25%; height: 0; box-shadow: 0 15px 35px rgba(0,0,0,0.1); }
.lsy-video-iframe iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }

/* =========================================================
   🚨 手機版 (768px 以下) 專屬：暴力修復子分類與幻燈片 🚨
   ========================================================= */
@media (max-width: 768px) {
    .lsy-top-black { padding: 15px 0; height: auto; }
    .lsy-logo img { height: 65px; margin-bottom: 12px; }
    .lsy-top-links { position: static; transform: none; display: flex; justify-content: center; gap: 12px; padding: 0 10px; }
    .lsy-top-links a { margin: 0; font-size: 13px; }

    .lsy-nav-white { padding: 10px 0; }
    .lsy-nav-container { flex-direction: column; height: auto; padding: 0; position: static; }
    
    .lsy-mega-menu { flex-wrap: wrap; justify-content: center; gap: 6px; width: 100%; padding: 0 10px !important; position: static; }
    .lsy-mega-menu > li { margin: 2px; position: static; }
    .lsy-mega-menu > li > a { padding: 8px 14px; font-size: 13px; background: #f2f2f2; border-radius: 4px; }

    /* 📱 手機版子分類：點擊後絕對浮出，無視任何遮擋 📱 */
    .lsy-mega-menu > li > .sub-menu {
        display: none !important; /* 預設絕對隱藏 */
        position: absolute !important; 
        left: 0 !important; 
        top: 100% !important; 
        width: 100vw !important; 
        background: #fdfdfd !important; 
        border-top: 1px solid #ddd; 
        border-bottom: 3px solid #9b8143; 
        padding: 30px 20px !important; 
        flex-direction: row !important; 
        flex-wrap: wrap !important;
        justify-content: center !important;
        gap: 30px !important; 
        z-index: 999999 !important; /* 確保在幻燈片最上層 */
        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }
    /* 當 li 被加入 .active-mobile 類別時強制顯示 */
    .lsy-mega-menu > li.active-mobile > .sub-menu { display: flex !important; }

    .lsy-mega-menu .sub-menu > li > a { pointer-events: auto !important; font-size: 15px; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 3px double #999 !important; }

    .lsy-nav-icons { position: static; transform: none; justify-content: center; margin-top: 15px; width: 100%; }
    .lsy-nav-line { display: none; }
    .lsy-events { grid-template-columns: 1fr; }
    .lsy-video-container { grid-template-columns: 1fr; text-align: center; }
}
</style>

<div class="lsy-top-black">
    <a href="/" class="lsy-logo">
        <img src="<?php echo $base_url; ?>/2026/04/白.png" alt="LSY 其仙值">
    </a>
    <div class="lsy-top-links">
        <a href="/my-account/">會員中心</a>
        <a href="/cart/">購物車</a>
        <a href="<?php echo wp_logout_url(); ?>">登出</a>
    </div>
</div>

<div class="lsy-nav-white">
    <div class="lsy-nav-container">
        <ul class="lsy-mega-menu">
            <li class="has-child-mobile">
                <a href="javascript:void(0)">彩妝</a>
                <ul class="sub-menu">
                    <li><a href="javascript:void(0)">臉部妝容</a><div class="sub-menu-inner"><a href="/product-category/make-up/make-up-face/foundation/">粉底系列</a></div></li>
                    <li><a href="javascript:void(0)">唇部妝容</a><div class="sub-menu-inner"><a href="/product-category/make-up/make-up-lips/lipsbase/">專業唇妝打底</a><a href="/product-category/make-up/make-up-lips/lipstick/">精純心機唇膏</a></div></li>
                </ul>
            </li>
            <li class="has-child-mobile">
                <a href="javascript:void(0)">保養</a>
                <ul class="sub-menu">
                    <li><a href="javascript:void(0)">產品類別</a><div class="sub-menu-inner"><a href="/product-category/maintenance/clean/">臉部清潔</a><a href="/product-category/maintenance/water/">純植化妝水</a><a href="/product-category/maintenance/precision-spot-treatment/">賦活精純液</a><a href="/product-category/maintenance/lotion/">水凝乳液</a><a href="/product-category/maintenance/absolute-cream/">極致精純霜</a><a href="/product-category/maintenance/care/">眼唇特潤護理</a><a href="/product-category/maintenance/mask/">植萃修護面膜</a><a href="/product-category/maintenance/oil/">天然芳療精油</a></div></li>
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
            <a href="/cart/" style="position:relative; color:#333;"><svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></a>
        </div>
    </div>
    <div class="lsy-nav-line"></div>
</div>

<div class="lsy-slider-wrapper">
    <div class="lsy-slide active"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2026/04/其仙值純臻顏系列.jpg"></div>
    <div class="lsy-slide"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2026/04/超彈潤美容液.jpg"></div>
    <div class="lsy-slide"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2026/04/周年鉅獻.jpg"></div>
    <div class="lsy-arrow lsy-prev" onclick="manualMove(-1)">&#10094;</div>
    <div class="lsy-arrow lsy-next" onclick="manualMove(1)">&#10095;</div>
    <div class="lsy-dots-container">
        <span class="lsy-dot active" onclick="manualJump(1)"></span>
        <span class="lsy-dot" onclick="manualJump(2)"></span>
        <span class="lsy-dot" onclick="manualJump(3)"></span>
    </div>
</div>

<div class="lsy-products">
    <a href="/product-category/maintenance/"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2018/06/安瓶公告.jpg"></a>
    <a href="/product-category/make-up/"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2017/11/唇膏.jpg"></a>
    <a href="/product/基礎三部曲/"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2017/11/三部曲-1.jpg"></a>
</div>

<div style="text-align:center; font-size:26px; margin:40px 0 25px; font-weight:bold; color:#333;">| EVENT 活動</div>
<div class="lsy-events">
    <a href="/product-category/discount-group/"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2017/12/小圖2套組D-1.jpg"></a>
    <a href="/product-category/discount-group/"><img src="https://wordpress-1618806-6383694.cloudwaysapps.com/wp-content/uploads/2017/12/小圖1套組1.jpg"></a>
</div>

<div class="lsy-fancy-divider">
    <svg preserveAspectRatio="none" viewBox="0 0 100 100" version="1.1" xmlns="http://www.w3.org/2000/svg"><path d="M0 100 L50 2 L100 100 Z" style="fill: #e7e7e7;"></path></svg>
</div>
<div class="lsy-video-section">
    <div class="lsy-video-container">
        <div class="lsy-video-text"><h2>天然溫和卸妝</h2><div class="lsy-video-line"></div><p style="font-size:18px; color:#666; margin-bottom:15px;">【臉部深層卸妝蜜】自然植萃</p><p>取自大自然植物精萃，溫和卸妝完全無負擔。</p></div>
        <div class="lsy-video-iframe"><iframe src="https://www.youtube.com/embed/DwKABXoGmd8" frameborder="0" allowfullscreen></iframe></div>
    </div>
</div>

<script>
/* === 🚀 幻燈片極致修復邏輯 🚀 === */
let currentIdx = 0;
let autoTimer;

function updateSlides(n) {
    const slides = document.querySelectorAll(".lsy-slide");
    const dots = document.querySelectorAll(".lsy-dot");
    if (n >= slides.length) currentIdx = 0;
    else if (n < 0) currentIdx = slides.length - 1;
    else currentIdx = n;

    slides.forEach(s => s.classList.remove("active"));
    dots.forEach(d => d.classList.remove("active"));
    
    slides[currentIdx].classList.add("active");
    dots[currentIdx].classList.add("active");
}

function startAuto() {
    autoTimer = setInterval(() => { updateSlides(currentIdx + 1); }, 5000);
}

function manualMove(n) {
    clearInterval(autoTimer);
    updateSlides(currentIdx + n);
    startAuto();
}

function manualJump(n) {
    clearInterval(autoTimer);
    updateSlides(n - 1);
    startAuto();
}

// 啟動
document.addEventListener("DOMContentLoaded", startAuto);

/* === 📱 手機版點擊展開邏輯 (隔離保護) 📱 === */
document.querySelectorAll('.lsy-mega-menu > li').forEach(item => {
    item.addEventListener('click', function(e) {
        if (window.innerWidth <= 768 && this.classList.contains('has-child-mobile')) {
            e.stopPropagation();
            const isActive = this.classList.contains('active-mobile');
            document.querySelectorAll('.lsy-mega-menu > li').forEach(el => el.classList.remove('active-mobile'));
            if (!isActive) this.classList.add('active-mobile');
        }
    });
});
document.addEventListener('click', () => {
    document.querySelectorAll('.lsy-mega-menu > li').forEach(el => el.classList.remove('active-mobile'));
});
</script>

<?php get_footer(); ?>