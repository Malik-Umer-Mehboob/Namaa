/* Namaa website: language (English / Arabic), plans, features, FAQ, footer, legal pages. */
(function () {
  'use strict';
  var S = window.SITE || {};
  var C = S.COMPANY || {};
  var lang = (function () { try { return localStorage.getItem('site-lang') || 'en'; } catch (e) { return 'en'; } })();

  var AR = {
    skip: 'انتقل إلى المحتوى', brand: 'نماء', nav_features: 'المزايا', nav_pricing: 'الأسعار', nav_faq: 'الأسئلة الشائعة', nav_contact: 'التواصل',
    signin: 'تسجيل الدخول', trial_btn: 'ابدأ التجربة المجانية', see_pricing: 'عرض الأسعار', chip: 'جاهز للمرحلة الأولى والثانية من زاتكا',
    hero_h1: 'عروض الأسعار وفوترة زاتكا للمنشآت السعودية',
    hero_lead: 'أنشئ عروض الأسعار والفواتير الضريبية والعقود وإشعارات التسليم بالعربية والإنجليزية. تُوقَّع كل فاتورة وتُرسل إلى زاتكا تلقائياً.',
    subtotal: 'المجموع الفرعي', vat15: 'الضريبة 15%', total: 'الإجمالي', badge1: 'معتمدة من زاتكا', badge2: 'تم الإبلاغ · رمز QR صحيح',
    s1: 'ملف UBL 2.1', s2: 'توقيع رقمي', s3: 'رمز QR', s4: 'الاعتماد والإبلاغ', s5: 'التاريخ الهجري', s6: 'عربي / إنجليزي',
    feat_h: 'كل ما يحتاجه فريق المبيعات', feat_p: 'من أول عرض سعر حتى الفاتورة المعتمدة من زاتكا، في مساحة عمل واحدة بسيطة.',
    steps_h: 'ابدأ في ثلاث خطوات', st1_h: 'أنشئ حسابك', st1_p: 'سجّل باسم منشأتك وبريدك الإلكتروني وجوالك.',
    st2_h: 'أضف بيانات منشأتك', st2_p: 'الرقم الضريبي والسجل التجاري والعنوان الوطني والشعار والختم.',
    st3_h: 'أصدر أول فاتورة', st3_p: 'اعتمدها وتُرسل إلى زاتكا تلقائياً.',
    price_h: 'أسعار بسيطة', price_p: 'الأسعار بالريال السعودي شاملة الضريبة. ادفع بمدى أو فيزا أو ماستركارد.',
    monthly: 'شهري', yearly: 'سنوي', free2: 'شهران مجاناً', price_note: 'الأسعار تشمل ضريبة القيمة المضافة 15%. تحصل على فاتورة ضريبية لكل دفعة.',
    faq_h: 'أسئلة شائعة', final_h: 'جاهز لإصدار فواتير متوافقة مع زاتكا؟', final_p: 'أنشئ حسابك في دقيقتين.',
    back_plans: '→ العودة إلى الباقات', co_h: 'إتمام الاشتراك', co_p: 'اختر باقتك وأدخل بيانات منشأتك وادفع بأمان بمدى أو فيزا أو ماستركارد.',
    co_plan: 'الباقة', co_period: 'الفترة', co_details: 'بياناتك', co_pay: 'الدفع', co_summary: 'ملخص الطلب',
    f_company: 'اسم المنشأة', f_name: 'الشخص المسؤول', f_email: 'البريد الإلكتروني', f_phone: 'رقم الجوال',
    f_vat: 'الرقم الضريبي (اختياري)', f_cr: 'السجل التجاري (اختياري)', f_terms: 'أوافق على', terms_link: 'شروط الاستخدام', f_and: 'و', refund_link: 'سياسة الاسترداد',
    co_continue: 'المتابعة إلى الدفع', co_pay_wait: 'أكمل بياناتك بالأعلى ثم يظهر نموذج البطاقة هنا.',
    co_not_ready: 'الدفع الإلكتروني قيد الإعداد. يرجى التواصل معنا للاشتراك.',
    co_test: 'وضع الاختبار: لا يُخصم مال حقيقي. بطاقة الاختبار 4111 1111 1111 1111 وأي تاريخ مستقبلي وأي رمز CVC.',
    co_secure: '🔒 تُدخل بيانات البطاقة في نموذج ميسر الآمن ولا تصل إلى خوادمنا.',
    perk1: 'فاتورة ضريبية لكل دفعة', perk2: 'إلغاء في أي وقت بدون خصم تلقائي', perk3: 'استرداد خلال 7 أيام من أول دفعة',
    r_ref: 'مرجع الدفع', r_msg: 'رسالة البنك', r_home: 'العودة للرئيسية'
  };
  var T = {
    en: { popular: 'Most popular', subscribe: 'Subscribe', per_m: '/ month', per_y: '/ year', trial: '-day free trial · No card needed to start',
      tagline: 'ZATCA-ready quotations, invoices and contracts for Saudi businesses.', contact: 'Contact', company: 'Company', legal: 'Legal',
      terms: 'Terms of use', privacy: 'Privacy policy', refund: 'Refund policy', updated: 'Last updated', home: '← Back to home' },
    ar: { popular: 'الأكثر طلباً', subscribe: 'اشترك', per_m: '/ شهر', per_y: '/ سنة', trial: ' يوم تجربة مجانية · بدون بطاقة للبدء',
      tagline: 'عروض أسعار وفواتير وعقود جاهزة لزاتكا للمنشآت السعودية.', contact: 'التواصل', company: 'المنشأة', legal: 'قانوني',
      terms: 'شروط الاستخدام', privacy: 'سياسة الخصوصية', refund: 'سياسة الاسترداد', updated: 'آخر تحديث', home: '→ العودة للرئيسية' }
  };
  var FEATURES = [
    ['ZATCA e-invoicing', 'الفوترة الإلكترونية مع زاتكا', 'Phase 1 and Phase 2 (Fatoora). Invoices are signed and sent to ZATCA the moment you finalize them.', 'المرحلة الأولى والثانية (فاتورة). تُوقَّع الفواتير وتُرسل إلى زاتكا لحظة اعتمادها.', '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="m9 12 2 2 4-4"/>'],
    ['Quotations', 'عروض الأسعار', 'Bilingual quotations with live preview, item suggestions and one-click conversion to an invoice.', 'عروض أسعار ثنائية اللغة مع معاينة مباشرة واقتراح الأصناف وتحويل إلى فاتورة بنقرة واحدة.', '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M10 12h5M10 16h5"/>'],
    ['Tax invoices', 'الفواتير الضريبية', 'Standard (B2B) and simplified (B2C) invoices with QR code, locked after issue as ZATCA requires.', 'فواتير ضريبية ومبسطة برمز QR، تُقفل بعد الإصدار كما تشترط زاتكا.', '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/>'],
    ['Credit & debit notes', 'الإشعارات الدائنة والمدينة', 'Correct an issued invoice the compliant way, linked to the original with a reason.', 'صحّح الفاتورة الصادرة بالطريقة النظامية، مرتبطة بالأصل مع ذكر السبب.', '<path d="M4 7h16M4 12h10M4 17h7"/><path d="m17 15 3 3-3 3"/>'],
    ['Delivery notes', 'إشعارات التسليم', 'With or without prices, made from a quotation or an invoice in one click.', 'مع الأسعار أو بدونها، من عرض سعر أو فاتورة بنقرة واحدة.', '<path d="M3 7h11v10H3zM14 10h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>'],
    ['Contracts', 'العقود', 'Arabic contract templates with Gregorian and Hijri dates, renewals and expiry alerts.', 'نماذج عقود عربية بالتاريخين الميلادي والهجري مع التجديد وتنبيهات الانتهاء.', '<path d="M6 3h9l3 3v15H6z"/><path d="M9 10h6M9 14h6M9 18h3"/>'],
    ['Refill tracking', 'متابعة إعادة التعبئة', 'Refill invoices come back every 6 months, with a reminder 10 days before.', 'فواتير إعادة التعبئة تتكرر كل 6 أشهر مع تذكير قبل 10 أيام.', '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4v5h-5"/>'],
    ['Salesman ledgers', 'دفاتر المندوبين', 'Commission rules per salesman, contract paper prices, paid and pending at a glance.', 'قواعد العمولة لكل مندوب وأسعار أوراق العقود، والمدفوع والمعلّق في لمحة.', '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M17 8h4M19 6v4"/>'],
    ['Reports', 'التقارير', 'Sales per salesman and month, with Excel export.', 'المبيعات لكل مندوب وشهر مع التصدير إلى Excel.', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    ['Retention', 'المحتجزات', 'Hold back a percentage or an amount and show the net due, without changing VAT.', 'احتجز نسبة أو مبلغاً واعرض صافي المستحق دون تغيير الضريبة.', '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>'],
    ['Import your data', 'استورد بياناتك', 'Bring your invoices from Wafeq, Zoho or Excel, with their PDFs.', 'انقل فواتيرك من وافق أو زوهو أو Excel مع ملفات PDF.', '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>'],
    ['Arabic & English', 'العربية والإنجليزية', 'Every screen in Arabic (right to left) or English, and bilingual documents.', 'كل الشاشات بالعربية (من اليمين لليسار) أو الإنجليزية، ومستندات ثنائية اللغة.', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 3 2.5 15 0 18M12 3c-2.5 3-2.5 15 0 18"/>']
  ];
  var FAQ = [
    ['Is Namaa approved for ZATCA e-invoicing?', 'هل نماء متوافق مع الفوترة الإلكترونية من زاتكا؟',
     'Namaa meets the Phase 1 (generation) and Phase 2 (integration) requirements: UBL 2.1 XML, digital signature, QR code, clearance and reporting. It passed ZATCA\'s compliance checks in the sandbox.',
     'يلبي نماء متطلبات المرحلة الأولى (الإصدار) والثانية (الربط): ملف UBL 2.1 والتوقيع الرقمي ورمز QR والاعتماد والإبلاغ، واجتاز فحوصات الامتثال من زاتكا في البيئة التجريبية.'],
    ['What do I need to connect to ZATCA?', 'ماذا أحتاج للربط مع زاتكا؟',
     'Your company\'s VAT number, CR and national address, and a one-time OTP from your Fatoora portal. We guide you through it.',
     'الرقم الضريبي لمنشأتك والسجل التجاري والعنوان الوطني، ورمز تحقق لمرة واحدة من بوابة فاتورة. نرشدك خطوة بخطوة.'],
    ['Can I move my invoices from Wafeq or Zoho?', 'هل يمكنني نقل فواتيري من وافق أو زوهو؟',
     'Yes. Export your invoice list as Excel or CSV and upload it; you can also attach the original PDFs.',
     'نعم. صدّر قائمة الفواتير كملف Excel أو CSV وارفعه، ويمكنك أيضاً إرفاق ملفات PDF الأصلية.'],
    ['How do I pay?', 'كيف أدفع؟',
     'By mada, Visa or Mastercard through Moyasar, a Saudi payment gateway. Card details go directly to Moyasar and never reach our servers.',
     'بمدى أو فيزا أو ماستركارد عبر ميسر، بوابة دفع سعودية. تذهب بيانات البطاقة مباشرة إلى ميسر ولا تصل إلى خوادمنا.'],
    ['Can I cancel?', 'هل يمكنني الإلغاء؟',
     'Yes. Your plan simply runs until the end of the paid period and is not renewed. Your data stays available to export.',
     'نعم. يستمر اشتراكك حتى نهاية الفترة المدفوعة ولا يُجدد، وتبقى بياناتك متاحة للتصدير.']
  ];
  var LEGAL = {
    terms: {
      en: ['Terms of use', [
        ['The service', 'Namaa is an online service for quotations, tax invoices, contracts and related documents, including e-invoicing with ZATCA (Fatoora).'],
        ['Your account', 'You are responsible for the accuracy of your company details (VAT number, CR, address), for keeping your password private, and for the documents you issue.'],
        ['Subscription', 'Plans are paid monthly or yearly in advance through Moyasar (mada, Visa, Mastercard). Your plan runs until the end of the paid period. If it is not renewed, the account becomes read-only until payment.'],
        ['ZATCA', 'Connecting to ZATCA needs an OTP from your own Fatoora portal. Namaa sends finalized documents to ZATCA as required; the legal responsibility for the content of your invoices stays with you.'],
        ['Changes', 'We may update these terms. We will inform you of important changes by email.']]],
      ar: ['شروط الاستخدام', [
        ['الخدمة', 'نماء خدمة إلكترونية لعروض الأسعار والفواتير الضريبية والعقود والمستندات المرتبطة بها، بما في ذلك الفوترة الإلكترونية مع هيئة الزكاة والضريبة والجمارك (فاتورة).'],
        ['حسابك', 'أنت مسؤول عن صحة بيانات منشأتك (الرقم الضريبي والسجل التجاري والعنوان) وعن سرية كلمة المرور وعن المستندات التي تصدرها.'],
        ['الاشتراك', 'تُدفع الباقات شهرياً أو سنوياً مقدماً عبر ميسر (مدى وفيزا وماستركارد). يستمر الاشتراك حتى نهاية الفترة المدفوعة، وإذا لم يُجدد يصبح الحساب للعرض فقط حتى الدفع.'],
        ['زاتكا', 'يتطلب الربط مع زاتكا رمز تحقق (OTP) من بوابة فاتورة الخاصة بك. يرسل نماء المستندات المعتمدة إلى زاتكا كما هو مطلوب، وتبقى المسؤولية النظامية عن محتوى فواتيرك عليك.'],
        ['التعديلات', 'قد نحدّث هذه الشروط وسنبلغك بالتغييرات المهمة عبر البريد الإلكتروني.']]]
    },
    privacy: {
      en: ['Privacy policy', [
        ['What we keep', 'Your account details, your company details and the documents you create. Card details are entered on Moyasar\'s secure form and never reach our servers.'],
        ['Why', 'Only to run the service: create your documents, send them to ZATCA, and contact you about your account.'],
        ['Security', 'Data is separated per company. ZATCA private keys are stored encrypted. Access is protected by passwords and limited sign-in attempts.'],
        ['Sharing', 'We do not sell your data. We share documents with ZATCA only as e-invoicing requires, and payment data with Moyasar only to take payments.'],
        ['Your rights', 'You can export your data and ask us to delete your account by email.']]],
      ar: ['سياسة الخصوصية', [
        ['ما نحتفظ به', 'بيانات حسابك وبيانات منشأتك والمستندات التي تنشئها. تُدخل بيانات البطاقة في نموذج ميسر الآمن ولا تصل إلى خوادمنا أبداً.'],
        ['لماذا', 'لتشغيل الخدمة فقط: إنشاء مستنداتك وإرسالها إلى زاتكا والتواصل معك بخصوص حسابك.'],
        ['الأمان', 'بيانات كل منشأة منفصلة، ومفاتيح زاتكا الخاصة محفوظة مشفرة، والدخول محمي بكلمات المرور وبحد لمحاولات تسجيل الدخول.'],
        ['المشاركة', 'لا نبيع بياناتك. نشارك المستندات مع زاتكا فقط كما تتطلب الفوترة الإلكترونية، وبيانات الدفع مع ميسر فقط لتحصيل المدفوعات.'],
        ['حقوقك', 'يمكنك تصدير بياناتك وطلب حذف حسابك عبر البريد الإلكتروني.']]]
    },
    refund: {
      en: ['Refund policy', [
        ['Free trial', 'Try Namaa free before paying; no card is needed for the trial.'],
        ['Refunds', 'You can ask for a full refund within 7 days of your first payment if the service did not work for you. After that, payments are not refunded, and your plan runs until the end of the paid period.'],
        ['Cancelling', 'You can stop renewing at any time; nothing is charged automatically.'],
        ['How to ask', 'Email us with your company name and receipt number. Refunds go back to the same card through Moyasar.']]],
      ar: ['سياسة الاسترداد', [
        ['الفترة التجريبية', 'جرّب نماء مجاناً قبل الدفع، ولا تحتاج إلى بطاقة للفترة التجريبية.'],
        ['الاسترداد', 'يمكنك طلب استرداد كامل خلال 7 أيام من أول دفعة إذا لم تناسبك الخدمة. بعد ذلك لا تُسترد المدفوعات ويستمر اشتراكك حتى نهاية الفترة المدفوعة.'],
        ['الإلغاء', 'يمكنك إيقاف التجديد في أي وقت، ولا يُخصم أي مبلغ تلقائياً.'],
        ['طريقة الطلب', 'راسلنا عبر البريد الإلكتروني مع اسم منشأتك ورقم الإيصال، ويعاد المبلغ إلى نفس البطاقة عبر ميسر.']]]
    }
  };

  var EN = {}; // English text as written in the page, kept to switch back
  var period = 'monthly';
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (n) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); };
  var app = function (path) { return String(S.APP_URL || '').replace(/\/+$/, '') + path; };
  var t = function (k) { return T[lang][k]; };
  var isAr = function () { return lang === 'ar'; };

  function renderFeatures() {
    var box = document.querySelector('[data-features]');
    if (!box) return;
    box.innerHTML = FEATURES.map(function (f, i) {
      return '<article class="lp-feature" data-reveal style="--d:' + (i % 4) * 60 + 'ms"><span class="lp-ficon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + f[4] + '</svg></span><h3>' + esc(isAr() ? f[1] : f[0]) + '</h3><p>' + esc(isAr() ? f[3] : f[2]) + '</p></article>';
    }).join('');
  }
  function renderPlans() {
    var box = document.querySelector('[data-plans]');
    if (!box) return;
    box.innerHTML = (S.PLANS || []).map(function (p, i) {
      var price = period === 'yearly' ? p.yearly : p.monthly;
      var feats = (isAr() ? p.features_ar : p.features_en) || [];
      return '<article class="lp-plan' + (p.featured ? ' is-featured' : '') + ' is-in" data-reveal style="--d:' + i * 80 + 'ms">'
        + (p.featured ? '<span class="lp-popular">' + esc(t('popular')) + '</span>' : '')
        + '<h3>' + esc(isAr() ? p.name_ar : p.name_en) + '</h3>'
        + '<p class="lp-price"><span class="lp-cur">SAR</span><b>' + money(price) + '</b><small>' + esc(period === 'yearly' ? t('per_y') : t('per_m')) + '</small></p>'
        + '<ul>' + feats.map(function (f) { return '<li><span class="lp-tick">✓</span><span>' + esc(f) + '</span></li>'; }).join('') + '</ul>'
        + '<a class="lp-btn ' + (p.featured ? 'lp-btn-primary' : 'lp-btn-outline') + ' lp-btn-block" href="' + esc(app('/billing?plan=' + encodeURIComponent(p.code) + '&period=' + period)) + '">' + esc(t('subscribe')) + '</a></article>';
    }).join('');
  }
  function renderFaq() {
    var box = document.querySelector('[data-faq]');
    if (!box) return;
    box.innerHTML = FAQ.map(function (q) {
      return '<details class="lp-faq is-in" data-reveal><summary>' + esc(isAr() ? q[1] : q[0]) + '</summary><p>' + esc(isAr() ? q[3] : q[2]) + '</p></details>';
    }).join('');
  }
  function renderFooter() {
    var f = document.querySelector('[data-footer]');
    if (!f) return;
    var wa = String(C.whatsapp || '').replace(/\D/g, '');
    f.innerHTML = '<div class="lp-wrap lp-foot-grid">'
      + '<div><a class="lp-brand" href="index.html"><span class="lp-logo">N</span><span>' + esc(isAr() ? C.name_ar : C.name_en) + '</span></a><p class="lp-foot-text">' + esc(t('tagline')) + '</p></div>'
      + '<div><h3>' + esc(t('contact')) + '</h3><ul><li><a href="mailto:' + esc(C.email) + '">' + esc(C.email) + '</a></li><li dir="ltr">' + esc(C.phone) + '</li>'
      + (wa ? '<li><a href="https://wa.me/' + esc(wa) + '" target="_blank" rel="noopener">WhatsApp</a></li>' : '') + '</ul></div>'
      + '<div><h3>' + esc(t('company')) + '</h3><ul><li>' + esc(isAr() ? C.name_ar : C.name_en) + '</li>'
      + (C.cr ? '<li>' + (isAr() ? 'السجل التجاري ' : 'CR ') + esc(C.cr) + '</li>' : '')
      + (C.vat ? '<li>' + (isAr() ? 'الرقم الضريبي ' : 'VAT ') + esc(C.vat) + '</li>' : '')
      + '<li>' + esc(isAr() ? C.address_ar : C.address_en) + '</li></ul></div>'
      + '<div><h3>' + esc(t('legal')) + '</h3><ul><li><a href="' + app('/terms') + '">' + esc(t('terms')) + '</a></li><li><a href="' + app('/privacy') + '">' + esc(t('privacy')) + '</a></li><li><a href="' + app('/refund') + '">' + esc(t('refund')) + '</a></li></ul></div>'
      + '</div><div class="lp-wrap lp-copy"><span>© ' + new Date().getFullYear() + ' ' + esc(isAr() ? C.name_ar : C.name_en) + '</span><span class="lp-pay-marks"><b>mada</b><b>VISA</b><b>Mastercard</b></span></div>';
  }
  function renderLegal() {
    var box = document.querySelector('[data-legal]');
    if (!box) return;
    var page = LEGAL[box.getAttribute('data-legal')];
    if (!page) return;
    var d = page[lang];
    document.title = d[0] + ' · ' + (isAr() ? C.name_ar : C.name_en);
    box.innerHTML = '<a class="lp-back" href="' + app('/') + '">' + esc(t('home')) + '</a><h1>' + esc(d[0]) + '</h1><p class="lp-updated">' + esc(isAr() ? C.name_ar : C.name_en) + '</p>'
      + d[1].map(function (s) { return '<h2>' + esc(s[0]) + '</h2><p>' + esc(s[1]) + '</p>'; }).join('')
      + '<h2>' + esc(t('contact')) + '</h2><p><a href="mailto:' + esc(C.email) + '">' + esc(C.email) + '</a> · <span dir="ltr">' + esc(C.phone) + '</span></p>';
  }
  function applyLang() {
    document.documentElement.lang = lang;
    document.documentElement.dir = isAr() ? 'rtl' : 'ltr';
    document.querySelectorAll('[data-t]').forEach(function (el) {
      var k = el.getAttribute('data-t');
      if (!(k in EN)) EN[k] = el.innerHTML;
      el.innerHTML = isAr() && AR[k] ? esc(AR[k]) : EN[k];
    });
    var toggle = document.querySelector('[data-lang-toggle]');
    if (toggle) toggle.textContent = isAr() ? 'English' : 'عربي';
    var note = document.querySelector('[data-trial-note]');
    if (note) note.textContent = S.TRIAL_DAYS > 0 ? S.TRIAL_DAYS + t('trial') : '';
    document.querySelectorAll('[data-app]').forEach(function (a) { a.href = app(a.getAttribute('data-app')); });
    renderFeatures(); renderPlans(); renderFaq(); renderFooter(); renderLegal();
    reveal();
    // Other page scripts (checkout) redraw their own parts in the new language.
    document.dispatchEvent(new CustomEvent('site:lang', { detail: { lang: lang } }));
  }
  window.SITE_LANG = function () { return lang; };

  // Light entrance animation; shadow under the menu bar after scrolling.
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
    entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
  }, { threshold: 0.12 }) : null;
  function reveal() {
    document.querySelectorAll('[data-reveal]:not(.is-in)').forEach(function (el) { io ? io.observe(el) : el.classList.add('is-in'); });
  }
  var nav = document.querySelector('[data-lp-nav]');
  var onScroll = function () { if (nav) nav.classList.toggle('is-scrolled', window.scrollY > 8); };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  document.addEventListener('click', function (e) {
    var lt = e.target.closest('[data-lang-toggle]');
    if (lt) {
      lang = isAr() ? 'en' : 'ar';
      try { localStorage.setItem('site-lang', lang); } catch (err) {}
      applyLang();
      return;
    }
    var pb = e.target.closest('[data-lp-period] [data-period]');
    if (pb) {
      period = pb.getAttribute('data-period');
      document.querySelectorAll('[data-period]').forEach(function (b) { var on = b === pb; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      renderPlans();
    }
  });

  // Plans, prices, texts and contact details set in Namaa → Super Admin (falls back to config.js).
  function loadLive() {
    if (!S.APP_URL || !window.fetch) return;
    fetch(String(S.APP_URL).replace(/\/+$/, '') + '/api/site', { mode: 'cors' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
      if (!d) return;
      if (Array.isArray(d.plans) && d.plans.length) S.PLANS = d.plans;
      if (typeof d.trial_days === 'number') S.TRIAL_DAYS = d.trial_days;
      if (d.company) Object.keys(d.company).forEach(function (k) { if (d.company[k]) C[k] = d.company[k]; });
      if (d.hero) {
        if (d.hero.title_en) EN.hero_h1 = esc(d.hero.title_en);
        if (d.hero.title_ar) AR.hero_h1 = d.hero.title_ar;
        if (d.hero.lead_en) EN.hero_lead = esc(d.hero.lead_en);
        if (d.hero.lead_ar) AR.hero_lead = d.hero.lead_ar;
      }
      applyLang();
    }).catch(function () {});
  }

  applyLang();
  loadLive();
})();
