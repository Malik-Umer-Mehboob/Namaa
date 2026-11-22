/*
 * Namaa website settings. Change these values; nothing else needs editing.
 * APP_URL: address of the Namaa software (Sign in / Start free trial / Subscribe buttons).
 * Prices: SAR, VAT included.
 */
window.SITE = {
  APP_URL: 'http://localhost/Pos',

  // Plans, prices, texts and contact details are loaded live from Namaa → Super Admin (APP_URL/api/site).
  // The values below are only used if the software cannot be reached.
  TRIAL_DAYS: 14,
  COMPANY: {
    name_en: 'Namaa',
    name_ar: 'نماء',
    cr: '',
    vat: '',
    address_en: 'Riyadh, Kingdom of Saudi Arabia',
    address_ar: 'الرياض، المملكة العربية السعودية',
    email: 'info@example.com',
    phone: '+966 5X XXX XXXX',
    whatsapp: '9665XXXXXXXX'
  },
  PLANS: [
    {
      code: 'basic', featured: false, monthly: 99, yearly: 990,
      name_en: 'Basic', name_ar: 'الأساسية',
      features_en: ['Quotations and invoices', 'ZATCA Phase 1 and Phase 2', 'Credit and debit notes', '1 user'],
      features_ar: ['عروض الأسعار والفواتير', 'زاتكا المرحلة الأولى والثانية', 'الإشعارات الدائنة والمدينة', 'مستخدم واحد']
    },
    {
      code: 'pro', featured: true, monthly: 199, yearly: 1990,
      name_en: 'Professional', name_ar: 'الاحترافية',
      features_en: ['Everything in Basic', 'Contracts with Hijri dates', 'Delivery notes and refill tracking', 'Salesman ledgers and reports', 'Import from Wafeq and Zoho'],
      features_ar: ['كل مزايا الأساسية', 'العقود بالتاريخ الهجري', 'إشعارات التسليم ومتابعة إعادة التعبئة', 'دفاتر المندوبين والتقارير', 'الاستيراد من وافق وزوهو']
    },
    {
      code: 'business', featured: false, monthly: 349, yearly: 3490,
      name_en: 'Business', name_ar: 'الأعمال',
      features_en: ['Everything in Professional', 'Priority support', 'Help moving your data', 'Setup of ZATCA for you'],
      features_ar: ['كل مزايا الاحترافية', 'دعم بأولوية', 'مساعدة في نقل بياناتك', 'نقوم بإعداد زاتكا لك']
    }
  ]
};
