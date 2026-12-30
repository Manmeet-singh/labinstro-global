<?php
declare(strict_types=1);

/** @var string $pageTitle */
/** @var string $meta */
/** @var array $crumbs */
/** @var string $bodyClass */

init_request();
va_track(basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'product.php' && isset($p['id']) ? (int)$p['id'] : null);
require_once __DIR__.'/partners.php';
$partnerOffer=partner_intro();

$navCats = categories_nav();

$company = setting(
    'company_name',
    'LABINSTRO GLOBAL'
);

$logo = setting(
    'logo',
    'assets/images/logo.svg'
);

$favicon = setting(
    'favicon',
    'assets/images/favicon.svg'
);

$bodyClass = $bodyClass ?? '';
$crumbs = $crumbs ?? [];

?>
<!DOCTYPE html>

<html lang="<?= !empty($shippingHindi) ? 'hi' : 'en' ?>">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1"
>

<?php
// A client-side language preference does not create alternate URLs.
$headMeta = $meta ?? seo_meta([
    'title' =>
        ($pageTitle ?? $company) .
        ' | Scientific Solutions for a Better World'
]);
echo preg_replace('~<link\b[^>]*\bhreflang=[^>]*>~i', '', $headMeta);
if (isset($shippingHindi)) {
    foreach (['en'=>'shipping.php','hi'=>'shipping-hi.php','x-default'=>'shipping.php'] as $locale=>$path) {
        echo '<link rel="alternate" hreflang="'.$locale.'" href="'.e(SITE_URL.'/'.$path).'">'.PHP_EOL;
    }
}
?>

<link
    rel="icon"
    href="<?= e(media_url($favicon)) ?>"
    type="image/svg+xml"
>


<link
    rel="preconnect"
    href="https://fonts.googleapis.com"
>


<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>


<link
    rel="preload"
    href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,600&display=swap"
    as="style"
    onload="this.onload=null;this.rel='stylesheet'"
>


<noscript>

<link
    href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,600&display=swap"
    rel="stylesheet"
>

</noscript>


<?php
// Avoid a blocking request on the homepage for a small, self-contained stylesheet.
$stylePath = dirname(__DIR__) . '/assets/css/style.css';
$homeCss = $bodyClass === 'home' && is_readable($stylePath) && filesize($stylePath) <= 24576
    ? file_get_contents($stylePath) : '';
if ($homeCss && !preg_match('~url\s*\(|@import|</style~i', $homeCss)): ?>
<style><?= $homeCss ?></style>
<?php else: ?>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css?v=<?= is_file($stylePath) ? filemtime($stylePath) : 0 ?>">
<?php endif; ?>

