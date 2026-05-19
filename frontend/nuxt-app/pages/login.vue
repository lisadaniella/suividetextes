<template>
  <div class="login-page">
    <div class="login-shell">
      <aside class="login-hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
          <img class="hero-blason" src="/images/blason.png" alt="Blason officiel" />

          <div class="hero-copy">
            <p class="hero-kicker">Plateforme gouvernementale</p>
            <h1>{{ heroTitle }}</h1>
            <p class="hero-text">{{ heroText }}</p>
          </div>

          <button type="button" class="hero-link" @click="closeLogin">
            Retour a l'accueil
          </button>
        </div>
      </aside>

      <main class="login-panel">
        <button type="button" class="close-button" aria-label="Fermer" @click="closeLogin">×</button>

        <form class="login-card" autocomplete="off" @submit.prevent="submit">
          <img class="panel-emblem" src="/images/drapeau-seau.jpg" alt="Drapeau et sceau" />

          <div class="panel-heading">
            <h2>{{ panelTitle }}</h2>
            <p>{{ panelSubtitle }}</p>
          </div>

          <div class="field-group">
            <label for="email">Utilisateur</label>
            <input
              id="email"
              v-model="form.email"
              name="email"
              type="email"
              required
              autocomplete="email"
              placeholder="exemple@domaine.gov.ga"
            />
          </div>

          <div class="field-group">
            <label for="password">Mot de passe</label>
            <div class="password-wrap">
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Entrez votre mot de passe"
              />
              <button
                type="button"
                class="password-toggle"
                :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                @click="showPassword = !showPassword"
              >
                {{ showPassword ? 'Masquer' : 'Afficher' }}
              </button>
            </div>
          </div>

          <div class="meta-row">
            <label class="remember-me" for="remember-me">
              <input id="remember-me" v-model="rememberMe" name="remember-me" type="checkbox" />
              <span>Se souvenir de moi</span>
            </label>
            <span class="support-hint">Besoin d'aide ? Contactez le support</span>
          </div>

          <button type="submit" class="submit-button">
            Connexion
          </button>

          <p class="security-note">
            Acces reserve aux utilisateurs habilites de l'administration.
          </p>

          <AppAlert
            v-if="successMessage"
            type="success"
            :title="isSuperAdminLogin ? 'Acces super admin autorise' : 'Connexion reussie'"
            :message="successMessage"
          />

          <AppAlert
            v-if="error && !successMessage"
            type="error"
            :title="isSuperAdminLogin ? 'Acces a la console refuse' : 'Connexion refusee'"
            :message="error"
          />
        </form>
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from '#app'
import useAuth from '@/composables/useAuth'

const { login, fetchMe } = useAuth()
const route = useRoute()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const error = ref('')
const successMessage = ref('')
const showPassword = ref(false)
const rememberMe = ref(false)
const isSuperAdminLogin = computed(() => route.query.mode === 'super-admin')

const heroTitle = computed(() =>
  isSuperAdminLogin.value
    ? 'Console centrale de l\'administration'
    : 'Espace collaboratif de l\'administration'
)

const heroText = computed(() =>
  isSuperAdminLogin.value
    ? 'Pilotez la plateforme depuis un acces central reserve aux administrateurs habilites.'
    : 'Accedez a votre espace professionnel pour suivre les textes, les validations et les actions en cours.'
)

const panelTitle = computed(() =>
  isSuperAdminLogin.value ? 'Dikanda Super Admin' : 'Dikanda'
)

const panelSubtitle = computed(() =>
  isSuperAdminLogin.value
    ? 'Vous etes sur l\'espace professionnel d\'administration centrale.'
    : 'Vous etes sur l\'espace professionnel de l\'administration.'
)

async function submit() {
  error.value = ''
  successMessage.value = ''

  try {
    const result = await login(form.email, form.password, {
      mode: isSuperAdminLogin.value ? 'super-admin' : 'default',
    })

    const loggedUser = result?.data?.user
    const isSupraAdmin = !!loggedUser?.is_supra_admin
    const isEntityAdmin = !!loggedUser?.is_entity_admin

    if (!loggedUser) {
      await fetchMe()
    }

    const destination = isSupraAdmin
      ? "Console d'administration centrale"
      : (isEntityAdmin ? "Tableau de bord d'entite" : 'Espace agent')

    successMessage.value = `Acces autorise : redirection vers ${destination}...`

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
    error.value = err?.message || 'Echec de la connexion'
  }
}

async function closeLogin() {
  await router.push('/')
}
</script>

<style scoped>
.login-page {
  --blue-deep: #0d2c68;
  --ink: #10233f;
  min-height: 100vh;
  background:
    radial-gradient(circle at top left, rgba(22, 74, 168, 0.16), transparent 28%),
    linear-gradient(180deg, #f8fbff 0%, #eef3f9 100%);
  padding: 0.75rem;
  display: grid;
  place-items: center;
}

.login-shell {
  width: min(1100px, 100%);
  min-height: min(640px, calc(100vh - 1.5rem));
  background: rgba(255, 255, 255, 0.96);
  border-radius: 20px;
  overflow: hidden;
  display: grid;
  grid-template-columns: minmax(300px, 0.9fr) minmax(400px, 1.3fr);
  box-shadow: 0 24px 60px rgba(16, 35, 63, 0.16);
  border: 1px solid rgba(18, 48, 98, 0.08);
}

.login-hero {
  position: relative;
  background:
    linear-gradient(180deg, rgba(10, 36, 83, 0.4), rgba(8, 26, 61, 0.82)),
    url('/images/bureau.png') center/cover no-repeat;
  color: #fff;
}

.hero-overlay {
  position: absolute;
  inset: 0;
  background:
    linear-gradient(180deg, rgba(45, 99, 183, 0.24), rgba(7, 23, 58, 0.82)),
    linear-gradient(135deg, rgba(255, 255, 255, 0.08), transparent 38%);
}

.hero-content {
  position: relative;
  z-index: 1;
  min-height: 100%;
  padding: 1.3rem 1.2rem 1rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.hero-blason {
  width: 58px;
  height: 58px;
  object-fit: contain;
  filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.26));
}

