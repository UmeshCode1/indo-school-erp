/**
 * Indo School ERP — Dark/Light Theme Toggle
 */
(function () {
  'use strict';

  var STORAGE_KEY = 'iserp_theme';

  function getTheme () {
    return localStorage.getItem(STORAGE_KEY) || 'light';
  }

  function applyTheme (theme) {
    var app = document.getElementById('iserp-app');
    if (!app) return;

    app.classList.remove('light-mode', 'dark-mode');
    app.classList.add(theme + '-mode');

    var icon = document.querySelector('.theme-icon');
    if (icon) icon.textContent = theme === 'dark' ? '☀️' : '🌙';

    localStorage.setItem(STORAGE_KEY, theme);

    // Sync to server setting via AJAX.
    if (window.iserpData) {
      var xhr = new XMLHttpRequest();
      xhr.open('POST', window.iserpData.ajaxUrl, true);
      xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
      xhr.send(
        'action=iserp_set_theme' +
        '&theme=' + encodeURIComponent(theme) +
        '&nonce=' + encodeURIComponent(window.iserpData.nonce)
      );
    }
  }

  function init () {
    var savedTheme = getTheme();
    applyTheme(savedTheme);

    var btn = document.getElementById('theme-toggle');
    if (!btn) return;

    btn.addEventListener('click', function () {
      var current = getTheme();
      applyTheme(current === 'dark' ? 'light' : 'dark');
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
}());
