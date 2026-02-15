import { defineComponent, ref, computed, mergeProps, useSSRContext } from "vue";
import { ssrRenderAttrs, ssrRenderStyle, ssrInterpolate, ssrRenderAttr, ssrIncludeBooleanAttr, ssrLooseContain, ssrLooseEqual } from "vue/server-renderer";
import "C:/Users/a/suivi-textes-interministeriel/frontend/nuxt-app/node_modules/hookable/dist/index.mjs";
import { d as useRoute } from "../server.mjs";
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
  __name: "[matricule]",
  __ssrInlineRender: true,
  setup(__props) {
    const route = useRoute();
    const { user } = useAuth();
    route.params.matricule;
    const ministry = ref(null);
    const showAdminPanel = ref(false);
    const isSupraAdmin = computed(() => user.value?.is_supra_admin === true);
    const roleForm = ref({
      userId: "",
      roleId: ""
    });
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ style: { "padding": "2rem" } }, _attrs))} data-v-7f3a5332><div style="${ssrRenderStyle({ "display": "flex", "gap": "12px", "align-items": "center" })}" data-v-7f3a5332><button style="${ssrRenderStyle({ "padding": "6px 12px" })}" data-v-7f3a5332>← Retour</button><h1 data-v-7f3a5332>${ssrInterpolate(ministry.value?.nom || "Espace Ministère")}</h1></div>`);
      if (ministry.value) {
        _push(`<p data-v-7f3a5332>Matricule : ${ssrInterpolate(ministry.value.matricule)}</p>`);
      } else {
        _push(`<p style="${ssrRenderStyle({ "color": "red" })}" data-v-7f3a5332>Chargement en cours...</p>`);
      }
      if (isSupraAdmin.value) {
        _push(`<div style="${ssrRenderStyle({ "margin-top": "2rem", "border": "1px solid #4CAF50", "padding": "12px", "border-radius": "6px", "background": "#f1f8e9" })}" data-v-7f3a5332><h2 data-v-7f3a5332>🔑 Panneau d&#39;administration (Supra-Admin)</h2><p data-v-7f3a5332>Vous pouvez gérer les rôles et promouvoir d&#39;autres supra-admins dans ce ministère.</p><button style="${ssrRenderStyle({ "margin-top": "8px", "padding": "8px 12px" })}" data-v-7f3a5332>${ssrInterpolate(showAdminPanel.value ? "Masquer" : "Afficher")} le panneau d&#39;admin </button>`);
        if (showAdminPanel.value) {
          _push(`<div style="${ssrRenderStyle({ "margin-top": "12px" })}" data-v-7f3a5332><h3 data-v-7f3a5332>Assigner un rôle</h3><div style="${ssrRenderStyle({ "margin-top": "8px" })}" data-v-7f3a5332><input${ssrRenderAttr("value", roleForm.value.userId)} type="number" placeholder="ID utilisateur" style="${ssrRenderStyle({ "padding": "6px", "margin-right": "6px" })}" data-v-7f3a5332><select style="${ssrRenderStyle({ "padding": "6px", "margin-right": "6px" })}" data-v-7f3a5332><option value="" data-v-7f3a5332${ssrIncludeBooleanAttr(Array.isArray(roleForm.value.roleId) ? ssrLooseContain(roleForm.value.roleId, "") : ssrLooseEqual(roleForm.value.roleId, "")) ? " selected" : ""}>-- Sélectionner un rôle --</option><option value="1" data-v-7f3a5332${ssrIncludeBooleanAttr(Array.isArray(roleForm.value.roleId) ? ssrLooseContain(roleForm.value.roleId, "1") : ssrLooseEqual(roleForm.value.roleId, "1")) ? " selected" : ""}>Admin</option><option value="2" data-v-7f3a5332${ssrIncludeBooleanAttr(Array.isArray(roleForm.value.roleId) ? ssrLooseContain(roleForm.value.roleId, "2") : ssrLooseEqual(roleForm.value.roleId, "2")) ? " selected" : ""}>Manager</option><option value="3" data-v-7f3a5332${ssrIncludeBooleanAttr(Array.isArray(roleForm.value.roleId) ? ssrLooseContain(roleForm.value.roleId, "3") : ssrLooseEqual(roleForm.value.roleId, "3")) ? " selected" : ""}>Agent</option><option value="4" data-v-7f3a5332${ssrIncludeBooleanAttr(Array.isArray(roleForm.value.roleId) ? ssrLooseContain(roleForm.value.roleId, "4") : ssrLooseEqual(roleForm.value.roleId, "4")) ? " selected" : ""}>Lecteur</option></select><button style="${ssrRenderStyle({ "padding": "6px 12px" })}" data-v-7f3a5332>Assigner</button></div></div>`);
        } else {
          _push(`<!---->`);
        }
        _push(`</div>`);
      } else {
        _push(`<div style="${ssrRenderStyle({ "margin-top": "2rem", "padding": "12px", "border": "1px solid #999", "border-radius": "6px" })}" data-v-7f3a5332><p data-v-7f3a5332>Vous n&#39;avez pas les droits d&#39;administration pour ce ministère.</p></div>`);
      }
      _push(`</div>`);
    };
  }
});
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/ministere/[matricule].vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
const _matricule_ = /* @__PURE__ */ _export_sfc(_sfc_main, [["__scopeId", "data-v-7f3a5332"]]);
export {
  _matricule_ as default
};
//# sourceMappingURL=_matricule_-BVz-3QxM.js.map
