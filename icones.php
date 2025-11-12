<?php
require_once 'includes/header.php';
require_once 'includes/icons.php';
?>

<div class="container" style="margin: 40px auto; max-width: 1000px;">
    <h1 style="color: var(--blue); text-align: center; margin-bottom: 10px;">
        🎨 Galerie d'Icônes Papyrus
    </h1>
    <p style="text-align: center; color: var(--muted); margin-bottom: 40px;">
        Icônes SVG gratuits de Flaticon & Feather Icons
    </p>
    
    <!-- Navigation Icons -->
    <h2 style="color: var(--text-dark); margin-top: 40px; margin-bottom: 20px; border-bottom: 2px solid var(--blue); padding-bottom: 10px;">
        🧭 Icônes de Navigation
    </h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <?php
        $icons = [
            'home' => 'Accueil',
            'book' => 'Livres',
            'user' => 'Profil',
            'bell' => 'Notifications',
            'logout' => 'Déconnexion',
            'settings' => 'Paramètres',
        ];
        
        foreach ($icons as $icon => $label): ?>
            <div style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: white; border-radius: 8px; border: 1px solid var(--border);">
                <span style="font-size: 32px; margin-bottom: 10px; color: var(--blue);">
                    <?php echo getSvgIcon($icon, 32, '#2c5aa0'); ?>
                </span>
                <p style="margin: 0; font-size: 0.9em; text-align: center; color: var(--muted);">
                    <?php echo e($label); ?>
                </p>
                <code style="font-size: 0.8em; margin-top: 8px; color: #666;"><?php echo e($icon); ?></code>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Action Icons -->
    <h2 style="color: var(--text-dark); margin-top: 40px; margin-bottom: 20px; border-bottom: 2px solid var(--blue); padding-bottom: 10px;">
        ⚡ Icônes d'Actions
    </h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <?php
        $action_icons = [
            'plus' => 'Ajouter',
            'edit' => 'Éditer',
            'trash' => 'Supprimer',
            'download' => 'Télécharger',
            'upload' => 'Uploader',
            'search' => 'Rechercher',
            'check' => 'Valider',
            'x' => 'Fermer',
        ];
        
        foreach ($action_icons as $icon => $label): ?>
            <div style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: white; border-radius: 8px; border: 1px solid var(--border);">
                <span style="font-size: 32px; margin-bottom: 10px; color: var(--accent);">
                    <?php echo getSvgIcon($icon, 32, '#d4af37'); ?>
                </span>
                <p style="margin: 0; font-size: 0.9em; text-align: center; color: var(--muted);">
                    <?php echo e($label); ?>
                </p>
                <code style="font-size: 0.8em; margin-top: 8px; color: #666;"><?php echo e($icon); ?></code>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Info Icons -->
    <h2 style="color: var(--text-dark); margin-top: 40px; margin-bottom: 20px; border-bottom: 2px solid var(--blue); padding-bottom: 10px;">
        ℹ️ Icônes d'Information
    </h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <?php
        $info_icons = [
            'calendar' => 'Date',
            'clock' => 'Heure',
            'mail' => 'Email',
            'lock' => 'Verrouillé',
            'unlock' => 'Déverrouillé',
            'eye' => 'Voir',
            'eye-off' => 'Masquer',
            'alert' => 'Alerte',
            'help-circle' => 'Aide',
        ];
        
        foreach ($info_icons as $icon => $label): ?>
            <div style="display: flex; flex-direction: column; align-items: center; padding: 20px; background: white; border-radius: 8px; border: 1px solid var(--border);">
                <span style="font-size: 32px; margin-bottom: 10px; color: #ff9800;">
                    <?php echo getSvgIcon($icon, 32, '#ff9800'); ?>
                </span>
                <p style="margin: 0; font-size: 0.9em; text-align: center; color: var(--muted);">
                    <?php echo e($label); ?>
                </p>
                <code style="font-size: 0.8em; margin-top: 8px; color: #666;"><?php echo e($icon); ?></code>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Usage Examples -->
    <h2 style="color: var(--text-dark); margin-top: 40px; margin-bottom: 20px; border-bottom: 2px solid var(--blue); padding-bottom: 10px;">
        📝 Exemples d'Utilisation
    </h2>
    
    <div style="background: #f5f7fa; border-radius: 8px; padding: 20px; margin-bottom: 40px; border-left: 4px solid var(--blue);">
        <h3 style="margin-top: 0; color: var(--text-dark);">Dans un fichier PHP</h3>
        
        <pre style="background: white; border: 1px solid var(--border); border-radius: 4px; padding: 15px; overflow-x: auto;"><code>&lt;?php
