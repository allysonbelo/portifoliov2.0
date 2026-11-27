# Guia Definitivo: Como Alterar a URL de Login do WordPress

Este guia prático ensina como alterar a URL padrão de login do WordPress (`/wp-login.php` e `/wp-admin`) para um slug personalizado (como `/terminal`, `/acesso`, `/portal` ou qualquer outro) em qualquer site WordPress.

---

## 🎯 Por que alterar a URL de login?

1. **Eliminação de 99% dos Ataques de Força Bruta:** Robôs maliciosos varrem a web tentando combinações de usuário e senha diretamente em `/wp-login.php`. Ao mover a porta de entrada para um slug desconhecido e retornar `404 Not Found` no endpoint original, os bots desistem imediatamente.
2. **Economia de Recursos do Servidor:** Cada tentativa de login bloqueada na raiz consome CPU e conexões de banco de dados do seu servidor.
3. **Branding e Profissionalismo:** O cliente ou usuário final acessa uma rota elegante como `seusite.com/terminal` ou `seusite.com/acesso`, sem a assinatura padrão do WordPress.

---

## 🛠️ Método 1: Código Puro via `mu-plugins` (Recomendado para Devs)

A forma mais limpa, robusta e imune a alterações acidentais de clientes é criar um **Must-Use Plugin (`mu-plugin`)**. Arquivos dentro de `wp-content/mu-plugins/` são executados automaticamente pelo WordPress, não podem ser desativados no painel por engano e não dependem do tema ativo.

### Passo a Passo:

1. Acesse o servidor e vá até a pasta `wp-content/`.
2. Se a pasta `mu-plugins` não existir, crie-a:
   ```bash
   mkdir -p wp-content/mu-plugins
   ```
3. Crie um arquivo chamado `custom-login-url.php` dentro de `wp-content/mu-plugins/`:

```php
<?php
/**
 * Plugin Name: Custom Login URL (Zero Plugins)
 * Description: Altera a URL de login do WordPress e bloqueia o acesso direto ao wp-login.php
 * Version: 1.0.0
 * Author: Allyson Belo
 */

if (!defined('ABSPATH')) {
    exit;
}

// -------------------------------------------------------------------------
// DEFINA AQUI O SEU SLUG DE LOGIN PERSONALIZADO
// -------------------------------------------------------------------------
define('ABC_CUSTOM_LOGIN_SLUG', 'terminal'); // Ex: 'terminal', 'acesso', 'portal'

/**
 * 1. Reescreve a URL gerada por wp_login_url() no ecossistema WordPress
 */
add_filter('login_url', function ($login_url, $redirect, $force_reauth) {
    $custom_url = home_url('/' . ABC_CUSTOM_LOGIN_SLUG);
    if (!empty($redirect)) {
        $custom_url = add_query_arg('redirect_to', urlencode($redirect), $custom_url);
    }
    return $custom_url;
}, 10, 3);

/**
 * 2. Intercepta requisições ao slug personalizado e renderiza o wp-login.php
 */
add_action('init', function () {
    $request_uri = untrailingslashit(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $expected_slug = '/' . ABC_CUSTOM_LOGIN_SLUG;

    if ($request_uri === $expected_slug) {
        // Carrega internamente o login sem mudar a URL visível
        status_header(200);
        require_once ABSPATH . 'wp-login.php';
        exit;
    }
});

/**
 * 3. Bloqueia o acesso direto a /wp-login.php para quem não está logado
 */
add_action('login_init', function () {
    $request_uri = untrailingslashit(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $is_direct_wp_login = (basename($_SERVER['SCRIPT_NAME']) === 'wp-login.php' && $request_uri !== '/' . ABC_CUSTOM_LOGIN_SLUG);

    // Permite ações de logout ou submissão POST legítima
    if ($is_direct_wp_login && $_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['action'])) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
        include get_query_template('404');
        exit;
    }
});
```

---

## ⚡ Método 2: Via Terminal & WP-CLI (Em 5 segundos)

Se o projeto já possui um plugin de administração ou segurança instalado, você pode alterar a URL diretamente pelo terminal sem abrir o painel.

### Cenário A: Com o plugin Admin Site Enhancements (ASE)
*(Configuração utilizada no projeto atual)*

Para ver o slug atual:
```bash
wp option get admin_site_enhancements
```

Para alterar para um novo slug (ex: `acesso`):
```bash
wp eval '
$opts = get_option("admin_site_enhancements");
$opts["change_login_url"] = true;
$opts["custom_login_slug"] = "acesso";
update_option("admin_site_enhancements", $opts);
flush_rewrite_rules();
echo "Novo slug de login: acesso\n";
'
```

### Cenário B: Com o plugin WPS Hide Login
Para alterar o slug via WP-CLI:
```bash
wp option update whl_page 'terminal'
```

---

## 🧩 Método 3: Via Plugins de Mercado (Interface Visual)

Se preferir fazer através do painel administrativo do WordPress:

### Opção 1: Admin Site Enhancements (ASE) — *Mais Completo*
1. Acesse o painel e vá em **Aprimoramentos (Enhancements)**.
2. Na seção **Log In / Out & Cadastro**, marque a caixa **Alterar URL de Login (Change Login URL)**.
3. No campo de texto, digite o novo slug (ex: `terminal`).
4. Clique em **Salvar Alterações** no rodapé.

### Opção 2: WPS Hide Login — *Super Leve e Focado*
1. Instale e ative o plugin gratuito **WPS Hide Login**.
2. Vá em **Configurações > Geral**.
3. No final da página, localize a seção **WPS Hide Login**.
4. Altere a **URL de Login** para o termo desejado (ex: `acesso`).
5. No campo **URL de redirecionamento**, defina para onde vai quem tentar acessar `/wp-login.php` (padrão é `404`).
6. Clique em **Salvar alterações**.

---

## 🚨 Plano de Resgate: O que fazer se você ficar trancado para fora?

Se por algum motivo você esquecer o slug ou houver incompatibilidade com o cache:

### 1. Descobrir o slug ativo via WP-CLI (SSH)
```bash
# Se usa ASE:
wp eval 'echo get_option("admin_site_enhancements")["custom_login_slug"] . "\n";'

# Se usa WPS Hide Login:
wp option get whl_page
```

### 2. Desativar a proteção temporariamente via FTP / SSH
* **Se usou o mu-plugin:** Renomeie `wp-content/mu-plugins/custom-login-url.php` para `custom-login-url.php.bak`.
* **Se usou plugin convencional:** Renomeie a pasta do plugin:
  ```bash
  mv wp-content/plugins/wps-hide-login wp-content/plugins/wps-hide-login.disabled
  ```
  O WordPress desativará a proteção automaticamente e o login voltará a responder em `/wp-login.php`.

---

## 💡 Dicas de Ouro & Boas Práticas

- **Nunca use um slug que já exista como página ou categoria:** Antes de escolher um termo como `contato`, `blog` ou `sobre`, certifique-se de que não existe nenhuma página cadastrada com esse mesmo slug no WordPress para evitar conflitos de rota.
- **Atenção ao Cache de Página:** Se o site utiliza **WP Rocket**, **LiteSpeed Cache** ou CDN (Cloudflare, Hostinger CDN), sempre limpe o cache imediatamente após alterar o slug:
  ```bash
  wp cache flush
  ```
