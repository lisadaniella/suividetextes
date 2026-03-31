<template>
  <div class="login-container">
    <div class="login-shell">
      <aside class="branding">
        <h2>{{ brandingTitle }}</h2>
        <p class="tagline">{{ brandingTagline }}</p>
        <p class="description">
          {{ brandingDescription }}
        </p>
        <p class="left-badge">{{ isSuperAdminLogin ? 'Administration centrale' : 'Espace sécurisé' }}</p>
      </aside>

      <main class="login-form-wrapper">
        <button type="button" class="close-button" aria-label="Fermer" @click="closeLogin">×</button>
        <form @submit.prevent="submit" class="login-form" autocomplete="off">
          <h1>{{ isSuperAdminLogin ? 'Connexion Super Admin' : 'Connexion' }}</h1>
          <p class="subtitle">{{ isSuperAdminLogin ? 'Accédez à la console centrale d’administration' : 'Accédez à votre espace sécurisé' }}</p>

          <div v-if="accessContext && !isSuperAdminLogin" class="security-context">
            Accès vérifié pour {{ accessContext.institutionNom }}.
          </div>

          <div class="form-group">
            <label for="email">Email</label>
            <input
              id="email"
              name="email"
              v-model="form.email"
              type="email"
              required
              autocomplete="email"
              placeholder="exemple@domaine.gov.ga"
            />
          </div>

          <div class="form-group password-group">
            <label for="password">Mot de passe</label>
            <div class="password-wrapper">
              <input
                :type="showPassword ? 'text' : 'password'"
                id="password"
                name="password"
                v-model="form.password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
              />
              <button
                type="button"
                class="toggle-password"
                @click="showPassword = !showPassword"
                :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
              >
                {{ showPassword ? '👁' : '👁' }}
              </button>
            </div>
          </div>

          <div class="utility-row">
            <label class="remember-me" for="remember-me">
              <input id="remember-me" name="remember-me" type="checkbox" v-model="rememberMe" />
              <span>Se souvenir de moi</span>
            </label>
            <span class="forgot-link" title="Contactez votre administrateur système pour réinitialiser votre mot de passe.">Mot de passe oublié ?</span>
          </div>

          <div class="form-actions">
            <button type="submit">Se connecter</button>
          </div>

          <div class="divider"><span>OU</span></div>

          <div class="social-login">
            <button type="button" class="magic-btn" @click="loginWithMagicEmail">
              Continuer avec e-mail
            </button>
          </div>

          <p class="register-text">
            Pas de compte ?
            <a href="/register">Créer un compte</a>
          </p>

          <AppAlert
            v-if="successMessage"
            type="success"
            :title="isSuperAdminLogin ? 'Accès super admin autorisé' : 'Connexion réussie'"
            :message="successMessage"
          />

          <AppAlert
            v-if="error && !successMessage"
            type="error"
            :title="isSuperAdminLogin ? 'Accès à la console refusé' : 'Connexion refusée'"
            :message="error"
          />
        </form>
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from '#app'
import useAuth from '@/composables/useAuth'

const { login, fetchMe } = useAuth()
const route = useRoute()
const router = useRouter()

type InstitutionAccessContext = {
  institutionId: number
  institutionNom?: string
  accessToken: string
  expiresAt: string
}

const form = reactive({ email: '', password: '' })
const error = ref('')
const successMessage = ref('')
const showPassword = ref(false)
const rememberMe = ref(false)
const accessContext = ref<InstitutionAccessContext | null>(null)
const isSuperAdminLogin = computed(() => route.query.mode === 'super-admin')
const brandingTitle = computed(() => isSuperAdminLogin.value ? 'Console centrale Super Admin' : 'Espace sécurisé Interministériel')
const brandingTagline = computed(() => isSuperAdminLogin.value
  ? 'Authentifiez-vous avec un compte d’administration centrale pour piloter l’ensemble de la plateforme.'
  : 'Si vous bénéficiez déjà d\'un compte utilisateur, veuillez rentrer vos informations pour accéder au procédé d\'action!')
const brandingDescription = computed(() => isSuperAdminLogin.value
  ? 'Cet accès est exclusivement réservé aux comptes supra administrateur habilités.'
  : 'Cet espace est strictement réservé aux agents habilités.')

