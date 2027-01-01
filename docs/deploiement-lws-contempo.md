# Déploiement LWS — Contempo Luthiers

La publication utilise la configuration FTP locale du projet pour transférer
l'application dans la racine LWS. Avant une livraison, vérifier la cible et la
sauvegarde disponible, puis exécuter les contrôles de build et de santé décrits
ci-dessous.

Contempo est l'exception sans SSH : l'agent transfère les fichiers par FTP et
Ivo exécute lui-même les commandes dans le terminal du panel LWS. Les autres
sites utilisent SSH ; voir la référence commune `maracuja-control/AGENTS.md`.

Objectif : déployer Maracuja CMS sur le site public Contempo Luthiers.

## Cible de production

L’URL publique est `https://contempoluthiers.fr`.

Sur l'offre LWS actuelle, la racine réellement exposée et contenant `artisan`
est `~/htdocs`. Le projet est donc uploadé à cette racine. Le `.htaccess` et le
`index.php` versionnés à la racine adaptent le routage pour Laravel. Le
`.htaccess` bloque aussi l'accès web à `.env`, `vendor`, `config` et aux autres
fichiers internes. Ne pas remplacer ces fichiers par des copies manuelles non
suivies dans Git.

## Variables serveur

Sur le serveur, le fichier `.env` doit contenir notamment:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://contempoluthiers.fr
MARACUJA_INDEXABLE=true

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.contempoluthiers.fr
MAIL_PORT=465
MAIL_FROM_ADDRESS=atelier@contempoluthiers.fr
MAIL_FROM_NAME="${APP_NAME}"
```

`MARACUJA_INDEXABLE=false` evite que le sous-domaine CMS concurrence le site public existant.

## Avant upload

En local:

```bash
npm run build
php artisan test
php artisan maracuja:doctor --production
```

Ne pas uploader:

- `.git`
- `node_modules`
- `.env` local
- fichiers de cache locaux
- fichiers temporaires

## Apres upload

Ivo exécute dans le terminal LWS les seules commandes nécessaires à la version
préparée. Une migration doit être identifiée et examinée individuellement ;
ne pas lancer une migration globale par défaut. La livraison du 30 décembre
2026 utilisait un `vendor` déjà préparé et une migration ciblée, documentés
dans [`livraisons/2026-12-30-contempo.md`](livraisons/2026-12-30-contempo.md).

Si nécessaires pour la version publiée, les commandes de cache sont :

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ne jamais exécuter `php artisan migrate --seed` ou `php artisan db:seed` sur la
base de production : le seeder contient uniquement des données de démarrage
locales/test et le compte démo est désactivé en environnement production.

Le dossier `public/storage` doit exister et être accessible en écriture. Le
stockage public Maracuja est direct : ne pas exécuter `php artisan storage:link`.

Si `composer` n'est pas disponible sur l'hebergement, uploader le dossier `vendor` prepare localement.

## Points email

Avant reprise:

- demander le deblocage de `atelier@contempoluthiers.fr` a LWS;
- signaler a LWS l'erreur Microsoft `S3150` sur l'IP `193.203.239.122`;
- exclure les hard bounces;
- exclure temporairement Hotmail, Outlook, Live et MSN si LWS n'a pas resolu la reputation Microsoft;
- verifier qu'aucun email ne contient `contempoluthiers.local`.
