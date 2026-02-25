# approvalmail – GLPI 11.0.5 Plugin

A **minimal proof-of-concept** GLPI plugin that:

1. Presents a custom HTML form to any user.
2. Saves the submitted request to the GLPI database.
3. Sends an approval email (via PHPMailer/SMTP) to a fixed recipient.
4. Provides **Accept** and **Decline** hyperlinks inside the email.
5. Updates the request status in GLPI when a link is clicked.

---

## Folder Structure

```
approvalmail/
├── setup.php                   ← Plugin metadata & constants (required by GLPI)
├── hook.php                    ← install() / uninstall() lifecycle hooks
├── front/
│   ├── form.php                ← The user-facing request form
│   └── action.php              ← Accept / Decline URL handler
├── inc/
│   ├── request.class.php       ← DB model (extends CommonDBTM)
│   └── mailer.class.php        ← PHPMailer wrapper
├── lib/
│   └── PHPMailer/
│       └── src/
│           ├── Exception.php   ← PHPMailer bundled source
│           ├── PHPMailer.php
│           └── SMTP.php
├── sql/
│   ├── install.sql             ← CREATE TABLE statement
│   └── uninstall.sql           ← DROP TABLE statement
└── README.md                   ← This file
```

---

## Installation Steps

### 1. Copy the plugin to GLPI

```bash
cp -r approvalmail /var/www/html/glpi/plugins/
```

> The plugin folder **must** be named `approvalmail` (lowercase, no spaces).

### 2. Configure SMTP and recipient

Open `setup.php` and edit the constants at the top:

```php
define('PLUGIN_APPROVALMAIL_RECIPIENT', 'approver@example.com');   // who receives the email

define('PLUGIN_APPROVALMAIL_SMTP_HOST',     'smtp.example.com');
define('PLUGIN_APPROVALMAIL_SMTP_PORT',     587);
define('PLUGIN_APPROVALMAIL_SMTP_USER',     'user@example.com');
define('PLUGIN_APPROVALMAIL_SMTP_PASS',     'secret');
define('PLUGIN_APPROVALMAIL_SMTP_FROM',     'noreply@example.com');
define('PLUGIN_APPROVALMAIL_SMTP_FROM_NAME','GLPI Approval System');
```

### 3. Install from GLPI

1. Log in to GLPI as a super-admin.
2. Navigate to **Setup → Plugins**.
3. Find **Approval Mail** in the list.
4. Click **Install** – this runs `sql/install.sql` and creates the table.
5. Click **Enable** (activate).

### 4. Access the form

```
http(s)://<your-glpi>/plugins/approvalmail/front/form.php
```

---

## How it Works (GLPI Hooks)

### Plugin API entry point – `setup.php`

GLPI loads `setup.php` for every plugin that exists in `plugins/`.  
The mandatory function `plugin_version_approvalmail()` returns the metadata array.  
Reference: [Plugin Structure](https://glpi-developer-documentation.rtfd.io/en/master/plugins/plugin_structure.html)

### Lifecycle hooks – `hook.php`

GLPI calls `plugin_approvalmail_install()` / `plugin_approvalmail_uninstall()`
when the admin clicks Install/Uninstall in Setup → Plugins.  
Reference: [Hooks](https://glpi-developer-documentation.rtfd.io/en/master/plugins/hooks.html)

### Database model – `inc/request.class.php`

`PluginApprovalmailRequest` extends `CommonDBTM`, which is the base class for
all GLPI database objects. This gives `add()`, `update()`, `getFromDB()`, and
`delete()` automatically.  
Reference: [CommonDBTM](https://glpi-developer-documentation.rtfd.io/en/master/devapi/commondbtml.html)

### Class autoloading

GLPI 11 automatically autoloads plugin classes following the convention:

```
inc/<classname>.class.php  →  class Plugin<Pluginname><Classname>
```

Example: `inc/request.class.php` → `class PluginApprovalmailRequest`  
Reference: [Plugin Structure – Classes](https://glpi-developer-documentation.rtfd.io/en/master/plugins/plugin_structure.html#classes)

### Front-end pages – `front/`

Any PHP file under `front/` is publicly accessible (relative to the plugin
web directory). GLPI bootstraps itself when you `include('../../../inc/includes.php')`.  
Reference: [Front-end pages](https://glpi-developer-documentation.rtfd.io/en/master/plugins/tips.html)

---

## Accept / Decline URL Structure

The URLs are embedded directly in the email body:

```
# Accept
http(s)://<glpi>/plugins/approvalmail/front/action.php?id=<ID>&action=accept

# Decline
http(s)://<glpi>/plugins/approvalmail/front/action.php?id=<ID>&action=decline
```

| Parameter | Values              | Description                    |
|-----------|---------------------|--------------------------------|
| `id`      | integer             | Primary key of the request row |
| `action`  | `accept` / `decline`| Action to perform              |

`action.php` reads these parameters, calls `PluginApprovalmailRequest::update()`,
and renders a confirmation page – no login required.

---

## Database Table

```sql
glpi_plugin_approvalmail_requests
├── id               INT UNSIGNED AUTO_INCREMENT PK
├── requester_name   VARCHAR(255)
├── requester_email  VARCHAR(255)
├── subject          VARCHAR(255)
├── description      TEXT
├── status           VARCHAR(20)   -- 'pending' | 'accepted' | 'declined'
├── date_creation    DATETIME
└── date_mod         DATETIME
```

---

## PHPMailer Integration

PHPMailer 6.x source files are bundled inside `lib/PHPMailer/src/` –
no Composer or external dependency is needed.  
They are loaded with `require_once` inside `inc/mailer.class.php`.

PHPMailer repository: https://github.com/PHPMailer/PHPMailer

---

## Relevant GLPI 11 Documentation Sections

| Topic                      | URL |
|----------------------------|-----|
| Plugin structure           | https://glpi-developer-documentation.rtfd.io/en/master/plugins/plugin_structure.html |
| Hooks reference            | https://glpi-developer-documentation.rtfd.io/en/master/plugins/hooks.html |
| CommonDBTM API             | https://glpi-developer-documentation.rtfd.io/en/master/devapi/commondbtml.html |
| Database conventions       | https://glpi-developer-documentation.rtfd.io/en/master/plugins/database.html |
| Front-end pages / tips     | https://glpi-developer-documentation.rtfd.io/en/master/plugins/tips.html |
| Plugin prerequisites check | https://glpi-developer-documentation.rtfd.io/en/master/plugins/index.html |

---

## Notes

- **No authentication** is required to access the form or click the links (per spec).
- **No CSRF protection** is included (per spec – proof-of-concept only).
- For production use, add a secret token to the Accept/Decline URLs and validate it.
- SMTP credentials are stored as plain constants in `setup.php`; move them to
  GLPI's config table (`glpi_configs`) for production.
