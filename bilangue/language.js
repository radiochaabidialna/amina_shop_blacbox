// language.js

// Make sure translations object is available
if (typeof translations === 'undefined') {
  console.error("Translations object not found. Make sure translations.js is loaded before language.js");
}

const supportedLanguages = ['fr', 'ar'];
const defaultLanguage = 'fr'; // Or 'ar' if you prefer Arabic default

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

  // Dispatch a custom event to notify other scripts (like admin.js) that language changed
  // This helps re-render components that generate text dynamically
  window.dispatchEvent(new CustomEvent('languageChange', { detail: { lang: lang } }));
}

function applyLanguage(lang) {
  if (typeof translations === 'undefined') return;

  document.querySelectorAll('[data-lang]').forEach(element => {
    const key = element.dataset.lang;
    const translation = translations[key]?.[lang];

    if (translation !== undefined) {
      // Specific handling for input/textarea placeholders and aria-labels
      if ((element.tagName === 'INPUT' || element.tagName === 'TEXTAREA') && element.placeholder) {
        element.placeholder = translation;
      }
       // Specific handling for aria-label
      if (element.getAttribute('aria-label')) {
         element.setAttribute('aria-label', translation);
         // If it's a button, only update aria-label, not textContent
         if (element.tagName !== 'BUTTON' && !(element.tagName === 'A' && element.classList.contains('btn')) && !element.closest('button')) {
             // Update text content only if it's likely the main label
             if (element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE && element.textContent.trim()) {
                 element.textContent = translation;
             }
         }
      }
      // Handle options (especially placeholder ones)
      else if (element.tagName === 'OPTION' && element.value === "") {
        element.textContent = translation;
      }
      // Handle button text (ignoring icons)
      else if (element.tagName === 'BUTTON' || (element.tagName === 'A' && element.classList.contains('btn'))) {
        let textNodeFound = false;
        for (const node of element.childNodes) {
          if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') {
            node.textContent = ` ${translation} `; // Add spaces for potential icon separation
            textNodeFound = true;
            break;
          }
        }
         // Fallback if only text is inside a span (like admin sidebar)
         if (!textNodeFound) {
            const span = element.querySelector('span');
            if (span && span.childNodes.length === 1 && span.childNodes[0].nodeType === Node.TEXT_NODE) {
                span.textContent = translation;
            }
         }
      }
       // Handle simple text nodes within spans (common in nav/sidebar)
      else if (element.tagName === 'SPAN' && element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE) {
            element.textContent = translation;
       }
       // General case: update simple text content, avoiding elements with complex children like icons
      else if (element.childNodes.length === 1 && element.childNodes[0].nodeType === Node.TEXT_NODE) {
        element.textContent = translation;
      } else if (!element.querySelector('i, svg, img') && !element.querySelector('input, select, textarea, button')) {
          // More robust check: if it doesn't contain common interactive or media elements, update text
          // Find the most likely text node to update
          let potentialTextNode = null;
          for(const node of element.childNodes) {
              if(node.nodeType === Node.TEXT_NODE && node.textContent.trim().length > 0) {
                  potentialTextNode = node;
                  break;
              }
          }
          if (potentialTextNode) {
              potentialTextNode.textContent = translation;
          } else if (element.textContent.trim()) { // Last resort if structure is complex
              // This might replace more than desired, use with caution
             // element.textContent = translation;
          }
      }
    } else if (key) {
      // console.warn(`Translation key "${key}" not found for language "${lang}".`);
    }
  });

  // Handle dynamic text placeholders
  document.querySelectorAll('[data-lang-dynamic]').forEach(element => {
    updateDynamicElementText(element, lang);
  });

  // Handle RTL styling
  if (lang === 'ar') {
    document.documentElement.lang = 'ar';
    document.documentElement.dir = 'rtl';
    document.body.classList.add('rtl');
  } else {
    document.documentElement.lang = 'fr';
    document.documentElement.dir = 'ltr';
    document.body.classList.remove('rtl');
  }

  // Update language switcher appearance
  document.querySelectorAll('.lang-switcher button').forEach(button => {
    button.classList.toggle('font-bold', button.dataset.lang === lang);
    button.classList.toggle('text-yellow-300', button.dataset.lang === lang); // Active style
    button.classList.toggle('text-white', button.dataset.lang !== lang);
    button.classList.toggle('hover:text-gray-300', button.dataset.lang !== lang);
  });
}


