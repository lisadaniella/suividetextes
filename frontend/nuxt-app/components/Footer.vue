<template>
  <footer class="footer">
    <div class="footer-content">
      <div class="footer-section footer-about">
        <div class="footer-logo">
          <img src="/images/drapeau-seau.jpg" alt="Logo DIKANDA" class="footer-brand-logo" />
          <span>DIKANDA</span>
        </div>
        <p>Système centralisé de gestion et de suivi du processus législatif interministériel de la République Gabonaise.</p>
      </div>

      <div class="footer-section">
        <h4>PLATEFORME</h4>
        <ul>
          <li><NuxtLink to="#about">À propos de la plateforme</NuxtLink></li>
          <li><NuxtLink to="#stats">Statistiques nationales</NuxtLink></li>
          <li><NuxtLink to="#news">Actualités législatives</NuxtLink></li>
        </ul>
      </div>

      <div class="footer-section">
        <h4>LÉGAL & CONFIDENTIALITÉ</h4>
        <ul>
          <li><NuxtLink to="#legal">Mentions Légales</NuxtLink></li>
          <li><NuxtLink to="#privacy">Protection des Données</NuxtLink></li>
          <li><NuxtLink to="#conditions">Conditions d'Accès</NuxtLink></li>
          <li><NuxtLink to="#accessibility">Accessibilité Numérique</NuxtLink></li>
        </ul>
      </div>

      <div class="footer-section">
        <h4>CONTACT INSTITUTIONNEL</h4>
        <ul>
          <li><NuxtLink to="#support">Support Technique</NuxtLink></li>
          <li><NuxtLink to="#secretariat">Secrétariat Général</NuxtLink></li>
          <li><NuxtLink to="#presse">Contact Presse</NuxtLink></li>
          <li><NuxtLink to="#faq">FAQ ministérielle</NuxtLink></li>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="footer-copyright">
        <p>© 2026 DIKANDA — République Gabonaise. Tous droits réservés.</p>
      </div>
      <div class="footer-links">
        <a href="https://gabon.ga" target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
            <circle cx="12" cy="12" r="10"/>
          </svg>
          GABON.GA
        </a>
        <a href="#system-status">
          <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18">
            <circle cx="12" cy="12" r="2"/>
            <circle cx="19" cy="12" r="2"/>
            <circle cx="5" cy="12" r="2"/>
          </svg>
          ÉTAT DU SYSTÈME
        </a>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
</script>

<style scoped>
.footer {
  background: #1a2332;
  color: #e5edf7;
  padding: 3rem 2rem 0;
  margin-top: 0;
}

.footer-content {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 2.5rem;
  align-items: start;
  justify-content: space-between;
  padding-bottom: 2rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.12);
}

.footer-section {
  min-width: 0;
}

.footer-section h4 {
  color: #f4c58a;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  margin: 0 0 1.2rem 0;
  text-transform: uppercase;
  line-height: 1.4;
}

.footer-about {
  grid-column: auto;
}

.footer-logo {
  display: inline-flex;
  align-items: center;
  gap: 0;
  margin-bottom: 1rem;
  font-size: 1.1rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: 0.06em;
  line-height: 1;
}

.footer-brand-logo {
  width: 28px;
  height: 28px;
  object-fit: cover;
  border-radius: 4px;
  border: 1px solid rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.06);
  display: block;
  margin-right: 0.5rem;
}

.footer-about p {
  margin: 0;
  font-size: 0.9rem;
  line-height: 1.7;
  color: #d8e1ee;
  max-width: 28rem;
}

.footer-section ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
}

.footer-section li {
  margin: 0;
}

.footer-section a {
  color: #dfe7f4;
  text-decoration: none;
  font-size: 0.92rem;
  line-height: 1.5;
  transition: color 0.2s ease, opacity 0.2s ease;
}

.footer-section a:hover {
  color: #f4c58a;
}

.footer-bottom {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1.5rem;
  padding: 1.5rem 0 2rem;
  font-size: 0.8rem;
  color: #bfd0ea;
}

.footer-copyright p {
  margin: 0;
  letter-spacing: 0.02em;
}

.footer-links {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 1.5rem;
}

.footer-links a {
  color: #dfe7f4;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  transition: color 0.2s ease;
  font-weight: 600;
  letter-spacing: 0.03em;
}

.footer-links a:hover {
  color: #f4c58a;
}

.footer-links svg {
  opacity: 0.8;
}

@media (max-width: 1024px) {
  .footer-content {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 2rem;
  }
}

@media (max-width: 768px) {
  .footer {
    padding: 2rem 1rem 0;
  }

  .footer-content {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }

  .footer-bottom {
    flex-direction: column;
    align-items: flex-start;
    text-align: left;
    gap: 0.75rem;
  }

  .footer-links {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.75rem;
  }
}
</style>
