const DEBUG = false; // Mettre à true pour activer les logs de débogage

function log(...args) {
    if (DEBUG) console.log(...args);
}

// Vérifier l'existence de translations sans redéclaration
if (typeof translations === 'undefined') {
    console.error("FATAL ERROR: translations.js is not loaded or 'translations' object is missing.");
    window.translations = { fr: {}, ar: {} };
}

const supportedLanguages = ['fr', 'ar'];
const defaultLanguage = 'fr';

function setArabicFont(isArabic) {
    log("Setting font: Arabic =", isArabic);
    document.body.classList.toggle('font-arabic', isArabic);
    document.body.classList.toggle('font-latin', !isArabic);
}

function getLanguage() {
    const storedLang = localStorage.getItem('aminaShopLanguage');
    const lang = supportedLanguages.includes(storedLang) ? storedLang : defaultLanguage;
    log("Current language:", lang);
    return lang;
}

function setLanguage(lang) {
    if (!supportedLanguages.includes(lang)) {
        console.warn(`Language "${lang}" not supported. Using default "${defaultLanguage}".`);
        lang = defaultLanguage;
    }
    log("Setting language to:", lang);
    localStorage.setItem('aminaShopLanguage', lang);
    applyLanguage(lang);
    window.dispatchEvent(new CustomEvent('languageChange', { detail: { lang } }));
}

function getTranslation(key, params = {}, fallback = `[${key}]`) {
    if (typeof translations === 'undefined') {
        console.warn("Translations undefined for key:", key);
        return fallback;
    }
    const lang = getLanguage();
    const translation = translations[lang]?.[key] || translations.fr?.[key] || fallback;
    log(`Translating key "${key}" in ${lang}:`, translation);
    let result = translation;
    for (const [paramKey, paramValue] of Object.entries(params)) {
        result = result.replace(`{${paramKey}}`, paramValue);
    }
    return result;
}

function applyLanguage(lang) {
    log("Applying language:", lang);
    if (typeof translations === 'undefined') {
        console.error("Cannot apply language: translations undefined");
        return;
    }

    const isRTL = lang === 'ar';
    document.documentElement.lang = lang;
    document.documentElement.dir = isRTL ? 'rtl' : 'ltr';
    document.body.classList.toggle('rtl', isRTL);
    document.body.classList.toggle('ltr', !isRTL);
    setArabicFont(isRTL);

    document.querySelectorAll('[data-lang]').forEach(element => {
        const key = element.dataset.lang;
        const translation = getTranslation(key, {}, element.textContent || key);
        log(`Applying translation for ${key}: ${translation}`);

        if (element.tagName === 'INPUT' || element.tagName === 'TEXTAREA') {
            element.placeholder = translation;
        } else if (element.hasAttribute('aria-label')) {
            element.setAttribute('aria-label', translation);
            if (element.tagName !== 'BUTTON' && !(element.tagName === 'A' && element.classList.contains('btn')) && !element.closest('button') && !element.querySelector('i, svg')) {
                if (element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && element.textContent.trim()) {
                    element.textContent = translation;
                }
            }
        } else if (element.tagName === 'OPTION' && element.value === "") {
            element.textContent = translation;
        } else if (element.tagName === 'BUTTON' || (element.tagName === 'A' && element.classList.contains('btn'))) {
            let textNodeFound = false;
            for (const node of element.childNodes) {
                if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') {
                    node.textContent = ` ${translation} `;
                    textNodeFound = true;
                    break;
                }
            }
            if (!textNodeFound) {
                const span = element.querySelector('span:not(.badge):not(.absolute)');
                if (span && span.childNodes.length === 1 && span.childNodes[0].nodeType === Node.TEXT_NODE && !span.querySelector('i, svg')) {
                    span.textContent = translation;
                }
            }
        } else if (element.tagName === 'SPAN' && element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && !element.closest('button, a.btn, .badge')) {
            element.textContent = translation;
        } else if (element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && !element.closest('button, a.btn')) {
            element.textContent = translation;
        } else if (!element.querySelector('i, svg, img, input, select, textarea, button, a.btn') && element.textContent.trim()) {
            let potentialTextNode = null;
            for (const node of element.childNodes) {
                if (node.nodeType === Node.TEXT_NODE && node.textContent.trim().length > 0) {
                    potentialTextNode = node;
                    break;
                }
            }
            if (potentialTextNode) {
                potentialTextNode.textContent = translation;
            }
        }
    });

    document.querySelectorAll('[data-lang-dynamic]').forEach(element => {
        updateDynamicElementText(element, lang);
    });

    document.querySelectorAll('.lang-switcher button[data-lang]').forEach(button => {
        button.classList.toggle('lang-active', button.dataset.lang === lang);
    });
}

