# Local Configuration Protection

- Treat `config/config.php` as machine-local configuration containing credentials.
- Do not read, edit, overwrite, regenerate, or copy `config/config.php`.
- If a task requires changing it, ask the user to make the change through the app's Settings page or in their deployment environment.
- Keep `config/config.php` excluded from source-control and deployment uploads.