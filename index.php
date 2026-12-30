<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo-functions.php';

$cats = db_all('SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order');
$featured = featured_products(8);
$latest = latest_products(8);
$why = db_all('SELECT * FROM why_choose WHERE is_active=1 ORDER BY sort_order');
$industries = db_all('SELECT * FROM industries WHERE is_active=1 ORDER BY sort_order');
$blogs = db_all('SELECT * FROM blogs WHERE is_published=1 ORDER BY published_at DESC LIMIT 3');
$regions = region_list_public();
$markets = country_list_public();
$countries = array_slice($markets, 0, 12);
$showUae = in_array('uae', array_column($markets, 'slug'), true);

$meta = seo_meta([
    'title' => setting('seo_title'),
    'description' => setting('meta_description'),
    'canonical' => SITE_URL . '/',
]);

$bodyClass = 'home';
$meta .= <<<'HTML'
<link rel="preload" as="image" type="image/webp" fetchpriority="high" media="(max-width: 480px)" href="/assets/images/hero/1-scientific-equipment-800.webp">
<link rel="preload" as="image" type="image/webp" fetchpriority="high" media="(480px < width <= 768px)" href="/assets/images/hero/1-scientific-equipment-960.webp">
<link rel="preload" as="image" type="image/webp" fetchpriority="high" media="(768px < width <= 1440px) and (max-resolution: 1.25dppx)" href="/assets/images/hero/1-scientific-equipment-1440.webp">
<link rel="preload" as="image" type="image/webp" fetchpriority="high" media="(width > 1440px), (width > 768px) and (resolution > 1.25dppx)" href="/assets/images/hero/1-scientific-equipment-full.webp">
HTML;

require __DIR__ . '/includes/header.php';
?>


<!-- =========================================================
     HOME HERO IMAGE SLIDER
========================================================= -->

