(() => {
  const language = document.querySelector('#site-language');
  const field = document.querySelector('.header-search input[name=q]');
  const hindi = {
    'Full name *':'पूरा नाम *', 'Company name *':'कंपनी का नाम *', 'Country *':'देश *', 'Email *':'ईमेल *', City:'शहर',
    'Delivery destination':'डिलीवरी का स्थान','Product details (if not using the basket)':'उत्पाद का विवरण (यदि बास्केट का उपयोग नहीं कर रहे हैं)',
    'Quantity (free-text line)':'मात्रा','Specifications required':'आवश्यक विनिर्देश','Submit RFQ':'कोटेशन अनुरोध भेजें',
    Home:'होम', 'About Us':'हमारे बारे में', Products:'उत्पाद', Industries:'उद्योग', Export:'निर्यात',
    Worldwide:'दुनिया भर में', 'Become a Distributor':'वितरक बनें', 'Download Catalogue':'कैटलॉग डाउनलोड करें',
    Blog:'ब्लॉग', 'Contact Us':'संपर्क करें', Shipping:'शिपिंग', 'International shipping':'अंतरराष्ट्रीय शिपिंग',
    'Request a Quote':'कोटेशन मांगें', 'Request Price':'कीमत पूछें', 'Add to RFQ':'कोटेशन में जोड़ें',
    Category:'श्रेणी', Subcategory:'उपश्रेणी', 'Sub-Sub Category':'उपश्रेणी का प्रकार', 'Country of origin':'मूल देश',
    'View Details':'विवरण देखें', 'Browse Products':'उत्पाद देखें', 'Main product categories':'मुख्य उत्पाद श्रेणियाँ',
    'Latest products':'नए उत्पाद', 'Explore range':'सभी देखें', 'RFQ Basket':'कोटेशन सूची', Search:'खोजें',
    'Full name':'पूरा नाम', Name:'नाम', Email:'ईमेल', Phone:'फ़ोन', Company:'कंपनी', Country:'देश',
    Message:'संदेश', Subject:'विषय', 'Send message':'संदेश भेजें', 'Request a quote':'कोटेशन मांगें'
  };
  const labels = [];
  for (const el of document.querySelectorAll('header a, header button, main a, main th, main button, main label, main h1, main h2')) {
    for (const node of el.childNodes) {
      if (node.nodeType === 3 && Object.hasOwn(hindi,node.data.trim())) labels.push([node,node.data]);
    }
  }
  function translate() {
    const hi = language.value === 'hi';
    for (const [node,en] of labels) {
      node.data = hi ? en.replace(en.trim(),hindi[en.trim()]) : en;
      node.parentElement.lang = language.value;
    }
    if (field) field.placeholder = hi ? 'उत्पाद या कोड खोजें' : 'Search Scientific Products...';
    for (const lang of ['hi','en']) {
      const block = document.getElementById('shipping-'+lang);
      if (block) block.hidden = lang !== language.value;
    }
  }
  try { if (localStorage.getItem('catalogLanguage') === 'hi') language.value = 'hi'; } catch {}
  language.onchange = () => {
    translate();
    try { localStorage.setItem('catalogLanguage', language.value); } catch {}
  };
  translate();
  if (!field) return;
  const box = document.createElement('div');
  box.id = 'matches';
  box.role = 'listbox';
  field.form.append(box);
  field.autocomplete = 'off';
  field.setAttribute('role','combobox');
  field.setAttribute('aria-controls',box.id);
  field.setAttribute('aria-autocomplete','list');
  let timer, request, active;
  function close() {
    clearTimeout(timer);
    request?.abort();
    active = -1;
    field.removeAttribute('aria-activedescendant');
    field.setAttribute('aria-expanded','false');
    box.hidden = true;
    box.replaceChildren();
  }
  close();
  field.addEventListener('input', () => {
    close();
    const q = field.value.trim();
    if (q.length < 2 || q.length > 80) return;
    timer = setTimeout(async () => {
      request = new AbortController();
      const signal = request.signal;
      try {
        const url = new URL('suggestions.php',field.form.action);
        url.searchParams.set('q',q);
        const response = await fetch(url,{signal});
        if (!response.ok) return;
        const rows = await response.json();
        if (signal.aborted || !rows.length) return;
        rows.forEach((row,i) => {
          const item = document.createElement('a');
          item.id = 'match-'+i;
          item.role = 'option';
          item.tabIndex = -1;
          item.href = new URL('product/'+encodeURIComponent(row.slug)+'/',url);
          item.textContent = [row.name,row.product_code].filter(Boolean).join(' · ');
          box.append(item);
        });
        box.hidden = false;
        field.setAttribute('aria-expanded','true');
      } catch { /* Regular search remains available. */ }
    },240);
  });
  field.addEventListener('keydown',event => {
    if (event.key === 'Escape') return close();
    const items = box.children;
    if (!items.length) return;
    if (event.key === 'Enter' && active >= 0) {
      event.preventDefault();
      items[active].click();
    }
    if (!['ArrowDown','ArrowUp'].includes(event.key)) return;
    event.preventDefault();
    items[active]?.setAttribute('aria-selected','false');
    active = event.key === 'ArrowDown' ? (active+1)%items.length : (active<=0 ? items.length-1 : active-1);
    items[active].setAttribute('aria-selected','true');
    field.setAttribute('aria-activedescendant',items[active].id);
    items[active].scrollIntoView({block:'nearest'});
  });
  document.addEventListener('click',e => { if (!field.form.contains(e.target)) close(); });
  field.form.addEventListener('focusout',e => { if (!field.form.contains(e.relatedTarget)) close(); });
})();
