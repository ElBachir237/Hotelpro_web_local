# Guide de packaging MonHotel-Setup.exe

## 1) Préparer `app.zip` (application Laravel)

1. Depuis ton projet Laravel, nettoie les fichiers inutiles pour la distribution :
   - exclure `.git`, `node_modules`, `vendor` si tu reconstruis ensuite, logs temporaires.
2. Génère un dossier de release avec les fichiers nécessaires :
   - `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `artisan`, `composer.json`, `composer.lock`, `.env.example`.
3. Crée l’archive `app.zip` contenant l’application (racine Laravel directement dans le zip).
4. Copie `app.zip` dans `MonHotel-Setup/assets/app.zip`.

Exemple PowerShell :

```powershell
$src = "C:\chemin\vers\release-laravel"
$zip = "C:\chemin\vers\MonHotel-Setup\assets\app.zip"
if (Test-Path $zip) { Remove-Item $zip -Force }
Compress-Archive -Path (Join-Path $src "*") -DestinationPath $zip -CompressionLevel Optimal
```

## 2) Préparer les assets installateur

- Copier l’installateur Laragon dans : `MonHotel-Setup/assets/laragon-wamp.exe`
- Copier un logo bitmap dans : `MonHotel-Setup/assets/logo.bmp`
- Optionnel : ajouter une icône `MonHotel-Setup/assets/setup.ico`

## 3) Compiler `setup.iss` en `MonHotel-Setup.exe`

1. Installer Inno Setup (version 6+).
2. Ouvrir `MonHotel-Setup/setup.iss` dans Inno Setup Compiler.
3. Cliquer **Build > Compile**.
4. Le binaire est généré dans le dossier défini par `OutputDir` :
   - `MonHotel-Setup/MonHotel-Setup.exe`

Compilation en ligne de commande :

```powershell
"C:\Program Files (x86)\Inno Setup 6\ISCC.exe" "C:\chemin\vers\MonHotel-Setup\setup.iss"
```

## 4) Tester avant distribution

Tester sur une VM Windows 10/11 propre :

1. Double-clic `MonHotel-Setup.exe`
2. Suivant -> infos hôtel -> Installer
3. Vérifier fin d’installation avec URL : `http://IP` ou `http://IP:8080`
4. Tester accès depuis un autre appareil du réseau local
5. Vérifier les logs :
   - `C:\HotelApp\install.log`
   - `C:\HotelApp\uninstall.log`
6. Vérifier la présence de :
   - `C:\laragon\www\hotel\INSTALLATION.txt`
   - Virtualhost `monhotel.conf`
   - Règle pare-feu `Hotel App`
   - Entrée `hotel.local` dans `hosts`

## 5) Checklist finale de livraison

- `MonHotel-Setup.exe` compilé sans erreur
- `assets/app.zip` validé (contient `.env.example`)
- `assets/laragon-wamp.exe` présent
- Installation testée en **admin** sur machine propre
- Désinstallation testée (avec et sans conservation des données)
- Port 80 occupé testé (fallback 8080 validé)
- Migration/seed testés sur base vide
- URL finale atteignable depuis le réseau local
- Logs lisibles et messages d’erreur en français