<section class="home-banner-slider" aria-label="LABINSTRO GLOBAL product categories">

    <div class="home-banner-track">

        <!-- SLIDE 1 -->
        <div class="home-banner-slide active">

            <a href="<?= SITE_URL ?>/products.php">

                <picture>
                    <source type="image/webp" media="(max-width: 480px)" srcset="/assets/images/hero/1-scientific-equipment-800.webp">
                    <source type="image/webp" media="(max-width: 768px)" srcset="/assets/images/hero/1-scientific-equipment-960.webp">
                    <source type="image/webp" media="(max-width: 1440px) and (max-resolution: 1.25dppx)" srcset="/assets/images/hero/1-scientific-equipment-1440.webp">
                    <source type="image/webp" srcset="/assets/images/hero/1-scientific-equipment-full.webp">
                    <img
                  src="/assets/images/hero/1-scientific-equipment.png"
                    alt="LABINSTRO GLOBAL Scientific and Laboratory Equipment"
                    width="2006"
                    height="784"
                    fetchpriority="high"
                >
                </picture>

            </a>

        </div>


        <!-- SLIDE 2 -->
        <div class="home-banner-slide">

            <a href="<?= SITE_URL ?>/products.php">

                <picture>
                    <source type="image/webp" media="(max-width: 480px)" srcset="/assets/images/hero/2-hospital-medical-800.webp">
                    <source type="image/webp" media="(max-width: 768px)" srcset="/assets/images/hero/2-hospital-medical-960.webp">
                    <source type="image/webp" media="(max-width: 1440px) and (max-resolution: 1.25dppx)" srcset="/assets/images/hero/2-hospital-medical-1440.webp">
                    <source type="image/webp" srcset="/assets/images/hero/2-hospital-medical-full.webp">
                    <img
                 src="/assets/images/hero/2-hospital-medical.png"
                    alt="LABINSTRO GLOBAL Hospital and Medical Equipment"
                    width="2006"
                    height="784"
                    loading="lazy"
                >
                </picture>

            </a>

        </div>


        <!-- SLIDE 3 -->
        <div class="home-banner-slide">

            <a href="<?= SITE_URL ?>/products.php">

                <picture>
                    <source type="image/webp" media="(max-width: 480px)" srcset="/assets/images/hero/3-laboratory-glassware-800.webp">
                    <source type="image/webp" media="(max-width: 768px)" srcset="/assets/images/hero/3-laboratory-glassware-960.webp">
                    <source type="image/webp" media="(max-width: 1440px) and (max-resolution: 1.25dppx)" srcset="/assets/images/hero/3-laboratory-glassware-1440.webp">
                    <source type="image/webp" srcset="/assets/images/hero/3-laboratory-glassware-full.webp">
                    <img
                 src="/assets/images/hero/3-laboratory-glassware.png"
                    alt="LABINSTRO GLOBAL Laboratory Glassware"
                    width="2006"
                    height="784"
                    loading="lazy"
                >
                </picture>

            </a>

        </div>


        <!-- SLIDE 4 -->
        <div class="home-banner-slide">

            <a href="<?= SITE_URL ?>/products.php">

                <picture>
                    <source type="image/webp" media="(max-width: 480px)" srcset="/assets/images/hero/4-testing-equipment-800.webp">
                    <source type="image/webp" media="(max-width: 768px)" srcset="/assets/images/hero/4-testing-equipment-960.webp">
                    <source type="image/webp" media="(max-width: 1440px) and (max-resolution: 1.25dppx)" srcset="/assets/images/hero/4-testing-equipment-1440.webp">
                    <source type="image/webp" srcset="/assets/images/hero/4-testing-equipment-full.webp">
                    <img
                   src="/assets/images/hero/4-testing-equipment.png"
                    alt="LABINSTRO GLOBAL Testing and Measurement Equipment"
                    width="2006"
                    height="784"
                    loading="lazy"
                >
                </picture>

            </a>

        </div>


        <!-- SLIDE 5 -->
        <div class="home-banner-slide">

            <a href="<?= SITE_URL ?>/products.php">

                <picture>
                    <source type="image/webp" media="(max-width: 480px)" srcset="/assets/images/hero/05-educational-equipment-800.webp">
                    <source type="image/webp" media="(max-width: 768px)" srcset="/assets/images/hero/05-educational-equipment-960.webp">
                    <source type="image/webp" media="(max-width: 1440px) and (max-resolution: 1.25dppx)" srcset="/assets/images/hero/05-educational-equipment-1440.webp">
                    <source type="image/webp" srcset="/assets/images/hero/05-educational-equipment-full.webp">
                    <img
                  src="/assets/images/hero/05-educational-equipment.png"
                    alt="LABINSTRO GLOBAL Educational Equipment"
                    width="2005"
                    height="784"
                    loading="lazy"
                >
                </picture>

            </a>

        </div>


        <!-- SLIDE 6 -->
        <div class="home-banner-slide">

            <a href="<?= SITE_URL ?>/products.php">

                <picture>
                    <source type="image/webp" media="(max-width: 480px)" srcset="/assets/images/hero/6-laboratory-furniture-800.webp">
                    <source type="image/webp" media="(max-width: 768px)" srcset="/assets/images/hero/6-laboratory-furniture-960.webp">
                    <source type="image/webp" media="(max-width: 1440px) and (max-resolution: 1.25dppx)" srcset="/assets/images/hero/6-laboratory-furniture-1440.webp">
                    <source type="image/webp" srcset="/assets/images/hero/6-laboratory-furniture-full.webp">
                    <img
                    src="/assets/images/hero/6-laboratory-furniture.png"
                    alt="LABINSTRO GLOBAL Laboratory Furniture"
                    width="2006"
                    height="784"
                    loading="lazy"
                >
                </picture>

            </a>

        </div>

    </div>


    <!-- PREVIOUS -->
    <button
        type="button"
        class="home-banner-arrow home-banner-prev"
        aria-label="Previous banner"
    >
        &#10094;
    </button>


    <!-- NEXT -->
    <button
        type="button"
        class="home-banner-arrow home-banner-next"
        aria-label="Next banner"
    >
        &#10095;
    </button>


    <!-- DOTS -->
    <div class="home-banner-dots" aria-label="Banner navigation">

        <button
            type="button"
            class="home-banner-dot active"
            data-slide="0"
            aria-label="Banner 1"
        ></button>

        <button
            type="button"
            class="home-banner-dot"
            data-slide="1"
            aria-label="Banner 2"
        ></button>

        <button
            type="button"
            class="home-banner-dot"
            data-slide="2"
            aria-label="Banner 3"
        ></button>

        <button
            type="button"
            class="home-banner-dot"
            data-slide="3"
            aria-label="Banner 4"
        ></button>

        <button
            type="button"
            class="home-banner-dot"
            data-slide="4"
            aria-label="Banner 5"
        ></button>

        <button
            type="button"
            class="home-banner-dot"
            data-slide="5"
            aria-label="Banner 6"
        ></button>

    </div>

