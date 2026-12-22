# LIXBOOST

Interface web LIXBOOST avec un backend PHP qui communique avec l'API ZEFAME.

## Fichiers
- `index.html` : interface.
- `api.php` : passerelle serveur vers le fournisseur. La clé API n'est jamais placée dans le navigateur.

## Hébergement
Ce projet nécessite un hébergement qui prend en charge **PHP 8+** et l'extension **cURL**. GitHub Pages ne peut pas exécuter `api.php`.

Dans les variables d'environnement de l'hébergeur, définir :
- `ZEFAME_API_KEY` : ta clé privée ZEFAME.

Ne publie jamais cette clé dans le dépôt GitHub. Après configuration, ouvre le domaine de ton hébergement PHP pour utiliser le site.
