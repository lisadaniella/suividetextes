<template>
  <!-- two‑column layout similar to the mockup, collapses to one column on small screens -->
  <div class="login-container">
    <aside class="branding">
      <h2>Portail Ministériel</h2>
      <p class="tagline">Institutionnel ‒ Gabon</p>
      <img
        class="flag"
        src="/images/drapeau et seau.jpg"
        alt="Drapeau et blason du Gabon"
      />
      <p class="description">
        Accédez à votre espace en utilisant votre compte email ou Google.
      </p>
    </aside>

    <main class="login-form-wrapper">
      <form @submit.prevent="submit" class="login-form" autocomplete="off">
        <h1>Bienvenue</h1>
        <p class="subtitle">Connectez‑vous pour accéder à votre espace</p>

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
              {{ showPassword ? '🙈' : '👁️' }}
            </button>
          </div>
          <a href="/forgot" class="forgot-link">Mot de passe oublié ?</a>
        </div>

        <div class="form-actions">
          <button type="submit">Se connecter</button>
        </div>

        <div class="divider"><span>ou</span></div>

        <div class="social-login">
          <button type="button" class="google-btn" @click="loginWithGoogle">
            Continuer avec Google
          </button>
        </div>

        <div v-if="error" class="error-message">{{ error }}</div>
      </form>
    </main>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from '#app'
import useAuth from '@/composables/useAuth'

const { login } = useAuth()
const router = useRouter()

const form = reactive({ email: '', password: '' })
const error = ref('')
const showPassword = ref(false)

/**
 * Soumet le formulaire de connexion
 * - utilise le composable `useAuth()` pour appeler l'API
 * - stocke le token côté client (localStorage)
 */
async function submit() {
  error.value = ''
  try {
    await login(form.email, form.password)
    await router.push('/dashboard')
  } catch (err: any) {
    error.value = err?.message || 'Échec de la connexion'
  }
}

function loginWithGoogle() {
  // placeholder : redirection vers l'API oauth
  window.location.href = `${window.location.origin}/api/auth/google`;
}
</script>

<style scoped>
/* base typography and colors */
.login-container {
  display: flex;
  min-height: 100vh;
  background: #f5f9ff;
  color: #0a1f44;
}

.branding {
  flex: 1;
  background: linear-gradient(135deg, #0a1f44 0%, #00509e 100%);
  color: #fff;
  padding: 2rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
}

.branding h2 {
  font-size: 2rem;
  margin-bottom: 0.5rem;
}

.branding .tagline {
  font-size: 0.9rem;
  margin-bottom: 1rem;
  max-width: 240px;
}

.branding .flag {
  max-width: 160px;
  margin: 1rem 0;
}

.branding blockquote {
  font-size: 0.85rem;
  line-height: 1.4;
  margin: 1rem 0;
  opacity: 0.9;
}

.branding .description {
  font-size: 0.9rem;
  margin-top: 1rem;
  max-width: 260px;
  line-height: 1.4;
  opacity: 0.9;
}

.branding .author {
  font-size: 0.8rem;
  opacity: 0.8;
}

.login-form-wrapper {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
}

.login-form {
  background: #fff;
  padding: 2rem;
  border-radius: 8px;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 400px;
}

.login-form h1 {
  margin-bottom: 1.5rem;
  color: #0a1f44;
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
  padding: 8px;
  box-sizing: border-box;
  border: 1px solid #ccd0d5;
  border-radius: 4px;
}

input:focus {
  outline: none;
  border-color: #00509e;
  box-shadow: 0 0 0 2px rgba(0, 80, 158, 0.2);
}

button {
  background-color: #00509e;
  color: #fff;
  border: none;
  padding: 10px 16px;
  border-radius: 4px;
  cursor: pointer;
  width: 100%;
}

button:hover {
  background-color: #003f7f;
}

.form-actions {
  margin-top: 1.5rem;
}

.error-message {
  color: #c00;
  margin-top: 0.75rem;
  font-size: 0.9rem;
}

/* additional styles for new form elements */
.subtitle {
  font-size: 0.95rem;
  color: #555;
  margin-bottom: 1rem;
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
  font-size: 1.2rem;
  cursor: pointer;
  margin-left: -32px;
  padding: 4px;
}

.forgot-link {
  display: inline-block;
  margin-top: 4px;
  font-size: 0.85rem;
  color: #00509e;
  text-decoration: none;
}

.forgot-link:hover {
  text-decoration: underline;
}

.divider {
  text-align: center;
  margin: 1.5rem 0;
  position: relative;
}
.divider::before,
.divider::after {
  content: '';
  height: 1px;
  background: #ccd0d5;
  position: absolute;
  top: 50%;
  width: 40%;
}
.divider::before { left: 0 }
.divider::after { right: 0 }
.divider span {
  background: #fff;
  padding: 0 8px;
  color: #555;
}

.social-login {
  display: flex;
  justify-content: center;
}
.google-btn {
  display: flex;
  align-items: center;
  background: #fff;
  border: 1px solid #ccd0d5;
  padding: 8px 12px;
  border-radius: 4px;
  cursor: pointer;
  font-weight: 600;
}

/* responsive: stack columns on narrow screens */
@media (max-width: 768px) {
  .login-container {
    flex-direction: column;
  }

  .branding {
    padding: 1.5rem;
  }

  .login-form-wrapper {
    padding: 1.5rem;
  }
}
</style>
