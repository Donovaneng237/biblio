// Validation client pour les formulaires d'auth (connexion / inscription / reset)
document.addEventListener('DOMContentLoaded', function () {
  function showErrors(container, messages) {
    if (!container) return;
    container.innerHTML = '<ul>' + messages.map(function(m){ return '<li>'+m+'</li>'; }).join('') + '</ul>';
    container.style.display = 'block';
  }

  function clearErrors(container) {
    if (!container) return;
    container.innerHTML = '';
    container.style.display = 'none';
  }

  // Connexion form
  var loginForm = document.querySelector('form[action=""]') || document.querySelector('form');
  // Only attach when on auth pages: check for auth-card
  if (document.querySelector('.auth-card')) {
    var errorsBox = document.querySelector('.errors');
    if (loginForm) {
      loginForm.addEventListener('submit', function (e) {
        var msgs = [];
        var email = loginForm.querySelector('input[type="email"]');
        var pass = loginForm.querySelector('input[type="password"]');
        if (email && (!email.value || !/^\S+@\S+\.\S+$/.test(email.value))) msgs.push('Email invalide.');
        if (pass && pass.value.length < 6) msgs.push('Le mot de passe doit contenir au moins 6 caractères.');
        if (msgs.length) {
          e.preventDefault();
          showErrors(errorsBox || createErrorsBox(loginForm), msgs);
          if (email) email.focus();
        }
      });
    }

    // Inscription form specific rules
    var regForm = document.querySelector('form');
    if (regForm && regForm.querySelector('input[name="nom"]')) {
      regForm.addEventListener('submit', function (e) {
        var msgs = [];
        var name = regForm.querySelector('input[name="nom"]');
        var email = regForm.querySelector('input[type="email"]');
        var pass = regForm.querySelector('input[type="password"]');
        if (!name || !name.value.trim()) msgs.push('Le nom est requis.');
        if (email && (!email.value || !/^\S+@\S+\.\S+$/.test(email.value))) msgs.push('Email invalide.');
        if (pass && pass.value.length < 8) msgs.push('Le mot de passe doit contenir au moins 8 caractères.');
        if (msgs.length) {
          e.preventDefault();
          showErrors(errorsBox || createErrorsBox(regForm), msgs);
          if (name) name.focus();
        }
      });
    }

    // Utility: create error box if one doesn't exist
    function createErrorsBox(form) {
      var box = form.querySelector('.errors');
      if (!box) {
        box = document.createElement('div');
        box.className = 'errors';
        box.setAttribute('role', 'alert');
        form.insertBefore(box, form.firstChild);
      }
      return box;
    }
  }
});
