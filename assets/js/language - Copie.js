// assets/js/language.js
// VERSION BASÉE SUR CELLE QUI FONCTIONNAIT MIEUX POUR VOUS
// + AJOUT setArabicFont et showNotification

// Vérifier si l'objet translations est chargé
if (typeof translations === 'undefined') {
  console.error("FATAL ERROR: translations.js is not loaded before language.js or 'translations' object is missing.");
}

const supportedLanguages = ['fr', 'ar'];
const defaultLanguage = 'fr';

// --- Gestion Police Arabe (AJOUT) ---
function setArabicFont(isArabic) {
    document.body.classList.toggle('font-arabic', isArabic);
    document.body.classList.toggle('font-latin', !isArabic);
}
// --- FIN AJOUT ---

function getLanguage() {
  const storedLang = localStorage.getItem('aminaShopLanguage');
  return supportedLanguages.includes(storedLang) ? storedLang : defaultLanguage;
}

function setLanguage(lang) {
  if (!supportedLanguages.includes(lang)) {
    console.warn(`Language "${lang}" not supported. Using default "${defaultLanguage}".`);
    lang = defaultLanguage;
  }
  localStorage.setItem('aminaShopLanguage', lang);
  applyLanguage(lang);
  window.dispatchEvent(new CustomEvent('languageChange', { detail: { lang: lang } }));
}