onMounted(() => {
  if (typeof window === 'undefined') return

  if (isSuperAdminLogin.value) {
    localStorage.removeItem('institution_access_context')
    accessContext.value = null
    return
  }

  const raw = localStorage.getItem('institution_access_context')
  if (!raw) return

  try {
    const parsed = JSON.parse(raw) as InstitutionAccessContext
    const isExpired = Date.now() >= new Date(parsed.expiresAt).getTime()

    if (isExpired) {
      localStorage.removeItem('institution_access_context')
      return
    }

    accessContext.value = parsed
  } catch {
    localStorage.removeItem('institution_access_context')
  }
})

/**
 * Soumet le formulaire de connexion
 * - utilise le composable `useAuth()` pour appeler l'API
 * - stocke le token côté client (localStorage)
 */
async function submit() {
  error.value = ''
  successMessage.value = ''
  try {
    const loginAccessContext = isSuperAdminLogin.value
      ? undefined
      : {
          institutionId: accessContext.value?.institutionId,
          accessToken: accessContext.value?.accessToken,
        }

    const result = await login(form.email, form.password, loginAccessContext, {
      mode: isSuperAdminLogin.value ? 'super-admin' : 'default',
    })

    const loggedUser = result?.data?.user
    const isSupraAdmin = !!loggedUser?.is_supra_admin
    const isEntityAdmin = !!loggedUser?.is_entity_admin

    if (typeof window !== 'undefined') {
      localStorage.removeItem('institution_access_context')
    }

    if (!loggedUser) {
      await fetchMe()
    }

    const destination = isSupraAdmin
      ? "Console d'administration centrale"
      : (isEntityAdmin ? "Tableau de bord d'entité" : 'Espace agent')
    successMessage.value = `Accès autorisé — redirection vers ${destination}…`

    await new Promise(resolve => setTimeout(resolve, 1200))
    if (isSupraAdmin) {
      await router.push('/super-admin')
      return
    }

    if (isEntityAdmin) {
      await router.push('/ministere')
      return
    }

    await router.push('/agent')
  } catch (err: any) {
    error.value = err?.message || 'Échec de la connexion'
  }
}

function loginWithMagicEmail() {
  // placeholder: endpoint lien magique
  window.location.href = `${window.location.origin}/api/auth/google`;
}

async function closeLogin() {
  if (accessContext.value?.institutionId) {
    await router.push(`/ministere/${accessContext.value.institutionId}`)
    return
  }

  await router.push('/')
}
</script>

<style scoped>
.login-container {
  display: grid;
  place-items: center;
  min-height: 100vh;
  padding: 1.25rem;
  background:
    linear-gradient(120deg, rgba(25, 65, 170, 0.75), rgba(22, 101, 216, 0.72)),
    radial-gradient(circle at 20% 10%, rgba(255, 255, 255, 0.18), transparent 40%);
  color: #10233f;
}

.login-shell {
  width: min(960px, 95vw);
  min-height: 560px;
  display: flex;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 26px 56px rgba(15, 23, 42, 0.42);
}

