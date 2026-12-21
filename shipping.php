<?php
declare(strict_types=1);
require __DIR__.'/includes/functions.php';
require __DIR__.'/includes/seo-functions.php';
$shippingHindi = $shippingHindi ?? false;
$meta = $shippingHindi ? seo_meta([
    'title'=>'अंतरराष्ट्रीय शिपिंग | LABINSTRO GLOBAL',
    'description'=>'प्रयोगशाला उपकरणों के लिए भाड़ा, डिलीवरी का समय, आयात शुल्क और ज़रूरी दस्तावेज़ों की जानकारी लें।',
    'canonical'=>SITE_URL.'/shipping-hi.php'
]) : seo_meta(['title'=>'International shipping | LABINSTRO GLOBAL',
    'description'=>'Request a shipping estimate for laboratory equipment and confirm export documents, delivery terms and customs responsibilities.',
    'canonical'=>SITE_URL.'/shipping.php']);
$crumbs = [['name'=>'Home','url'=>SITE_URL.'/'],['name'=>$shippingHindi?'अंतरराष्ट्रीय शिपिंग':'International shipping']];
require __DIR__.'/includes/header.php';
?>
<section class="container" style="max-width:820px;padding-block:36px 64px">
<nav aria-label="Shipping language"><a href="shipping.php" lang="en">English</a> · <a href="shipping-hi.php" lang="hi">हिन्दी</a></nav>
<?php if (!$shippingHindi): ?>
<div id="shipping-en">
<h1>International shipping</h1>
<p>Before ordering, ask our export team to confirm availability and freight for your destination.</p>
<h2>What to include in your request</h2>
<p>Send the product codes, quantities, destination country, city and postal code or nearest port. Mention any unloading restrictions, special packing needs and your preferred delivery date.</p>
<h2>Freight and delivery time</h2>
<p>Cost and transit time depend on the route, transport mode, packed weight and dimensions. Ask for dispatch and transit estimates separately. Allow time for customs clearance.</p>
<h2>Customs and documents</h2>
<p>Confirm the agreed Incoterm, named delivery point, insurance, duties and taxes in the written quote. Check import permits with your local customs broker and tell us which certificates or documents you need before ordering.</p>
</div>
<?php else: ?>
<div id="shipping-hi" lang="hi">
<h1>अंतरराष्ट्रीय शिपिंग</h1>
<p>ऑर्डर देने से पहले हमारी निर्यात टीम से अपने पते पर डिलीवरी की उपलब्धता और भाड़े की पुष्टि करें।</p>
<h2>अनुरोध में क्या लिखें</h2>
<p>उत्पाद कोड, मात्रा, देश, शहर और पिन कोड या नज़दीकी बंदरगाह बताएं। सामान उतारने की पाबंदियाँ, विशेष पैकिंग और अपेक्षित तारीख भी लिखें।</p>
<h2>भाड़ा और डिलीवरी का समय</h2>
<p>खर्च और समय रास्ते, परिवहन के साधन, पैक किए गए सामान के वज़न और आकार पर निर्भर हैं। सामान भेजने की तारीख और सफ़र का अनुमान अलग से पूछें। सीमा शुल्क की जाँच में अतिरिक्त समय लग सकता है।</p>
<h2>सीमा शुल्क और दस्तावेज़</h2>
<p>लिखित कोटेशन में Incoterm, डिलीवरी का स्थान, बीमा, शुल्क और कर की पुष्टि करें। आयात की अनुमति के लिए स्थानीय कस्टम एजेंट से जाँच करें और ज़रूरी प्रमाणपत्रों की जानकारी पहले दें।</p>
</div>
<?php endif; ?>
<a class="btn btn-primary" href="<?= SITE_URL ?>/request-quote.php"><?= $shippingHindi?'कोटेशन मांगें':'Request a Quote' ?></a>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
