# SECRET.AI — Before & After AI Showcase

Luxury black & gold portfolio for AI image transformations: interactive Before/After slider, copy-able AI prompts, WhatsApp/Instagram links, an assistant chatbot and an admin panel.

## Two versions in this repo

| | Where | Needs | Admin edits are saved |
|---|---|---|---|
| **Static site** | repo root (`index.html`) | nothing — works on **GitHub Pages** | in the editor's own browser only (IndexedDB) |
| **PHP + MySQL site** | `php-version/` | PHP 7.4+, MySQL (e.g. GoDaddy cPanel) | in the database, visible to everyone |

## Publish the static site on GitHub Pages
1. Create a GitHub repository and push these files.
2. **Settings → Pages → Build and deployment → Deploy from a branch → `main` / `(root)`**.
3. Your site appears at `https://<username>.github.io/<repo>/`.

## Admin panel (static site)
Click **Admin** in the header and sign in, then add/edit projects, replace Before/After images and edit prompts.

> **Security note:** on the static site the login check runs in the browser and its (hashed) password ships in `assets/js/static-admin.js`. It only hides the editor from casual visitors and does **not** protect anything. Edits are saved in your browser, so other visitors will not see them. To make changes public, edit `index.html` / `uploads/`, or use the PHP version.
> To change the static password, set `PASS_HASH` in `assets/js/static-admin.js` to `sha256("secret.ai/" + yourPassword)`.

## PHP version
See `php-version/README.md`. Copy `config/config.sample.php` to `config/config.php`, add your database details, open `install.php` once to create the admin account, then delete `install.php`.
Never commit `config/config.php` (already in `.gitignore`).

## Structure
```
index.html            static site
assets/               css, js, images
uploads/projects/     sample Before/After images
php-version/          full PHP + MySQL application
```
