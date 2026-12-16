# Full Vercel deployment steps

This guide uses the Vercel-ready folder you supplied as its deployment reference, with the updated portfolio files and the TiDB-compatible schema. Vercel runs the PHP pages through the community `vercel-php` runtime. Portfolio content and images live in TiDB Cloud. The no-sign-in CMS is included: setting `PORTFOLIO_CMS_PUBLIC=1` shows its floating button and lets any visitor edit portfolio content and read or delete contact messages. Leave that variable unset or set it to `0` to disable public CMS access.

## Before you start: reset the TiDB password

Your pasted notes included the database password. Reset it in TiDB Cloud before continuing, then use only the new password below. Don't put the password in a command, GitHub, this guide, or `.env.example`.

## 1. Download and open the updated project

Download the updated portfolio ZIP from this chat. Extract it to a new folder so the older reference copy stays untouched. For example, if you extract to `C:\Users\NITRO 5\Downloads\xyrille-portfolio-vercel`, run:

```powershell
Set-Location 'C:\Users\NITRO 5\Downloads\xyrille-portfolio-vercel\portfolio'
```

Use this updated folder for the database imports and GitHub upload. Its `database/schema.sql` no longer gives a default value to the TiDB-incompatible `TEXT` field, and its seed file now inserts an empty service-details value explicitly.

## 2. Recreate the incomplete database, if needed

The earlier schema import stopped partway through. If `developer_portfolio` still contains only those partial tables and no data you need, open your TiDB cluster's **SQL Editor** and run:

```sql
DROP DATABASE IF EXISTS developer_portfolio;
CREATE DATABASE developer_portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

`DROP DATABASE` deletes everything in that database. Run it only if it is still the empty, failed setup. If it contains anything you need, don't drop it; create a separate clean database and use that name in all the following steps.

If the database doesn't exist and no import has been attempted, create it with just the `CREATE DATABASE` statement. TiDB's SQL Editor can run these statements; the TiDB MySQL client is another option.

## 3. Set the TiDB connection details in PowerShell

The host and port in your TiDB **Connect** panel are:

```text
Host: gateway01.ap-northeast-1.prod.aws.tidbcloud.com
Port: 4000
Database: developer_portfolio
```

Copy the **current, entire** username from TiDB's **Connect** window. For Starter/Essential it includes the cluster prefix before `.root`, in the form `prefix.root`; entering only `root` or using an old prefix causes `Missing user name prefix`. Click **Download the CA cert** in that same Connect panel and save it locally. Enter the newly reset password at the secure prompt; it won't be echoed or saved in the command history. [TiDB's username-prefix instructions](https://docs.pingcap.com/tidbcloud/select-cluster-tier/).

In the screenshot you shared, the username is `3cP5uPmUVtyTZNw.root` (no backslash). In the command below, `Read-Host 'TiDB username from Connect'` prints that phrase as a prompt label; when PowerShell then waits for input, type the username and press **Enter**. The words inside quotes are not the username.

```powershell
$env:PORTFOLIO_DB_HOST = 'gateway01.ap-northeast-1.prod.aws.tidbcloud.com'
$env:PORTFOLIO_DB_PORT = '4000'
$env:PORTFOLIO_DB_NAME = 'developer_portfolio'
$env:PORTFOLIO_DB_USER = Read-Host 'TiDB username from Connect'
$securePassword = Read-Host 'New TiDB password' -AsSecureString
$credential = [System.Management.Automation.PSCredential]::new('tidb', $securePassword)
$env:PORTFOLIO_DB_PASSWORD = $credential.GetNetworkCredential().Password
$env:PORTFOLIO_DB_SSL = '1'
$env:PORTFOLIO_DB_SSL_CA = 'C:\Users\NITRO 5\Downloads\tidb-ca.pem'
```

At `New TiDB password:`, type the replacement password you set in TiDB Cloud and press **Enter**. The `tidb` text in the `PSCredential` line is only a temporary label PowerShell needs to convert the secure password for PHP; it is not your database username or password.

Check that the XAMPP tools and CA file exist:

```powershell
Test-Path 'C:\xampp\mysql\bin\mysql.exe'
Test-Path 'C:\xampp\php\php.exe'
Test-Path $env:PORTFOLIO_DB_SSL_CA
```

Each should return `True`. Update the CA path to the file you downloaded. If XAMPP is installed elsewhere, substitute its actual paths. TiDB public connections require TLS; the MySQL commands below also ask the client to verify the server certificate. See [TiDB's TLS guidance](https://docs.pingcap.com/tidb/stable/enable-tls-between-clients-and-servers/).

## 4. Import the schema and starting content

Run these commands separately from the `portfolio` folder. First confirm `Test-Path '.\database\schema.sql'` returns `True`; if it returns `False`, use `Set-Location` to enter the extracted `portfolio` folder before importing. The MySQL client will prompt for the new password each time. Type it at the prompt; don't append it to `-p`.

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -h %PORTFOLIO_DB_HOST% -P %PORTFOLIO_DB_PORT% -u "%PORTFOLIO_DB_USER%" -p --ssl --ssl-ca="%PORTFOLIO_DB_SSL_CA%" --ssl-verify-server-cert --default-character-set=utf8mb4 developer_portfolio < database\schema.sql'
if ($LASTEXITCODE -ne 0) { throw 'Schema import failed; stop here and review the error.' }
```