.branding {
  flex: 1 1 50%;
  background: linear-gradient(155deg, #0a2f77 0%, #0f4eb5 75%, #1959c7 100%);
  color: #fff;
  padding: 2.2rem 2rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  border-right: 1px solid rgba(255, 255, 255, 0.2);
}

.branding h2 {
  font-size: 1.95rem;
  margin: 0;
  font-weight: 800;
  line-height: 1.2;
}

.branding .tagline {
  font-size: 0.98rem;
  margin: 0.75rem 0 1.25rem;
  max-width: 420px;
  color: rgba(231, 240, 255, 0.95);
  line-height: 1.55;
}

.branding .description {
  font-size: 0.9rem;
  margin-top: 0;
  max-width: 400px;
  line-height: 1.4;
  color: rgba(231, 240, 255, 0.9);
}

.left-badge {
  margin-top: 1rem;
  background: rgba(250, 221, 110, 0.16);
  color: #fce588;
  border: 1px solid rgba(252, 229, 136, 0.34);
  padding: 0.5rem 1.1rem;
  border-radius: 999px;
  font-weight: 700;
  font-size: 0.9rem;
}

.login-form-wrapper {
  flex: 1 1 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  padding: 2.2rem 2rem;
  background: #f5f7fb;
}

.close-button {
  position: absolute;
  top: 1rem;
  right: 1rem;
  width: 42px;
  height: 42px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #d7e3f8;
  border-radius: 999px;
  background: #ffffff;
  color: #1f4ca2;
  font-size: 1.7rem;
  line-height: 1;
  cursor: pointer;
  box-shadow: 0 10px 22px rgba(31, 76, 162, 0.12);
  transition: transform 0.18s ease, background 0.18s ease, border-color 0.18s ease;
  width: 42px;
}

.close-button:hover {
  background: #eef4ff;
  border-color: #b8ccf3;
  transform: scale(1.04);
}

.login-form {
  background: transparent;
  padding: 0;
  border-radius: 0;
  box-shadow: none;
  width: 100%;
  max-width: 390px;
}

.login-form h1 {
  margin: 0;
  color: #123062;
  font-size: 1.85rem;
  line-height: 1.2;
  text-align: center;
}

.form-group {
  margin-bottom: 1rem;
}

label {
  display: block;
  font-weight: 600;
  margin-bottom: 0.25rem;
}

input {
  width: 100%;
  padding: 11px 12px;
  box-sizing: border-box;
  border: 1px solid #cfd8e6;
  border-radius: 10px;
  background: #f8fbff;
}

input:focus {
  outline: none;
  border-color: #2f73c5;
  box-shadow: 0 0 0 3px rgba(47, 115, 197, 0.2);
}

button {
  background-color: #1d5ebf;
  color: #fff;
  border: none;
  padding: 12px 16px;
  border-radius: 10px;
  cursor: pointer;
  width: 100%;
  font-size: 1.05rem;
  font-weight: 700;
}

button:hover {
  background-color: #124a9e;
}

.form-actions {
  margin-top: 1rem;
}

.security-context {
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1e40af;
  border-radius: 8px;
  font-size: 0.85rem;
  padding: 9px 11px;
  margin-bottom: 1rem;
}

.subtitle {
  font-size: 0.95rem;
  color: #4e5f7a;
  margin-bottom: 1rem;
  margin-top: 0.45rem;
  text-align: center;
}

.password-group {
  position: relative;
}

.password-wrapper {
  display: flex;
  align-items: center;
}

.toggle-password {
  background: transparent;
  border: none;
  font-size: 0.78rem;
  font-weight: 700;
  color: #35527f;
  cursor: pointer;
  margin-left: -64px;
  padding: 4px 6px;
  width: auto;
}

.forgot-link {
  font-size: 0.85rem;
  color: #888;
  cursor: default;
  text-decoration: none;
  user-select: none;
}

.forgot-link:hover {
  text-decoration: underline;
  color: #555;
}

.utility-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin: 0.25rem 0 1rem;
}

.remember-me {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.85rem;
  color: #4f607d;
}

.remember-me input {
  width: auto;
  margin: 0;
}

.divider {
  text-align: center;
  margin: 1.35rem 0;
  position: relative;
}
.divider::before,
.divider::after {
  content: '';
  height: 1px;
  background: #c4d0e3;
  position: absolute;
  top: 50%;
  width: 40%;
}
.divider::before { left: 0 }
.divider::after { right: 0 }
.divider span {
  background: #fff;
  padding: 0 10px;
  color: #6c7f9c;
  font-weight: 700;
}

.social-login {
  display: flex;
  justify-content: center;
}

.magic-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  background: #ffffff;
  color: #23519b;
  border: 1px solid #a8c2ee;
  padding: 10px 14px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 700;
  width: 100%;
  font-size: 0.98rem;
}

.magic-btn:hover {
  background: #f4f8ff;
}

.register-text {
  margin: 1rem 0 0;
  text-align: center;
  color: #5f6f89;
  font-size: 0.92rem;
}

.register-text a {
  color: #1f4f9a;
  text-decoration: none;
  font-weight: 700;
}

.register-text a:hover {
  text-decoration: underline;
}

@media (max-width: 768px) {
  .login-shell {
    flex-direction: column;
    width: 100%;
    min-height: auto;
  }

  .branding {
    padding: 1.5rem;
    border-right: none;
    border-bottom: 1px solid rgba(255, 255, 255, 0.2);
  }

  .login-form-wrapper {
    padding: 1.5rem;
  }

  .utility-row {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
