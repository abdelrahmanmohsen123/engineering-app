<template>
  <div class="max-w-4xl mx-auto space-y-5">
    <div>
      <h1 class="text-2xl font-extrabold">BuildFlow AI — المساعد الذكي لإدارة المشروعات والحسابات</h1>
      <p class="text-sm text-slate-500">يعمل بوضع القراءة الآمنة (Read-Only) مع تطبيق كامل لصلاحيات المستخدم وعزل الشركات</p>
    </div>

    <div class="flex flex-wrap gap-2">
      <button
        v-for="q in quickPrompts"
        :key="q"
        @click="ask(q)"
        class="px-3 py-1.5 rounded-full bg-white border border-slate-200 hover:border-[#0D9488] text-xs font-semibold"
      >
        {{ q }}
      </button>
    </div>

    <div class="card-premium p-5 space-y-4 min-h-[360px] flex flex-col justify-between">
      <div class="space-y-3 overflow-y-auto max-h-[420px]">
        <div v-for="(m, idx) in messages" :key="idx" :class="m.role === 'user' ? 'text-left' : 'text-right'">
          <div
            class="inline-block max-w-[85%] px-4 py-3 rounded-2xl text-sm whitespace-pre-line"
            :class="m.role === 'user' ? 'bg-[#0F2942] text-white' : 'bg-slate-100 text-[#0F2942]'"
          >
            {{ m.content }}
            <div v-if="m.meta?.source" class="mt-2 pt-2 border-t border-slate-200 text-[11px] text-slate-500">
              المصدر: {{ m.meta.source }} • {{ m.meta.period }}
              <div v-if="m.meta.is_demo_mode" class="text-amber-700 mt-0.5">{{ m.meta.mode_notice }}</div>
            </div>
          </div>
        </div>
      </div>

      <form @submit.prevent="ask(input)" class="flex gap-2 pt-3 border-t border-slate-200">
        <input v-model="input" placeholder="اسأل عن ربحية مشروع، مستحقات العملاء، خامات السباكة..." class="flex-1 px-4 py-2.5 rounded-xl border border-slate-300 text-sm" />
        <button :disabled="loading" class="px-5 py-2.5 rounded-xl bg-[#0D9488] text-white font-bold text-sm">
          {{ loading ? '...' : 'إرسال' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { api } from '@/lib/api';

const input = ref('');
const loading = ref(false);
const conversationId = ref<number | null>(null);
const messages = ref<Array<{ role: string; content: string; meta?: any }>>([
  { role: 'assistant', content: 'أهلًا بك في BuildFlow AI! اختر سؤالًا من الأعلى أو اكتب استفسارك حول مشروعات وحسابات الشركة.' },
]);

const quickPrompts = [
  'مشروع الفيلا هيكسبنا كام؟',
  'مين العملاء اللي عليهم مستحقات؟',
  'صرفنا كام على خامات السباكة؟',
  'كام مستحقات العمال؟',
  'إيه أكتر مشروع تجاوز الميزانية؟',
  'هل مشروع الفيلا فيه سيولة؟',
];

async function ask(text: string) {
  const q = text.trim();
  if (!q || loading.value) return;
  input.value = '';
  messages.value.push({ role: 'user', content: q });
  loading.value = true;
  try {
    const { data } = await api.post('/ai/chat', { message: q, conversation_id: conversationId.value });
    conversationId.value = data.conversation_id;
    messages.value.push({ role: 'assistant', content: data.reply, meta: data.metadata });
  } finally {
    loading.value = false;
  }
}
</script>
