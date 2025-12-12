/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * JavaScript Principal - Fonctionnalités interactives
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */

// Configuration globale
const PAPYRUS = {
    config: window.PAPYRUS_CONFIG || {},
    cache: new Map(),
    debounceTimers: new Map(),

    // Initialisation
    init() {
        this.initSidebar();
        this.initSearch();
        this.initModals();
        this.initForms();
        this.initTooltips();
        this.initAutoRefresh();
        this.bindGlobalEvents();

        console.log('📚 Papyrus initialized');
    },

    // =====================================================
    // Normalisation des statuts côté client
    // =====================================================
    normalizeStatut(value) {
        const v = (value || '').toLowerCase().trim();
        if (['emprunte', 'emprunté', 'emprunte'].includes(v)) return 'emprunté';
        if (['reserve', 'reservee', 'réservé', 'reservez'].includes(v)) return 'reserve';
        if (v === 'perdu') return 'perdu';
        if (v === 'maintenance') return 'maintenance';
        return 'disponible';
    },

    // =====================================================
    // SIDEBAR & NAVIGATION
    // =====================================================

    initSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        const toggleBtn = document.getElementById('sidebar-toggle');

        if (!sidebar || !mainContent || !toggleBtn) return;

        // Toggle sidebar
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');

            // Sauvegarder la préférence
            localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
        });

        // Restaurer l'état du sidebar
        const isCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }

        // Mobile: fermer sidebar en cliquant dehors
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992) {
                if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                    sidebar.classList.remove('mobile-open');
                }
            }
        });

        // Mobile toggle
        const handleMobileToggle = (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('mobile-open');
        };

        toggleBtn.addEventListener('click', handleMobileToggle);

        // Handle window resize
        let previousWidth = window.innerWidth;
        window.addEventListener('resize', () => {
            const currentWidth = window.innerWidth;
            
            // Only act on significant changes
            if (Math.abs(currentWidth - previousWidth) > 50) {
                if (currentWidth > 992) {
                    // Desktop view
                    sidebar.classList.remove('mobile-open');
                    if (localStorage.getItem('sidebar_collapsed') === 'true') {
                        sidebar.classList.add('collapsed');
                        mainContent.classList.add('expanded');
                    } else {
                        sidebar.classList.remove('collapsed');
                        mainContent.classList.remove('expanded');
                    }
                } else {
                    // Mobile view
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('expanded');
                }
                previousWidth = currentWidth;
            }
        });
    },

    // =====================================================
    // RECHERCHE EN TEMPS RÉEL
    // =====================================================

    initSearch() {
        const searchInputs = document.querySelectorAll('[data-search="live"]');

        searchInputs.forEach(input => {
            const resultsContainer = input.dataset.resultsContainer ||
                                   input.parentElement.querySelector('.search-results');

            if (!resultsContainer) return;

            input.addEventListener('input', (e) => {
                const query = e.target.value.trim();
                this.debounce('search', () => {
                    this.performSearch(query, resultsContainer, input.dataset.endpoint);
                }, 300);
            });

            // Fermer résultats en cliquant dehors
            document.addEventListener('click', (e) => {
                if (!input.contains(e.target) && !resultsContainer.contains(e.target)) {
                    resultsContainer.style.display = 'none';
                }
            });

            // Navigation clavier
            input.addEventListener('keydown', (e) => {
                const items = resultsContainer.querySelectorAll('.search-result-item');
                let current = resultsContainer.querySelector('.search-result-item.active');

                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        if (!current) {
                            items[0]?.classList.add('active');
                        } else {
                            current.classList.remove('active');
                            const next = current.nextElementSibling || items[0];
                            next.classList.add('active');
                        }
                        break;

                    case 'ArrowUp':
                        e.preventDefault();
                        if (!current) {
                            items[items.length - 1]?.classList.add('active');
                        } else {
                            current.classList.remove('active');
                            const prev = current.previousElementSibling || items[items.length - 1];
                            prev.classList.add('active');
                        }
                        break;

                    case 'Enter':
                        e.preventDefault();
                        if (current) {
                            current.click();
                        }
                        break;

                    case 'Escape':
                        resultsContainer.style.display = 'none';
                        break;
                }
            });
        });
    },

    async performSearch(query, resultsContainer, endpoint = 'search') {
        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }

        // Show loading indicator
        resultsContainer.innerHTML = '<div class="search-loading"><ion-icon name="hourglass"></ion-icon> Recherche en cours...</div>';
        resultsContainer.style.display = 'block';

        try {
            const response = await this.apiCall(endpoint, { q: query });
            
            if (response.results && response.results.length > 0) {
                resultsContainer.innerHTML = response.results.map(item =>
                    this.formatSearchResult(item)
                ).join('');
                
                // Bind click events
                resultsContainer.querySelectorAll('.search-result-item').forEach(item => {
                    item.addEventListener('click', () => {
                        this.selectSearchResult(item.dataset);
                    });
                    
                    // Add keyboard navigation
                    item.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            this.selectSearchResult(item.dataset);
                        }
                    });
                });
            } else {
                resultsContainer.innerHTML = '<div class="search-no-results">Aucun résultat trouvé</div>';
            }
        } catch (error) {
            console.error('Search error:', error);
            resultsContainer.innerHTML = '<div class="search-error">Erreur de recherche</div>';
        }
    },

    formatSearchResult(item) {
        return `
            <div class="search-result-item"
                 data-id="${item.id}"
                 data-type="${item.type || 'book'}"
                 data-title="${this.escapeHtml(item.titre || item.title || '')}">
                <div class="search-result-title">${this.escapeHtml(item.titre || item.title || '')}</div>
                <div class="search-result-subtitle">${this.escapeHtml(item.auteur || item.subtitle || '')}</div>
                ${item.categorie ? `<div class="search-result-category">${this.escapeHtml(item.categorie)}</div>` : ''}
            </div>
        `;
    },

    selectSearchResult(data) {
        const event = new CustomEvent('searchResultSelected', { detail: data });
        document.dispatchEvent(event);

        // Action par défaut : redirection
        if (data.id && data.type === 'book') {
            window.location.href = `${this.config.baseUrl}index.php?page=catalog&action=view&id=${data.id}`;
        }
    },

    // =====================================================
    // MODALS & OVERLAYS
    // =====================================================

    initModals() {
        // Modal triggers
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-modal]')) {
                e.preventDefault();
                this.openModal(e.target.dataset.modal);
            }

            if (e.target.matches('[data-modal-close]') || e.target.closest('[data-modal-close]')) {
                this.closeModal(e.target.closest('.modal-overlay'));
            }
        });

        // Fermer modal avec Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const activeModal = document.querySelector('.modal-overlay.active');
                if (activeModal) {
                    this.closeModal(activeModal);
                }
            }
        });

        // Fermer modal en cliquant sur l'overlay
        document.addEventListener('click', (e) => {
            if (e.target.matches('.modal-overlay.active')) {
                this.closeModal(e.target);
            }
        });
    },

    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Focus sur le premier élément focusable
            const focusable = modal.querySelectorAll('input, button, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (focusable.length > 0) {
                focusable[0].focus();
            }
            
            // Store the previously focused element
            this.lastFocusedElement = document.activeElement;
            
            // Handle ESC key to close modal
            const handleEscKey = (e) => {
                if (e.key === 'Escape') {
                    this.closeModal(modal);
                    document.removeEventListener('keydown', handleEscKey);
                }
            };
            document.addEventListener('keydown', handleEscKey);
        }
    },

    closeModal(modalElement) {
        if (modalElement) {
            modalElement.classList.remove('active');
            document.body.style.overflow = '';
            
            // Return focus to the element that opened the modal
            if (this.lastFocusedElement) {
                this.lastFocusedElement.focus();
                this.lastFocusedElement = null;
            }
        }
    },

    // =====================================================
    // FORMULAIRES
    // =====================================================

    initForms() {
        // Validation en temps réel
        document.querySelectorAll('form[data-validate]').forEach(form => {
            this.initFormValidation(form);
        });

        // Auto-submit sur changement
        document.querySelectorAll('[data-auto-submit]').forEach(element => {
            element.addEventListener('change', () => {
                element.closest('form').submit();
            });
        });

        // Confirmation avant soumission
        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!confirm(form.dataset.confirm)) {
                    e.preventDefault();
                }
            });
        });

        // Loading state sur soumission
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', () => {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    this.setButtonLoading(submitBtn, true);
                }
            });
        });
    },

    initFormValidation(form) {
        const inputs = form.querySelectorAll('input, select, textarea');

        inputs.forEach(input => {
            input.addEventListener('blur', () => this.validateField(input));
            input.addEventListener('input', () => {
                if (input.classList.contains('error')) {
                    this.validateField(input);
                }
            });
        });
    },

    validateField(field) {
        const errors = [];
        
        // Required
        if (field.hasAttribute('required') && !field.value.trim()) {
            errors.push('Ce champ est requis');
        }
        
        // Email
        if (field.type === 'email' && field.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(field.value)) {
                errors.push('Format d\'email invalide');
            }
        }
        
        // Longueur minimum
        const minLength = field.getAttribute('minlength');
        if (minLength && field.value.length < parseInt(minLength)) {
            errors.push(`Minimum ${minLength} caractères requis`);
        }
        
        // Longueur maximum
        const maxLength = field.getAttribute('maxlength');
        if (maxLength && field.value.length > parseInt(maxLength)) {
            errors.push(`Maximum ${maxLength} caractères autorisés`);
        }
        
        // Pattern validation
        const pattern = field.getAttribute('pattern');
        if (pattern && field.value) {
            const regex = new RegExp(pattern);
            if (!regex.test(field.value)) {
                errors.push('Format invalide');
            }
        }
        
        // Password confirmation
        if (field.dataset.confirm) {
            const confirmField = document.getElementById(field.dataset.confirm);
            if (confirmField && field.value !== confirmField.value) {
                errors.push('Les mots de passe ne correspondent pas');
            }
        }
        
        this.showFieldErrors(field, errors);
        return errors.length === 0;
    },

    showFieldErrors(field, errors) {
        field.classList.toggle('error', errors.length > 0);

        let errorElement = field.parentElement.querySelector('.form-error');
        if (errors.length > 0) {
            if (!errorElement) {
                errorElement = document.createElement('div');
                errorElement.className = 'form-error';
                field.parentElement.appendChild(errorElement);
            }
            errorElement.textContent = errors[0];
        } else if (errorElement) {
            errorElement.remove();
        }
    },

    // =====================================================
    // UI UTILITIES
    // =====================================================

    setButtonLoading(button, isLoading) {
        if (isLoading) {
            button.disabled = true;
            button.dataset.originalText = button.innerHTML;
            button.innerHTML = '<ion-icon name="hourglass"></ion-icon> Chargement...';
            button.classList.add('loading');
        } else {
            button.disabled = false;
            button.innerHTML = button.dataset.originalText || button.innerHTML;
            button.classList.remove('loading');
        }
    },

    showNotification(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `flash-message ${type} fade-in slide-up`;
        notification.innerHTML = `
            <ion-icon name="${this.getNotificationIcon(type)}"></ion-icon>
            <span>${this.escapeHtml(message)}</span>
            <button class="notification-close" style="
                background: none;
                border: none;
                color: inherit;
                opacity: 0.7;
                cursor: pointer;
                margin-left: auto;
                padding: 0 5px;
                font-size: 18px;
            ">&times;</button>
        `;
        notification.style.display = 'flex';
        notification.style.alignItems = 'center';
        notification.style.gap = '10px';

        let container = document.querySelector('.flash-messages');
        if (!container) {
            container = document.createElement('div');
            container.className = 'flash-messages';
            container.style.position = 'fixed';
            container.style.top = '20px';
            container.style.right = '20px';
            container.style.zIndex = '2000';
            container.style.maxWidth = '400px';
            document.body.appendChild(container);
        }

        container.appendChild(notification);

        // Add close button functionality
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        });

        // Auto-remove after duration
        if (duration > 0) {
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, duration);
        }
    },

    getNotificationIcon(type) {
        const icons = {
            success: 'checkmark-circle',
            error: 'alert-circle',
            warning: 'warning',
            info: 'information-circle'
        };
        return icons[type] || 'information-circle';
    },

    // =====================================================
    // TOOLTIPS
    // =====================================================

    initTooltips() {
        document.querySelectorAll('[title], [data-tooltip]').forEach(element => {
            const text = element.dataset.tooltip || element.title;
            if (!text) return;

            element.removeAttribute('title'); // Empêcher tooltip natif

            element.addEventListener('mouseenter', (e) => {
                this.showTooltip(e.target, text);
            });

            element.addEventListener('mouseleave', () => {
                this.hideTooltip();
            });
        });
    },

    showTooltip(element, text) {
        this.hideTooltip(); // Fermer tooltip existant

        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip fade-in';
        tooltip.textContent = text;
        tooltip.style.position = 'absolute';
        tooltip.style.background = 'var(--dark-gray)';
        tooltip.style.color = 'var(--white)';
        tooltip.style.padding = 'var(--spacing-xs) var(--spacing-sm)';
        tooltip.style.borderRadius = 'var(--border-radius)';
        tooltip.style.fontSize = 'var(--font-size-sm)';
        tooltip.style.zIndex = '2000';
        tooltip.style.pointerEvents = 'none';
        tooltip.style.whiteSpace = 'nowrap';
        tooltip.style.boxShadow = 'var(--shadow-md)';
        tooltip.style.transform = 'translateZ(0)'; // Force hardware acceleration

        document.body.appendChild(tooltip);

        const rect = element.getBoundingClientRect();
        const tooltipRect = tooltip.getBoundingClientRect();
        
        // Position tooltip above the element
        let top = rect.top - tooltipRect.height - 8;
        let left = rect.left + rect.width / 2 - tooltipRect.width / 2;
        
        // Adjust if tooltip goes off screen
        if (left < 8) left = 8;
        if (left + tooltipRect.width > window.innerWidth - 8) {
            left = window.innerWidth - tooltipRect.width - 8;
        }
        if (top < 8) {
            // Position below if above is not possible
            top = rect.bottom + 8;
        }
        
        tooltip.style.left = left + 'px';
        tooltip.style.top = top + 'px';
        
        // Add arrow
        const arrow = document.createElement('div');
        arrow.style.position = 'absolute';
        arrow.style.width = '0';
        arrow.style.height = '0';
        arrow.style.borderLeft = '5px solid transparent';
        arrow.style.borderRight = '5px solid transparent';
        arrow.style.borderTop = '5px solid var(--dark-gray)';
        arrow.style.bottom = '-5px';
        arrow.style.left = '50%';
        arrow.style.transform = 'translateX(-50%)';
        tooltip.appendChild(arrow);

        this.currentTooltip = tooltip;
    },

    hideTooltip() {
        if (this.currentTooltip) {
            this.currentTooltip.remove();
            this.currentTooltip = null;
        }
    },

    // =====================================================
    // AUTO-REFRESH
    // =====================================================

    initAutoRefresh() {
        const refreshElements = document.querySelectorAll('[data-auto-refresh]');

        refreshElements.forEach(element => {
            const interval = parseInt(element.dataset.autoRefresh) * 1000;
            const url = element.dataset.refreshUrl || window.location.href;

            setInterval(() => {
                this.refreshElement(element, url);
            }, interval);
        });
    },

    async refreshElement(element, url) {
        try {
            const response = await fetch(url);
            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newElement = doc.querySelector(`#${element.id}`);

            if (newElement) {
                element.innerHTML = newElement.innerHTML;
            }
        } catch (error) {
            console.error('Auto-refresh error:', error);
        }
    },

    // =====================================================
    // API CALLS
    // =====================================================

    async apiCall(endpoint, params = {}) {
        const url = new URL(`${this.config.baseUrl}index.php`);
        url.searchParams.set('page', 'api');
        url.searchParams.set('endpoint', endpoint);

        Object.entries(params).forEach(([key, value]) => {
            url.searchParams.set(key, value);
        });

        const response = await fetch(url);

        if (!response.ok) {
            throw new Error(`API Error: ${response.status}`);
        }

        return await response.json();
    },

    // =====================================================
    // UTILITIES
    // =====================================================

    debounce(key, func, delay) {
        if (this.debounceTimers.has(key)) {
            clearTimeout(this.debounceTimers.get(key));
        }

        const timer = setTimeout(func, delay);
        this.debounceTimers.set(key, timer);
    },

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    formatDate(date, format = 'short') {
        const options = format === 'short' ?
            { day: 'numeric', month: 'short', year: 'numeric' } :
            { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' };

        return new Intl.DateTimeFormat('fr-FR', options).format(new Date(date));
    },

    // =====================================================
    // EVENT BINDINGS
    // =====================================================

    bindGlobalEvents() {
        // Smooth scroll pour liens ancres
        document.querySelectorAll('a[href^="#"]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = document.querySelector(link.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Copy to clipboard
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-copy]') || e.target.closest('[data-copy]')) {
                const element = e.target.matches('[data-copy]') ? e.target : e.target.closest('[data-copy]');
                this.copyToClipboard(element.dataset.copy);
            }
        });

        // Print
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-print]') || e.target.closest('[data-print]')) {
                window.print();
            }
        });

        // Back button
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-back]') || e.target.closest('[data-back]')) {
                history.back();
            }
        });
    },

    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            this.showNotification('Copié dans le presse-papiers', 'success', 2000);
        } catch (error) {
            console.error('Copy error:', error);
            this.showNotification('Erreur lors de la copie', 'error', 2000);
        }
    }
};

