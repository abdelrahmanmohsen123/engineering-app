export default defineNuxtConfig({
  compatibilityDate: '2025-01-01',
  devtools: { enabled: false },
  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://127.0.0.1:8000/api/v1',
      companySlug: process.env.NUXT_PUBLIC_COMPANY_SLUG || 'arkan-engineering',
    },
  },
  app: {
    head: {
      htmlAttrs: { lang: 'ar', dir: 'rtl' },
      title: 'أركان للهندسة والتشطيبات — BuildFlow Website',
      link: [
        { rel: 'stylesheet', href: 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap' },
      ],
    },
  },
});
