<?php
/**
 * Plugin Name:       Google Fotos – Álbum (Grupo Perussi)
 * Plugin URI:        https://grupoperussi.cloud
 * Description:       Mostra todas as fotos de um álbum público do Google Fotos a partir da URL do álbum. No editor de páginas e postagens há um botão "Google Fotos" para colar a URL e escolher o modo de exibição: grade, mosaico, carrossel, slideshow ou lista, com lightbox.
 * Version:           1.0.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Grupo Perussi
 * Author URI:        https://grupoperussi.cloud
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       google-fotos-grupo-perussi
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('GFOTOS_GP_VERSION', '1.0.2');

/* ------------------------------------------------------------------ */
/*  Opções                                                             */
/* ------------------------------------------------------------------ */

function gfotos_gp_get_options() {
    $defaults = array('cache_horas' => 6);
    $saved = get_option('gfotos_gp_options', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return wp_parse_args($saved, $defaults);
}

/* ------------------------------------------------------------------ */
/*  Busca do álbum público                                             */
/*  A página pública do álbum traz as URLs das fotos                 */
/*  (lh3.googleusercontent.com/pw/...) no HTML. O plugin extrai       */
/*  essas URLs, sem repetir, na ordem do álbum.                       */
/* ------------------------------------------------------------------ */

function gfotos_gp_valid_album_url($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0) {
        $url = 'https://' . $url;
    }
    $host = parse_url($url, PHP_URL_HOST);
    $allowed = array('photos.app.goo.gl', 'photos.google.com', 'goo.gl');
    if (!in_array(strtolower((string) $host), $allowed, true)) {
        return '';
    }
    return esc_url_raw($url);
}

function gfotos_gp_fetch_album($url) {
    $url = gfotos_gp_valid_album_url($url);
    if ($url === '') {
        return null;
    }

    $options = gfotos_gp_get_options();
    $cache_horas = max(1, (int) $options['cache_horas']);
    $key = 'gfotos_gp_' . md5($url);

    $cached = get_transient($key);
    if (is_array($cached) && !empty($cached['photos'])) {
        return $cached;
    }

    $response = wp_remote_get($url, array(
        'timeout'     => 20,
        'redirection' => 5,
        'user-agent'  => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
        'headers'     => array('Accept-Language' => 'pt-BR,pt;q=0.9'),
    ));
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }
    $html = wp_remote_retrieve_body($response);
    if (!$html) {
        return null;
    }

    // Título do álbum (og:title), sem o sufixo do Google Fotos.
    $title = '';
    if (preg_match('~property="og:title" content="([^"]+)"~i', $html, $m)) {
        $title = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        $title = preg_replace('~\s*-\s*Google Photos$~iu', '', $title);
        $title = trim($title);
    }

    // Fotos: URLs lh3.../pw/... do corpo da página (fora do <head>,
    // para a capa do og:image não entrar duplicada).
    $body = $html;
    $head_end = stripos($html, '</head>');
    if ($head_end !== false) {
        $body = substr($html, $head_end);
    }
    $photos = array();
    if (preg_match_all('~https://lh3\.googleusercontent\.com/pw/[A-Za-z0-9_\-]+~', $body, $matches)) {
        foreach ($matches[0] as $photo) {
            if (!in_array($photo, $photos, true)) {
                $photos[] = $photo;
            }
        }
    }
    if (empty($photos)) {
        return null;
    }
    // Teto de segurança para álbuns enormes não pesarem na página.
    $photos = array_slice($photos, 0, 500);

    $album = array(
        'title'  => $title,
        'url'    => $url,
        'photos' => $photos,
    );
    set_transient($key, $album, $cache_horas * HOUR_IN_SECONDS);
    return $album;
}

function gfotos_gp_clear_cache() {
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_gfotos_gp_%' OR option_name LIKE '_transient_timeout_gfotos_gp_%'");
}

/* ------------------------------------------------------------------ */
/*  Assets                                                             */
/* ------------------------------------------------------------------ */

function gfotos_gp_enqueue_assets() {
    wp_enqueue_style(
        'google-fotos-gp',
        plugins_url('assets/css/style.css', __FILE__),
        array(),
        GFOTOS_GP_VERSION
    );
    wp_enqueue_script(
        'google-fotos-gp',
        plugins_url('assets/js/script.js', __FILE__),
        array(),
        GFOTOS_GP_VERSION,
        true
    );
}

/* ------------------------------------------------------------------ */
/*  Renderização (shortcode e bloco)                                   */
/* ------------------------------------------------------------------ */