require_once 'includes/icons.php';

// Utilisation simple
echo getSvgIcon('book', 24);

// Avec couleur personnalisée
echo getSvgIcon('book', 24, '#2c5aa0');

// Avec badge de notification
echo getSvgIconWithBadge('bell', 3);

// Taille différente
echo getSvgIcon('user', 32, '#d4af37');
?&gt;</code></pre>
    </div>
    
    <div style="background: #f5f7fa; border-radius: 8px; padding: 20px; margin-bottom: 40px; border-left: 4px solid var(--blue);">
        <h3 style="margin-top: 0; color: var(--text-dark);">Dans le HTML</h3>
        
        <pre style="background: white; border: 1px solid var(--border); border-radius: 4px; padding: 15px; overflow-x: auto;"><code>&lt;!-- Exemple avec bouton --&gt;
&lt;button&gt;
    &lt;?php echo getSvgIcon('plus', 20, '#ffffff'); ?&gt;
    Ajouter un livre
&lt;/button&gt;

&lt;!-- Exemple avec lien --&gt;
&lt;a href="logout.php"&gt;
    &lt;?php echo getSvgIcon('logout', 20); ?&gt;
    Se déconnecter
&lt;/a&gt;

&lt;!-- Exemple avec badge --&gt;
&lt;span&gt;
    &lt;?php echo getSvgIconWithBadge('bell', 5, '#dc3545', 28); ?&gt;
    Notifications
&lt;/span&gt;</code></pre>
    </div>
    
    <!-- Sizes Comparison -->
    <h2 style="color: var(--text-dark); margin-top: 40px; margin-bottom: 20px; border-bottom: 2px solid var(--blue); padding-bottom: 10px;">
        📏 Comparaison des Tailles
    </h2>
    
    <div style="display: flex; gap: 30px; flex-wrap: wrap; margin-bottom: 40px;">
        <?php for ($size = 16; $size <= 48; $size += 8): ?>
            <div style="display: flex; flex-direction: column; align-items: center;">
                <div style="font-size: <?php echo $size; ?>px; margin-bottom: 10px; color: var(--blue);">
                    <?php echo getSvgIcon('book', $size, '#2c5aa0'); ?>
                </div>
                <code style="color: var(--muted);"><?php echo $size; ?>px</code>
            </div>
        <?php endfor; ?>
    </div>
    
    <!-- Colors Showcase -->
    <h2 style="color: var(--text-dark); margin-top: 40px; margin-bottom: 20px; border-bottom: 2px solid var(--blue); padding-bottom: 10px;">
        🎨 Palettes de Couleurs
    </h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <?php
        $colors = [
            '#2c5aa0' => 'Bleu (Primary)',
            '#d4af37' => 'Doré (Accent)',
            '#28a745' => 'Vert (Success)',
            '#dc3545' => 'Rouge (Danger)',
            '#ffc107' => 'Jaune (Warning)',
            '#17a2b8' => 'Cyan (Info)',
        ];
        
        foreach ($colors as $hex => $label): ?>
            <div style="text-align: center;">
                <div style="display: flex; align-items: center; justify-content: center; background: <?php echo $hex; ?>; width: 100px; height: 100px; border-radius: 8px; margin: 0 auto 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <span style="font-size: 40px; color: white;">
                        <?php echo getSvgIcon('heart', 40, 'white'); ?>
                    </span>
                </div>
                <p style="margin: 0; font-weight: 500; color: var(--text-dark);"><?php echo e($label); ?></p>
                <code style="color: var(--muted);"><?php echo e($hex); ?></code>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Integration Info -->
    <div style="background: var(--accent); color: white; border-radius: 8px; padding: 20px; margin: 40px 0;">
        <h3 style="margin-top: 0;">💡 Information d'Intégration</h3>
        <ul style="margin-bottom: 0;">
            <li>📦 Les icônes sont en SVG inline (pas de requêtes HTTP)</li>
            <li>⚡ Légères et performantes</li>
            <li>🎨 Facilement personnalisables en couleur et taille</li>
            <li>♿ Accessibles (utilisation correcte de viewBox et stroke-width)</li>
            <li>🔧 Source: Feather Icons (feathericons.com) - MIT License</li>
        </ul>
    </div>
    
    <hr style="margin: 40px 0; border: none; border-top: 2px solid var(--border);">
    
    <p style="text-align: center; color: var(--muted);">
        <a href="index.php" style="color: var(--blue); text-decoration: none;">← Retour à l'accueil</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