// --- Application Langue (Logique que vous aviez fournie) ---
function applyLanguage(lang) {
  if (typeof translations === 'undefined') return;

  const isRTL = lang === 'ar';

  // --- Mise à jour Globale (AJOUT) ---
  document.documentElement.lang = lang;
  document.documentElement.dir = isRTL ? 'rtl' : 'ltr';
  document.body.classList.toggle('rtl', isRTL);
  document.body.classList.toggle('ltr', !isRTL);
  setArabicFont(isRTL);
  // --- Fin Mise à jour Globale ---

  document.querySelectorAll('[data-lang]').forEach(element => {
    const key = element.dataset.lang;
    const translation = translations[key]?.[lang];

    if (translation !== undefined) {
      // --- Logique de traduction des éléments (IDENTIQUE À VOTRE VERSION) ---
      if ((element.tagName === 'INPUT' || element.tagName === 'TEXTAREA') && element.placeholder) { element.placeholder = translation; }
      if (element.hasAttribute('aria-label')) { element.setAttribute('aria-label', translation); if (element.tagName !== 'BUTTON' && !(element.tagName === 'A' && element.classList.contains('btn')) && !element.closest('button') && !element.querySelector('i, svg')) { if (element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && element.textContent.trim()) { element.textContent = translation; } } }
      else if (element.tagName === 'OPTION' && element.value === "") { element.textContent = translation; }
      else if (element.tagName === 'BUTTON' || (element.tagName === 'A' && element.classList.contains('btn'))) { let textNodeFound = false; for (const node of element.childNodes) { if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') { node.textContent = ` ${translation} `; textNodeFound = true; break; } } if (!textNodeFound) { const span = element.querySelector('span:not(.badge):not(.absolute)'); if (span && span.childNodes.length === 1 && span.childNodes[0].nodeType === Node.TEXT_NODE && !span.querySelector('i, svg')) { span.textContent = translation; } } }
      else if (element.tagName === 'SPAN' && element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && !element.closest('button, a.btn, .badge')) { element.textContent = translation; }
      else if (element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && !element.closest('button, a.btn')) { element.textContent = translation; }
      else if (!element.querySelector('i, svg, img, input, select, textarea, button, a.btn') && element.textContent.trim()) { let potentialTextNode = null; for(const node of element.childNodes) { if(node.nodeType === Node.TEXT_NODE && node.textContent.trim().length > 0) { potentialTextNode = node; break; } } if (potentialTextNode) { potentialTextNode.textContent = translation; } }
    } else if (key) { /* console.warn(...) */ }
  });

  // --- Appel à la fonction HELPER définie globalement ---
  document.querySelectorAll('[data-lang-dynamic]').forEach(element => {
    updateDynamicElementText(element, lang); // Fonction définie plus bas
  });

  // --- Mise à jour sélecteur langue ---
  document.querySelectorAll('.lang-switcher button[data-lang]').forEach(button => {
    button.classList.toggle('lang-active', button.dataset.lang === lang);
  });
} // Fin applyLanguage


// --- FONCTIONS HELPER (DÉFINIES GLOBALEMENT) ---

// Helper pour mettre à jour un élément dynamique (IDENTIQUE À VOTRE VERSION)
function updateDynamicElementText(element, lang) {
    if (!element || !element.dataset || !element.dataset.langDynamic || typeof translations === 'undefined') return;
    const key = element.dataset.langDynamic;
    const template = translations[key]?.[lang];
    if (template) {
        let renderedText = template;
        const data = { ...element.dataset };
        for (const dataKey in data) {
            if (!dataKey.startsWith('lang')) {
                const placeholder = `{${dataKey}}`;
                const regex = new RegExp(`\\{${dataKey.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&')}\\}`, 'g');
                let value = data[dataKey];
                if ((key === 'price_dzd' || key === 'cart_total_label') && dataKey === 'price') { value = parseFloat(value || 0).toFixed(2); }
                renderedText = renderedText.replace(regex, value);
            }
        }
         if ((key === 'cart_total_label' || key === 'price_dzd') && data.price && !template.includes('{price}')) { renderedText = `${template} ${parseFloat(data.price).toFixed(2)} DZD`; }
        element.textContent = renderedText;
    } else {
         if (key === 'price_dzd' && element.dataset.price) { element.textContent = `${parseFloat(element.dataset.price).toFixed(2)} DZD`; }
         else if (key === 'page_info' && element.dataset.current && element.dataset.total) { element.textContent = `Page ${element.dataset.current} / ${element.dataset.total}`; }
         else if (key === 'table_info' && element.dataset.start && element.dataset.end && element.dataset.total) { element.textContent = `Aff. ${element.dataset.start}-${element.dataset.end} sur ${element.dataset.total}`; }
    }
}

// Helper pour Mettre à Jour via Selecteur (IDENTIQUE À VOTRE VERSION)
function updateDynamicText(selector, langKey, data = {}) {
    document.querySelectorAll(selector).forEach(element => {
        if (!element || typeof translations === 'undefined' || !translations[langKey]) { console.warn(`updateDynamicText: Element "${selector}" or key "${langKey}" not found.`); return; }
        const lang = getLanguage();
        let template = translations[langKey]?.[lang];
        if (template) {
            element.dataset.langDynamic = langKey;
            for (const key in data) { element.dataset[key] = data[key]; }
            updateDynamicElementText(element, lang); // Appelle l'autre helper
        } else {
             if (langKey === 'price_dzd' && data.price !== undefined) element.textContent = `${parseFloat(data.price).toFixed(2)} DZD`;
        }
    });
}

// Helper Alerte (Optionnel maintenant, mais gardé pour compatibilité si showNotification n'est pas défini)
function showTranslatedAlert(langKey, data = {}) {
    console.warn("showTranslatedAlert is deprecated. Use showNotification.");
    if (typeof translations === 'undefined') { alert(langKey); return; }
    const lang = getLanguage();
    let message = translations[langKey]?.[lang] || `[${langKey}]`;
    for (const key in data) { message = message.replace(`{${key}}`, data[key]); }
    alert(message);
}

// --- Helper showNotification (AJOUTÉ) ---
/**
 * Affiche une notification à l'écran.
 * @param {string} messageKey Clé de traduction pour le message principal.
 * @param {'success' | 'error' | 'info'} type Type de notification (affecte la couleur).
 * @param {object} data Données optionnelles pour remplacer les placeholders dans messageKey.
 * @param {string|null} titleKey Clé de traduction optionnelle pour le titre.
 * @param {number} duration Durée en ms avant disparition (0 = manuel). Défaut: 5000ms.
 */
function showNotification(messageKey, type = 'info', data = {}, titleKey = null, duration = 5000) {
    const notificationArea = document.getElementById('notification-area');
    if (!notificationArea || typeof translations === 'undefined') {
        console.warn("Notification area/translations missing. Falling back to alert.");
        // Fallback vers alert utilisant getTranslation
        const lang = typeof translations !== 'undefined' ? getLanguage() : 'en';
        let fallbackMessage = typeof translations !== 'undefined' ? (getTranslation(messageKey) || messageKey) : messageKey;
        for (const key in data) { fallbackMessage = fallbackMessage.replace(`{${key}}`, data[key]); }
        alert(fallbackMessage);
        return;
    }

    const lang = getLanguage();
    let message = getTranslation(messageKey); // Utilise getTranslation pour le fallback [key]
    for (const key in data) { message = message.replace(`{${key}}`, data[key]); }

    let title = '';
    if (titleKey) { title = getTranslation(titleKey); }
    else {
        switch (type) {
            case 'success': title = getTranslation('success_title') || 'Success'; break;
            case 'error': title = getTranslation('error_title') || 'Error'; break;
            case 'info': title = getTranslation('info_title') || 'Info'; break;
        }
    }

    const notificationId = `notif-${Date.now()}-${Math.random().toString(36).substr(2, 5)}`;
    const notificationDiv = document.createElement('div');
    notificationDiv.id = notificationId;
    notificationDiv.className = `notification notification-${type} p-4 rounded-md shadow-lg flex items-start space-x-3 rtl:space-x-reverse`;
    notificationDiv.setAttribute('role', 'alert');
    let iconClass = 'fa-info-circle';
    if (type === 'success') iconClass = 'fa-check-circle';
    else if (type === 'error') iconClass = 'fa-exclamation-triangle';

    notificationDiv.innerHTML = `
        <i class="fas ${iconClass} mt-1 fa-fw text-xl"></i>
        <div class="flex-1">
            ${title ? `<p class="font-bold text-sm">${title}</p>` : ''}
            <p class="text-sm">${message}</p>
        </div>
        <button class="close-notification ltr:ml-auto rtl:mr-auto ltr:-mr-1 rtl:-ml-1 ltr:mt-0 rtl:mt-0 p-1 text-lg leading-none hover:opacity-70" aria-label="${getTranslation('close')}">×</button>
    `;
    notificationArea.appendChild(notificationDiv);

    let timeoutId = null;
    const dismiss = () => {
        if (timeoutId) clearTimeout(timeoutId);
        notificationDiv.classList.add('fade-out');
        notificationDiv.addEventListener('transitionend', () => { notificationDiv.remove(); }, { once: true });
    };
    notificationDiv.querySelector('.close-notification').addEventListener('click', dismiss);
    if (duration > 0) { timeoutId = setTimeout(dismiss, duration); }
}
// --- FIN Helper showNotification ---


// --- Autres Helpers (IDENTIQUES À VOTRE VERSION) ---
function getTranslatedColorName(colorName) { if (typeof translations === 'undefined') return colorName || 'N/A'; const lang = getLanguage(); const standardKey = `color_${colorName?.toLowerCase().replace(/[\s#]+/g, '_')}`; return translations[standardKey]?.[lang] || colorName || getTranslation('na') || 'N/A'; }
function getTranslatedStatus(statusKey) { if (typeof translations === 'undefined') return statusKey || 'N/A'; const lang = getLanguage(); const key = `status_${statusKey?.toLowerCase()}`; return translations[key]?.[lang] || statusKey || getTranslation('na') || 'N/A'; }
function getTranslation(key) { if (typeof translations === 'undefined') return `[${key}]`; const lang = getLanguage(); return translations[key]?.[lang] || `[${key}]`; }


// --- Initialisation DOMContentLoaded (IDENTIQUE À VOTRE VERSION) ---
document.addEventListener('DOMContentLoaded', () => {
    const currentLang = getLanguage();
    applyLanguage(currentLang); // Appliquer langue initiale

    document.querySelectorAll('.lang-switcher button[data-lang]').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const lang = button.dataset.lang;
            if (lang && lang !== getLanguage()) {
                setLanguage(lang);
            }
        });
    });

     const urlParams = new URLSearchParams(window.location.search);
     const errorParam = urlParams.get('error');
     const statusParam = urlParams.get('status');
     const errorMessageEl = document.getElementById('error-message');
     const successMessageEl = document.getElementById('success-message');
     if (errorParam === 'unauthorized' && errorMessageEl) { errorMessageEl.textContent = getTranslation('unauthorized_access'); errorMessageEl.classList.remove('hidden'); }
     if (statusParam === 'logged_out' && successMessageEl) { /* ... */ }
}); // Fin DOMContentLoaded