Then import the seed data:

```powershell
cmd /c 'C:\xampp\mysql\bin\mysql.exe -h %PORTFOLIO_DB_HOST% -P %PORTFOLIO_DB_PORT% -u "%PORTFOLIO_DB_USER%" -p --ssl --ssl-ca="%PORTFOLIO_DB_SSL_CA%" --ssl-verify-server-cert --default-character-set=utf8mb4 developer_portfolio < database\seed.sql'
if ($LASTEXITCODE -ne 0) { throw 'Seed import failed; stop here and review the error.' }
```

No output and exit code `0` means the import succeeded. If the client says `unknown option --ssl-verify-server-cert`, check its version; use the TiDB connection flags shown in the TiDB **Connect** window for that client. Do not paste the password into the command as a workaround.

## 5. Import the portrait and project screenshots

The setup script reads the credentials from the PowerShell environment; they override a local `app/local.php` file if one exists. Run:

```powershell
& 'C:\xampp\php\php.exe' bin/setup.php
if ($LASTEXITCODE -ne 0) { throw 'Media import failed; review the PHP error.' }
```

It should report that seed media was imported. Then clear the password from this PowerShell session:

```powershell
$env:PORTFOLIO_DB_PASSWORD = $null
```

## 6. Verify the database

In TiDB's SQL Editor, run:

```sql
SELECT COUNT(*) AS settings_rows FROM developer_portfolio.site_settings;
SELECT name, published, cover_id
FROM developer_portfolio.projects
WHERE name IN ('Cashiko', 'SCC - Syllabus Management System');
```

`settings_rows` should be greater than zero. Both projects should appear with `published = 1` and a non-null `cover_id`.

