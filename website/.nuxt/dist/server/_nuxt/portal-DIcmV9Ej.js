import { _ as __nuxt_component_0 } from "./nuxt-link-CIKmA5Ve.js";
import { defineComponent, ref, mergeProps, withCtx, createTextVNode, unref, useSSRContext } from "vue";
import { ssrRenderAttrs, ssrRenderComponent, ssrRenderAttr, ssrRenderList, ssrInterpolate } from "vue/server-renderer";
import "C:/Users/Arab Apps/.gemini/antigravity/scratch/buildflow-erp/website/node_modules/hookable/dist/index.mjs";
import "C:/Users/Arab Apps/.gemini/antigravity/scratch/buildflow-erp/website/node_modules/ufo/dist/index.mjs";
import "../server.mjs";
import "C:/Users/Arab Apps/.gemini/antigravity/scratch/buildflow-erp/website/node_modules/ofetch/dist/node.mjs";
import "#internal/nuxt/paths";
import "C:/Users/Arab Apps/.gemini/antigravity/scratch/buildflow-erp/website/node_modules/unctx/dist/index.mjs";
import "C:/Users/Arab Apps/.gemini/antigravity/scratch/buildflow-erp/website/node_modules/h3/dist/index.mjs";
import "vue-router";
import "C:/Users/Arab Apps/.gemini/antigravity/scratch/buildflow-erp/website/node_modules/defu/dist/defu.mjs";
const _sfc_main = /* @__PURE__ */ defineComponent({
  __name: "portal",
  __ssrInlineRender: true,
  setup(__props) {
    const email = ref("client@arkan.eg");
    const password = ref("Demo@12345");
    const token = ref("");
    const projects = ref([]);
    const detail = ref(null);
    return (_ctx, _push, _parent, _attrs) => {
      const _component_NuxtLink = __nuxt_component_0;
      _push(`<div${ssrRenderAttrs(mergeProps({ style: { "font-family": "'Cairo', sans-serif", "background": "#F8F7F4", "color": "#0F2942", "min-height": "100vh", "padding": "32px" } }, _attrs))}><div style="max-width:960px;margin:0 auto;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;"><h1 style="margin:0;">بوابة متابعة العملاء — Customer Portal</h1>`);
      _push(ssrRenderComponent(_component_NuxtLink, {
        to: "/",
        style: { "color": "#0D9488", "text-decoration": "none", "font-weight": "700" }
      }, {
        default: withCtx((_, _push2, _parent2, _scopeId) => {
          if (_push2) {
            _push2(`العودة للموقع ←`);
          } else {
            return [
              createTextVNode("العودة للموقع ←")
            ];
          }
        }),
        _: 1
      }, _parent));
      _push(`</div>`);
      if (!unref(token)) {
        _push(`<div style="max-width:420px;margin:40px auto;background:#fff;padding:28px;border-radius:16px;border:1px solid #e2e8f0;"><h2 style="margin-top:0;">تسجيل دخول العميل</h2><form style="display:grid;gap:12px;"><input${ssrRenderAttr("value", unref(email))} type="email" required placeholder="البريد الإلكتروني" style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;"><input${ssrRenderAttr("value", unref(password))} type="password" required placeholder="كلمة المرور" style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;"><button style="background:#0F2942;color:#fff;padding:12px;border:none;border-radius:10px;font-weight:700;cursor:pointer;">دخول</button></form><div style="margin-top:12px;font-size:12px;color:#64748b;">حساب تجريبي: client@arkan.eg / Demo@12345</div></div>`);
      } else {
        _push(`<div style="display:grid;gap:20px;"><!--[-->`);
        ssrRenderList(unref(projects), (p) => {
          _push(`<div style="background:#fff;padding:20px;border-radius:16px;border:1px solid #e2e8f0;"><div style="display:flex;justify-content:space-between;align-items:center;"><div><div style="font-size:12px;color:#0D9488;font-weight:700;">${ssrInterpolate(p.code)}</div><h2 style="margin:4px 0;">${ssrInterpolate(p.name)}</h2></div><button style="background:#0D9488;color:#fff;padding:8px 16px;border:none;border-radius:10px;cursor:pointer;font-weight:700;"> عرض المراحل والفواتير </button></div><div style="margin-top:10px;font-size:14px;">نسبة الإنجاز: <strong>${ssrInterpolate(p.completion_percentage)}%</strong></div></div>`);
        });
        _push(`<!--]-->`);
        if (unref(detail)) {
          _push(`<div style="background:#fff;padding:24px;border-radius:16px;border:1px solid #0D9488;"><h3>تفاصيل ${ssrInterpolate(unref(detail).project.name)}</h3><div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:12px;margin-bottom:20px;"><div style="background:#f8fafc;padding:12px;border-radius:10px;">قيمة العقد: <strong>${ssrInterpolate(unref(detail).project.contract_value)} ج.م</strong></div><div style="background:#f8fafc;padding:12px;border-radius:10px;">إجمالي الفواتير: <strong>${ssrInterpolate(unref(detail).project.total_invoiced)} ج.م</strong></div><div style="background:#f8fafc;padding:12px;border-radius:10px;">المدفوع: <strong>${ssrInterpolate(unref(detail).project.total_paid)} ج.م</strong></div><div style="background:#f8fafc;padding:12px;border-radius:10px;">المتبقي المستحق: <strong>${ssrInterpolate(unref(detail).project.remaining_due)} ج.م</strong></div></div><h4>مراحل التنفيذ</h4><ul><!--[-->`);
          ssrRenderList(unref(detail).stages, (s) => {
            _push(`<li>${ssrInterpolate(s.name)} — ${ssrInterpolate(s.completion_percentage)}% (${ssrInterpolate(s.status)})</li>`);
          });
          _push(`<!--]--></ul></div>`);
        } else {
          _push(`<!---->`);
        }
        _push(`</div>`);
      }
      _push(`</div></div>`);
    };
  }
});
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/portal.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
export {
  _sfc_main as default
};
//# sourceMappingURL=portal-DIcmV9Ej.js.map