// Helper to update a single dynamic element based on its dataset
function updateDynamicElementText(element, lang) {
    if (!element || !element.dataset.langDynamic) return;

    const key = element.dataset.langDynamic;
    const template = translations[key]?.[lang];

    if (template) {
        let renderedText = template;
        // Extract data from dataset attributes (e.g., data-price, data-current)
        const data = { ...element.dataset }; // Clone dataset

        // Replace placeholders like {price}, {current}, {total}, etc.
        for (const dataKey in data) {
            // Convert camelCase dataset key (e.g., dataKey) to placeholder {dataKey}
            if (dataKey.startsWith('lang')) continue; // Skip internal lang keys
            const placeholder = `{${dataKey}}`;
            const regex = new RegExp(placeholder.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&'), 'g'); // Escape placeholder for regex
             // Special formatting
            let value = data[dataKey];
            if (key === 'price_dzd' && dataKey === 'price') {
                 value = parseFloat(value || 0).toFixed(2);
            }
            renderedText = renderedText.replace(regex, value);
        }
         // Handle specific cases where the main value isn't in dataset (like total)
         if (key === 'cart_total_label') {
             const price = element.dataset.totalPrice || '0';
             renderedText = renderedText.replace('{price}', parseFloat(price).toFixed(2));
         }

        element.textContent = renderedText;
    }
}


document.addEventListener('DOMContentLoaded', () => {
  const currentLang = getLanguage();
  applyLanguage(currentLang);

  // Add event listeners to language switcher buttons
  document.querySelectorAll('.lang-switcher button').forEach(button => {
    button.addEventListener('click', (e) => {
        e.preventDefault(); // Prevent potential form submissions if inside a form
        const lang = button.dataset.lang;
        if (lang && lang !== getLanguage()) { // Only switch if different
            setLanguage(lang);
        }
    });
  });
});

// Global helper to update dynamic text elements by ID or selector
// data is an object like { price: 100, current: 1, total: 5 }
function updateDynamicText(selector, langKey, data = {}) {
    document.querySelectorAll(selector).forEach(element => {
        if (!element || !translations[langKey]) return;

        const lang = getLanguage();
        let template = translations[langKey][lang];

        if (template) {
            // Store data in dataset for persistence across language switches
            element.dataset.langDynamic = langKey;
            for (const key in data) {
                element.dataset[key] = data[key];
            }
            // Update the text immediately
            updateDynamicElementText(element, lang);
        }
    });
}

// Global helper for alert messages
function showTranslatedAlert(langKey, data = {}) {
    const lang = getLanguage();
    let message = translations[langKey]?.[lang] || langKey; // Fallback to key if translation missing

    // Replace placeholders if any data is provided
    for (const key in data) {
        const regex = new RegExp(`\\{${key}\\}`, 'g');
        message = message.replace(regex, data[key]);
    }
    alert(message);
}

// Global helper to get translated color name
function getTranslatedColorName(colorName) {
    const lang = getLanguage();
    // Try finding standard color translation first
    const standardKey = `color_${colorName?.toLowerCase().replace(/[\s#]+/g, '_')}`; // e.g. color_noir, color_ff0000
    if (translations[standardKey]?.[lang]) {
        return translations[standardKey][lang];
    }
    // Fallback to the original name if no specific translation found
    return colorName || translations['na']?.[lang] || 'N/A';
}


// Global helper to get translated status name
function getTranslatedStatus(statusKey) {
    const lang = getLanguage();
    const key = `status_${statusKey?.toLowerCase()}`; // e.g., status_pending
    return translations[key]?.[lang] || statusKey || translations['na']?.[lang] || 'N/A';
}

// Helper to get a translated string directly
function getTranslation(key) {
    const lang = getLanguage();
    return translations[key]?.[lang] || key; // Fallback to key
}