function gfotos_gp_render($atts = array()) {
    $atts = shortcode_atts(array(
        'url'      => '',
        'modo'     => 'grade', // grade | mosaico | carrossel | slideshow | lista
        'colunas'  => '3',
        'limite'   => '0',     // 0 = todas; com limite, o botão "mostrar mais..." revela o restante
        'ordem'    => 'album', // album | inversa
        'lightbox' => 'sim',
        'titulo'   => 'sim',   // mostrar o título do álbum
        'link'     => 'nao',   // link "Ver álbum no Google Fotos"
    ), $atts, 'google_fotos');

    $modos = array('grade', 'mosaico', 'carrossel', 'slideshow', 'lista');
    $modo = in_array($atts['modo'], $modos, true) ? $atts['modo'] : 'grade';
    $colunas = max(2, min(6, (int) $atts['colunas']));
    $limite = max(0, (int) $atts['limite']);
    $lightbox = ($atts['lightbox'] === 'sim' && in_array($modo, array('grade', 'mosaico', 'lista'), true));

    $album = gfotos_gp_fetch_album($atts['url']);
    if (!$album) {
        if (current_user_can('edit_posts')) {
            return '<div class="gfotos-gp-erro"><p>Google Fotos: não foi possível carregar o álbum. Confira se a URL é de um álbum público/compartilhado do Google Fotos.</p></div>';
        }
        return '';
    }

    $photos = $album['photos'];
    if ($atts['ordem'] === 'inversa') {
        $photos = array_reverse($photos);
    }
    $total = count($photos);
    $visiveis = ($limite > 0 && $limite < $total) ? $limite : $total;

    gfotos_gp_enqueue_assets();

    $uid = 'gfotos-' . wp_unique_id();
    $alt_base = $album['title'] !== '' ? $album['title'] : 'Foto do álbum';

    ob_start();
    ?>
    <div class="gfotos-gp gfotos-gp-<?php echo esc_attr($modo); ?>" id="<?php echo esc_attr($uid); ?>"
         style="--gfotos-colunas: <?php echo (int) $colunas; ?>;"
         <?php if ($lightbox) : ?>data-gfotos-lightbox="1"<?php endif; ?>>
        <?php if ($atts['titulo'] === 'sim' && $album['title'] !== '') : ?>
            <p class="gfotos-gp-titulo"><?php echo esc_html($album['title']); ?></p>
        <?php endif; ?>

        <?php if ($modo === 'carrossel' || $modo === 'slideshow') : ?>
            <div class="gfotos-gp-palco">
                <?php foreach ($photos as $i => $photo) : ?>
                    <figure class="gfotos-gp-slide<?php echo $i === 0 ? ' gfotos-gp-ativo' : ''; ?><?php echo $i >= $visiveis ? ' gfotos-gp-oculto' : ''; ?>">
                        <img src="<?php echo esc_url($photo . '=w1600'); ?>"
                             srcset="<?php echo esc_url($photo . '=w800'); ?> 800w, <?php echo esc_url($photo . '=w1600'); ?> 1600w"
                             sizes="(max-width: 800px) 100vw, 1200px"
                             alt="<?php echo esc_attr($alt_base . ' — foto ' . ($i + 1)); ?>"
                             loading="<?php echo $i === 0 ? 'eager' : 'lazy'; ?>" decoding="async">
                    </figure>
                <?php endforeach; ?>
                <button type="button" class="gfotos-gp-nav gfotos-gp-ant" aria-label="Foto anterior">&#8249;</button>
                <button type="button" class="gfotos-gp-nav gfotos-gp-prox" aria-label="Próxima foto">&#8250;</button>
                <span class="gfotos-gp-contador">1 / <?php echo (int) $visiveis; ?></span>
            </div>
            <?php if ($modo === 'carrossel') : ?>
            <div class="gfotos-gp-miniaturas">
                <?php foreach ($photos as $i => $photo) : ?>
                    <button type="button" class="gfotos-gp-mini<?php echo $i === 0 ? ' gfotos-gp-ativo' : ''; ?><?php echo $i >= $visiveis ? ' gfotos-gp-oculto' : ''; ?>" data-gfotos-ir="<?php echo (int) $i; ?>" aria-label="Ir para a foto <?php echo (int) ($i + 1); ?>">
                        <img src="<?php echo esc_url($photo . '=w200-h200-c'); ?>" alt="" loading="lazy" decoding="async">
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="gfotos-gp-itens">
                <?php foreach ($photos as $i => $photo) : ?>
                    <figure class="gfotos-gp-item<?php echo $i >= $visiveis ? ' gfotos-gp-oculto' : ''; ?>">
                        <?php if ($lightbox) : ?>
                        <a href="<?php echo esc_url($photo . '=w1600'); ?>" data-gfotos-ampliar="<?php echo (int) $i; ?>">
                        <?php endif; ?>
                            <img src="<?php echo esc_url($photo . '=w800'); ?>"
                                 srcset="<?php echo esc_url($photo . '=w400'); ?> 400w, <?php echo esc_url($photo . '=w800'); ?> 800w, <?php echo esc_url($photo . '=w1200'); ?> 1200w"
                                 sizes="(max-width: 600px) 50vw, 400px"
                                 alt="<?php echo esc_attr($alt_base . ' — foto ' . ($i + 1)); ?>"
                                 loading="lazy" decoding="async">
                        <?php if ($lightbox) : ?>
                        </a>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($visiveis < $total) : ?>
            <p class="gfotos-gp-mais-wrap">
                <button type="button" class="gfotos-gp-mais" data-gfotos-mais="<?php echo (int) $limite; ?>">mostrar mais...</button>
            </p>
        <?php endif; ?>

        <?php if ($atts['link'] === 'sim') : ?>
            <p class="gfotos-gp-link"><a href="<?php echo esc_url($album['url']); ?>" target="_blank" rel="noopener">Ver álbum no Google Fotos</a></p>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('google_fotos', 'gfotos_gp_render');
add_shortcode('google_photos', 'gfotos_gp_render');

/* ------------------------------------------------------------------ */
/*  Bloco do editor (Gutenberg) — botão "Google Fotos"                 */
/* ------------------------------------------------------------------ */

add_action('init', function () {
    register_block_type('grupo-perussi/google-fotos', array(
        'title'           => 'Google Fotos',
        'description'     => 'Mostra as fotos de um álbum público do Google Fotos.',
        'category'        => 'media',
        'icon'            => 'format-gallery',
        'attributes'      => array(
            'url'      => array('type' => 'string', 'default' => ''),
            'modo'     => array('type' => 'string', 'default' => 'grade'),
            'colunas'  => array('type' => 'string', 'default' => '3'),
            'limite'   => array('type' => 'string', 'default' => '0'),
            'ordem'    => array('type' => 'string', 'default' => 'album'),
            'lightbox' => array('type' => 'string', 'default' => 'sim'),
            'titulo'   => array('type' => 'string', 'default' => 'sim'),
            'link'     => array('type' => 'string', 'default' => 'nao'),
        ),
        'render_callback' => function ($attributes) {
            return gfotos_gp_render($attributes);
        },
    ));
});

add_action('enqueue_block_editor_assets', function () {
    wp_enqueue_script(
        'google-fotos-gp-editor',
        plugins_url('assets/js/editor.js', __FILE__),
        array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render'),
        GFOTOS_GP_VERSION,
        true
    );
    wp_enqueue_style(
        'google-fotos-gp',
        plugins_url('assets/css/style.css', __FILE__),
        array(),
        GFOTOS_GP_VERSION
    );
    wp_enqueue_style(
        'google-fotos-gp-editor',
        plugins_url('assets/css/editor.css', __FILE__),
        array(),
        GFOTOS_GP_VERSION
    );
});

/* ------------------------------------------------------------------ */
/*  Botão no editor clássico — "Google Fotos"                          */
/* ------------------------------------------------------------------ */

add_action('media_buttons', function ($editor_id) {
    if ($editor_id !== 'content') {
        return;
    }
    echo '<button type="button" class="button gfotos-gp-botao" data-gfotos-abrir>'
        . '<span class="dashicons dashicons-format-gallery" style="vertical-align: text-bottom;"></span> Google Fotos</button>';
});

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, array('post.php', 'post-new.php'), true)) {
        return;
    }
    wp_enqueue_style(
        'google-fotos-gp-editor',
        plugins_url('assets/css/editor.css', __FILE__),
        array(),
        GFOTOS_GP_VERSION
    );
    wp_enqueue_script(
        'google-fotos-gp-classico',
        plugins_url('assets/js/classico.js', __FILE__),
        array('jquery'),
        GFOTOS_GP_VERSION,
        true
    );
});

