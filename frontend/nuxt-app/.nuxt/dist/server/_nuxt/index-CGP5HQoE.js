import { _ as __nuxt_component_0 } from "./nuxt-link-NFfLDkMN.js";
import { defineComponent, mergeProps, withCtx, createTextVNode, useSSRContext } from "vue";
import { ssrRenderAttrs, ssrRenderComponent } from "vue/server-renderer";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/ufo/dist/index.mjs";
import "../server.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/ofetch/dist/node.mjs";
import "#internal/nuxt/paths";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/hookable/dist/index.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/unctx/dist/index.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/h3/dist/index.mjs";
import "vue-router";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/defu/dist/defu.mjs";
const _sfc_main = /* @__PURE__ */ defineComponent({
  __name: "index",
  __ssrInlineRender: true,
  setup(__props) {
    return (_ctx, _push, _parent, _attrs) => {
      const _component_NuxtLink = __nuxt_component_0;
      _push(`<div${ssrRenderAttrs(mergeProps({ style: { "padding": "2rem" } }, _attrs))}><h1>Bienvenue — Suivi des Textes</h1><p> Page publique : tableau de bord résumé et accès aux ministères. </p>`);
      _push(ssrRenderComponent(_component_NuxtLink, { to: "/login" }, {
        default: withCtx((_, _push2, _parent2, _scopeId) => {
          if (_push2) {
            _push2(`Se connecter`);
          } else {
            return [
              createTextVNode("Se connecter")
            ];
          }
        }),
        _: 1
      }, _parent));
      _push(`</div>`);
    };
  }
});
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/index.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
export {
  _sfc_main as default
};
//# sourceMappingURL=index-CGP5HQoE.js.map