</section>


<!-- =========================================================
     SLIDER CSS
========================================================= -->

<style>

.home-banner-slider {
    position: relative;
    width: 100%;
    overflow: hidden;
    background: #f3f7fb;
}


/* SLIDE TRACK */

.home-banner-track {
    position: relative;
    width: 100%;
}


/* INDIVIDUAL SLIDE */

.home-banner-slide {
    display: none;
    width: 100%;
    animation: bannerFade 0.65s ease;
}


.home-banner-slide.active {
    display: block;
}


.home-banner-slide a {
    display: block;
    width: 100%;
}


/* IMAGE */

.home-banner-slide img {
    display: block;
    width: 100%;
    height: auto;
    object-fit: cover;
}


/* FADE */

@keyframes bannerFade {

    from {
        opacity: 0.35;
    }

    to {
        opacity: 1;
    }

}


/* =========================================================
   ARROWS
========================================================= */

.home-banner-arrow {

    position: absolute;
    top: 50%;

    transform: translateY(-50%);

    z-index: 10;

    width: 50px;
    height: 50px;

    display: flex;
    align-items: center;
    justify-content: center;

    padding: 0;

    border: 1px solid rgba(255,255,255,0.55);

    border-radius: 50%;

    background: rgba(4, 48, 85, 0.72);

    color: #ffffff;

    font-size: 25px;
    line-height: 1;

    cursor: pointer;

    transition:
        background 0.25s ease,
        transform 0.25s ease;
}


.home-banner-arrow:hover {

    background: #0b5b96;

    transform: translateY(-50%) scale(1.08);

}


.home-banner-prev {
    left: 24px;
}


.home-banner-next {
    right: 24px;
}


/* =========================================================
   DOTS
========================================================= */

.home-banner-dots {

    position: absolute;

    left: 50%;
    bottom: 20px;

    transform: translateX(-50%);

    z-index: 11;

    display: flex;
    align-items: center;

    gap: 8px;

    padding: 8px 12px;

    border-radius: 30px;

    background: rgba(3, 42, 75, 0.50);

    backdrop-filter: blur(4px);
}


/* Keep the visible dots small while providing separate touch targets. */
.home-banner-slider .home-banner-dots {
    gap: 0;
    padding: 0 4px;
    background: rgba(3, 42, 75, .85);
}
.home-banner-dots .home-banner-dot {
    display: grid;
    place-items: center;
    width: 26px;
    height: 26px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}
