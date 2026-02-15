import { _ as __nuxt_component_0 } from './nuxt-link-NFfLDkMN.mjs';
import { defineComponent, ref, mergeProps, withCtx, createTextVNode, useSSRContext } from 'vue';
import { ssrRenderAttrs, ssrRenderStyle, ssrRenderList, ssrInterpolate, ssrRenderComponent } from 'vue/server-renderer';
import { u as useAuth } from './useAuth-DoqsjO6b.mjs';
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
  __name: "dashboard",
  __ssrInlineRender: true,
  setup(__props) {
    useAuth();
    const ministries = ref([]);
    return (_ctx, _push, _parent, _attrs) => {
      const _component_NuxtLink = __nuxt_component_0;
      _push(`<div${ssrRenderAttrs(mergeProps({ style: { "padding": "2rem" } }, _attrs))}><h1>Dashboard</h1><p>Vue publique du parcours des textes. Accessible par tous.</p><div style="${ssrRenderStyle({ "display": "flex", "gap": "12px", "margin-top": "16px", "flex-wrap": "wrap" })}"><!--[-->`);
      ssrRenderList(ministries.value, (m) => {
        _push(`<div style="${ssrRenderStyle({ "border": "1px solid #ddd", "padding": "12px", "width": "220px", "border-radius": "6px" })}"><h3>${ssrInterpolate(m.nom)}</h3><p style="${ssrRenderStyle({ "font-size": "0.9rem", "color": "#555" })}">${ssrInterpolate(m.sigle)}</p><div style="${ssrRenderStyle({ "margin-top": "8px" })}">`);
        _push(ssrRenderComponent(_component_NuxtLink, {
          to: `/ministere/${m.matricule}`
        }, {
          default: withCtx((_, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(`Entrer (espace minist\xE8re)`);
            } else {
              return [
                createTextVNode("Entrer (espace minist\xE8re)")
              ];
            }
          }),
          _: 2
        }, _parent));
        _push(`</div></div>`);
      });
      _push(`<!--]--></div></div>`);
    };
  }
});
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/dashboard.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};

export { _sfc_main as default };
//# sourceMappingURL=dashboard-DYhsAeGc.mjs.map