In TiDB Cloud, confirm the cluster's public endpoint is enabled and review **Settings → Networking**. Starter/Essential clusters may already allow public connections by default. If you restricted the network, Vercel's outbound addresses may not be a single fixed IP; use an appropriate static-egress/network setup rather than opening the database broadly. See [TiDB firewall rules](https://docs.pingcap.com/tidbcloud/configure-serverless-firewall-rules-for-public-endpoints/?plan=starter).

## 7. Push the updated project to a private GitHub repository

On GitHub, create a **Private** repository named `portfolio`; leave the options to add a README, `.gitignore`, or license unchecked. In PowerShell, make sure you're in the updated project folder, then run:

```powershell
git init
git add .
git status --short
git commit -m "Prepare portfolio for Vercel"
git branch -M main
git remote add origin https://github.com/YOUR_GITHUB_NAME/portfolio.git
git push -u origin main
```

Replace `YOUR_GITHUB_NAME`. If `git init` reports that this is already a repository, skip it. If `origin` already exists, update it with `git remote set-url origin https://github.com/YOUR_GITHUB_NAME/portfolio.git` instead of adding a second remote. If Git requests identity, set it for this repository with `git config user.name "Your Name"` and `git config user.email "you@example.com"`, then retry the commit.

The `.gitignore` excludes `app/local.php` and `.env`. Before pushing, make sure `git status --short` doesn't list either file. The `.vercelignore` excludes SQL files and local setup scripts, while keeping the CMS and its management endpoint in the deployment.

## 8. Import the GitHub repository into Vercel

1. In Vercel, choose **Add New → Project**, then import the private `portfolio` GitHub repository.
2. If the repository root is the `portfolio` folder, leave **Root Directory** as `./`. If you pushed a parent folder containing `portfolio`, set **Root Directory** to `portfolio`.
3. Use the **Other** framework preset. Leave Build Command and Output Directory blank.
4. Add the eight environment variables below to both **Production** and **Preview**. Use the newly reset TiDB password and the exact username from the TiDB **Connect** window.

| Key | Value |
|---|---|
| `PORTFOLIO_DB_HOST` | `gateway01.ap-northeast-1.prod.aws.tidbcloud.com` |
| `PORTFOLIO_DB_PORT` | `4000` |
| `PORTFOLIO_DB_NAME` | `developer_portfolio` |
| `PORTFOLIO_DB_USER` | Full username shown by TiDB Connect, including the cluster prefix and `.root` |
| `PORTFOLIO_DB_PASSWORD` | New TiDB password you set after resetting it |
| `PORTFOLIO_DB_SSL` | `1` |
| `PORTFOLIO_APP_KEY` | Generate in the next command |
| `PORTFOLIO_CMS_PUBLIC` | `1` to show the CMS button and enable the no-sign-in CMS for every visitor |

Generate a fresh 64-character app key in PowerShell and paste its output into Vercel. This key is separate from your TiDB password:

```powershell
& 'C:\xampp\php\php.exe' -r "echo bin2hex(random_bytes(32));"
```

For this TiDB setup, don't add `PORTFOLIO_DB_SSL_CA` in Vercel; the runtime uses its system CA store. The local XAMPP setup uses the downloaded TiDB CA certificate path from step 3.

If the project is already deployed, add `PORTFOLIO_CMS_PUBLIC=1` under **Settings → Environment Variables** for Production (and Preview if you use it), save, then redeploy the latest commit. The CMS button appears after that deployment finishes.

Click **Deploy** and wait for the build and function deployment to finish. This project uses the `vercel-php@0.7.4` community runtime in `vercel.json`; Vercel lists PHP as a community runtime, not an official built-in runtime. [Vercel runtime documentation](https://vercel.com/docs/functions/runtimes).

## 9. Check the live deployment

Open the `*.vercel.app` address Vercel provides and check:

- The home page loads with its stylesheet and portrait.
- The Cashiko and SCC project cards show their screenshots.
- A project card opens its details page.
- The contact form submits. Its message should appear in the CMS inbox.
- The floating **CMS** button appears in the lower-right corner and `/cms/` opens the settings interface without a sign-in page.
- Save a harmless CMS setting and refresh the portfolio to confirm it updated.
- `/app/config.php` remains unavailable. The CMS is public when `PORTFOLIO_CMS_PUBLIC=1`; every visitor can change or delete portfolio content and read or delete contact messages.

## 10. Edit live content later from your computer

The local CMS can edit the same TiDB database, so its changes appear on Vercel after refresh. Copy the updated `portfolio` folder into `C:\xampp\htdocs\portfolio` and create `C:\xampp\htdocs\portfolio\app\local.php` with your new TiDB credentials:

```php
<?php
return [
    'host' => 'gateway01.ap-northeast-1.prod.aws.tidbcloud.com',
    'port' => '4000',
    'database' => 'developer_portfolio',
    'user' => 'YOUR_TIDB_USERNAME',
    'password' => 'YOUR_NEW_TIDB_PASSWORD',
    'ssl' => true,
    'ssl_ca' => 'C:\\Users\\NITRO 5\\Downloads\\tidb-ca.pem',
];
```

Replace the username and password placeholders. Keep `local.php` private; Git ignores it. Start **Apache** in XAMPP and open [http://localhost/portfolio/cms/](http://localhost/portfolio/cms/). The deployed CMS uses the same TiDB database when enabled. Remove `PORTFOLIO_CMS_PUBLIC` or set it to `0` in Vercel and redeploy to hide the button and block public CMS requests.

## Troubleshooting

- `ERROR 1101 ... TEXT ... can't have a default value`: use the updated ZIP's `database/schema.sql` and `database/seed.sql`, not the older reference copy.
- `table already exists`: if this is still the incomplete, empty setup, recreate the database using step 2, then import both files again. Don't drop a database with content you need.
- `Access denied`: verify the TiDB username and the newly reset password.
- `Missing user name prefix`: set `PORTFOLIO_DB_USER` to the full TiDB Connect username, including the cluster prefix and `.root` (for your screenshot: `3cP5uPmUVtyTZNw.root`). Do not use `root` alone or put a backslash before `.root`.
- TLS/certificate error: confirm the downloaded TiDB CA path exists and that `PORTFOLIO_DB_SSL` is `1`. Use the current TiDB Connect window's connection instructions.
- `Connection refused` or timeout: verify the public endpoint and the TiDB network rules.
- Vercel build or runtime error: open the project's **Logs** and preserve the full error text when asking for help. Don't change the runtime version unless the error specifically identifies it as unsupported.
- HTTP 500: check that the seven database/key Vercel variables are set in the deployment's environment, then redeploy and inspect **Logs**. The CMS toggle is the eighth variable and accepts `1` or `0`.
