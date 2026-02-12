import { bootstrapApplication } from '@angular/platform-browser';
import { appConfig } from './app/app.config';
import { App } from './app/app';
import { translationBrowser, unsupportedHtml } from './app/core/helpers/support-browser';

function isUnsupportedBrowser(): boolean {
  const ua = navigator.userAgent;

  if (ua.includes('MSIE') || ua.includes('Trident/') ||
    (ua.includes('Edge/') && !ua.includes('Edg/'))) {
    return true;
  }

  const versionTests = [
    { regex: /Chrome\/(\d+)/, min: 50 },
    { regex: /Firefox\/(\d+)/, min: 55 },
    { regex: /Version\/(\d+\.\d+)/, min: 10.1 }
  ];

  return versionTests.some(test => {
    const match = ua.match(test.regex);
    return match && parseFloat(match[1]) < test.min;
  });
}


if (isUnsupportedBrowser()) {
  document.body.innerHTML = unsupportedHtml

  function temporarilyBlock(mensaje: string) {
    document.body.innerHTML = `<h1 style="text-align:center;margin-top:40vh;">${mensaje}</h1>`;

    setTimeout(() => {
      document.body.innerHTML = unsupportedHtml;
    }, 5000);
  }

  window.stop();
  document.addEventListener('keydown', (e) => {
    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I')) {
      e.preventDefault();
      temporarilyBlock(translationBrowser.accessDenied);
    }
  });

  setInterval(() => {
    const threshold = 100;
    if ((window.outerWidth - window.innerWidth) > threshold ||
      (window.outerHeight - window.innerHeight) > threshold) {
      temporarilyBlock(translationBrowser.blockedInspection);
    }
  }, 500);
} else {
  bootstrapApplication(App, appConfig)
    .catch((err) => console.error(err));
}