.home-banner-dot::before {
    content: "";
    background: #d6e6f5;
    border-radius: 8px;
    width: 8px;
    height: 8px;
}
.home-banner-dot.active::before {
    background: white;
    width: 19px;
}
.home-banner-dot:focus-visible {
    outline: 2px solid white;
}
.home-banner-slide:first-child,
.home-banner-slider .home-banner-slide.active:first-child {
    animation: none;
}
@media (prefers-reduced-motion: reduce) {
    .home-banner-slider .home-banner-slide.active { animation: none; }
}
.home .cat-card h2 {
    font: inherit;
    font-weight: 700;
    font-size: 1rem;
    margin: 0 0 6px;
}
.home .range-guides { padding-left: 1.2rem; margin: .75rem 0 0; }
.home .range-guides a { display: inline-block; color: #084876; text-decoration: underline; padding: .25rem 0; }
.destination-links a { text-decoration: underline; text-underline-offset: .15em; }


@media (max-width: 991px) {

    .home-banner-arrow {

        width: 44px;
        height: 44px;

        font-size: 21px;

    }


    .home-banner-prev {
        left: 14px;
    }


    .home-banner-next {
        right: 14px;
    }


    .home-banner-dots {
        bottom: 12px;
    }

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 767px) {

    .home-banner-slide img {

        width: 100%;
        height: auto;

    }


    .home-banner-arrow {

        width: 36px;
        height: 36px;

        font-size: 17px;

        background: rgba(4, 48, 85, 0.80);

    }


    .home-banner-prev {
        left: 7px;
    }


    .home-banner-next {
        right: 7px;
    }


    .home-banner-slider .home-banner-dots { position: relative; left: auto; bottom: auto; transform: none; width: fit-content; margin: 5px auto; }
    .home-banner-slider .home-banner-arrow { top: calc(50% - 18px); }
}

</style>


<!-- =========================================================
     MAIN PRODUCT CATEGORIES
========================================================= -->

<section class="section">

  <div class="container">

    <h1>Laboratory, Scientific &amp; Medical Equipment</h1>

    <p class="section-intro">
      Hospital equipment, laboratory glassware, physics and chemistry
      apparatus, biology teaching aids, instruments, furniture and research
      systems — organised for B2B sourcing.
    </p>


    <?php
    // Link only to published ranges that have a buying guide.
    $buyingGuides = require __DIR__ . '/includes/catalogue-guides.php';
    $guideLinks = [];
    foreach ($navCats as $department) {
        foreach ($department['subcategories'] ?? [] as $range) {
            $path = $department['slug'].'/'.$range['slug'].'/';
            if (isset($buyingGuides[$path]) && str_starts_with(strtolower($range['robots'] ?? 'index'), 'index')) {
                $guideLinks[$department['slug']][$path] = $range['name'];
            }
        }
    }
    ?>
    <div class="cat-grid">

      <?php foreach ($cats as $c): ?>

      <article class="cat-card">

        <div class="icon-blob">
          <?= e(mb_substr($c['name'], 0, 1)) ?>
        </div>

        <h2>
          <?= e($c['name']) ?>
        </h2>

        <p>
          <?= e($c['short_description']) ?>
        </p>

        <a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/">
          Explore range
        </a>
        <?php if (!empty($guideLinks[$c['slug']])): ?>
          <ul class="range-guides">
            <?php foreach ($guideLinks[$c['slug']] as $path => $label): ?>
              <li><a href="<?= e(SITE_URL.'/'.$path) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

      </article>

      <?php endforeach; ?>

    </div>

  </div>

</section>


<!-- =========================================================
     FEATURED PRODUCTS
========================================================= -->

<section class="section section-muted">

  <div class="container">

    <h2>Featured products</h2>

    <p class="section-intro">
      Representative models. Add items to an RFQ with quantities —
      prices are issued against destination and specification.
    </p>


    <div class="product-grid">

      <?php
      foreach ($featured as $p) {
          echo product_card($p);
      }
      ?>

    </div>

  </div>

</section>


<!-- =========================================================
     LATEST PRODUCTS
========================================================= -->

<section class="section">

  <div class="container">

    <h2>Latest products</h2>

    <div class="product-grid">

      <?php
      foreach ($latest as $p) {
          echo product_card($p);
      }
      ?>

    </div>

  </div>

</section>


<!-- =========================================================
     ABOUT
========================================================= -->

<section class="section section-muted">

  <div class="container split">

    <div>

      <h2>
        <?= e(setting('about_home_title')) ?>
      </h2>

      <p>
        <?= e(setting('about_home_text')) ?>
      </p>

      <p>
        LABINSTRO GLOBAL is structured for international trade:
        clear product codes, gallery documentation, RFQ history in the
        admin desk, and country pages for buyers who search by market.
      </p>

      <a
        class="btn btn-primary"
        href="<?= SITE_URL ?>/about.php"
      >
        About LABINSTRO GLOBAL
      </a>

    </div>


    <div class="info-card" style="padding:24px">

      <h3>Who we sell to</h3>

      <p>
        International importers, distributors, dealers, government
        departments, universities, colleges, schools, hospitals,
        medical institutions, research laboratories, industrial laboratories,
        pharmaceutical companies, testing laboratories, EPC companies and
        institutional buyers.
      </p>

    </div>

  </div>

</section>


<!-- =========================================================
     WHY CHOOSE US
========================================================= -->

<section class="section">

  <div class="container">

    <h2>Why choose us</h2>


    <div class="why-grid">

      <?php foreach ($why as $w): ?>

      <article class="why-card">

        <h3>
          <?= e($w['title']) ?>
        </h3>

        <p>
          <?= e($w['description']) ?>
        </p>

      </article>

      <?php endforeach; ?>

    </div>

  </div>

</section>


<!-- =========================================================
     INDUSTRIES
========================================================= -->

<section class="section section-muted">

  <div class="container">

    <h2>Industries we serve</h2>


    <div class="industry-grid">

      <?php foreach ($industries as $ind): ?>

      <article class="industry-card">

        <h3>
          <?= e($ind['name']) ?>
        </h3>

        <p>
          <?= e($ind['description']) ?>
        </p>

      </article>

      <?php endforeach; ?>

    </div>


    <p style="margin-top:18px">

      <a
        class="btn btn-outline"
        href="<?= SITE_URL ?>/industries.php"
      >
        Full industry overview
      </a>

    </p>

  </div>

</section>


<!-- =========================================================
     EXPORT / GLOBAL PRESENCE
========================================================= -->

<section class="section">

  <div class="container split">

    <div>

      <h2>
        <?= e(setting('export_home_title')) ?>
      </h2>

      <p>
        <?= e(setting('export_home_text')) ?>
      </p>

      <ul>

        <li>International shipping coordination</li>

        <li>
          Export packaging for glassware, furniture and instruments
        </li>

        <li>Bulk and project orders</li>

        <li>OEM and private label supply</li>

        <li>
          Government and institutional documentation support
        </li>

      </ul>


      <a
        class="btn btn-primary"
        href="<?= SITE_URL ?>/export.php"
      >
        Export capabilities
      </a>

    </div>


    <div>

      <h2>Global presence</h2>

      <p class="destination-links">
        Choose your delivery destination for product guides and quotation details.
        <?php if ($showUae): ?>
          <a href="<?= e(SITE_URL) ?>/uae/dubai/">Dubai lab equipment and purchasing checklist</a> · <a href="<?= e(SITE_URL) ?>/uae/">All UAE destinations</a>
        <?php endif; ?>
      </p>


      <div class="flag-list">

        <?php foreach ($countries as $c): if ($c['slug'] === 'uae') continue; ?>

        <a href="<?= SITE_URL ?>/<?= e($c['slug']) ?>/">
          <?= e($c['name']) ?>
        </a>

        <?php endforeach; ?>

      </div>


      <p style="margin-top:12px">

        <a href="<?= SITE_URL ?>/worldwide.php">
          All markets
        </a>

      </p>

    </div>

  </div>

</section>


<!-- =========================================================
     DISTRIBUTOR / RFQ
========================================================= -->

<section class="section section-navy">

  <div class="container cta-band">

    <div>

      <h2>
        <?= e(setting('distributor_home_title')) ?>
      </h2>

      <p>
        <?= e(setting('distributor_home_text')) ?>
      </p>

      <a
        class="btn btn-accent"
        href="<?= SITE_URL ?>/distributor.php"
      >
        Apply as a distributor
      </a>

    </div>


    <div class="form-card">

      <h3>Request for quotation</h3>

      <p>
        Add products to the RFQ basket or send a brief from this form.
      </p>

      <a
        class="btn btn-primary"
        href="<?= SITE_URL ?>/request-quote.php"
      >
        Open RFQ form
      </a>

      <a
        class="btn btn-outline"
        href="<?= SITE_URL ?>/catalogues.php"
      >
        Download catalogue
      </a>

    </div>

  </div>

</section>


<!-- =========================================================
     KNOWLEDGE CENTER
========================================================= -->

<section class="section">

  <div class="container">

    <h2>Knowledge center</h2>


    <div class="blog-grid">

      <?php foreach ($blogs as $b): ?>

      <article
        class="blog-card"
        style="padding:18px"
      >

        <h3>

          <a href="<?= SITE_URL ?>/knowledge/<?= e($b['slug']) ?>/">
            <?= e($b['title']) ?>
          </a>

        </h3>

        <p>
          <?= e($b['excerpt']) ?>
        </p>

      </article>

      <?php endforeach; ?>

    </div>

  </div>

</section>


<!-- =========================================================
     CONTACT / REGIONS
========================================================= -->

<section class="section section-muted">

  <div class="container split">

    <div>

      <h2>Contact the export desk</h2>

      <p>
        <?= e(setting('email')) ?>
        <br>
        <?= e(setting('phone')) ?>
      </p>

      <p>
        <?= nl2br(e(setting('address'))) ?>
      </p>

      <a
        class="btn btn-primary"
        href="<?= SITE_URL ?>/contact.php"
      >
        Contact us
      </a>

    </div>


    <div>

      <h2>Regions</h2>


      <div class="flag-list">

        <?php foreach ($regions as $r): ?>

        <a href="<?= SITE_URL ?>/<?= e($r['slug']) ?>/">
          <?= e($r['name']) ?>
        </a>

        <?php endforeach; ?>

      </div>

    </div>

  </div>

</section>


<!-- =========================================================
     IMAGE SLIDER JAVASCRIPT
========================================================= -->

<script>

document.addEventListener('DOMContentLoaded', function () {

    const slider = document.querySelector('.home-banner-slider');

    const slides = document.querySelectorAll('.home-banner-slide');

    const dots = document.querySelectorAll('.home-banner-dot');

    const prevButton = document.querySelector('.home-banner-prev');

    const nextButton = document.querySelector('.home-banner-next');


    if (!slider || !slides.length) {
        return;
    }


    let currentSlide = 0;

    let sliderTimer = null;

    const slideDuration = 5000;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let paused = reducedMotion.matches;
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.style.cssText = 'position:absolute;top:6px;right:6px;z-index:5;background:#082744;color:white;border:1px solid white;border-radius:5px;font-size:14px;min-width:34px;min-height:32px;cursor:pointer';
    function setPaused(value) {
        paused = value;
        toggle.textContent = paused ? '▶' : 'Ⅱ';
        toggle.setAttribute('aria-label', paused ? 'Play banners' : 'Pause banners');
        startSlider();
    }
    toggle.addEventListener('click', () => setPaused(!paused));
    slider.prepend(toggle);
    slider.addEventListener('focusin', event => {
        if (event.target !== toggle) setPaused(true);
    });
    reducedMotion.addEventListener?.('change', event => setPaused(event.matches));
    setPaused(paused);


    /* =====================================================
       SHOW SLIDE
    ====================================================== */

    function showSlide(index) {

        if (index >= slides.length) {
            index = 0;
        }


        if (index < 0) {
            index = slides.length - 1;
        }


        slides.forEach(function (slide) {

            slide.classList.remove('active');

        });


        dots.forEach(function (dot) {

            dot.classList.remove('active');

        });


        slides[index].classList.add('active');


        if (dots[index]) {

            dots[index].classList.add('active');

        }


        currentSlide = index;

    }


    /* =====================================================
       NEXT
    ====================================================== */

    function nextSlide() {

        showSlide(currentSlide + 1);

    }


    /* =====================================================
       PREVIOUS
    ====================================================== */

    function previousSlide() {

        showSlide(currentSlide - 1);

    }


    /* =====================================================
       AUTO PLAY
    ====================================================== */

    function startSlider() {

        stopSlider();


        if (paused || document.hidden || slider.matches(':hover')) return;
        sliderTimer = setInterval(function () {

            nextSlide();

        }, slideDuration);

    }


    function stopSlider() {

        if (sliderTimer !== null) {

            clearInterval(sliderTimer);

            sliderTimer = null;

        }

    }


    /* =====================================================
       NEXT BUTTON
    ====================================================== */

    if (nextButton) {

        nextButton.addEventListener('click', function () {

            nextSlide();

            startSlider();

        });

    }


    /* =====================================================
       PREVIOUS BUTTON
    ====================================================== */

    if (prevButton) {

        prevButton.addEventListener('click', function () {

            previousSlide();

            startSlider();

        });

    }


    /* =====================================================
       DOT BUTTONS
    ====================================================== */

    dots.forEach(function (dot) {

        dot.addEventListener('click', function () {

            const slideIndex = parseInt(
                this.getAttribute('data-slide'),
                10
            );


            if (!isNaN(slideIndex)) {

                showSlide(slideIndex);

                startSlider();

            }

        });

    });


    /* =====================================================
       PAUSE ON MOUSE HOVER
    ====================================================== */

    slider.addEventListener('mouseenter', function () {

        stopSlider();

    });


    slider.addEventListener('mouseleave', function () {

        startSlider();

    });


    /* =====================================================
       PAUSE WHEN TAB IS HIDDEN
    ====================================================== */

    document.addEventListener('visibilitychange', function () {

        if (document.hidden) {

            stopSlider();

        } else {

            startSlider();

        }

    });


    /* =====================================================
       KEYBOARD LEFT / RIGHT
    ====================================================== */

    document.addEventListener('keydown', function (event) {

        if (event.key === 'ArrowLeft') {

            previousSlide();

            startSlider();

        }


        if (event.key === 'ArrowRight') {

            nextSlide();

            startSlider();

        }

    });


    /* =====================================================
       TOUCH / SWIPE
    ====================================================== */

    let touchStartX = 0;

    let touchEndX = 0;


    slider.addEventListener(
        'touchstart',
        function (event) {

            touchStartX = event.changedTouches[0].screenX;

            stopSlider();

        },
        {
            passive: true
        }
    );


    slider.addEventListener(
        'touchend',
        function (event) {

            touchEndX = event.changedTouches[0].screenX;


            const swipeDistance = touchStartX - touchEndX;


            if (Math.abs(swipeDistance) > 50) {

                if (swipeDistance > 0) {

                    nextSlide();

                } else {

                    previousSlide();

                }

            }


            startSlider();

        },
        {
            passive: true
        }
    );


    /* INITIALIZE */

    showSlide(0);

    startSlider();

});

</script>
<style>
.home-banner-slider{
    position:relative !important;
    width:100% !important;
    overflow:hidden !important;
    background:#ffffff !important;
}

.home-banner-track{
    position:relative !important;
    width:100% !important;
}

.home-banner-slide{
    display:none !important;
    width:100% !important;
    margin:0 !important;
    padding:0 !important;
}

.home-banner-slide.active{
    display:block !important;
}

.home-banner-slide a{
    display:block !important;
    width:100% !important;
}

.home-banner-slide img{
    display:block !important;
    width:100% !important;
height:auto !important;
    max-width:100% !important;
    opacity:1 !important;
    visibility:visible !important;
   object-fit:contain !important;
    object-position:center center !important;
}

@media (max-width:768px){
    .home-banner-slide img{
        width:100% !important;
        height:auto !important;
       aspect-ratio:2006 / 784 !important;
       object-fit:contain !important;
    }
}

/* ===== FINAL HERO SLIDER ===== */

.home-banner-slider{
    position:relative;
    width:100%;
    overflow:hidden;
}

.home-banner-slide{
    width:100%;
    overflow:hidden;
}

.home-banner-slide a{
    display:block !important;
    width:100% !important;
}

/* DESKTOP */
@media (min-width:769px){

    .home-banner-slide img{
        display:block !important;
        width:100% !important;
      height:auto !important;
object-fit:contain !important;

        object-fit:cover !important;
        object-position:center center !important;

        opacity:1 !important;
        visibility:visible !important;
    }
}

/* MOBILE */
@media (max-width:768px){

    .home-banner-slide img{
        display:block !important;
        width:100% !important;
        height:auto !important;
        max-width:100% !important;

        object-fit:contain !important;

        opacity:1 !important;
        visibility:visible !important;
    }
}
}
</style>

<?php
require __DIR__ . '/includes/footer.php';
?>