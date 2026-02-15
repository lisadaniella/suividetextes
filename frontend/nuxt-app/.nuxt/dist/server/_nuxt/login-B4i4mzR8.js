import { defineComponent, reactive, ref, mergeProps, useSSRContext } from "vue";
import { ssrRenderAttrs, ssrRenderAttr, ssrRenderStyle, ssrInterpolate } from "vue/server-renderer";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/hookable/dist/index.mjs";
import { u as useRouter } from "../server.mjs";
import { u as useAuth } from "./useAuth-DoqsjO6b.js";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/klona/dist/index.mjs";
import "#internal/nuxt/paths";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/defu/dist/defu.mjs";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-1tPrXgE0.js";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/ofetch/dist/node.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/unctx/dist/index.mjs";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/h3/dist/index.mjs";
import "vue-router";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/ufo/dist/index.mjs";
const _sfc_main = /* @__PURE__ */ defineComponent({
  __name: "login",
  __ssrInlineRender: true,
  setup(__props) {
    useAuth();
    useRouter();
    const form = reactive({ email: "", password: "" });
    const error = ref("");
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({
        class: "login-page",
        style: { "max-width": "480px", "margin": "3rem auto" }
      }, _attrs))} data-v-348bbe0d><h1 data-v-348bbe0d>Connexion</h1><form data-v-348bbe0d><div data-v-348bbe0d><label for="email" data-v-348bbe0d>Email</label><input id="email"${ssrRenderAttr("value", form.email)} type="email" required data-v-348bbe0d></div><div style="${ssrRenderStyle({ "margin-top": "8px" })}" data-v-348bbe0d><label for="password" data-v-348bbe0d>Mot de passe</label><input id="password"${ssrRenderAttr("value", form.password)} type="password" required data-v-348bbe0d></div><div style="${ssrRenderStyle({ "margin-top": "12px" })}" data-v-348bbe0d><button type="submit" data-v-348bbe0d>Se connecter</button></div>`);
      if (error.value) {
        _push(`<div style="${ssrRenderStyle({ "color": "red", "margin-top": "8px" })}" data-v-348bbe0d>${ssrInterpolate(error.value)}</div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`</form></div>`);
    };
  }
});
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/login.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
const login = /* @__PURE__ */ _export_sfc(_sfc_main, [["__scopeId", "data-v-348bbe0d"]]);
export {
  login as default
};
//# sourceMappingURL=login-B4i4mzR8.js.map
