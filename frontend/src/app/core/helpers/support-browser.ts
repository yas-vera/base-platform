const lang = getSupportedLang();

const translations = {
  en: {
    title: "🚫 Unsupported browser",
    message1: "Your browser does not meet the minimum requirements to use this application.",
    message2: "Please update or switch to one of these browsers:",
    browserList: [
      "Microsoft Edge (version 79 or higher)",
      "Google Chrome (version 50 or higher)",
      "Mozilla Firefox (version 55 or higher)",
      "Apple Safari (version 10.1 or higher)"
    ],
    blockedInspection: "Inspection blocked",
    accessDenied: "Access denied"
  },
  es: {
    title: "🚫 Navegador no compatible",
    message1: "Tu navegador no cumple los requisitos mínimos para usar esta aplicación.",
    message2: "Por favor actualiza o cambia a uno de estos navegadores:",
    browserList: [
      "Microsoft Edge (versión 79 o superior)",
      "Google Chrome (versión 50 o superior)",
      "Mozilla Firefox (versión 55 o superior)",
      "Apple Safari (versión 10.1 o superior)"
    ],
    blockedInspection: "Inspección bloqueada",
    accessDenied: "Acceso denegado"
  },
  it: {
    title: "🚫 Browser non supportato",
    message1: "Il tuo browser non soddisfa i requisiti minimi per utilizzare questa applicazione.",
    message2: "Aggiorna o passa a uno di questi browser:",
    browserList: [
      "Microsoft Edge (versione 79 o superiore)",
      "Google Chrome (versione 50 o superiore)",
      "Mozilla Firefox (versione 55 o superiore)",
      "Apple Safari (versione 10.1 o superiore)"
    ],
    blockedInspection: "Ispezione bloccata",
    accessDenied: "Accesso negato"
  }
};

export const translationBrowser = translations[lang];

export const unsupportedHtml = `
  <style>
    #browser-block {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: white;
      z-index: 99999;
      display: flex;
      justify-content: center;
      align-items: center;
      flex-direction: column;
      text-align: center;
      padding: 20px;
      box-sizing: border-box;
      font-family: Arial, sans-serif;
    }
    .block-title { color: #d32f2f; font-size: 24px; }
    .block-content { max-width: 600px; }
  </style>
  <div id="browser-block">
    <h1 class="block-title">${translationBrowser.title}</h1>
    <div class="block-content">
      <p>${translationBrowser.message1}</p>
      <p>${translationBrowser.message2}</p>
      <ul style="text-align: left; display: inline-block;">
        ${translationBrowser.browserList.map(b => `<li>${b}</li>`).join('')}
      </ul>
    </div>
    <p style="margin-top: 20px; color: #757575;">
      ${navigator.userAgent}
    </p>
  </div>
`;

function getSupportedLang(): keyof typeof translations {
  const browserLang = navigator.language.toLowerCase();
  if (browserLang.startsWith('es')) return 'es';
  if (browserLang.startsWith('it')) return 'it';
  return 'en';
}