.hero-copy {
  margin-top: 2.6rem;
  max-width: 245px;
}

.hero-kicker {
  margin: 0 0 0.55rem;
  font-size: 0.62rem;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: rgba(239, 245, 255, 0.84);
}

.hero-copy h1 {
  margin: 0;
  font-size: clamp(1.3rem, 1.9vw, 1.8rem);
  line-height: 1.12;
  font-weight: 800;
  text-transform: uppercase;
}

.hero-text {
  margin: 0.9rem 0 0;
  font-size: 0.82rem;
  line-height: 1.55;
  color: rgba(237, 243, 255, 0.92);
}

.hero-link {
  margin-top: auto;
  width: auto;
  border: 1px solid rgba(255, 255, 255, 0.36);
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
  padding: 0.6rem 0.9rem;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 600;
  backdrop-filter: blur(8px);
}

.hero-link:hover {
  background: rgba(255, 255, 255, 0.16);
}

.login-panel {
  position: relative;
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.98), rgba(244, 248, 253, 0.95));
  display: grid;
  place-items: center;
  padding: 1rem 1.4rem;
}

.close-button {
  position: absolute;
  top: 0.8rem;
  right: 0.8rem;
  width: 38px;
  height: 38px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(18, 48, 98, 0.12);
  border-radius: 999px;
  background: #fff;
  color: var(--blue-deep);
  font-size: 1.3rem;
  line-height: 1;
  cursor: pointer;
  box-shadow: 0 12px 24px rgba(16, 35, 63, 0.08);
  z-index: 2;
}

.login-card {
  position: relative;
  z-index: 1;
  width: min(410px, 100%);
  padding: 0.8rem 0.45rem;
  text-align: center;
}

.panel-emblem {
  width: 148px;
  height: 96px;
  object-fit: contain;
  border-radius: 8px;
  border: 0;
  background: transparent;
  box-shadow: none;
  display: block;
  margin: 0 auto;
}

.panel-heading {
  margin-top: 0.7rem;
}

.panel-heading h2 {
  margin: 0;
  color: #101820;
  font-size: clamp(1.2rem, 1.7vw, 1.55rem);
  font-weight: 800;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.panel-heading p {
  margin: 0.28rem auto 0;
  max-width: 340px;
  color: #68788d;
  font-size: 0.79rem;
  line-height: 1.4;
}

.field-group {
  margin-top: 0.78rem;
  text-align: left;
}

.field-group label {
  display: block;
  margin-bottom: 0.3rem;
  color: #23416f;
  font-size: 0.79rem;
  font-weight: 700;
}

.field-group input {
  width: 100%;
  border: 1px solid #d7e2f0;
  border-radius: 10px;
  background: #fff;
  color: var(--ink);
  padding: 0.78rem 0.92rem;
  font-size: 0.88rem;
  box-sizing: border-box;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.field-group input:focus {
  outline: none;
  border-color: #2b63ba;
  box-shadow: 0 0 0 4px rgba(43, 99, 186, 0.12);
}

.password-wrap {
  position: relative;
}

.password-toggle {
  position: absolute;
  top: 50%;
  right: 0.75rem;
  transform: translateY(-50%);
  width: auto;
  padding: 0.25rem 0.4rem;
  border-radius: 8px;
  background: transparent;
  color: #315487;
  font-size: 0.68rem;
  font-weight: 700;
}

.meta-row {
  margin-top: 0.68rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.85rem;
  color: #6e7c8f;
  font-size: 0.74rem;
}

.remember-me {
  display: inline-flex;
  align-items: center;
  gap: 0.42rem;
}

.remember-me input {
  width: auto;
  margin: 0;
}

.support-hint {
  text-align: right;
}

.submit-button {
  margin-top: 0.85rem;
  width: 100%;
  border: none;
  border-radius: 10px;
  padding: 0.8rem 1rem;
  background: linear-gradient(180deg, #2d5195 0%, #254783 100%);
  color: #fff;
  font-size: 0.88rem;
  font-weight: 800;
  letter-spacing: 0.02em;
  box-shadow: 0 12px 22px rgba(37, 71, 131, 0.16);
}

.submit-button:hover {
  transform: translateY(-1px);
  background: linear-gradient(180deg, #294b8a 0%, #1f3f77 100%);
}

.security-note {
  margin: 0.7rem 0 0;
  color: #7f8a98;
  font-size: 0.72rem;
}

@media (max-width: 980px) {
  .login-shell {
    grid-template-columns: 1fr;
    min-height: auto;
  }

  .hero-content {
    min-height: 260px;
  }

  .hero-copy {
    margin-top: 1.6rem;
  }
}

@media (max-width: 640px) {
  .login-page {
    padding: 0;
    background: #eef3f9;
  }

  .login-shell {
    border-radius: 0;
    min-height: 100vh;
  }

  .hero-content,
  .login-panel {
    padding: 1rem;
  }

  .hero-copy {
    max-width: 100%;
  }

  .meta-row {
    flex-direction: column;
    align-items: flex-start;
  }

  .support-hint {
    text-align: left;
  }

  .login-card {
    padding: 0.8rem 0;
  }
}
</style>







