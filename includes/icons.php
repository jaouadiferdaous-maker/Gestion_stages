<?php
/**
 * icons.php — icônes SVG inline du design system (remplace FontAwesome).
 *
 * Usage : <?= gs_icon('home') ?>  ou  <?= gs_icon('bell', 'gs-icon-lg') ?>
 * Aucune ressource externe : les tracés sont dessinés ici, en trait
 * (stroke="currentColor"), donc ils prennent la couleur du texte parent.
 * Les anciennes classes fa-* restantes dans les pages sont gérées par un
 * repli dans assets/css/app.css (glyphe Unicode de secours).
 */

function gs_icon(string $name, string $class = ''): string
{
    static $paths = [
        'graduation'    => '<path d="M12 4 22 9 12 14 2 9Z"/><path d="M6 11v5c0 1.6 2.7 3 6 3s6-1.4 6-3v-5"/><path d="M22 9v5"/>',
        'home'          => '<path d="m3 11 9-8 9 8"/><path d="M5 9.5V21h5v-6h4v6h5V9.5"/>',
        'users'         => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.2 3.4-5 6.5-5s5.7 1.8 6.5 5"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M18.6 15.3c1.5.8 2.6 2.3 2.9 4.7"/>',
        'user'          => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.2-6 8-6s7 2 8 6"/>',
        'list-check'    => '<path d="m3 6 1.6 1.6L7.5 4.7M3 12l1.6 1.6 2.9-2.9M3 18l1.6 1.6 2.9-2.9"/><path d="M11 6h10M11 12h10M11 18h10"/>',
        'file'          => '<path d="M6 2h8l5 5v15H6Z"/><path d="M14 2v5h5M9 13h6M9 17h6"/>',
        'file-check'    => '<path d="M6 2h8l5 5v15H6Z"/><path d="M14 2v5h5"/><path d="m9 15.5 2 2 4-4.5"/>',
        'calendar-check'=> '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="m9 16 2 2 4-4"/>',
        'calendar'      => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'star'          => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.2 1.1 6.1L12 16.8l-5.4 2.9 1.1-6.1L3.2 9.4l6.1-.8Z"/>',
        'bell'          => '<path d="M6 16v-5a6 6 0 1 1 12 0v5l1.5 3h-15Z"/><path d="M10 21a2.2 2.2 0 0 0 4 0"/>',
        'logout'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'login'         => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/>',
        'route'         => '<circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="5" r="2.5"/><path d="M8.5 19H15a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h1.5"/>',
        'upload'        => '<path d="M12 16V4M6 10l6-6 6 6"/><path d="M4 20h16"/>',
        'send'          => '<path d="M22 2 11 13"/><path d="M22 2l-7 20-4-9-9-4Z"/>',
        'award'         => '<circle cx="12" cy="9" r="6"/><path d="m9 14.5-1.5 7.5L12 19l4.5 3L15 14.5"/><path d="m9.5 9 2 2 3.5-4"/>',
        'briefcase'     => '<rect x="3" y="8" width="18" height="12" rx="2"/><path d="M9 8V6a3 3 0 0 1 6 0v2M3 13h18"/>',
        'shield-check'  => '<path d="M12 3l7 3v6c0 4.5-3 7.6-7 9-4-1.4-7-4.5-7-9V6Z"/><path d="m9 12 2 2 4-4.5"/>',
        'chart'         => '<path d="M3 3v18h18"/><path d="M8 17v-6M13 17V7M18 17v-9"/>',
        'clock'         => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'check-circle'  => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 5-5.5"/>',
        'arrow-right'   => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'building'      => '<path d="M5 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16"/><path d="M16 10h3a2 2 0 0 1 2 2v9M3 21h18"/><path d="M8.5 7h.01M12 7h.01M8.5 11h.01M12 11h.01M8.5 15h.01M12 15h.01"/>',
        'clipboard'     => '<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4a3 3 0 0 1 6 0"/><path d="m9 14 2 2 4-4.5"/>',
        'search'        => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'settings'      => '<circle cx="12" cy="12" r="3.2"/><path d="M12 2.8v3M12 18.2v3M2.8 12h3M18.2 12h3M5.5 5.5l2.1 2.1M16.4 16.4l2.1 2.1M18.5 5.5l-2.1 2.1M7.6 16.4l-2.1 2.1"/>',
    ];

    $inner = $paths[$name] ?? $paths['check-circle'];
    $cls = trim('gs-icon ' . $class);

    return '<svg class="' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" '
        . 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" '
        . 'stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}
