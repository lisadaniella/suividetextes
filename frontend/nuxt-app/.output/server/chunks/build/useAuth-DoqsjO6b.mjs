import { b as useRuntimeConfig } from './server.mjs';
import { ref, defineComponent, createElementBlock, shallowRef, getCurrentInstance, provide, cloneVNode, h } from 'vue';

defineComponent({
  name: "ServerPlaceholder",
  render() {
    return createElementBlock("div");
  }
});
const clientOnlySymbol = /* @__PURE__ */ Symbol.for("nuxt:client-only");
defineComponent({
  name: "ClientOnly",
  inheritAttrs: false,
  props: ["fallback", "placeholder", "placeholderTag", "fallbackTag"],
  ...false,
  setup(props, { slots, attrs }) {
    const mounted = shallowRef(false);
    const vm = getCurrentInstance();
    if (vm) {
      vm._nuxtClientOnly = true;
    }
    provide(clientOnlySymbol, true);
    return () => {
      var _a;
      if (mounted.value) {
        const vnodes = (_a = slots.default) == null ? void 0 : _a.call(slots);
        if (vnodes && vnodes.length === 1) {
          return [cloneVNode(vnodes[0], attrs)];
        }
        return vnodes;
      }
      const slot = slots.fallback || slots.placeholder;
      if (slot) {
        return h(slot);
      }
      const fallbackStr = props.fallback || props.placeholder || "";
      const fallbackTag = props.fallbackTag || props.placeholderTag || "span";
      return createElementBlock(fallbackTag, attrs, fallbackStr);
    };
  }
});
const token = ref(null);
const user = ref(null);
function useAuth() {
  var _a;
  const config = useRuntimeConfig();
  const apiBase = ((_a = config.public) == null ? void 0 : _a.apiBase) || "http://localhost:8000/api";
  async function login(email, password) {
    var _a2;
    const res = await fetch(`${apiBase}/login`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password })
    });
    if (!res.ok) {
      const body = await res.json().catch(() => ({}));
      throw new Error((body == null ? void 0 : body.message) || "\xC9chec de la connexion");
    }
    const data = await res.json();
    const t = (_a2 = data == null ? void 0 : data.data) == null ? void 0 : _a2.token;
    if (!t) throw new Error("Token introuvable dans la r\xE9ponse");
    token.value = t;
    await fetchMe();
    return data;
  }
  async function fetchMe() {
    if (!token.value) return null;
    const res = await fetch(`${apiBase}/me`, { headers: { Authorization: `Bearer ${token.value}` } });
    if (!res.ok) return null;
    const data = await res.json();
    user.value = (data == null ? void 0 : data.data) || null;
    return user.value;
  }
  function logout() {
    if (!token.value) return;
    token.value = null;
    user.value = null;
  }
  function getToken() {
    return token.value;
  }
  function isAuthenticated() {
    return !!token.value;
  }
  return { login, logout, fetchMe, getToken, isAuthenticated, user };
}

export { useAuth as u };
//# sourceMappingURL=useAuth-DoqsjO6b.mjs.map
