<template>
  <footer class="footer">
    <div class="footer-content">
      <div class="footer-section footer-about">
        <div class="footer-logo">
          <svg viewBox="0 0 24 24" fill="currentColor">
            <rect x="2" y="2" width="20" height="20" rx="3"/>
            <path d="M7 7h10M7 12h10M7 17h5" stroke="white" stroke-width="1.5" fill="none"/>
          </svg>
          <span>INTERMIN TRACKER</span>
        </div>
        <p>Système centralisé de gestion et de suivi du processus législatif interministériel de la République Gabonaise.</p>
      </div>

      <div class="footer-section">
        <h4>PLATEFORME</h4>
        <ul>
          <li><NuxtLink to="#about">À propos du Tracker</NuxtLink></li>
          <li><NuxtLink to="#guide">Guide d'Utilisation</NuxtLink></li>
          <li><NuxtLink to="#stats">Statistiques Nationales</NuxtLink></li>
          <li><NuxtLink to="#news">Actualités Législatives</NuxtLink></li>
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
        <p>© 2024 SERVICES DU PREMIER MINISTRE. TOUS DROITS RÉSERVÉS.</p>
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
  color: #ccc;
  padding: 3rem 2rem 0;
  margin-top: 4rem;
}

.footer-content {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 2fr 1.5fr 1.5fr 1.5fr;
  gap: 3rem;
  padding-bottom: 2rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-section h4 {
  color: #d4a574;
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  margin: 0 0 1.5rem 0;
  text-transform: uppercase;
}

.footer-about {
  grid-column: 1;
}

.footer-logo {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
  font-size: 1.1rem;
  font-weight: 700;
  color: white;
  letter-spacing: 0.5px;
}

.footer-logo svg {
  width: 28px;
  height: 28px;
}

.footer-about p {
  margin: 0;
  font-size: 0.9rem;
  line-height: 1.6;
  color: #999;
}

.footer-section ul {
  list-style: none;
  margin: 0;
  padding: 0;
}

.footer-section li {
  margin-bottom: 0.75rem;
}

.footer-section a {
  color: #999;
  text-decoration: none;
  font-size: 0.9rem;
  transition: color 0.3s;
}

.footer-section a:hover {
  color: #d4a574;
}

.footer-bottom {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem 0;
  font-size: 0.8rem;
  color: #666;
}

.footer-copyright p {
  margin: 0;
  letter-spacing: 0.3px;
}

.footer-links {
  display: flex;
  gap: 2rem;
}

.footer-links a {
  color: #666;
  text-decoration: none;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  transition: color 0.3s;
  font-weight: 500;
  letter-spacing: 0.3px;
}

.footer-links a:hover {
  color: #999;
}

.footer-links svg {
  opacity: 0.6;
}

@media (max-width: 1024px) {
  .footer-content {
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
  }

  .footer-about {
    grid-column: 1 / -1;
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
    gap: 1rem;
    text-align: center;
  }

  .footer-links {
    flex-direction: column;
    gap: 1rem;
  }
}
</style>
