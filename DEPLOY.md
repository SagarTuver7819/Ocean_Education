# Ocean_Education — Git thi Live Server par Deploy

## 1. GitHub par New Repository banavo
1. https://github.com/new kholo
2. Name: `Ocean_Education` · Visibility: **Private** · README / .gitignore **add na karo** (project ma pehla thi che)
3. **Create repository** click karo

## 2. Local project ne GitHub par push karo (PowerShell)
```powershell
cd C:\xampp\htdocs\Ocean_Education
git remote add origin https://github.com/<your-username>/Ocean_Education.git
git push -u origin main
```
(Git pehli vaar puchhe to GitHub login / Personal Access Token aapo.)

Have pachhi koi pan change pachhi:
```powershell
git add .
git commit -m "change details"
git push
```

## 3. Live server par Database banavo (cPanel)
1. cPanel → **MySQL® Databases** → navo database banavo (e.g. `oceanhub_education`)
2. Navo user banavo, strong password rakho, user ne database ma **ALL PRIVILEGES** aapo
3. cPanel → **phpMyAdmin** → e database select karo → **Import** → `database/ocean_education.sql` upload karo → Go
   - Aa file ma badha tables + default data + admin user (admin / admin123) che
   - Biji rite: `config.local.php` banavya pachhi browser ma `https://your-domain/setup.php` ek vaar kholo (khali database hoy to j chale)

## 4. Server par Code lavo (Git through)
### Option A — cPanel "Git™ Version Control"
1. cPanel → **Git™ Version Control** → **Create**
2. Clone URL: `https://github.com/<your-username>/Ocean_Education.git`
   (private repo mate: `https://<username>:<token>@github.com/<username>/Ocean_Education.git` ke deploy key)
3. Repository Path: e.g. `/home/<cpaneluser>/public_html/education` (ke subdomain no folder)
4. Have update mate: Git Version Control → **Manage** → **Pull or Deploy** → **Update from Remote**

### Option B — SSH (VPS / cPanel Terminal)
```bash
cd /home/<cpaneluser>/public_html
git clone https://github.com/<your-username>/Ocean_Education.git education
# have pachhi update mate:
cd /home/<cpaneluser>/public_html/education && git pull origin main
```

## 5. Live config banavo (git ma nathi jatu — ek j vaar)
Server par project folder ma `config.local.example.php` ne copy kari ne `config.local.php` naam aapo, ane live DB details bharo:
```php
<?php
return [
    'DB_HOST' => 'localhost',
    'DB_USER' => 'oceanhub_eduuser',
    'DB_PASS' => 'your-strong-password',
    'DB_NAME' => 'oceanhub_education',
    'APP_DEBUG' => false,
];
```
`git pull` aa file ne kyarey overwrite nahi kare.

## 6. Permissions
- `uploads/` folder writable hovo joie (cPanel File Manager → Permissions → **755**; kaam na kare to 775)

## 7. Check list (live pachhi)
- [ ] `https://your-domain/login.php` khule che
- [ ] admin / admin123 thi login → **turant Change Password** karo
- [ ] Company Profile ma logo, address, phone bharo
- [ ] `https://your-domain/config.local.php` ane `/database/` → **403 Forbidden** aave (security barabar che)
- [ ] SSL (https) cPanel → SSL/TLS Status → AutoSSL chalu karo

## Notes
- PHP 8.0+ joie (8.1 / 8.2 recommended), extensions: `mysqli`, `fileinfo`
- Server Apache hoy (cPanel) to `.htaccess` security aape aap chale che. Nginx hoy to `includes/`, `database/`, `config.local.php` no access block karvo
- Upload karela logo/photo (`uploads/`) git ma nathi jata — server par j rahe che. Backup mate cPanel Backup vapro
