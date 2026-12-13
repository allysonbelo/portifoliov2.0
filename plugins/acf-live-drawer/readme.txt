=== ACF Live Drawer ===
Contributors: allysonbelo
Tags: acf, advanced custom fields, live edit, split screen, frontend editing
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visual and live split-screen editing for Advanced Custom Fields on the frontend, with smooth anchor scrolling, real-time inspection frame, and instant Ajax saving.

== Description ==

**ACF Live Drawer** transforms the way developers, editors, and clients update content on WordPress websites powered by Advanced Custom Fields.

Instead of navigating back-and-forth into the WordPress admin or scrolling down complex Gutenberg screens, the plugin opens a sleek, resizable side drawer directly on the frontend in a Split-Screen layout.

### Key Features

* **Split-Screen with Fluid Resizing**: Adjust drawer width by dragging the divider gutter (with automatic localStorage memory and double-click reset).
* **Smart Anchor & Real-Time Inspection Frame**: Focusing or clicking any field inside the drawer smoothly scrolls the page and highlights the corresponding frontend element with a DevTools-style inspection frame.
* **Bi-directional Live Preview**: Type in any text or textarea and watch the frontend update in real time before saving.
* **Instant Ajax Saving without Reload**: Save changes directly from the drawer header without page reloads.
* **Non-invasive DOM Discovery**: Works seamlessly with any theme without altering PHP strings or breaking functions like `esc_html()`.
* **Universal Architecture Support**: Compatible with modular section groups, single page groups with Tabs/Accordions, or direct field targets.
* **Keyboard Shortcuts**: Press `Alt + E` to toggle Edit Mode, or `Esc` to close the drawer.
* **Translation-Ready (i18n)**: Full English (en_US) and Portuguese (pt_BR) support out of the box.

== Instalação & Uso (Português) ==

O **ACF Live Drawer** permite editar visualmente qualquer campo ACF no frontend em tela dividida (Split-Screen).

1. Envie a pasta `acf-live-drawer` para `/wp-content/plugins/` ou envie o arquivo `.zip` pelo painel em **Plugins > Adicionar Novo**.
2. Ative o plugin.
3. Certifique-se de que o **Advanced Custom Fields** está ativo.
4. Visite qualquer página logado como Administrador ou Editor e pressione `Alt + E`.

== Installation ==

1. Upload the `acf-live-drawer` folder to the `/wp-content/plugins/` directory or upload the `.zip` file via **Plugins > Add New**.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Ensure **Advanced Custom Fields** is installed and activated.
4. Visit any page on your site while logged in as an Administrator or Editor and use the `Alt + E` shortcut or top admin bar.

== Changelog ==

= 1.3.0 =
* Fixed WP Media Modal (`wp.media`) initialization and script load order for Image, File, and Gallery fields inside the drawer.
* Added official `acf_form_data()` rendering, Link modal (`wpLink`), Color Picker, and Date/Time Picker support without overflow clipping.
* Added universal Zero-Config DOM mapping for any WordPress site (including hash-named ACF groups like `group_65a...`, ACF Pro Flexible Content, Repeaters, Clones, Galleries, Custom Post Types, Taxonomy Archives, and ACF Pro Options Pages).
* Fixed Image ID return format resolution and WordPress thumbnail (`-NNNxNNN` / `srcset`) live preview updating.
* Added `Alt + Click` direct field inspection on the frontend to open the drawer and focus the exact clicked field.

= 1.0.0 =
* Initial standalone release with full bilingual support (English & Portuguese).
