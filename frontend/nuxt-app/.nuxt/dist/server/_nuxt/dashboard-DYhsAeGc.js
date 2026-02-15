import { _ as __nuxt_component_0 } from "./nuxt-link-NFfLDkMN.js";
import { defineComponent, ref, mergeProps, withCtx, createTextVNode, useSSRContext } from "vue";
import { ssrRenderAttrs, ssrRenderStyle, ssrRenderList, ssrInterpolate, ssrRenderComponent } from "vue/server-renderer";
import { u as useAuth } from "./useAuth-DoqsjO6b.js";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/hookable/dist/index.mjs";
import "../server.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/ufo/dist/index.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/klona/dist/index.mjs";
import "#internal/nuxt/paths";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/defu/dist/defu.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/ofetch/dist/node.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/unctx/dist/index.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/h3/dist/index.mjs";
import "vue-router";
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
              _push2(`Entrer (espace ministère)`);
            } else {
              return [
                createTextVNode("Entrer (espace ministère)")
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
export {
  _sfc_main as default
};
//# sourceMappingURL=dashboard-DYhsAeGc.js.map
