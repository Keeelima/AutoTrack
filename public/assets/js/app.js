'use strict';
/* TrackCar - melhorias progressivas. Todo texto dinâmico entra via textContent (nunca como HTML). */
(function () {
  // Foto real do hero como primeira opção; mantém o carro ilustrado se o arquivo falhar.
  var heroPhoto = document.querySelector('.showroom-photo');
  if (heroPhoto) {
    var heroArt = heroPhoto.closest('.showroom-art');
    function showHeroPhoto() {
      if (heroArt) { heroArt.classList.add('photo-loaded'); heroArt.classList.remove('photo-failed'); }
    }
    function showHeroFallback() {
      if (heroArt) { heroArt.classList.remove('photo-loaded'); heroArt.classList.add('photo-failed'); }
    }
    heroPhoto.addEventListener('load', showHeroPhoto);
    heroPhoto.addEventListener('error', showHeroFallback);
    if (heroPhoto.complete) {
      if (heroPhoto.naturalWidth > 0) { showHeroPhoto(); } else { showHeroFallback(); }
    }
  }

  var live = document.getElementById('live-status');
  function announce(msg) { if (live) { live.textContent = ''; setTimeout(function () { live.textContent = msg; }, 30); } }

  // Estado de carregamento: desabilita o botão ao enviar e avisa leitores de tela.
  document.querySelectorAll('form[data-busy-text]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      var msg = form.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
      if (ev.defaultPrevented) { return; }
      form.setAttribute('aria-busy', 'true');
      var text = form.getAttribute('data-busy-text');
      announce(text);
      // desabilita depois do envio iniciar, para o valor do botão não se perder
      setTimeout(function () {
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
          b.disabled = true; b.classList.add('is-busy');
          if (!b.dataset.label) { b.dataset.label = b.textContent; }
          b.textContent = text;
        });
      }, 0);
    });
  });
  // Voltar com o botão do navegador restaura o estado normal dos botões.
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) { return; }
    document.querySelectorAll('button.is-busy').forEach(function (b) { b.disabled = false; b.classList.remove('is-busy'); if (b.dataset.label) { b.textContent = b.dataset.label; } });
    document.querySelectorAll('form[aria-busy]').forEach(function (f) { f.removeAttribute('aria-busy'); });
  });

  // Foco no resumo de erros / primeiro alerta ao carregar.
  var summary = document.getElementById('error-summary');
  if (summary) { summary.focus(); }

  // Prévia de fotos com texto alternativo por foto.
  document.querySelectorAll('[data-photo-picker]').forEach(function (box) {
    var input = box.querySelector('input[type="file"]');
    var list = box.querySelector('.previews');
    var errBox = box.querySelector('.field-error');
    var max = parseInt(box.getAttribute('data-max'), 10) || 5;
    var maxBytes = parseInt(box.getAttribute('data-max-bytes'), 10) || 5242880;
    var urls = [];
    var okTypes = ['image/jpeg', 'image/png', 'image/webp'];

    function clear() {
      urls.forEach(function (u) { URL.revokeObjectURL(u); });
      urls = [];
      while (list.firstChild) { list.removeChild(list.firstChild); }
    }
    function showError(msg) {
      if (!msg) { errBox.hidden = true; errBox.textContent = ''; input.removeAttribute('aria-invalid'); return; }
      errBox.hidden = false; errBox.textContent = msg; input.setAttribute('aria-invalid', 'true'); announce(msg);
    }

    input.addEventListener('change', function () {
      clear(); showError('');
      var files = Array.prototype.slice.call(input.files || []);
      var problems = [];
      if (files.length > max) { problems.push('Você pode enviar no máximo ' + max + ' foto(s) agora.'); }
      files.forEach(function (f) {
        if (okTypes.indexOf(f.type) === -1) { problems.push('"' + f.name + '" não é JPEG, PNG ou WebP.'); }
        if (f.size > maxBytes) { problems.push('"' + f.name + '" é maior que ' + Math.round(maxBytes / 104857.6) / 10 + ' MB.'); }
      });
      if (problems.length) {
        showError(problems.join(' '));
        input.value = '';
        return;
      }
      files.forEach(function (f, i) {
        var li = document.createElement('li');
        var img = document.createElement('img');
        var url = URL.createObjectURL(f); urls.push(url);
        img.src = url; img.alt = 'Prévia da foto ' + (i + 1) + ': ' + f.name; img.width = 120; img.height = 90;
        var label = document.createElement('label');
        var id = 'alt-' + i;
        label.setAttribute('for', id); label.textContent = 'Texto alternativo da foto ' + (i + 1);
        var alt = document.createElement('input');
        alt.type = 'text'; alt.name = 'alt[]'; alt.id = id; alt.maxLength = 160;
        alt.placeholder = 'Ex.: Frente do carro, lado do motorista';
        li.appendChild(img); li.appendChild(label); li.appendChild(alt);
        list.appendChild(li);
      });
      if (files.length) { announce(files.length + ' foto(s) escolhida(s). Preencha o texto alternativo de cada uma, se quiser.'); }
    });
  });
})();

// Entrada visual discreta dos cards da vitrine; não altera navegação nem filtros.
(function () {
  var cards = document.querySelectorAll('.stock-section [data-reveal]');
  if (!cards.length || !('IntersectionObserver' in window)) { return; }
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  document.body.classList.add('has-reveal');
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });
  cards.forEach(function (card, index) {
    card.style.transitionDelay = Math.min(index % 3, 2) * 70 + 'ms';
    observer.observe(card);
  });
})();