// =====================================================
// FONCTIONS SPÉCIFIQUES PAGES
// =====================================================

// Catalogue - Filtres
const CatalogFilters = {
    init() {
        const filterForm = document.getElementById('catalog-filters');
        if (!filterForm) return;

        // Auto-submit sur changement de filtre
        filterForm.querySelectorAll('select, input[type="radio"]').forEach(input => {
            input.addEventListener('change', () => {
                filterForm.submit();
            });
        });
    }
};

// Admin - Validation emprunts
const LoanValidation = {
    init() {
        this.initUserLookup();
        this.initExemplaireLookup();
    },

    initUserLookup() {
        const matriculeInput = document.getElementById('matricule');
        if (!matriculeInput) return;

        matriculeInput.addEventListener('blur', async () => {
            const matricule = matriculeInput.value.trim();
            if (!matricule) return;

            try {
                const result = await PAPYRUS.apiCall('user-lookup', { matricule });
                this.displayUserInfo(result);
            } catch (error) {
                this.displayUserError('Utilisateur non trouvé');
            }
        });
    },

    initExemplaireLookup() {
        const codeBarreInput = document.getElementById('code_barre_exemplaire');
        if (!codeBarreInput) return;

        codeBarreInput.addEventListener('blur', async () => {
            const codeBarre = codeBarreInput.value.trim();
            if (!codeBarre) return;

            try {
                const result = await PAPYRUS.apiCall('exemplaire-info', { code_barre: codeBarre });
                this.displayExemplaireInfo(result);
            } catch (error) {
                this.displayExemplaireError('Exemplaire non trouvé');
            }
        });
    },

    displayUserInfo(result) {
        let infoDiv = document.getElementById('user-info');
        if (!infoDiv) {
            infoDiv = document.createElement('div');
            infoDiv.id = 'user-info';
            document.getElementById('matricule').parentElement.appendChild(infoDiv);
        }

        if (result.success) {
            infoDiv.innerHTML = `
                <div class="badge info mt-sm">
                    ✓ ${result.user.prenom} ${result.user.nom} - ${result.user.role}
                    (${result.active_loans}/${result.max_loans} emprunts)
                    ${result.has_overdue ? '<span class="text-error">⚠ Retards</span>' : ''}
                </div>
            `;
            infoDiv.className = 'fade-in';
        } else {
            infoDiv.innerHTML = `<div class="badge error mt-sm">✗ ${result.error}</div>`;
        }
    },

    displayUserError(message) {
        const infoDiv = document.getElementById('user-info');
        if (infoDiv) {
            infoDiv.innerHTML = `<div class="badge error mt-sm">✗ ${message}</div>`;
        }
    },

    displayExemplaireInfo(result) {
        let infoDiv = document.getElementById('exemplaire-info');
        if (!infoDiv) {
            infoDiv = document.createElement('div');
            infoDiv.id = 'exemplaire-info';
            document.getElementById('code_barre_exemplaire').parentElement.appendChild(infoDiv);
        }

        if (result.success) {
            const statutKey = PAPYRUS.normalizeStatut(result.exemplaire.statut);
            const status = statutKey === 'disponible' ?
                `<span class="badge success">Disponible</span>` :
                `<span class="badge error">Non disponible</span>`;

            infoDiv.innerHTML = `
                <div class="card mt-sm">
                    <div class="card-body p-sm">
                        <strong>${result.livre.titre}</strong><br>
                        <small>par ${result.livre.auteur}</small><br>
                        État: ${result.exemplaire.etat} - ${status}
                    </div>
                </div>
            `;
            infoDiv.className = 'fade-in';
        } else {
            infoDiv.innerHTML = `<div class="badge error mt-sm">✗ ${result.error}</div>`;
        }
    },

    displayExemplaireError(message) {
        const infoDiv = document.getElementById('exemplaire-info');
        if (infoDiv) {
            infoDiv.innerHTML = `<div class="badge error mt-sm">✗ ${message}</div>`;
        }
    }
};

// =====================================================
// INITIALISATION
// =====================================================

document.addEventListener('DOMContentLoaded', () => {
    PAPYRUS.init();
    CatalogFilters.init();
    LoanValidation.init();
});

// Export global
window.PAPYRUS = PAPYRUS;
