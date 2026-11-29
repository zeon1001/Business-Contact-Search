# Live schema exports

Open **Settings → Database DDL** in the application to create a fresh export from the configured database. Each visit creates a new timestamped SQL file; the page also offers **Export again**.

AI tools: read `database/schema-exports/latest.json`, then read the SQL file named by its `path`. The manifest is published only after a successful export. Check `started_at` and `completed_at` for freshness; timestamps use UTC. Older timestamped files remain available. If the manifest does not exist, open the export page first.

Exports include tables (columns, indexes, constraints and options), views, triggers, procedures, functions and events visible to the application's database account. They contain no table rows. Restricted metadata permissions can limit which objects are visible. These files are schema references, not a full database backup; concurrent DDL changes are not locked during introspection.

Files are written on the application server, relative to its project root. If the application runs on another machine, sync this folder back into the AI tool's workspace.

## Server write permissions

The PHP worker must be able to create files in this directory. An SFTP upload may create the directory under a different owner with mode `0755`, which prevents PHP from writing. The export page reports the PHP account and absolute folder path when this happens.

On Linux, grant that account access to this directory, for example using ACLs (replace `PHP_USER` with the account reported by the page):

```sh
sudo setfacl -m u:PHP_USER:rwx /data/www/business-contact-search/database/schema-exports
sudo setfacl -d -m u:PHP_USER:rwx /data/www/business-contact-search/database/schema-exports
```

If `.export.lock` already exists under another owner, grant the same account read/write access to that file as well. Preserve the deployment account's access so exports can be synced back to the workspace. Reload the page after correcting permissions.
