<template>
  <div style="font-family: 'Cairo', sans-serif; background: #F8F7F4; color: #0F2942; min-height: 100vh;">
    <!-- Navbar -->
    <header style="background: #0F2942; color: #fff; padding: 16px 32px; display: flex; justify-content: space-between; align-items: center;">
      <div>
        <strong style="font-size: 20px;">{{ site?.company?.name || 'أركان للهندسة والتشطيبات' }}</strong>
      </div>
      <nav style="display: flex; gap: 20px; align-items: center; font-size: 14px;">
        <a href="#services" style="color: #e2e8f0; text-decoration: none;">خدماتنا</a>
        <a href="#portfolio" style="color: #e2e8f0; text-decoration: none;">سابقة الأعمال</a>
        <a href="#team" style="color: #e2e8f0; text-decoration: none;">فريق العمل</a>
        <a href="#quote" style="color: #e2e8f0; text-decoration: none;">طلب معاينة</a>
        <NuxtLink to="/portal" style="background: #0D9488; color: #fff; padding: 8px 16px; border-radius: 10px; text-decoration: none; font-weight: 700;">
          بوابة العملاء
        </NuxtLink>
      </nav>
    </header>

    <!-- Hero -->
    <section style="background: linear-gradient(135deg, #0F2942, #1B4965); color: #fff; padding: 72px 32px; text-align: center;">
      <h1 style="font-size: 36px; margin: 0 0 16px;">{{ site?.company?.cms_settings?.hero_title || 'نحول رؤيتك الهندسية إلى واقع فاخر' }}</h1>
      <p style="max-width: 700px; margin: 0 auto 28px; color: #cbd5e1; font-size: 16px;">
        {{ site?.company?.cms_settings?.hero_subtitle || 'تصميم معماري، تشطيبات فاخرة، مقاولات متكاملة وإشراف هندسي بأعلى المعايير.' }}
      </p>
      <div style="display: flex; justify-content: center; gap: 14px; flex-wrap: wrap;">
        <a href="#quote" style="background: #0D9488; color: #fff; padding: 12px 28px; border-radius: 12px; text-decoration: none; font-weight: 700;">اطلب معاينة أو عرض سعر</a>
        <a v-if="site?.company?.whatsapp" :href="`https://wa.me/${site.company.whatsapp}`" target="_blank" style="background: rgba(255,255,255,0.14); color: #fff; padding: 12px 24px; border-radius: 12px; text-decoration: none;">تواصل عبر واتساب</a>
      </div>
    </section>

    <!-- Services -->
    <section id="services" style="max-width: 1120px; margin: 48px auto; padding: 0 24px;">
      <h2 style="font-size: 26px; margin-bottom: 20px;">خدمات المكتب الهندسي</h2>
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px;">
        <div v-for="s in site?.services || []" :key="s.id" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px;">
          <div style="color: #0D9488; font-size: 12px; font-weight: 700;">{{ s.subtitle }}</div>
          <h3 style="margin: 6px 0 8px;">{{ s.title }}</h3>
          <p style="font-size: 14px; color: #475569; margin: 0;">{{ s.content }}</p>
        </div>
      </div>
    </section>

    <!-- Portfolio with Before & After (Zero Financial Data!) -->
    <section id="portfolio" style="max-width: 1120px; margin: 48px auto; padding: 0 24px;">
      <h2 style="font-size: 26px; margin-bottom: 20px;">سابقة الأعمال (قبل وبعد التنفيذ)</h2>
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
        <div v-for="p in site?.portfolio || []" :key="p.id" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden;">
          <img v-if="p.cover_image_url" :src="p.cover_image_url" :alt="p.name" style="width: 100%; height: 200px; object-fit: cover;" />
          <div style="padding: 16px;">
            <div style="font-size: 12px; color: #0D9488; font-weight: 700;">{{ p.location }} • {{ p.area_sqm }} م²</div>
            <h3 style="margin: 6px 0;">{{ p.name }}</h3>
            <p style="font-size: 13px; color: #475569;">{{ p.description }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Quote / Inspection Form -> Directly to CRM Leads -->
    <section id="quote" style="max-width: 720px; margin: 56px auto; padding: 28px; background: #fff; border-radius: 20px; border: 1px solid #e2e8f0;">
      <h2 style="margin-top: 0;">اطلب معاينة أو عرض سعر لمشروعك</h2>
      <form @submit.prevent="submitLead" style="display: grid; gap: 12px;">
        <input v-model="form.name" required placeholder="الاسم بالكامل" style="padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px;" />
        <input v-model="form.phone" required placeholder="رقم الهاتف / واتساب" style="padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px;" />
        <input v-model="form.location" placeholder="الموقع (مثال: التجمع الخامس)" style="padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px;" />
        <textarea v-model="form.notes" rows="3" placeholder="تفاصيل المشروع المطلوب..." style="padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px;"></textarea>
        <button :disabled="sending" style="background: #0F2942; color: #fff; padding: 14px; border: none; border-radius: 12px; font-weight: 700; cursor: pointer;">
          {{ sending ? 'جاري الإرسال...' : 'إرسال الطلب إلى المكتب' }}
        </button>
        <div v-if="feedback" style="padding: 12px; border-radius: 10px; background: #ecfdf5; color: #065f46; font-weight: 600;">{{ feedback }}</div>
      </form>
    </section>
  </div>
</template>

<script setup lang="ts">
const config = useRuntimeConfig();
const { data: site } = await useFetch<any>(`${config.public.apiBase}/public/${config.public.companySlug}/site`, {
  server: false,
});

const form = reactive({ name: '', phone: '', location: '', notes: '', request_type: 'inspection' });
const sending = ref(false);
const feedback = ref('');

async function submitLead() {
  sending.value = true;
  feedback.value = '';
  try {
    const res: any = await $fetch(`${config.public.apiBase}/public/${config.public.companySlug}/leads`, {
      method: 'POST',
      body: form,
    });
    feedback.value = res.message || 'تم استلام طلبك بنجاح!';
    form.name = '';
    form.phone = '';
    form.location = '';
    form.notes = '';
  } finally {
    sending.value = false;
  }
}
</script>