<script defer src="<?= SITE_URL ?>/assets/js/catalogue.js?v=3"></script>
<style>
.btn.btn-accent,.rfq-count span{background:#a3491b;color:#fff}
.btn.btn-accent:hover{background:#863911}
.product-card__code{color:#a3491b}
main p a:not(.btn),main .prose li a:not(.btn){text-decoration:underline;text-underline-offset:.15em}
main :focus-visible,.header-main :focus-visible{outline:3px solid #075a96;outline-offset:3px;box-shadow:0 0 0 3px white}
.header-search{position:relative} #matches{position:absolute;top:100%;left:0;width:100%;background:white;box-shadow:0 8px 24px #08274433;z-index:2000;max-height:45vh;overflow:auto}
#matches a{display:block;padding:10px;color:#082744} #matches a:hover,#matches [aria-selected=true]{background:#e9f5ff}
@media(max-width:1024px){.header-bar .tagline{display:none}.header-main__inner{flex-wrap:wrap}.header-main form.header-search{display:flex;order:9;flex:1 0 100%;max-width:none}.header-search input{min-width:0}}
</style>
<?= analytics_head() ?>

<?= organization_schema() ?>


<?php
if (!empty($crumbs)):
    // Preserve visible navigation. Only the final crumb can inherit the page URL.
    $schemaCrumbs = [];
    $siteRoot = rtrim(SITE_URL, '/');
    $pagePath = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
    $pageUrl = str_starts_with($pagePath, '/') ? $siteRoot . $pagePath : '';
    if (preg_match('~<link rel="canonical" href="([^"]+)"~i', $headMeta, $canonicalMatch)) {
        $candidate = html_entity_decode($canonicalMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (str_starts_with($candidate, $siteRoot . '/') && filter_var($candidate, FILTER_VALIDATE_URL)) {
            $pageUrl = $candidate;
        }
    }
    foreach ($crumbs as $key => $crumb) {
        $label = trim((string)($crumb['name'] ?? ''));
        $link = trim((string)($crumb['url'] ?? ''));
        if (str_starts_with($link, '/') && !str_starts_with($link, '//')) {
            $link = $siteRoot . $link;
        }
        if (!str_starts_with($link, $siteRoot . '/') || !filter_var($link, FILTER_VALIDATE_URL)) {
            $link = $key === array_key_last($crumbs) ? $pageUrl : '';
        }
        if ($label !== '' && filter_var($link, FILTER_VALIDATE_URL)) {
            $schemaCrumbs[] = ['name' => $label, 'url' => $link];
        } elseif ($key === array_key_last($crumbs)) {
            $schemaCrumbs = [];
        }
    }
    if (count($schemaCrumbs) >= 2 && http_response_code() !== 404) {
        echo breadcrumb_schema($schemaCrumbs);
    }
endif;
?>


<?php
if (!empty($extraHead)):
    echo $extraHead;
endif;
?>


<style>
.has-mega{position:static}
.has-mega>a{position:relative}
.has-mega>a::after{content:"";position:absolute;left:0;right:0;top:100%;height:28px;background:transparent}
.has-mega .mega-menu{position:absolute;left:0;right:0;top:calc(100% - 2px);z-index:9999;background:#fff;border-top:3px solid #e36b25;box-shadow:0 14px 35px rgba(0,35,70,.16);opacity:0;visibility:hidden;transform:translateY(8px);transition:.18s}.has-mega:hover .mega-menu,.has-mega:focus-within .mega-menu{opacity:1;visibility:visible;transform:none}
.mega-pro{width:100%;max-width:100%;margin:auto;display:grid;grid-template-columns:minmax(190px,22%) minmax(260px,31%) minmax(250px,29%) minmax(230px,18%);min-height:430px}.mega-pro-categories,.mega-pro-subcategories,.mega-pro-subsubs{padding:14px 12px;border-right:1px solid #e5ebf1}.mega-pro-category,.mega-pro-subcategory,.mega-pro-subsub{display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:4px;color:#536b80!important;font-size:12.5px;text-decoration:none!important}.mega-pro-category{font-weight:600;color:#173d60!important}.mega-pro-category:hover,.mega-pro-category.active{background:#fff3eb;color:#d65c1c!important}.mega-pro-subcategory:hover,.mega-pro-subcategory.active,.mega-pro-subsub:hover{background:#e8f3fc;color:#075d9b!important}.mega-arrow{font-size:18px}.mega-pro-category-panel,.mega-pro-sub-panel{display:none}.mega-pro-category-panel.active,.mega-pro-sub-panel.active{display:block}.mega-pro-heading{display:block;color:#082f53!important;font-size:15px;font-weight:700;padding:3px 8px 8px;text-decoration:none!important}.mega-pro-heading-line{width:28px;height:2px;background:#e36b25;margin:0 8px 8px}.mega-pro-view-all{display:inline-block;margin:12px 8px 0;padding:8px 11px;border-radius:4px;background:#f2f6fa;color:#075d9b!important;font-size:12px;font-weight:600;text-decoration:none!important}.mega-pro-empty{padding:8px;color:#75889a;font-size:12px}.mega-pro-promo{min-width:0;padding:12px;background:#f8fbfd;overflow:hidden}.mega-pro-promo-box{min-height:285px;padding:22px 18px;background:linear-gradient(135deg,#edf6fc,#dcebf6);border-radius:7px}.mega-pro-small{font-size:11px;font-weight:700;color:#e36b25}.mega-pro-promo h3{margin:12px 0 8px;color:#083b69;font-size:clamp(20px,1.8vw,27px);line-height:1.08}.mega-pro-orange-line{width:38px;height:3px;background:#e36b25;margin:12px 0}.mega-pro-promo p{color:#536b80;font-size:13px;line-height:1.45}.mega-pro-promo-btn{display:inline-block;margin-top:8px;padding:10px 15px;border-radius:5px;background:#075d9b;color:#fff!important;font-size:12px;font-weight:700;text-decoration:none!important}.mega-pro-benefits{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:12px}.mega-pro-benefits div{text-align:center;font-size:10px;color:#526b80}.mega-pro-benefits strong{display:block;font-size:19px;color:#075d9b}.mega-pro-bottom{width:100%;max-width:100%;margin:auto;padding:10px 24px 12px;border-top:1px solid #e5ebf1}.mega-pro-popular-title{display:block;color:#082f53;font-size:12px;margin-bottom:7px}.mega-pro-popular{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}.mega-pro-popular a{padding:9px 12px;border:1px solid #e2e9ef;border-radius:5px;text-decoration:none!important}.mega-pro-popular strong{display:block;color:#173d60;font-size:12px}.mega-pro-popular span{display:block;margin-top:3px;color:#075d9b;font-size:10px}@media(max-width:1100px){.mega-pro{grid-template-columns:190px 1fr 1fr}.mega-pro-promo{display:none}.mega-pro-bottom{padding:10px 20px}}@media(max-width:768px){.has-mega .mega-menu{position:static;transform:none;box-shadow:none}.mega-pro{display:block;min-height:0}.mega-pro-promo,.mega-pro-bottom{display:none}}
.mega-pro-subcategory > span:first-child, .mega-pro-subsub-label{color:#0b2239;font-weight:700;overflow-wrap:anywhere}

/* ==================================================
   PRODUCTS MEGA MENU - SCREEN HEIGHT SCROLL FIX
================================================== */
@media (min-width: 769px) {
    .has-mega .mega-menu {
        max-height: calc(100vh - 120px);
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: #b8c5d1 transparent;
    }

    .has-mega .mega-menu::-webkit-scrollbar {
        width: 6px;
    }

    .has-mega .mega-menu::-webkit-scrollbar-track {
        background: transparent;
    }

    .has-mega .mega-menu::-webkit-scrollbar-thumb {
        background: #b8c5d1;
        border-radius: 10px;
    }

    .has-mega .mega-menu::-webkit-scrollbar-thumb:hover {
        background: #7f95a8;
    }

    .mega-pro {
        min-height: 430px;
    }
}

</style>


</head>


<body class="<?= e($bodyClass) ?>">


<?php if ($gtm = setting('gtm_id', '')): ?>

<noscript>

<iframe
    src="https://www.googletagmanager.com/ns.html?id=<?= e($gtm) ?>"
    height="0"
    width="0"
    style="display:none;visibility:hidden"
></iframe>

</noscript>

<?php endif; ?>


<a
    class="skip-link"
    href="#main"
>
    Skip to content
</a>



<header
    class="site-header"
    id="top"
>


<!-- TOP BAR -->

<div class="header-bar">

    <div class="container header-bar__inner">

        <div style="display:flex;align-items:center;gap:10px"><a href="<?= SITE_URL ?>/shipping.php">Shipping</a><a href="<?= SITE_URL ?>/affiliate.php">Affiliates</a><select id="site-language" aria-label="Language" style="color:#082744;padding:3px"><option value="en">English</option><option value="hi">हिन्दी</option></select></div>
        <p class="tagline">
            Scientific Solutions for a Better World
        </p>


        <div class="header-bar__links">

            <a href="mailto:<?= e(setting('email')) ?>">
                <?= e(setting('email')) ?>
            </a>


            <a href="tel:<?= e(setting('phone')) ?>">
                <?= e(setting('phone')) ?>
            </a>


            <a
                href="<?= e(
                    whatsapp_link(
                        'Hello LABINSTRO GLOBAL, I would like to inquire about scientific equipment.'
                    )
                ) ?>"
                target="_blank"
                rel="noopener"
            >
                WhatsApp
            </a>


            <a href="<?= SITE_URL ?>/worldwide.php">
                Worldwide
            </a>

        </div>

    </div>

</div>



<!-- MAIN HEADER -->

<div class="header-main">

    <div class="container header-main__inner">


        <!-- LOGO -->

        <a
            class="logo"
            href="<?= SITE_URL ?>/"
        >

            <img
                src="<?= e(media_url($logo)) ?>"
                alt="<?= e($company) ?>"
                width="210"
                height="48"
            >

        </a>



        <!-- SEARCH -->

        <form
            class="header-search"
            action="<?= SITE_URL ?>/search.php"
            method="get"
            role="search"
        >

            <label
                class="sr-only"
                for="q"
            >
                Search Scientific Products
            </label>


            <input
                id="q"
                type="search"
                name="q"
                placeholder="Search Scientific Products..."
                value="<?= e(get('q')) ?>"
                required
            >


            <button type="submit">
                Search
            </button>

        </form>



        <!-- HEADER BUTTONS -->

        <div class="header-cta">


            <a
                class="rfq-count"
                href="<?= SITE_URL ?>/rfq.php"
            >
                RFQ Basket

                <span>
                    <?= (int)rfq_count() ?>
                </span>

            </a>


            <a
                class="btn btn-accent"
                href="<?= SITE_URL ?>/request-quote.php"
            >
                Request a Quote
            </a>


            <button
                class="nav-toggle"
                type="button"
                aria-label="Open menu"
                aria-expanded="false"
                data-nav-toggle
            >

                <span></span>
                <span></span>
                <span></span>

            </button>

        </div>

    </div>

</div>



<!-- MAIN NAVIGATION -->

<nav
    class="main-nav"
    data-main-nav
>

<div class="container">

<ul class="nav-list">


<li>
    <a href="<?= SITE_URL ?>/">
        Home
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/about/">
        About Us
    </a>
</li>



<!-- ==================================================
     PREMIUM PRODUCTS MEGA MENU
=================================================== -->

<li class="has-mega">
<a href="<?= SITE_URL ?>/products.php">Products</a>
<div class="mega-menu">
<div class="mega-pro">
<div class="mega-pro-categories">
<?php foreach($navCats as $ci=>$cat): ?>
<a href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/" class="mega-pro-category <?= $ci===0?'active':'' ?>" data-mega-category="<?= (int)$ci ?>"><span><?= e($cat['name']) ?></span><span class="mega-arrow">›</span></a>
<?php endforeach; ?>
</div>
<div class="mega-pro-subcategories">
<?php foreach($navCats as $ci=>$cat): ?>
<div class="mega-pro-category-panel <?= $ci===0?'active':'' ?>" data-mega-category-panel="<?= (int)$ci ?>">
<a class="mega-pro-heading" href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/"><?= e($cat['name']) ?></a><div class="mega-pro-heading-line"></div>
<?php foreach(($cat['subcategories']??[]) as $si=>$sub): ?>
<a href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/<?= e($sub['slug']) ?>/" class="mega-pro-subcategory <?= $si===0?'active':'' ?>" data-mega-subcategory="<?= (int)$ci ?>-<?= (int)$si ?>"><span><?= e($sub['name']) ?></span><span class="mega-arrow">›</span></a>
<?php endforeach; ?>
<a class="mega-pro-view-all" href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/">View All <?= e($cat['name']) ?> →</a>
</div><?php endforeach; ?>
</div>
<div class="mega-pro-subsubs">
<?php foreach($navCats as $ci=>$cat): foreach(($cat['subcategories']??[]) as $si=>$sub): ?>
<div class="mega-pro-sub-panel <?= ($ci===0&&$si===0)?'active':'' ?>" data-mega-sub-panel="<?= (int)$ci ?>-<?= (int)$si ?>">
<a class="mega-pro-heading" href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/<?= e($sub['slug']) ?>/"><?= e($sub['name']) ?></a><div class="mega-pro-heading-line"></div>
<?php if(!empty($sub['sub_subcategories'])): ?>
<?php foreach($sub['sub_subcategories'] as $ss): ?>
<a class="mega-pro-subsub" href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/<?= e($sub['slug']) ?>/<?= e($ss['slug']) ?>/"><span class="mega-pro-subsub-label"><?= e($ss['name']) ?></span></a>
<?php endforeach; ?>
<?php elseif(!empty($sub['products'])): ?>
<?php foreach(array_slice($sub['products'], 0, 10) as $product): ?>
<a class="mega-pro-subsub" href="<?= SITE_URL ?>/product/<?= e(public_product_slug($product['slug'])) ?>/"><span><?= e($product['name']) ?></span><span class="mega-arrow">›</span></a>
<?php endforeach; ?>
<?php else: ?>
<p class="mega-pro-empty">No products available in <?= e($sub['name']) ?>.</p>
<?php endif; ?>
<a class="mega-pro-view-all" href="<?= SITE_URL ?>/<?= e($cat['slug']) ?>/<?= e($sub['slug']) ?>/">View All <?= e($sub['name']) ?> →</a>
</div><?php endforeach; endforeach; ?>
</div>
<div class="mega-pro-promo"><div class="mega-pro-promo-box"><span class="mega-pro-small">LABINSTRO GLOBAL</span><h3>Scientific &amp;<br>Laboratory Equipment</h3><div class="mega-pro-orange-line"></div><p>High quality scientific, laboratory, medical and testing equipment for research, education and industry.</p><a href="<?= SITE_URL ?>/products.php" class="mega-pro-promo-btn">View All Products →</a></div><div class="mega-pro-benefits"><div><strong>✓</strong>Premium<br>Quality</div><div><strong>◇</strong>Worldwide<br>Shipping</div><div><strong>⚙</strong>Custom<br>Solutions</div><div><strong>◎</strong>Global<br>Supplier</div></div></div>
</div>
<div class="mega-pro-bottom"><strong class="mega-pro-popular-title">Popular Products</strong><div class="mega-pro-popular"><a href="<?= SITE_URL ?>/products.php?q=beaker"><strong>Beakers</strong><span>View Products →</span></a><a href="<?= SITE_URL ?>/products.php?q=flask"><strong>Flasks</strong><span>View Products →</span></a><a href="<?= SITE_URL ?>/products.php?q=burette"><strong>Burettes</strong><span>View Products →</span></a><a href="<?= SITE_URL ?>/products.php?q=separating+funnel"><strong>Separating Funnels</strong><span>View Products →</span></a></div></div>
</div>
</li>
<script>
document.addEventListener('DOMContentLoaded',function(){const m=document.querySelector('.has-mega');if(!m)return;const cs=m.querySelectorAll('[data-mega-category]'),cp=m.querySelectorAll('[data-mega-category-panel]'),ss=m.querySelectorAll('[data-mega-subcategory]'),sp=m.querySelectorAll('[data-mega-sub-panel]');function sub(k){ss.forEach(x=>x.classList.toggle('active',x.dataset.megaSubcategory===k));sp.forEach(x=>x.classList.toggle('active',x.dataset.megaSubPanel===k))}function cat(i){cs.forEach(x=>x.classList.toggle('active',x.dataset.megaCategory===i));cp.forEach(x=>x.classList.toggle('active',x.dataset.megaCategoryPanel===i));const f=m.querySelector('[data-mega-category-panel="'+i+'"] [data-mega-subcategory]');if(f)sub(f.dataset.megaSubcategory);else sp.forEach(x=>x.classList.remove('active'))}cs.forEach(x=>{x.addEventListener('mouseenter',()=>cat(x.dataset.megaCategory));x.addEventListener('focus',()=>cat(x.dataset.megaCategory))});ss.forEach(x=>{x.addEventListener('mouseenter',()=>sub(x.dataset.megaSubcategory));x.addEventListener('focus',()=>sub(x.dataset.megaSubcategory))});if(cs.length)cat(cs[0].dataset.megaCategory)});
</script>

<script>
/* Mega menu auto-scroll when cursor approaches top/bottom edge */
document.addEventListener('DOMContentLoaded', function () {
    const menu = document.querySelector('.has-mega .mega-menu');
    if (!menu || window.matchMedia('(max-width: 768px)').matches) return;

    let raf = null;
    let speed = 0;
    const EDGE = 110;
    const MAX_SPEED = 14;

    function stopAutoScroll() {
        speed = 0;
        if (raf !== null) {
            cancelAnimationFrame(raf);
            raf = null;
        }
    }

    function runAutoScroll() {
        if (speed !== 0) {
            menu.scrollTop += speed;
            raf = requestAnimationFrame(runAutoScroll);
        } else {
            raf = null;
        }
    }

    menu.addEventListener('mousemove', function (e) {
        const rect = menu.getBoundingClientRect();
        const y = e.clientY - rect.top;

        let newSpeed = 0;

        if (y < EDGE) {
            newSpeed = -MAX_SPEED * (1 - Math.max(0, y) / EDGE);
        } else if (y > rect.height - EDGE) {
            const distanceFromBottom = rect.height - y;
            newSpeed = MAX_SPEED * (1 - Math.max(0, distanceFromBottom) / EDGE);
        }

        speed = newSpeed;

        if (speed !== 0 && raf === null) {
            raf = requestAnimationFrame(runAutoScroll);
        }

        if (speed === 0 && raf !== null) {
            cancelAnimationFrame(raf);
            raf = null;
        }
    });

    menu.addEventListener('mouseleave', stopAutoScroll);
});
</script>

<!-- END PRODUCTS MEGA MENU -->



<li>
    <a href="<?= SITE_URL ?>/industries.php">
        Industries
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/export.php">
        Export
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/worldwide.php">
        Worldwide
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/distributor.php">
        Become a Distributor
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/catalogues.php">
        Download Catalogue
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/blog.php">
        Blog
    </a>
</li>


<li>
    <a href="<?= SITE_URL ?>/contact.php">
        Contact Us
    </a>
</li>
<?php if (is_file(VA_DIR.'/key')): ?>
<li><a href="/privacy-choices.php">Privacy choices</a></li>
<?php endif; ?>

</ul>

</div>

</nav>


</header>



<main id="main">
<?php if (isset($GLOBALS['va_widget'])):
    [$vaToken,$vaActive,$vaDays] = $GLOBALS['va_widget']; ?>
<div id="lg-analytics" data-endpoint="<?= e(SITE_URL) ?>/visitor-pulse.php" data-token="<?= e($vaToken) ?>"
     data-active="<?= (int)(bool)$vaActive ?>" style="padding:8px;text-align:center;background:#edf6ff;color:#082b49">
    <span <?= $vaActive ? 'hidden' : '' ?>>Allow a <?= $vaDays ?>-day analytics cookie? We store encrypted IP, approximate location, network, device, referral site, page activity and quote submissions for <?= $vaDays ?> days to understand catalogue use.
        <button type="button" class="btn btn-outline" data-action="allow">Allow analytics</button>
    </span>
    <button type="button" data-action="decline"><?= $vaActive ? 'Stop visitor analytics' : 'Decline' ?></button>
    <details hidden data-location style="margin:6px auto;max-width:38rem">
        <summary style="cursor:pointer">Optional · Share approximate device location</summary>
        <p>Share once for this page to improve our regional reports. We round your position to 0.01° before sending it and keep it encrypted for up to <?= $vaDays ?> days. An administrator can open the rounded point in Google Maps. Browsing works without sharing.</p>
        <button type="button" data-share>Share location once</button>
    </details>
    <span role="status"></span>
</div>
<script defer src="<?= e(SITE_URL) ?>/assets/js/visitors.js?v=3"></script>
<?php endif; ?>
<?php if ($partnerOffer): ?>
<form action="<?= SITE_URL ?>/affiliate.php" method="post" style="padding:16px;background:#edf6ff;text-align:center;color:#082b49">
    <?= csrf_field() ?>
    <input type="hidden" name="code" value="<?= e($partnerOffer['code']) ?>">
    <input type="hidden" name="path" value="<?= e(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/') ?>">
    <p>Allow a 90-day referral cookie? The referring partner may earn a commission on your order.
    You can remove the cookie on the <a href="<?= SITE_URL ?>/affiliate.php#terms">Affiliates page</a>.</p>
    <button class="btn btn-primary" name="action" value="allow">Allow referral</button>
    <button class="btn btn-outline" name="action" value="decline">Continue without tracking</button>
</form>
<?php endif; ?>


<?php if ($crumbs): ?>

<div class="crumb-wrap">

    <div class="container">

        <?= breadcrumbs_html($crumbs) ?>

    </div>

</div>

<?php endif; ?>



<?php

$flash = flash_get();

if ($flash):

?>

<div class="container">

    <div class="alert alert-<?= e($flash['type']) ?>">

        <?= e($flash['msg']) ?>

    </div>

</div>

<?php endif; ?>