function updateDynamicElementText(element, lang) {
    if (!element || !element.dataset || !element.dataset.langDynamic) return;
    const key = element.dataset.langDynamic;
    const template = translations[lang]?.[key] || `[${key}]`;
    let renderedText = template;
    const data = { ...element.dataset };
    for (const dataKey in data) {
        if (!dataKey.startsWith('lang')) {
            const regex = new RegExp(`\\{${dataKey.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&')}\\}`, 'g');
            let value = data[dataKey];
            if ((key === 'price_dzd' || key === 'cart_total_label') && dataKey === 'price') {
                value = parseFloat(value || 0).toFixed(2);
            }
            renderedText = renderedText.replace(regex, value);
        }
    }
    if ((key === 'price_dzd' || key === 'cart_total_label') && data.price && !template.includes('{price}')) {
        renderedText = `${template} ${parseFloat(data.price).toFixed(2)} DZD`;
    }
    element.textContent = renderedText;
}

function updateDynamicText(selector, langKey, data = {}) {
    const lang = getLanguage(); // Correction : définir lang ici
    document.querySelectorAll(selector).forEach(element => {
        if (!element || !translations[lang]?.[langKey]) {
            console.warn(`updateDynamicText: Element "${selector}" or key "${langKey}" not found.`);
            return;
        }
        element.dataset.langDynamic = langKey;
        for (const key in data) {
            element.dataset[key] = data[key];
        }
        updateDynamicElementText(element, lang);
    });
}

function showTranslatedAlert(langKey, data = {}) {
    console.warn("showTranslatedAlert is deprecated. Use showNotification.");
    const lang = getLanguage();
    let message = translations[lang]?.[langKey] || `[${langKey}]`;
    for (const key in data) {
        message = message.replace(`{${key}}`, data[key]);
    }
    alert(message);
}

function showNotification(messageKey, type = 'info', data = {}, titleKey = null, duration = 5000) {
    const notificationArea = document.getElementById('notification-area');
    if (!notificationArea) {
        console.warn("Notification area missing. Falling back to alert.");
        let message = getTranslation(messageKey, data, messageKey);
        alert(message);
        return;
    }

    const lang = getLanguage();
    let message = getTranslation(messageKey, data, messageKey);
    let title = titleKey ? getTranslation(titleKey) : {
        success: getTranslation('success_title', {}, 'Success'),
        error: getTranslation('error_title', {}, 'Error'),
        info: getTranslation('info_title', {}, 'Info')
    }[type] || 'Info';

    const notificationId = `notif-${Date.now()}-${Math.random().toString(36).substr(2, 5)}`;
    const notificationDiv = document.createElement('div');
    notificationDiv.id = notificationId;
    notificationDiv.className = `notification notification-${type} p-4 rounded-md shadow-lg flex items-start space-x-3 rtl:space-x-reverse`;
    notificationDiv.setAttribute('role', 'alert');
    const iconClass = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-triangle' : 'fa-info-circle';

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
        notificationDiv.addEventListener('transitionend', () => notificationDiv.remove(), { once: true });
    };
    notificationDiv.querySelector('.close-notification').addEventListener('click', dismiss);
    if (duration > 0) timeoutId = setTimeout(dismiss, duration);
}

function getTranslatedColorName(colorName) {
    if (!colorName) return getTranslation('na', {}, 'N/A');
    const standardKey = `color_${colorName.toLowerCase().replace(/[\s#]+/g, '_')}`;
    return translations[getLanguage()]?.[standardKey] || colorName;
}

function getTranslatedStatus(statusKey) {
    if (!statusKey) return getTranslation('na', {}, 'N/A');
    const key = `status_${statusKey.toLowerCase()}`;
    return translations[getLanguage()]?.[key] || statusKey;
}

document.addEventListener('DOMContentLoaded', () => {
    const currentLang = getLanguage();
    log("Initializing language on DOMContentLoaded:", currentLang);
    applyLanguage(currentLang);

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
    if (errorParam === 'unauthorized' && errorMessageEl) {
        errorMessageEl.textContent = getTranslation('unauthorized_access');
        errorMessageEl.classList.remove('hidden');
    }
    if (statusParam === 'logged_out' && successMessageEl) {
        successMessageEl.textContent = getTranslation('logged_out');
        successMessageEl.classList.remove('hidden');
    }
});