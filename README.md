# Visifib Door Configurator

Self-contained WordPress plugin that ships the React-based door configurator UI and its quote-submission email flow, in a WordPress VIP-aligned, SOLID-OOP layout.

## Install & activate

1. The plugin already lives at `wp-content/plugins/visifib-door-configurator/`.
2. In WP admin → **Plugins** → activate **Visifib Door Configurator**.
3. Build the React bundle once:
   ```bash
   cd assets/src
   npm install
   npm run build
   ```
4. Configure SMTP at **Settings → Door Configurator**.
5. Drop the shortcode onto a page (Gutenberg shortcode block / Elementor shortcode widget):
   ```
   [visifib_door_configurator]
   ```

Assets (JS/CSS/images) are enqueued **only** when the shortcode renders.

## Structure

```
visifib-door-configurator/
├── visifib-door-configurator.php     # Main entry — plugin header, constants, autoloader, hooks
├── uninstall.php                     # Deletes the plugin option on uninstall
├── phpcs.xml                         # WordPress-Extra + Docs ruleset (VIP-aligned)
├── README.md
│
├── includes/                         # OOP layer (WP VIP convention)
│   ├── class-plugin.php              # Boilerplate orchestrator — wires modules + services
│   ├── class-loader.php              # Collects Registrables, runs register() on each
│   ├── class-i18n.php                # load_plugin_textdomain on init
│   ├── class-activator.php           # Seeds default SMTP option
│   ├── class-deactivator.php         # No-op by default (extension point)
│   │
│   ├── interfaces/
│   │   ├── interface-registrable.php    # Any module that self-registers hooks
│   │   ├── interface-mailer.php         # Email transport contract (DI point)
│   │   └── interface-sanitizer.php      # Input-sanitizer contract
│   │
│   ├── traits/
│   │   ├── trait-hook-registrar.php     # on_action/on_filter/on_shortcode helpers
│   │   └── trait-ajax-response.php      # respond_success / respond_error
│   │
│   ├── abstracts/
│   │   ├── class-module.php             # Base Registrable + path/version injection
│   │   └── class-ajax-handler.php       # Nonce-gated action dispatcher
│   │
│   ├── controllers/
│   │   └── class-shortcode-controller.php   # [visifib_door_configurator] + enqueue
│   │
│   ├── ajax/
│   │   └── class-send-quote-handler.php     # wp_ajax[_nopriv]_visifib_send_quote
│   │
│   ├── admin/
│   │   └── class-settings-page.php          # Settings → Door Configurator
│   │
│   ├── services/
│   │   ├── class-vite-manifest-reader.php
│   │   ├── class-settings-repository.php
│   │   ├── class-quote-sanitizer.php        # implements Sanitizer
│   │   ├── class-quote-email-builder.php
│   │   └── class-phpmailer-mailer.php       # implements Mailer
│   │
│   └── lib/
│       └── phpmailer/                       # Stock PHPMailer 6.10.0 (Exception, PHPMailer, SMTP)
│
├── languages/
│   ├── visifib-door-configurator.pot        # Template (regenerate with wp i18n make-pot)
│   ├── visifib-door-configurator-en_US.po/.mo
│   └── visifib-door-configurator-fr_FR.po/.mo
│
├── templates/
│   └── shortcode-root.php
│
└── assets/
    ├── inline-toggle.js              # Legacy #shbt / #closebtn jQuery
    ├── src/                          # React/Vite source
    └── build/                        # Vite output — created by `npm run build`
```

## SOLID design notes

- **Single Responsibility** — every class owns one job; even the sanitization, settings storage, email body, and email transport each live in their own class.
- **Open / Closed** — no `final` classes. Subclass any module or service to alter behaviour without forking the plugin. Extension points include `Shortcode_Controller::enqueue_assets`, `Quote_Email_Builder::default_sections`, `Settings_Page::add_field`, and the whole `Module` / `Ajax_Handler` base.
- **Liskov** — `Ajax_Handler` subclasses must honor `action() / nonce() / handle()`; they are automatically wrapped with nonce verification by the base.
- **Interface Segregation** — narrow contracts (`Registrable` = one method, `Mailer` = one method, `Sanitizer` = one method). No implementer is forced to carry unrelated behaviour.
- **Dependency Inversion** — `Send_Quote_Handler` depends on `Sanitizer`, `Mailer`, and `Settings_Repository` abstractions, not on PHPMailer directly. The mailer is lazy-constructed via a factory closure so the success path doesn't load PHPMailer until it actually needs to dispatch.

Traits provide cross-cutting helpers so concrete classes don't re-implement hook boilerplate:

- `Hook_Registrar` — `on_action`, `on_filter`, `on_shortcode`
- `Ajax_Response` — `respond_success`, `respond_error`

## i18n

The plugin is translation-ready. Two locales shipped:

- `en_US` — source language, included so WordPress picks up `.mo` without falling back to code strings.
- `fr_FR` — native French translations for every user-facing string.

To add a locale: copy `visifib-door-configurator.pot` → `visifib-door-configurator-{locale}.po`, translate, then `msgfmt … -o …mo`.

## Data flow

1. Visitor loads a page containing `[visifib_door_configurator]`.
2. `Shortcode_Controller::render()` reads the Vite manifest, enqueues hashed JS/CSS, localizes `window.visifibDoorConfigurator = { ajax_url, nonce, action, base_url }`, and emits `#react-root` + `#react-configurator-data`.
3. The React app boots; Step 1 reads title + image from `#react-configurator-data`.
4. On final submit it posts form-encoded `action=visifib_send_quote&nonce=…&payload=<JSON>` to `admin-ajax.php`.
5. `Send_Quote_Handler::dispatch()` verifies nonce (via `Ajax_Handler`), calls `handle()` → `Quote_Sanitizer::sanitize` → `is_email` check → `Settings_Repository::is_configured` check → `Quote_Email_Builder::build` → `Phpmailer_Mailer::send`. Returns `wp_send_json_success` / `wp_send_json_error`.

## Rebuilding

```bash
cd assets/src
npm run build
```

Writes hashed `assets/index-*.js` + `.css` and the images tree into `assets/build/`. The manifest is picked up automatically on the next page load.
