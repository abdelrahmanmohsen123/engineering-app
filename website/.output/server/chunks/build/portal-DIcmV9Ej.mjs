import { _ as __nuxt_component_0 } from './nuxt-link-CIKmA5Ve.mjs';
import { defineComponent, ref, mergeProps, withCtx, createTextVNode, unref, useSSRContext } from 'vue';
import { ssrRenderAttrs, ssrRenderComponent, ssrRenderAttr, ssrRenderList, ssrInterpolate } from 'vue/server-renderer';
import '../_/nitro.mjs';
import 'node:http';
import 'node:https';
import 'node:events';
import 'node:buffer';
import 'node:fs';
import 'node:path';
import 'node:crypto';
import 'node:url';
import './server.mjs';
import '../routes/renderer.mjs';
import 'vue-bundle-renderer/runtime';
import 'unhead/server';
import 'devalue';
import 'unhead/utils';
import 'unhead/plugins';
import 'vue-router';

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
      _push(`<div${ssrRenderAttrs(mergeProps({ style: { "font-family": "'Cairo', sans-serif", "background": "#F8F7F4", "color": "#0F2942", "min-height": "100vh", "padding": "32px" } }, _attrs))}><div style="max-width:960px;margin:0 auto;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;"><h1 style="margin:0;">\u0628\u0648\u0627\u0628\u0629 \u0645\u062A\u0627\u0628\u0639\u0629 \u0627\u0644\u0639\u0645\u0644\u0627\u0621 \u2014 Customer Portal</h1>`);
      _push(ssrRenderComponent(_component_NuxtLink, {
        to: "/",
        style: { "color": "#0D9488", "text-decoration": "none", "font-weight": "700" }
      }, {
        default: withCtx((_, _push2, _parent2, _scopeId) => {
          if (_push2) {
            _push2(`\u0627\u0644\u0639\u0648\u062F\u0629 \u0644\u0644\u0645\u0648\u0642\u0639 \u2190`);
          } else {
            return [
              createTextVNode("\u0627\u0644\u0639\u0648\u062F\u0629 \u0644\u0644\u0645\u0648\u0642\u0639 \u2190")
            ];
          }
        }),
        _: 1
      }, _parent));
      _push(`</div>`);
      if (!unref(token)) {
        _push(`<div style="max-width:420px;margin:40px auto;background:#fff;padding:28px;border-radius:16px;border:1px solid #e2e8f0;"><h2 style="margin-top:0;">\u062A\u0633\u062C\u064A\u0644 \u062F\u062E\u0648\u0644 \u0627\u0644\u0639\u0645\u064A\u0644</h2><form style="display:grid;gap:12px;"><input${ssrRenderAttr("value", unref(email))} type="email" required placeholder="\u0627\u0644\u0628\u0631\u064A\u062F \u0627\u0644\u0625\u0644\u0643\u062A\u0631\u0648\u0646\u064A" style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;"><input${ssrRenderAttr("value", unref(password))} type="password" required placeholder="\u0643\u0644\u0645\u0629 \u0627\u0644\u0645\u0631\u0648\u0631" style="padding:10px;border:1px solid #cbd5e1;border-radius:8px;"><button style="background:#0F2942;color:#fff;padding:12px;border:none;border-radius:10px;font-weight:700;cursor:pointer;">\u062F\u062E\u0648\u0644</button></form><div style="margin-top:12px;font-size:12px;color:#64748b;">\u062D\u0633\u0627\u0628 \u062A\u062C\u0631\u064A\u0628\u064A: client@arkan.eg / Demo@12345</div></div>`);
      } else {
        _push(`<div style="display:grid;gap:20px;"><!--[-->`);
        ssrRenderList(unref(projects), (p) => {
          _push(`<div style="background:#fff;padding:20px;border-radius:16px;border:1px solid #e2e8f0;"><div style="display:flex;justify-content:space-between;align-items:center;"><div><div style="font-size:12px;color:#0D9488;font-weight:700;">${ssrInterpolate(p.code)}</div><h2 style="margin:4px 0;">${ssrInterpolate(p.name)}</h2></div><button style="background:#0D9488;color:#fff;padding:8px 16px;border:none;border-radius:10px;cursor:pointer;font-weight:700;"> \u0639\u0631\u0636 \u0627\u0644\u0645\u0631\u0627\u062D\u0644 \u0648\u0627\u0644\u0641\u0648\u0627\u062A\u064A\u0631 </button></div><div style="margin-top:10px;font-size:14px;">\u0646\u0633\u0628\u0629 \u0627\u0644\u0625\u0646\u062C\u0627\u0632: <strong>${ssrInterpolate(p.completion_percentage)}%</strong></div></div>`);
        });
        _push(`<!--]-->`);
        if (unref(detail)) {
          _push(`<div style="background:#fff;padding:24px;border-radius:16px;border:1px solid #0D9488;"><h3>\u062A\u0641\u0627\u0635\u064A\u0644 ${ssrInterpolate(unref(detail).project.name)}</h3><div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:12px;margin-bottom:20px;"><div style="background:#f8fafc;padding:12px;border-radius:10px;">\u0642\u064A\u0645\u0629 \u0627\u0644\u0639\u0642\u062F: <strong>${ssrInterpolate(unref(detail).project.contract_value)} \u062C.\u0645</strong></div><div style="background:#f8fafc;padding:12px;border-radius:10px;">\u0625\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0641\u0648\u0627\u062A\u064A\u0631: <strong>${ssrInterpolate(unref(detail).project.total_invoiced)} \u062C.\u0645</strong></div><div style="background:#f8fafc;padding:12px;border-radius:10px;">\u0627\u0644\u0645\u062F\u0641\u0648\u0639: <strong>${ssrInterpolate(unref(detail).project.total_paid)} \u062C.\u0645</strong></div><div style="background:#f8fafc;padding:12px;border-radius:10px;">\u0627\u0644\u0645\u062A\u0628\u0642\u064A \u0627\u0644\u0645\u0633\u062A\u062D\u0642: <strong>${ssrInterpolate(unref(detail).project.remaining_due)} \u062C.\u0645</strong></div></div><h4>\u0645\u0631\u0627\u062D\u0644 \u0627\u0644\u062A\u0646\u0641\u064A\u0630</h4><ul><!--[-->`);
          ssrRenderList(unref(detail).stages, (s) => {
            _push(`<li>${ssrInterpolate(s.name)} \u2014 ${ssrInterpolate(s.completion_percentage)}% (${ssrInterpolate(s.status)})</li>`);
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

export { _sfc_main as default };
//# sourceMappingURL=portal-DIcmV9Ej.mjs.map