add_action('admin_footer', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->base !== 'post') {
        return;
    }
    ?>
    <div id="gfotos-gp-modal" class="gfotos-gp-modal" hidden>
        <div class="gfotos-gp-modal-caixa" role="dialog" aria-modal="true" aria-labelledby="gfotos-gp-modal-titulo">
            <h2 id="gfotos-gp-modal-titulo">Google Fotos</h2>
            <p>
                <label for="gfotos-gp-url"><strong>URL do álbum público</strong></label><br>
                <input type="url" id="gfotos-gp-url" class="widefat" placeholder="https://photos.app.goo.gl/...">
                <span class="description">No Google Fotos, abra o álbum, toque em Compartilhar e copie o link.</span>
            </p>
            <p>
                <label for="gfotos-gp-modo"><strong>Modo de exibição</strong></label><br>
                <select id="gfotos-gp-modo" class="widefat">
                    <option value="grade">Grade (fotos lado a lado)</option>
                    <option value="mosaico">Mosaico (alturas variadas)</option>
                    <option value="carrossel">Carrossel (foto grande + miniaturas)</option>
                    <option value="slideshow">Slideshow (foto grande, passa sozinho)</option>
                    <option value="lista">Lista (uma foto por linha)</option>
                </select>
            </p>
            <p class="gfotos-gp-modal-linha">
                <label>Colunas
                    <select id="gfotos-gp-colunas">
                        <option value="2">2</option>
                        <option value="3" selected>3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                        <option value="6">6</option>
                    </select>
                </label>
                <label>Limite de fotos (0 = todas; o restante abre no botão "mostrar mais...")
                    <input type="number" id="gfotos-gp-limite" value="0" min="0" style="width: 80px;">
                </label>
            </p>
            <p>
                <label><input type="checkbox" id="gfotos-gp-lightbox" checked> Ampliar ao clicar (lightbox)</label><br>
                <label><input type="checkbox" id="gfotos-gp-titulo" checked> Mostrar o título do álbum</label><br>
                <label><input type="checkbox" id="gfotos-gp-link"> Mostrar link para o álbum no Google Fotos</label>
            </p>
            <p class="gfotos-gp-credito">Feito por <a href="https://grupoperussi.cloud" target="_blank" rel="noopener">Grupo Perussi</a> — grupoperussi.cloud</p>
            <p class="gfotos-gp-modal-acoes">
                <button type="button" class="button" data-gfotos-fechar>Cancelar</button>
                <button type="button" class="button button-primary" data-gfotos-inserir>Inserir álbum</button>
            </p>
        </div>
    </div>
    <?php
});

