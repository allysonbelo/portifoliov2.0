<?php
/**
 * Módulo: Menu Administrativo & Painel de Instruções (SaaS Documentation & Diagnostics)
 * 
 * Registra a página do plugin no painel do WordPress com documentação interativa,
 * boas práticas, o que fazer, o que evitar e diagnóstico do sistema.
 */

if (!defined('ABSPATH')) {
    exit;
}

class ACF_Live_Drawer_Admin_Menu
{
    private static $instance = null;

    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct()
    {
        add_action('admin_menu', array($this, 'register_admin_menu'));
    }

    public function register_admin_menu()
    {
        // Ícone SVG moderno em Indigo (#6366F1)
        $icon_svg = 'data:image/svg+xml;base64,' . base64_encode('
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#818CF8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                <line x1="14" y1="3" x2="14" y2="21"/>
                <line x1="6" y1="8" x2="10" y2="8"/>
                <line x1="6" y1="12" x2="10" y2="12"/>
                <line x1="6" y1="16" x2="9" y2="16"/>
            </svg>
        ');

        add_menu_page(
            __('ACF Live Drawer — Guia & Boas Práticas', 'acf-live-drawer'),
            __('ACF Live Drawer', 'acf-live-drawer'),
            'edit_posts',
            'acf-live-drawer',
            array($this, 'render_admin_page'),
            $icon_svg,
            81
        );

        add_submenu_page(
            'acf-live-drawer',
            __('Guia & Boas Práticas', 'acf-live-drawer'),
            __('Guia & Boas Práticas', 'acf-live-drawer'),
            'edit_posts',
            'acf-live-drawer',
            array($this, 'render_admin_page')
        );

        add_submenu_page(
            'acf-live-drawer',
            __('Sobre o Desenvolvedor', 'acf-live-drawer'),
            __('Sobre o Desenvolvedor', 'acf-live-drawer'),
            'edit_posts',
            'acf-live-drawer-about',
            array($this, 'render_about_page')
        );
    }

    public function render_about_page()
    {
        $_GET['tab'] = 'about';
        $this->render_admin_page();
    }

    public function render_admin_page()
    {
        if (!current_user_can('edit_posts')) {
            wp_die(__('Você não tem permissão para acessar esta página.', 'acf-live-drawer'));
        }

        $active_tab = isset($_GET['tab']) && $_GET['tab'] === 'about' ? 'about' : 'guide';

        $acf_active = function_exists('acf') || class_exists('ACF');
        $acf_version = defined('ACF_VERSION') ? ACF_VERSION : ($acf_active ? __('Ativo', 'acf-live-drawer') : __('Não instalado', 'acf-live-drawer'));
        $acf_pro = defined('ACF_PRO') && ACF_PRO;
        $total_groups = 0;
        if ($acf_active && function_exists('acf_get_field_groups')) {
            $groups = acf_get_field_groups();
            $total_groups = is_array($groups) ? count($groups) : 0;
        }

        $current_theme = wp_get_theme();
        ?>
        <div class="wrap acf-ld-admin-container">
            <!-- 1. Header do Produto -->
            <header class="acf-ld-hero">
                <div class="acf-ld-hero-badge">
                    <span class="acf-ld-pulse-dot"></span>
                    <span>ACF Live Drawer v<?php echo esc_html(ACF_LIVE_DRAWER_VERSION); ?></span>
                </div>
                <h1 class="acf-ld-title">
                    <?php esc_html_e('Edição Visual & Split-Screen para WordPress & ACF', 'acf-live-drawer'); ?>
                </h1>
                <p class="acf-ld-subtitle">
                    <?php esc_html_e('Guia oficial, padrões de arquitetura recomendados, regras de integração e diagnósticos do sistema.', 'acf-live-drawer'); ?>
                </p>

                <!-- Status Pills -->
                <div class="acf-ld-status-row">
                    <div class="acf-ld-status-card <?php echo $acf_active ? 'is-success' : 'is-error'; ?>">
                        <div class="acf-ld-status-label"><?php esc_html_e('Status do ACF', 'acf-live-drawer'); ?></div>
                        <div class="acf-ld-status-value">
                            <?php if ($acf_active): ?>
                                <strong><?php echo $acf_pro ? 'ACF Pro' : 'ACF Free'; ?></strong> (v<?php echo esc_html($acf_version); ?>)
                            <?php else: ?>
                                <strong><?php esc_html_e('Inativo / Não detectado', 'acf-live-drawer'); ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="acf-ld-status-card is-success">
                        <div class="acf-ld-status-label"><?php esc_html_e('Grupos de Campos', 'acf-live-drawer'); ?></div>
                        <div class="acf-ld-status-value">
                            <strong><?php echo intval($total_groups); ?></strong> <?php esc_html_e('grupos registrados', 'acf-live-drawer'); ?>
                        </div>
                    </div>

                    <div class="acf-ld-status-card">
                        <div class="acf-ld-status-label"><?php esc_html_e('Tema Ativo', 'acf-live-drawer'); ?></div>
                        <div class="acf-ld-status-value">
                            <strong><?php echo esc_html($current_theme->get('Name')); ?></strong>
                        </div>
                    </div>

                    <div class="acf-ld-status-card">
                        <div class="acf-ld-status-label"><?php esc_html_e('Atalho Rápido', 'acf-live-drawer'); ?></div>
                        <div class="acf-ld-status-value">
                            <kbd>Alt + E</kbd> <?php esc_html_e('no frontend', 'acf-live-drawer'); ?>
                        </div>
                    </div>
                </div>
            </header>

            <!-- 2. Navegação por Abas (SaaS Segmented Tabs) -->
            <nav class="acf-ld-tabs-bar" role="tablist">
                <a href="<?php echo esc_url(admin_url('admin.php?page=acf-live-drawer&tab=guide')); ?>" class="acf-ld-tab-btn <?php echo $active_tab === 'guide' ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo $active_tab === 'guide' ? 'true' : 'false'; ?>">
                    <span class="acf-ld-tab-icon">📖</span>
                    <span><?php esc_html_e('Guia & Boas Práticas', 'acf-live-drawer'); ?></span>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=acf-live-drawer&tab=about')); ?>" class="acf-ld-tab-btn <?php echo $active_tab === 'about' ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo $active_tab === 'about' ? 'true' : 'false'; ?>">
                    <span class="acf-ld-tab-icon">👨‍💻</span>
                    <span><?php esc_html_e('Sobre o Desenvolvedor', 'acf-live-drawer'); ?></span>
                </a>
            </nav>

            <?php if ($active_tab === 'about') : ?>
                <?php $this->render_about_tab(); ?>
            <?php else : ?>
            <!-- 3. Grid de Conteúdo Principal (Guia) -->
            <div class="acf-ld-grid">

                <!-- Coluna Esquerda: Como Funciona & Boas Práticas -->
                <div class="acf-ld-col-main">

                    <!-- Card: Como Usar -->
                    <section class="acf-ld-card">
                        <div class="acf-ld-card-header">
                            <span class="acf-ld-step-num">01</span>
                            <h2><?php esc_html_e('Como Usar no Frontend', 'acf-live-drawer'); ?></h2>
                        </div>
                        <div class="acf-ld-card-body">
                            <div class="acf-ld-steps">
                                <div class="acf-ld-step-item">
                                    <div class="acf-ld-step-bullet">1</div>
                                    <div class="acf-ld-step-content">
                                        <h4><?php esc_html_e('Abra qualquer página do site logado como Admin ou Editor', 'acf-live-drawer'); ?></h4>
                                        <p><?php esc_html_e('Na barra de topo do WordPress, você verá o indicador "Modo Edição: ON". Use o atalho Alt + E para exibir ou ocultar os botões de edição a qualquer momento.', 'acf-live-drawer'); ?></p>
                                    </div>
                                </div>

                                <div class="acf-ld-step-item">
                                    <div class="acf-ld-step-bullet">2</div>
                                    <div class="acf-ld-step-content">
                                        <h4><?php esc_html_e('Clique no botão de editar da seção ou no menu superior', 'acf-live-drawer'); ?></h4>
                                        <p><?php esc_html_e('A gaveta lateral desliza à direita em Split-Screen, empurrando a página de forma fluida sem cobrir seu conteúdo.', 'acf-live-drawer'); ?></p>
                                    </div>
                                </div>

                                <div class="acf-ld-step-item">
                                    <div class="acf-ld-step-bullet">3</div>
                                    <div class="acf-ld-step-content">
                                        <h4><?php esc_html_e('Edição ao Vivo com Âncora e Destaque Inteligente', 'acf-live-drawer'); ?></h4>
                                        <p><?php esc_html_e('Ao clicar em qualquer campo no formulário ou começar a digitar, o site rola suavemente até o elemento correspondente e envolve o campo com uma moldura de inspeção DevTools.', 'acf-live-drawer'); ?></p>
                                    </div>
                                </div>

                                <div class="acf-ld-step-item">
                                    <div class="acf-ld-step-bullet">4</div>
                                    <div class="acf-ld-step-content">
                                        <h4><?php esc_html_e('Salve sem recarregar a página', 'acf-live-drawer'); ?></h4>
                                        <p><?php esc_html_e('Clique no botão "Salvar" no topo da gaveta. O plugin envia os dados via Ajax nativo do ACF e notifica a conclusão instantaneamente.', 'acf-live-drawer'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Card: O Que PODE / Boas Práticas -->
                    <section class="acf-ld-card is-highlight-card">
                        <div class="acf-ld-card-header">
                            <span class="acf-ld-badge-check">✓</span>
                            <h2><?php esc_html_e('O Que PODE & Boas Práticas Recomendadas', 'acf-live-drawer'); ?></h2>
                        </div>
                        <div class="acf-ld-card-body">
                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title">
                                    <span class="acf-ld-icon-check">✓</span>
                                    <?php esc_html_e('Regra de Ouro: Tenha uma Fonte Única da Verdade', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('Se uma seção é modular e editada via ACF (ex: Hero, Métricas, Sobre), todos os textos dessa seção devem pertencer ao respectivo campo ACF, evitando conflitos com o editor nativo the_content().', 'acf-live-drawer'); ?></p>
                                
                                <div class="acf-ld-code-snippet">
                                    <div class="acf-ld-code-label"><?php esc_html_e('Exemplo no tema (PHP):', 'acf-live-drawer'); ?></div>
                                    <pre><code>&lt;div class="about-bio" &lt;?php acf_field_attr('about_bio'); ?&gt;&gt;
    &lt;?php echo wp_kses_post(wpautop($hero_bio ?: get_the_content())); ?&gt;
&lt;/div&gt;</code></pre>
                                </div>
                            </div>

                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title">
                                    <span class="acf-ld-icon-check">✓</span>
                                    <?php esc_html_e('Use os Helpers Globais do Plugin no seu Tema', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('O plugin fornece funções utilitárias que podem ser usadas em qualquer tema com segurança:', 'acf-live-drawer'); ?></p>
                                <ul class="acf-ld-list">
                                    <li>
                                        <code>acf_live_drawer_button('group_key_ou_field_name')</code>: 
                                        <?php esc_html_e('Imprime o botão de edição inline flutuante na seção.', 'acf-live-drawer'); ?>
                                    </li>
                                    <li>
                                        <code>acf_field_attr('field_name')</code>: 
                                        <?php esc_html_e('Insere o atributo data-acf-field="field_name" na tag HTML.', 'acf-live-drawer'); ?>
                                    </li>
                                </ul>
                            </div>

                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title">
                                    <span class="acf-ld-icon-check">✓</span>
                                    <?php esc_html_e('Flexibilidade Total de Estrutura (Grupos, Abas ou Campos)', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('O plugin se adapta automaticamente à arquitetura do seu tema ou site:', 'acf-live-drawer'); ?></p>
                                <ul class="acf-ld-list">
                                    <li><strong><?php esc_html_e('Múltiplos Grupos Modulares:', 'acf-live-drawer'); ?></strong> <?php esc_html_e('Passe a chave do grupo da seção (ex: acf_live_drawer_button("group_hero")) para abrir apenas aquela seção isolada.', 'acf-live-drawer'); ?></li>
                                    <li><strong><?php esc_html_e('Grupo Único da Página:', 'acf-live-drawer'); ?></strong> <?php esc_html_e('Se todos os campos da página estiverem num único grupo (com ou sem Abas/Tabs/Accordions), o plugin renderiza tudo com suporte completo à navegação.', 'acf-live-drawer'); ?></li>
                                    <li><strong><?php esc_html_e('Campo Específico:', 'acf-live-drawer'); ?></strong> <?php esc_html_e('Passe o nome de um campo (ex: acf_live_drawer_button("hero_title")). O plugin detecta o grupo pai, abre e rola até aquele campo dando foco automático.', 'acf-live-drawer'); ?></li>
                                    <li><strong><?php esc_html_e('Sem Parâmetro:', 'acf-live-drawer'); ?></strong> <?php esc_html_e('Chame acf_live_drawer_button() sem parâmetros ou use o menu da barra de administração para exibir todos os campos configurados para a página.', 'acf-live-drawer'); ?></li>
                                </ul>
                            </div>

                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title">
                                    <span class="acf-ld-icon-check">✓</span>
                                    <?php esc_html_e('Compatível com Rich Text (TinyMCE) e Imagens', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('Campos do tipo WYSIWYG/Visual carregam com a barra de ferramentas completa do WordPress e atualizam a formatação HTML em tempo real no site.', 'acf-live-drawer'); ?></p>
                            </div>
                        </div>
                    </section>

                    <!-- Card: O Que NÃO Pode / O Que Evitar -->
                    <section class="acf-ld-card is-danger-card">
                        <div class="acf-ld-card-header">
                            <span class="acf-ld-badge-cross">✕</span>
                            <h2><?php esc_html_e('O Que NÃO Fazer / O Que Evitar', 'acf-live-drawer'); ?></h2>
                        </div>
                        <div class="acf-ld-card-body">
                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title is-danger">
                                    <span class="acf-ld-icon-cross">✕</span>
                                    <?php esc_html_e('NÃO misture the_content() com campo ACF concorrente', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('Evite renderizar the_content() na tela enquanto atribui data-acf-field="outro_campo". Isso cria duplicidade: o usuário edita no Gutenberg achando que vai mudar a página, ou edita no ACF e vê dados divergentes.', 'acf-live-drawer'); ?></p>
                            </div>

                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title is-danger">
                                    <span class="acf-ld-icon-cross">✕</span>
                                    <?php esc_html_e('NÃO desative a barra de administração do WordPress no frontend', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('O plugin utiliza a Admin Bar para fornecer o alternador de Modo Edição e a lista rápida de seções da página. Usuários deslogados ou visitantes comuns nunca verão botões ou estilos do plugin.', 'acf-live-drawer'); ?></p>
                            </div>

                            <div class="acf-ld-practice-item">
                                <h3 class="acf-ld-practice-title is-danger">
                                    <span class="acf-ld-icon-cross">✕</span>
                                    <?php esc_html_e('NÃO use IDs duplicados para campos distintos', 'acf-live-drawer'); ?>
                                </h3>
                                <p><?php esc_html_e('Se dois elementos na mesma página representarem campos diferentes, evite repetir a mesma classe ou ID para que a âncora e o live preview possam localizar o alvo correto com precisão milimétrica.', 'acf-live-drawer'); ?></p>
                            </div>
                        </div>
                    </section>

                </div>

                <!-- Coluna Direita: Atalhos, Recursos & Informações -->
                <div class="acf-ld-col-side">

                    <!-- Card de Atalhos de Teclado -->
                    <div class="acf-ld-side-card">
                        <h3><?php esc_html_e('Atalhos de Teclado', 'acf-live-drawer'); ?></h3>
                        <div class="acf-ld-shortcut-row">
                            <kbd>Alt + E</kbd>
                            <span><?php esc_html_e('Alternar Modo Edição no site', 'acf-live-drawer'); ?></span>
                        </div>
                        <div class="acf-ld-shortcut-row">
                            <kbd>Esc</kbd>
                            <span><?php esc_html_e('Fechar gaveta lateral (Drawer)', 'acf-live-drawer'); ?></span>
                        </div>
                        <div class="acf-ld-shortcut-row">
                            <kbd><?php esc_html_e('Alt + Clique', 'acf-live-drawer'); ?></kbd>
                            <span><?php esc_html_e('Em qualquer campo na página para editar direto', 'acf-live-drawer'); ?></span>
                        </div>
                        <div class="acf-ld-shortcut-row">
                            <kbd><?php esc_html_e('2x Clique', 'acf-live-drawer'); ?></kbd>
                            <span><?php esc_html_e('No divisor para redefinir para 40%', 'acf-live-drawer'); ?></span>
                        </div>
                    </div>

                    <!-- Card de Campos Suportados -->
                    <div class="acf-ld-side-card">
                        <h3><?php esc_html_e('Tipos de Campos Suportados', 'acf-live-drawer'); ?></h3>
                        <div class="acf-ld-field-tags">
                            <span class="acf-ld-tag"><?php esc_html_e('Texto / Textarea', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Rich Text (WYSIWYG)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Imagens & Galerias', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Links & Arquivos (PDF)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Select & Rádio', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Verdadeiro / Falso', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Abas (Tabs)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Acordeões (Accordions)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Grupos de Campos', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Repeaters (ACF Pro)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Flexible Content (ACF Pro)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Options Pages (ACF Pro)', 'acf-live-drawer'); ?></span>
                            <span class="acf-ld-tag"><?php esc_html_e('Color & Date Picker', 'acf-live-drawer'); ?></span>
                        </div>
                    </div>

                    <!-- Card de Dica de Usabilidade -->
                    <div class="acf-ld-side-card is-tip">
                        <h4>💡 <?php esc_html_e('Dica para Desenvolvedores', 'acf-live-drawer'); ?></h4>
                        <p><?php esc_html_e('O plugin não injeta bibliotecas pesadas (React, Vue, jQuery UI extra) no frontend do seu site. Todo o motor visual é executado em Vanilla CSS e JS nativo ultraleve, preservando 100% dos seus índices no Core Web Vitals.', 'acf-live-drawer'); ?></p>
                    </div>

                    <!-- Card de Ação Rápida -->
                    <div class="acf-ld-side-card">
                        <h3><?php esc_html_e('Acesso Rápido', 'acf-live-drawer'); ?></h3>
                        <p><?php esc_html_e('Visite o frontend do seu site para testar a gaveta ao vivo.', 'acf-live-drawer'); ?></p>
                        <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" class="button button-primary acf-ld-btn-cta">
                            <?php esc_html_e('Ir para o Site com Modo Edição ↗', 'acf-live-drawer'); ?>
                        </a>
                    </div>

                </div>

            </div>
            <?php endif; ?>
        </div>

        <!-- Estilos Dedicados do Painel Administrativo -->
        <style>
            .acf-ld-admin-container {
                max-width: 1240px;
                margin: 25px auto 40px 10px;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                color: #0F172A;
            }

            .acf-ld-hero {
                background: linear-gradient(135deg, #0F172A 0%, #1E1B4B 100%);
                color: #FFFFFF;
                padding: 36px 36px 30px;
                border-radius: 14px;
                margin-bottom: 28px;
                box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.3), 0 8px 10px -6px rgba(15, 23, 42, 0.2);
            }

            .acf-ld-hero-badge {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                background: rgba(99, 102, 241, 0.2);
                border: 1px solid rgba(99, 102, 241, 0.4);
                color: #C7D2FE;
                font-size: 11px;
                font-weight: 700;
                padding: 4px 12px;
                border-radius: 20px;
                margin-bottom: 14px;
                letter-spacing: 0.5px;
                text-transform: uppercase;
            }

            .acf-ld-pulse-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #10B981;
                box-shadow: 0 0 8px #10B981;
            }

            .acf-ld-title {
                font-size: 26px;
                font-weight: 800;
                color: #FFFFFF;
                margin: 0 0 10px;
                letter-spacing: -0.5px;
                line-height: 1.25;
            }

            .acf-ld-subtitle {
                font-size: 14px;
                color: #94A3B8;
                margin: 0 0 24px;
                max-width: 780px;
                line-height: 1.5;
            }

            .acf-ld-status-row {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 14px;
                margin-top: 10px;
            }

            .acf-ld-status-card {
                background: rgba(255, 255, 255, 0.06);
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 8px;
                padding: 12px 16px;
            }

            .acf-ld-status-card.is-success {
                border-left: 3px solid #10B981;
            }

            .acf-ld-status-card.is-error {
                border-left: 3px solid #EF4444;
            }

            .acf-ld-status-label {
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #94A3B8;
                margin-bottom: 4px;
                font-weight: 600;
            }

            .acf-ld-status-value {
                font-size: 13px;
                color: #F8FAFC;
            }

            .acf-ld-status-value kbd,
            .acf-ld-shortcut-row kbd {
                background: #1E293B;
                border: 1px solid #334155;
                color: #A5B4FC;
                padding: 2px 7px;
                border-radius: 4px;
                font-size: 11px;
                font-family: monospace;
                font-weight: 600;
            }

            /* Grid Layout */
            .acf-ld-grid {
                display: grid;
                grid-template-columns: 1fr 340px;
                gap: 24px;
                align-items: start;
            }

            @media screen and (max-width: 1024px) {
                .acf-ld-grid {
                    grid-template-columns: 1fr;
                }
            }

            .acf-ld-card {
                background: #FFFFFF;
                border: 1px solid #E2E8F0;
                border-radius: 12px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
                margin-bottom: 24px;
                overflow: hidden;
            }

            .acf-ld-card-header {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 18px 22px;
                border-bottom: 1px solid #F1F5F9;
                background: #F8FAFC;
            }

            .acf-ld-card-header h2 {
                font-size: 16px;
                font-weight: 700;
                margin: 0;
                color: #0F172A;
            }

            .acf-ld-step-num {
                background: #6366F1;
                color: #FFFFFF;
                font-size: 11px;
                font-weight: 800;
                padding: 3px 8px;
                border-radius: 6px;
            }

            .acf-ld-badge-check {
                background: #10B981;
                color: #FFFFFF;
                width: 22px;
                height: 22px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                font-size: 12px;
                font-weight: 900;
            }

            .acf-ld-badge-cross {
                background: #EF4444;
                color: #FFFFFF;
                width: 22px;
                height: 22px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                font-size: 12px;
                font-weight: 900;
            }

            .acf-ld-card-body {
                padding: 22px;
            }

            /* Passos */
            .acf-ld-steps {
                display: flex;
                flex-direction: column;
                gap: 18px;
            }

            .acf-ld-step-item {
                display: flex;
                gap: 14px;
                align-items: flex-start;
            }

            .acf-ld-step-bullet {
                width: 26px;
                height: 26px;
                border-radius: 50%;
                background: #EEF2FF;
                color: #4F46E5;
                font-weight: 700;
                font-size: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .acf-ld-step-content h4 {
                margin: 0 0 4px;
                font-size: 14px;
                font-weight: 700;
                color: #1E293B;
            }

            .acf-ld-step-content p {
                margin: 0;
                font-size: 13px;
                color: #64748B;
                line-height: 1.5;
            }

            /* Práticas */
            .acf-ld-practice-item {
                margin-bottom: 20px;
                padding-bottom: 18px;
                border-bottom: 1px solid #F1F5F9;
            }

            .acf-ld-practice-item:last-child {
                margin-bottom: 0;
                padding-bottom: 0;
                border-bottom: none;
            }

            .acf-ld-practice-title {
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 14px;
                font-weight: 700;
                color: #0F172A;
                margin: 0 0 6px;
            }

            .acf-ld-practice-title.is-danger {
                color: #DC2626;
            }

            .acf-ld-icon-check {
                color: #10B981;
                font-weight: 900;
            }

            .acf-ld-icon-cross {
                color: #EF4444;
                font-weight: 900;
            }

            .acf-ld-practice-item p {
                margin: 0 0 10px;
                font-size: 13px;
                color: #475569;
                line-height: 1.5;
            }

            .acf-ld-list {
                margin: 6px 0 0 18px;
                font-size: 13px;
                color: #475569;
                line-height: 1.6;
            }

            .acf-ld-code-snippet {
                background: #0F172A;
                border-radius: 8px;
                padding: 12px 16px;
                margin-top: 10px;
                overflow-x: auto;
            }

            .acf-ld-code-label {
                font-size: 11px;
                color: #818CF8;
                font-weight: 600;
                text-transform: uppercase;
                margin-bottom: 6px;
                letter-spacing: 0.5px;
            }

            .acf-ld-code-snippet pre {
                margin: 0;
                padding: 0;
            }

            .acf-ld-code-snippet code {
                color: #E2E8F0;
                background: transparent;
                font-size: 12px;
                font-family: Consolas, Monaco, "Courier New", monospace;
                padding: 0;
            }

            /* Coluna Lateral */
            .acf-ld-side-card {
                background: #FFFFFF;
                border: 1px solid #E2E8F0;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            }

            .acf-ld-side-card h3 {
                font-size: 14px;
                font-weight: 700;
                margin: 0 0 14px;
                color: #0F172A;
            }

            .acf-ld-side-card.is-tip {
                background: #F8FAFC;
                border-left: 3px solid #6366F1;
            }

            .acf-ld-side-card.is-tip h4 {
                margin: 0 0 8px;
                font-size: 13px;
                font-weight: 700;
                color: #1E293B;
            }

            .acf-ld-side-card.is-tip p {
                margin: 0;
                font-size: 12px;
                color: #64748B;
                line-height: 1.5;
            }

            .acf-ld-shortcut-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 8px 0;
                border-bottom: 1px solid #F1F5F9;
                font-size: 12px;
                color: #475569;
            }

            .acf-ld-shortcut-row:last-child {
                border-bottom: none;
            }

            .acf-ld-field-tags {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
            }

            .acf-ld-tag {
                background: #F1F5F9;
                color: #334155;
                border-radius: 4px;
                padding: 3px 8px;
                font-size: 11px;
                font-weight: 500;
            }

            .acf-ld-btn-cta {
                width: 100% !important;
                height: 38px !important;
                line-height: 36px !important;
                text-align: center !important;
                background: #6366F1 !important;
                border-color: #6366F1 !important;
                font-weight: 600 !important;
                border-radius: 6px !important;
                box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3) !important;
            }

            .acf-ld-btn-cta:hover {
                background: #4F46E5 !important;
                border-color: #4F46E5 !important;
            }

            /* 3. Navegação por Abas (SaaS Segmented Tabs) */
            .acf-ld-tabs-bar {
                display: flex;
                gap: 8px;
                margin-bottom: 24px;
                border-bottom: 1px solid #E2E8F0;
                padding-bottom: 0;
            }

            .acf-ld-tab-btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 10px 18px;
                font-size: 13px;
                font-weight: 600;
                color: #64748B;
                text-decoration: none;
                border-bottom: 2px solid transparent;
                transition: all 0.15s ease;
                border-radius: 6px 6px 0 0;
            }

            .acf-ld-tab-btn:hover {
                color: #4F46E5;
                background: #F8FAFC;
            }

            .acf-ld-tab-btn.is-active {
                color: #4F46E5;
                border-bottom-color: #6366F1;
                background: #FFFFFF;
            }

            /* 4. Estilos da Aba Sobre o Desenvolvedor */
            .acf-ld-author-card {
                padding: 28px;
                margin-bottom: 24px;
            }

            .acf-ld-author-header {
                display: flex;
                align-items: center;
                gap: 24px;
                padding-bottom: 22px;
                border-bottom: 1px solid #F1F5F9;
                margin-bottom: 20px;
            }

            .acf-ld-author-avatar-wrap {
                position: relative;
                width: 88px;
                height: 88px;
                flex-shrink: 0;
            }

            .acf-ld-author-avatar {
                width: 100%;
                height: 100%;
                border-radius: 50%;
                object-fit: cover;
                box-shadow: 0 0 0 3px #6366F1, 0 8px 20px rgba(99, 102, 241, 0.25);
                background: #0F172A;
            }

            .acf-ld-avatar-badge {
                position: absolute;
                bottom: -2px;
                right: -2px;
                width: 24px;
                height: 24px;
                border-radius: 50%;
                background: #6366F1;
                color: #FFFFFF;
                font-size: 13px;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 2px solid #FFFFFF;
            }

            .acf-ld-author-meta {
                flex: 1;
            }

            .acf-ld-author-pills {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 8px;
            }

            .acf-ld-badge-role {
                background: #EEF2FF;
                color: #4F46E5;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                padding: 3px 8px;
                border-radius: 4px;
            }

            .acf-ld-status-available {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                background: #ECFDF5;
                color: #065F46;
                font-size: 11px;
                font-weight: 600;
                padding: 3px 8px;
                border-radius: 4px;
            }

            .acf-ld-pulse-dot.is-online {
                background: #10B981;
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }

            .acf-ld-author-name {
                font-size: 22px;
                font-weight: 800;
                color: #0F172A;
                margin: 0 0 4px;
                letter-spacing: -0.3px;
            }

            .acf-ld-author-tagline {
                font-size: 13px;
                color: #64748B;
                margin: 0;
                font-weight: 500;
            }

            .acf-ld-author-bio p {
                font-size: 14px;
                line-height: 1.65;
                color: #334155;
                margin: 0 0 12px;
            }

            .acf-ld-author-bio p:last-child {
                margin-bottom: 0;
            }

            .acf-ld-story-content p {
                font-size: 14px;
                line-height: 1.65;
                color: #334155;
                margin: 0 0 14px;
            }

            .acf-ld-story-content p:last-child {
                margin-bottom: 0;
            }

            /* Grid de Pilares */
            .acf-ld-pillars-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }

            .acf-ld-pillar-box {
                background: #F8FAFC;
                border: 1px solid #E2E8F0;
                border-radius: 10px;
                padding: 16px;
                transition: all 0.2s ease;
            }

            .acf-ld-pillar-box:hover {
                border-color: #CBD5E1;
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            }

            .acf-ld-pillar-icon {
                font-size: 20px;
                margin-bottom: 8px;
            }

            .acf-ld-pillar-box h4 {
                margin: 0 0 6px;
                font-size: 13px;
                font-weight: 700;
                color: #0F172A;
            }

            .acf-ld-pillar-box p {
                margin: 0;
                font-size: 12px;
                color: #64748B;
                line-height: 1.5;
            }

            /* Lista de Canais na Sidebar */
            .acf-ld-channels-desc {
                font-size: 12px;
                color: #64748B;
                margin: 0 0 14px;
                line-height: 1.5;
            }

            .acf-ld-channel-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .acf-ld-channel-item {
                display: flex;
                align-items: center;
                gap: 12px;
                padding: 10px 12px;
                background: #F8FAFC;
                border: 1px solid #E2E8F0;
                border-radius: 8px;
                text-decoration: none;
                transition: all 0.15s ease;
            }

            .acf-ld-channel-item:hover {
                background: #EEF2FF;
                border-color: #C7D2FE;
                transform: translateX(3px);
            }

            .acf-ld-channel-icon {
                font-size: 18px;
                flex-shrink: 0;
            }

            .acf-ld-channel-info {
                flex: 1;
                overflow: hidden;
            }

            .acf-ld-channel-label {
                font-size: 11px;
                font-weight: 600;
                color: #64748B;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            .acf-ld-channel-value {
                font-size: 13px;
                font-weight: 700;
                color: #4F46E5;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            @media (max-width: 900px) {
                .acf-ld-pillars-grid {
                    grid-template-columns: 1fr;
                }
                .acf-ld-author-header {
                    flex-direction: column;
                    text-align: center;
                }
                .acf-ld-author-pills {
                    justify-content: center;
                }
            }
        </style>
        <?php
    }

    public function render_about_tab()
    {
        $avatar_url = ACF_LIVE_DRAWER_URL . 'assets/images/allyson-belo.webp';
        ?>
        <div class="acf-ld-grid acf-ld-grid-about">
            <!-- Coluna Esquerda: Perfil, História e Filosofia Técnica -->
            <div class="acf-ld-col-main">

                <!-- Card: Perfil Oficial do Desenvolvedor -->
                <section class="acf-ld-card acf-ld-author-card">
                    <div class="acf-ld-author-header">
                        <div class="acf-ld-author-avatar-wrap">
                            <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php esc_attr_e('Allyson Belo Cavalcante', 'acf-live-drawer'); ?>" class="acf-ld-author-avatar" />
                            <span class="acf-ld-avatar-badge" title="<?php esc_attr_e('Arquiteto WordPress & Criador do Plugin', 'acf-live-drawer'); ?>">★</span>
                        </div>
                        <div class="acf-ld-author-meta">
                            <div class="acf-ld-author-pills">
                                <span class="acf-ld-badge-role"><?php esc_html_e('Criador & Desenvolvedor', 'acf-live-drawer'); ?></span>
                                <span class="acf-ld-status-available">
                                    <span class="acf-ld-pulse-dot is-online"></span>
                                    <?php esc_html_e('Disponível para Projetos', 'acf-live-drawer'); ?>
                                </span>
                            </div>
                            <h2 class="acf-ld-author-name">Allyson Belo Cavalcante</h2>
                            <p class="acf-ld-author-tagline">
                                <?php esc_html_e('Arquiteto WordPress, Engenheiro Front-End & Especialista em SEO Técnico', 'acf-live-drawer'); ?>
                            </p>
                        </div>
                    </div>

                    <div class="acf-ld-author-bio">
                        <p>
                            <?php esc_html_e('Sou Allyson Belo, desenvolvedor e arquiteto de software especializado no ecossistema WordPress, com foco estrito em engenharia de front-end de alta performance, SEO Técnico avançado e otimização de Core Web Vitals.', 'acf-live-drawer'); ?>
                        </p>
                        <p>
                            <?php esc_html_e('Minha filosofia de desenvolvimento baseia-se em extrair o potencial máximo das tecnologias web nativas — PHP moderno, JavaScript Vanilla (ES6+) e CSS puro com funções clamp() fluidas — eliminando camadas de bibliotecas desnecessárias que degradam a experiência do usuário e os índices de velocidade do Google.', 'acf-live-drawer'); ?>
                        </p>
                    </div>
                </section>

                <!-- Card: A História por trás do ACF Live Drawer -->
                <section class="acf-ld-card">
                    <div class="acf-ld-card-header">
                        <span class="acf-ld-step-num">⚡</span>
                        <h2><?php esc_html_e('A Origem do ACF Live Drawer', 'acf-live-drawer'); ?></h2>
                    </div>
                    <div class="acf-ld-card-body">
                        <div class="acf-ld-story-content">
                            <p>
                                <?php esc_html_e('Durante anos construindo temas sob medida e ecossistemas WordPress de alto padrão para empresas e profissionais exigentes, a alternância contínua entre o painel de edição do wp-admin e a visualização do frontend sempre se mostrou um gargalo de produtividade.', 'acf-live-drawer'); ?>
                            </p>
                            <p>
                                <?php esc_html_e('O ACF Live Drawer nasceu para resolver esse problema de raiz: proporcionar uma experiência de Split-Screen ágil e elegante, onde qualquer campo ACF é editado em painel lateral com pré-visualização ao vivo, âncora suave e salvamento instantâneo via Ajax nativo — sem sujar o DOM da página com scripts pesados e sem comprometer 1 milissegundo sequer do carregamento.', 'acf-live-drawer'); ?>
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Card: Padrões e Princípios de Engenharia -->
                <section class="acf-ld-card">
                    <div class="acf-ld-card-header">
                        <span class="acf-ld-step-num">📐</span>
                        <h2><?php esc_html_e('Padrões & Princípios de Engenharia', 'acf-live-drawer'); ?></h2>
                    </div>
                    <div class="acf-ld-card-body">
                        <div class="acf-ld-pillars-grid">
                            <div class="acf-ld-pillar-box">
                                <div class="acf-ld-pillar-icon">⚡</div>
                                <h4><?php esc_html_e('Performance Extrema (95+)', 'acf-live-drawer'); ?></h4>
                                <p><?php esc_html_e('Estruturas leves focadas em aprovação nos Core Web Vitals (LCP, FID/INP, CLS) sem hacks paliativos.', 'acf-live-drawer'); ?></p>
                            </div>
                            <div class="acf-ld-pillar-box">
                                <div class="acf-ld-pillar-icon">🛡️</div>
                                <h4><?php esc_html_e('Segurança & Padrões WordPress', 'acf-live-drawer'); ?></h4>
                                <p><?php esc_html_e('Nonces criptográficos, validação de capabilities, escaping contextual e conformidade com diretrizes WP VIP.', 'acf-live-drawer'); ?></p>
                            </div>
                            <div class="acf-ld-pillar-box">
                                <div class="acf-ld-pillar-icon">📱</div>
                                <h4><?php esc_html_e('Mobile-First & Fluid UX', 'acf-live-drawer'); ?></h4>
                                <p><?php esc_html_e('Responsividade matemática e fluida via clamp() e variáveis CSS nativas, reduzindo media queries redundantes.', 'acf-live-drawer'); ?></p>
                            </div>
                            <div class="acf-ld-pillar-box">
                                <div class="acf-ld-pillar-icon">🌐</div>
                                <h4><?php esc_html_e('Internacionalização Pronta (i18n)', 'acf-live-drawer'); ?></h4>
                                <p><?php esc_html_e('Código 100% traduzível via GNU gettext oficial, com suporte nativo e arquivos PO/MO prontos.', 'acf-live-drawer'); ?></p>
                            </div>
                        </div>
                    </div>
                </section>

            </div>

            <!-- Coluna Direita: Links Oficiais, Conexões & Info -->
            <div class="acf-ld-col-side">

                <!-- Card: Canais Oficiais -->
                <div class="acf-ld-side-card acf-ld-channels-card">
                    <h3><?php esc_html_e('Canais Oficiais & Redes', 'acf-live-drawer'); ?></h3>
                    <p class="acf-ld-channels-desc">
                        <?php esc_html_e('Conecte-se para parcerias, consultoria técnica, arquitetura de temas ou sugestões.', 'acf-live-drawer'); ?>
                    </p>

                    <div class="acf-ld-channel-list">
                        <a href="https://allysonbelo.com" target="_blank" rel="noopener noreferrer" class="acf-ld-channel-item">
                            <div class="acf-ld-channel-icon">🌐</div>
                            <div class="acf-ld-channel-info">
                                <div class="acf-ld-channel-label"><?php esc_html_e('Website Oficial', 'acf-live-drawer'); ?></div>
                                <div class="acf-ld-channel-value">allysonbelo.com ↗</div>
                            </div>
                        </a>

                        <a href="https://www.linkedin.com/in/allysoncavalcante/" target="_blank" rel="noopener noreferrer" class="acf-ld-channel-item">
                            <div class="acf-ld-channel-icon">💼</div>
                            <div class="acf-ld-channel-info">
                                <div class="acf-ld-channel-label">LinkedIn</div>
                                <div class="acf-ld-channel-value">in/allysoncavalcante ↗</div>
                            </div>
                        </a>

                        <a href="https://github.com/allysonbelo" target="_blank" rel="noopener noreferrer" class="acf-ld-channel-item">
                            <div class="acf-ld-channel-icon">🐙</div>
                            <div class="acf-ld-channel-info">
                                <div class="acf-ld-channel-label">GitHub</div>
                                <div class="acf-ld-channel-value">github.com/allysonbelo ↗</div>
                            </div>
                        </a>

                        <a href="mailto:contato@allysonbelo.com" class="acf-ld-channel-item">
                            <div class="acf-ld-channel-icon">✉️</div>
                            <div class="acf-ld-channel-info">
                                <div class="acf-ld-channel-label"><?php esc_html_e('E-mail Direto', 'acf-live-drawer'); ?></div>
                                <div class="acf-ld-channel-value">contato@allysonbelo.com ↗</div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Card: Competências Técnicas -->
                <div class="acf-ld-side-card">
                    <h3><?php esc_html_e('Especialidades do Desenvolvedor', 'acf-live-drawer'); ?></h3>
                    <div class="acf-ld-field-tags">
                        <span class="acf-ld-tag">WordPress Architecture</span>
                        <span class="acf-ld-tag">Advanced Custom Fields</span>
                        <span class="acf-ld-tag">Technical SEO</span>
                        <span class="acf-ld-tag">Core Web Vitals</span>
                        <span class="acf-ld-tag">PHP 8+</span>
                        <span class="acf-ld-tag">Vanilla JS (ES6+)</span>
                        <span class="acf-ld-tag">Modern CSS & clamp()</span>
                        <span class="acf-ld-tag">Headless WP</span>
                        <span class="acf-ld-tag">Schema.org Structured Data</span>
                    </div>
                </div>

                <!-- Card: Detalhes do Projeto -->
                <div class="acf-ld-side-card is-tip">
                    <h4><?php esc_html_e('Sobre este Software', 'acf-live-drawer'); ?></h4>
                    <p>
                        <?php esc_html_e('O ACF Live Drawer é um software open-source sob licença GPL-2.0+. Desenvolvido com dedicação pelo código limpo e pelo alto padrão de engenharia web.', 'acf-live-drawer'); ?>
                    </p>
                </div>

            </div>
        </div>
        <?php
    }
}
