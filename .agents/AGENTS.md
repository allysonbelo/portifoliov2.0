# Custom Rules for Theme ABC Tech

## Deploy to Production via FTP
Whenever the user requests an update or deploy to production, run the FTP sync script to upload all theme files from local `c:\Users\allys\Local Sites\theme-fabric\app\public\wp-content\themes\abc-theme` to `/wp-content/themes/abc-theme` on the FTP server:
- **FTP Host:** `ftp.allysonbelo.com`
- **FTP User:** `u310101812.antigravity`
- **FTP Port:** `21`
- **FTP Password:** `qXf/86.9JP{v'qHi`
- **Target Path:** `/wp-content/themes/abc-theme`

## SSH & WP-CLI Access (Hostinger)
The SSH connection is configured in `~/.ssh/config` with the aliases `treino-prod` and `allysonbelo-prod`:
- **SSH Host:** `147.93.64.110` (Port `65002`)
- **SSH User:** `u310101812`
- **SSH Key:** `~/.ssh/id_ed25519`
- **Treino Subdomain Path:** `/home/u310101812/domains/allysonbelo.com/public_html/treino`
- **WP-CLI Path flag:** `--path=/home/u310101812/domains/allysonbelo.com/public_html/treino`
- **Treino Theme Path:** `.../wp-content/themes/treino-app`