/* ------------------------------------------------------------------ */
/*  Página de configurações                                            */
/* ------------------------------------------------------------------ */

add_action('admin_menu', function () {
    add_options_page(
        'Google Fotos',
        'Google Fotos',
        'manage_options',
        'google-fotos-gp',
        'gfotos_gp_settings_page'
    );
});

add_action('admin_init', function () {
    register_setting('gfotos_gp_options', 'gfotos_gp_options', array(
        'sanitize_callback' => function ($input) {
            return array('cache_horas' => max(1, (int) ($input['cache_horas'] ?? 6)));
        },
    ));
});

function gfotos_gp_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['gfotos_gp_limpar_cache']) && check_admin_referer('gfotos_gp_limpar_cache')) {
        gfotos_gp_clear_cache();
        echo '<div class="notice notice-success"><p>Cache dos álbuns limpo.</p></div>';
    }
    $options = gfotos_gp_get_options();
    ?>
    <div class="wrap">
        <h1>Google Fotos — Álbum</h1>
        <p>Plugin desenvolvido por <strong><a href="https://grupoperussi.cloud" target="_blank" rel="noopener">Grupo Perussi</a></strong> — grupoperussi.cloud</p>

        <h2>Como usar</h2>
        <p>No editor de páginas e postagens, clique no botão <strong>Google Fotos</strong> (ou adicione o bloco <strong>Google Fotos</strong>), cole a URL do álbum público e escolha o modo de exibição.</p>
        <p>Também funciona por shortcode:</p>
        <p><code>[google_fotos url="https://photos.app.goo.gl/..." modo="grade" colunas="3"]</code></p>
        <p>Modos: <code>grade</code>, <code>mosaico</code>, <code>carrossel</code>, <code>slideshow</code> e <code>lista</code>. Outros atributos: <code>limite</code> (0 = todas; com limite, aparece o botão "mostrar mais..." para revelar o restante, de lote em lote), <code>ordem="inversa"</code>, <code>lightbox="nao"</code>, <code>titulo="nao"</code> e <code>link="sim"</code>.</p>
        <p>O álbum precisa estar compartilhado por link no Google Fotos. Vídeos do álbum aparecem pela imagem de capa.</p>

        <form method="post" action="options.php">
            <?php settings_fields('gfotos_gp_options'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="gfotos_gp_cache">Cache (horas)</label></th>
                    <td><input type="number" id="gfotos_gp_cache" name="gfotos_gp_options[cache_horas]" value="<?php echo esc_attr($options['cache_horas']); ?>" min="1" max="72"> <span class="description">Tempo que a lista de fotos do álbum fica guardada antes de buscar de novo no Google Fotos.</span></td>
                </tr>
            </table>
            <?php submit_button('Salvar configurações'); ?>
        </form>

        <form method="post">
            <?php wp_nonce_field('gfotos_gp_limpar_cache'); ?>
            <p><button type="submit" name="gfotos_gp_limpar_cache" class="button">Limpar cache agora</button></p>
        </form>
    </div>
    <?php
}

/* Limpa o cache ao desativar. */
register_deactivation_hook(__FILE__, 'gfotos_gp_clear_cache');
