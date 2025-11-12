# 🎨 Guide des Icônes Papyrus

## Vue d'ensemble

Le projet Papyrus intègre des **icônes SVG inline** provenant de services gratuits comme:
- **Feather Icons** (https://feathericons.com/)
- **Flaticon** (https://www.flaticon.com/)

Ces icônes sont:
- ✅ **Légères** : Pas de requête HTTP supplémentaire
- ✅ **Personnalisables** : Couleur et taille faciles à modifier
- ✅ **Accessibles** : Syntaxe SVG conforme aux standards
- ✅ **Gratuites** : Licences MIT ou publiques

---

## Utilisation Basique

### 1. Inclure le fichier d'icônes

```php
<?php require_once 'includes/icons.php'; ?>
```

### 2. Afficher une icône

```php
<!-- Icône simple (taille par défaut 20px) -->
<?php echo getSvgIcon('home'); ?>

<!-- Avec taille personnalisée -->
<?php echo getSvgIcon('book', 24); ?>

<!-- Avec couleur personnalisée -->
<?php echo getSvgIcon('user', 24, '#2c5aa0'); ?>

<!-- Avec badge -->
<?php echo getSvgIconWithBadge('bell', 3); ?>
```

---

## Icônes Disponibles

### Navigation (6 icônes)

| Icône | Code | Utilisation |
|-------|------|------------|
| 🏠 | `home` | Lien vers l'accueil |
| 📖 | `book` | Bibliothèque/Livres |
| 👤 | `user` | Profil utilisateur |
| 🔔 | `bell` | Notifications |
| 🚪 | `logout` | Déconnexion |
| ⚙️ | `settings` | Paramètres |

### Actions (8 icônes)

| Icône | Code | Utilisation |
|-------|------|------------|
| ➕ | `plus` | Ajouter/Créer |
| ✏️ | `edit` | Éditer/Modifier |
| 🗑️ | `trash` | Supprimer |
| 📥 | `download` | Télécharger |
| 📤 | `upload` | Uploader |
| 🔍 | `search` | Rechercher |
| ✅ | `check` | Valider/Confirmer |
| ❌ | `x` | Fermer/Annuler |

### Information (9 icônes)

| Icône | Code | Utilisation |
|-------|------|------------|
| 📅 | `calendar` | Date/Calendrier |
| ⏰ | `clock` | Heure/Temps |
| 📧 | `mail` | Email |
| 🔒 | `lock` | Verrouillé/Sécurisé |
| 🔓 | `unlock` | Déverrouillé |
| 👁️ | `eye` | Afficher/Voir |
| 👁️‍🗨️ | `eye-off` | Masquer |
| ⚠️ | `alert` | Alerte/Avertissement |
| ❓ | `help-circle` | Aide/Question |

---

## Exemples d'Utilisation

### Bouton avec Icône

```php
<button class="btn">
    <?php echo getSvgIcon('plus', 18, '#ffffff'); ?>
    Ajouter un livre
</button>
```

**Résultat:**
```
[➕] Ajouter un livre
```

### Lien de Déconnexion

```php
<a href="logout.php" class="nav-link">
    <?php echo getSvgIcon('logout', 20); ?>
    Se déconnecter
</a>
```

### Badge de Notification

```php
<!-- Afficher le nombre de notifications -->
<?php $count = count($userOverdueBorrows); ?>
<?php if ($count > 0): ?>
    <span class="notification-badge">
        <?php echo getSvgIconWithBadge('bell', $count, '#dc3545', 28); ?>
    </span>
<?php endif; ?>
```

### Tableau avec Icônes

```php
<table>
    <tr>
        <td><?php echo getSvgIcon('book', 16); ?> Titre</td>
        <td><?php echo getSvgIcon('calendar', 16); ?> Date</td>
        <td>
            <a href="edit.php?id=1"><?php echo getSvgIcon('edit', 16, '#2c5aa0'); ?></a>
            <a href="delete.php?id=1"><?php echo getSvgIcon('trash', 16, '#dc3545'); ?></a>
        </td>
    </tr>
</table>
```

---

## Personnalisation

### Changer la Couleur

```php
// Bleu (primaire)
getSvgIcon('book', 24, '#2c5aa0');

// Doré (accent)
getSvgIcon('book', 24, '#d4af37');

// Vert (succès)
getSvgIcon('check', 24, '#28a745');

// Rouge (danger)
getSvgIcon('trash', 24, '#dc3545');

// Orange (avertissement)
getSvgIcon('alert', 24, '#ff9800');
```

### Changer la Taille

```php
// Petite (16px)
getSvgIcon('user', 16);

// Moyenne (24px - défaut)
getSvgIcon('user', 24);

// Grande (32px)
getSvgIcon('user', 32);

// Très grande (48px)
getSvgIcon('user', 48);
```

### Combiner Taille + Couleur + Badge

```php
<?php echo getSvgIconWithBadge('bell', 5, '#dc3545', 28); ?>
// Affiche une cloche de 28px avec un badge rouge "5"
```

---

## Styles CSS Avancés

### Icône avec Texte Aligné

```html
<style>
    .icon-text {
        display: flex;
        align-items: center;
        gap: 8px;
    }
</style>

<div class="icon-text">
    <?php echo getSvgIcon('book', 20); ?>
    <span>Ma Bibliothèque</span>
</div>
```

### Icône dans un Bouton

```html
<style>
    .btn-icon {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        background: #2c5aa0;
        color: white;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }
    
    .btn-icon:hover {
        background: #1e3a5f;
    }
</style>

<button class="btn-icon">
    <?php echo getSvgIcon('download', 18, '#ffffff'); ?>
    Télécharger
</button>
```

### Icône Avec Animation Pulse

```html
<style>
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
    
    .icon-pulse {
        animation: pulse 2s ease-in-out infinite;
    }
</style>

<span class="icon-pulse">
    <?php echo getSvgIcon('alert', 24, '#ffc107'); ?>
</span>
```

---

## Ajouter Nouvelles Icônes

Pour ajouter une nouvelle icône au système:

1. **Trouver le SVG sur Feather Icons ou Flaticon**
   - https://feathericons.com/
   - https://www.flaticon.com/

2. **Copier le code SVG**
   ```html
   <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" ...>
       <!-- contenu SVG -->
   </svg>
   ```

3. **Ajouter à `includes/icons.php`**
   ```php
   $icons = [
       // ... icônes existantes ...
       'nouvelle' => '<svg ...>...</svg>',
   ];
   ```

4. **Utiliser dans votre code**
   ```php
   echo getSvgIcon('nouvelle', 24);
   ```

---

## Performance & Accessibilité

### Points Forts

✅ **Pas de requête HTTP** - SVG inline (inclus dans le HTML)
✅ **Scalables** - Redimensionnables sans perte de qualité
✅ **Personnalisables** - Couleur via stroke/fill
✅ **Légers** - Quelques Ko seulement
✅ **Compatibles** - Tous les navigateurs modernes

### Best Practices

1. **Toujours utiliser `currentColor`** pour hériter la couleur du parent
   ```php
   getSvgIcon('book'); // Héritera la couleur du texte
   ```

2. **Spécifier une couleur** quand nécessaire
   ```php
   getSvgIcon('book', 24, '#2c5aa0');
   ```

3. **Utiliser des `aria-label`** pour l'accessibilité
   ```php
   <span aria-label="Menu principal">
       <?php echo getSvgIcon('menu', 24); ?>
   </span>
   ```

4. **Ne pas surcharger** avec trop d'icônes
   ```php
   // ❌ Mauvais
   <?php echo getSvgIcon('plus', 64, '#ff0000'); ?>
   
   // ✅ Bon
   <?php echo getSvgIcon('plus', 24, '#2c5aa0'); ?>
   ```

---

## Galerie Interactive

Pour voir toutes les icônes disponibles avec des exemples:

Accédez à: http://localhost/papyrus/icones.php

---

## Sources & Licences

| Source | URL | Licence |
|--------|-----|---------|
| **Feather Icons** | feathericons.com | MIT |
| **Flaticon** | flaticon.com | Gratuit (Flaticon) |
| **Font Awesome Free** | fontawesome.com | CC BY 4.0 |

---

## Troubleshooting

### L'icône ne s'affiche pas

**Cause:** Oubli d'inclure le fichier
```php
// ❌ Mauvais
echo getSvgIcon('book');

// ✅ Bon
<?php require_once 'includes/icons.php'; ?>
<?php echo getSvgIcon('book'); ?>
```

### La couleur ne change pas

**Cause:** SVG utilise `fill` au lieu de `stroke`
```php
// ✅ Utiliser currentColor
getSvgIcon('heart', 24); // Hérite de la couleur du texte

// ✅ Ou spécifier une couleur
getSvgIcon('heart', 24, '#dc3545');
```

### Le badge ne s'affiche pas bien

**Cause:** Taille de l'icône trop petite
```php
// ❌ Badge dispropor
tionné
getSvgIconWithBadge('bell', 5, '#dc3545', 16);

// ✅ Taille adéquate
getSvgIconWithBadge('bell', 5, '#dc3545', 28);
```

---

## Conclusion

Les icônes SVG inline offrent une excellente solution pour:
- Améliorer l'UX avec des visuels clairs
- Optimiser les performances
- Maintenir la cohérence du design
- Personnaliser facilement les couleurs

N'hésitez pas à ajouter de nouvelles icônes selon vos besoins! 🎨

---

*Documentation Icônes - Papyrus v1.0* ✨
