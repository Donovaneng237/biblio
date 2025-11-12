document.addEventListener('DOMContentLoaded', function(){
  
  // Animations flash messages
  const flashes = document.querySelectorAll('.flash');
  flashes.forEach(el => {
    setTimeout(() => {
      el.style.opacity = '1';
      el.style.transform = 'translateY(0)';
    }, 100);
    
    // Auto-hide après 5 secondes
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(-10px)';
      el.style.transition = 'all 0.3s ease';
    }, 5000);
  });

  // Confirmations sur actions destructrices
  const confirmButtons = document.querySelectorAll('[data-confirm]');
  confirmButtons.forEach(btn => {
    btn.addEventListener('click', function(e){
      const msg = this.getAttribute('data-confirm');
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Validation formulaires avant envoi
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e){
      const inputs = this.querySelectorAll('input[required], select[required], textarea[required]');
      let valid = true;
      
      inputs.forEach(inp => {
        if (inp.value.trim() === '') {
          inp.style.borderColor = '#faa';
          valid = false;
          
          // Retirer l'erreur quand l'utilisateur tape
          inp.addEventListener('input', function(){
            this.style.borderColor = '';
          }, { once: true });
        }
      });
      
      if (!valid) {
        e.preventDefault();
        alert('Veuillez remplir tous les champs obligatoires.');
      }
    });
  });

  // Smooth scroll pour les ancres
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e){
      e.preventDefault();
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        target.scrollIntoView({ behavior: 'smooth' });
      }
    });
  });

  // Toggle menu mobile (si ajouté plus tard)
  const navToggle = document.querySelector('[data-nav-toggle]');
  if (navToggle) {
    navToggle.addEventListener('click', function(){
      const nav = document.querySelector('.nav');
      nav.classList.toggle('open');
    });
  }

  // Hover effects sur cartes livres
  document.querySelectorAll('.book-list li').forEach(card => {
    card.addEventListener('mouseenter', function(){
      this.style.transform = 'translateY(-4px)';
    });
    card.addEventListener('mouseleave', function(){
      this.style.transform = 'translateY(0)';
    });
  });

  // Validation d'upload d'image (taille et type)
  const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
  imageInputs.forEach(inp => {
    inp.addEventListener('change', function(){
      const file = this.files[0];
      if (file) {
        const maxSize = 2 * 1024 * 1024; // 2MB
        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (file.size > maxSize) {
          alert('Fichier trop volumineux (max 2MB)');
          this.value = '';
        } else if (!validTypes.includes(file.type)) {
          alert('Type de fichier non supporté. Utilisez JPG, PNG, GIF ou WebP.');
          this.value = '';
        }
      }
    });
  });

});

// Fonction helper pour montrer une notification
function showNotification(message, type = 'info', duration = 3000) {
  const notif = document.createElement('div');
  notif.className = `flash flash-${type}`;
  notif.textContent = message;
  notif.style.position = 'fixed';
  notif.style.top = '20px';
  notif.style.right = '20px';
  notif.style.zIndex = '9999';
  notif.style.maxWidth = '400px';
  document.body.appendChild(notif);
  
  setTimeout(() => {
    notif.style.opacity = '0';
    notif.style.transition = 'opacity 0.3s';
    setTimeout(() => notif.remove(), 300);
  }, duration);
}

