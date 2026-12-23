<?php
/* Modèle de configuration pour XAMPP ou un hébergeur PHP : à copier sous le nom config.php, puis à remplir.
   config.php contient des secrets et n'est jamais envoyé sur GitHub.
   Sur Vercel, pas de fichier : les variables d'environnement DATABASE_URL (Postgres Neon),
   SITE_URL et RECOVERY_KEY remplacent ces réglages. */
return [
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'mariette_blog',
    'db_user' => 'root',
    'db_pass' => '',
    // Clé de dépannage : saisie à la place du code de secours dans « Identifiants oubliés »,
    // elle permet de rendre l'accès à Mariette. Mettre une longue suite aléatoire ; vide = désactivée.
    'setup_key' => '',
    // Adresse publique du site, sans « / » final (ex. https://mariettemandjan.com).
    // Sert aux aperçus de partage et au flux RSS ; vide = déduite de l'adresse visitée.
    'site_url' => '',
];
