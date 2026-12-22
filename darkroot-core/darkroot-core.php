<?php
/**
 * Plugin Name: DarkRoot Core
 * Description: Núcleo inicial de DarkRoot: verifica la conexión con la base de datos independiente.
 * Version: 1.0.0
 * Author: Proyecto académico DarkRoot
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }
define('DARKROOT_CORE_VERSION', '1.0.0');

function darkroot_core_connection() {
    foreach (array('DARKROOT_DB_HOST','DARKROOT_DB_NAME','DARKROOT_DB_USER','DARKROOT_DB_PASSWORD') as $constant) {
        if (!defined($constant)) {
            return new WP_Error('darkroot_config', 'Falta configurar ' . $constant . ' en wp-config.php.');
        }
    }
    if (!extension_loaded('mysqli')) {
        return new WP_Error('darkroot_mysqli', 'La extensión mysqli no está habilitada en PHP.');
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli(DARKROOT_DB_HOST, DARKROOT_DB_USER, DARKROOT_DB_PASSWORD, DARKROOT_DB_NAME);
    if ($db->connect_errno) {
        return new WP_Error('darkroot_connect', 'No se pudo conectar. Código MySQL: ' . (int)$db->connect_errno);
    }
    if (!$db->set_charset('utf8mb4')) {
        $db->close();
        return new WP_Error('darkroot_charset', 'No se pudo establecer la codificación utf8mb4.');
    }
    return $db;
}

add_action('admin_menu', function () {
    add_menu_page('DarkRoot', 'DarkRoot', 'manage_options', 'darkroot-core', 'darkroot_core_page', 'dashicons-shield-alt', 3);
});

function darkroot_core_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('No tienes permisos para acceder a esta página.'));
    }
    $db = darkroot_core_connection();
    $ok = ($db instanceof mysqli);
    $tables = 0;
    $counts = array(
        'niveles_riesgo' => 0,
        'tipos_sistema' => 0,
        'tipos_diagnostico' => 0,
        'categorias_activo' => 0
    );
    $version = '';

    if ($ok) {
        $version = $db->server_info;
        $res = $db->query("SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'");
        if ($res) { $tables = (int)$res->fetch_assoc()['total']; $res->free(); }

        foreach ($counts as $table => $unused) {
            $res = $db->query("SELECT COUNT(*) AS total FROM `" . $table . "`");
            if ($res) { $counts[$table] = (int)$res->fetch_assoc()['total']; $res->free(); }
        }
        $db->close();
    }
    ?>
    <div class="wrap dr-wrap">
      <h1>DarkRoot <small>Core 1.0.0</small></h1>
      <p class="dr-intro">Panel de comprobación del núcleo de la plataforma.</p>
      <div class="dr-status <?php echo $ok ? 'ok' : 'bad'; ?>">
        <strong><?php echo $ok ? 'Conexión establecida' : 'Conexión no disponible'; ?></strong>
        <p><?php echo $ok ? 'WordPress pudo conectarse con DarkRoot_db.' : esc_html($db->get_error_message()); ?></p>
      </div>
      <?php if ($ok) : ?>
        <div class="dr-grid">
          <div class="dr-card"><span>Tablas detectadas</span><b><?php echo esc_html(number_format_i18n($tables)); ?> / 25</b></div>
          <div class="dr-card"><span>Niveles de riesgo</span><b><?php echo esc_html($counts['niveles_riesgo']); ?></b></div>
          <div class="dr-card"><span>Tipos de sistemas</span><b><?php echo esc_html($counts['tipos_sistema']); ?></b></div>
          <div class="dr-card"><span>Tipos de diagnóstico</span><b><?php echo esc_html($counts['tipos_diagnostico']); ?></b></div>
          <div class="dr-card"><span>Categorías de activos</span><b><?php echo esc_html($counts['categorias_activo']); ?></b></div>
        </div>
        <div class="dr-info">
          <h2>Información técnica</h2>
          <p><b>Base de datos:</b> <?php echo esc_html(DARKROOT_DB_NAME); ?></p>
          <p><b>Servidor:</b> <?php echo esc_html(DARKROOT_DB_HOST); ?></p>
          <p><b>Versión MySQL/MariaDB:</b> <?php echo esc_html($version); ?></p>
          <p><b>Codificación:</b> utf8mb4</p>
        </div>
        <?php if ($tables === 25) : ?>
          <div class="notice notice-success inline"><p>Se detectaron las 25 tablas esperadas. Esta comprobación no significa que todos los módulos estén implementados.</p></div>
        <?php else : ?>
          <div class="notice notice-warning inline"><p>Se esperaban 25 tablas y se detectaron <?php echo esc_html($tables); ?>. Revisa la base de datos configurada.</p></div>
        <?php endif; ?>
      <?php else : ?>
        <div class="dr-info"><h2>Qué revisar</h2><ol>
          <li>Que las constantes DARKROOT_DB_* estén en wp-config.php.</li>
          <li>Que MySQL esté iniciado en XAMPP.</li>
          <li>Que la base de datos y las credenciales sean correctas.</li>
          <li>Que PHP tenga habilitada la extensión mysqli.</li>
        </ol></div>
      <?php endif; ?>
      <p class="dr-foot">Esta versión solo verifica la conexión y consulta datos de referencia. No ejecuta escaneos ni pruebas de seguridad.</p>
    </div>
    <?php
}

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'toplevel_page_darkroot-core') {
        wp_enqueue_style('darkroot-core-admin', plugin_dir_url(__FILE__) . 'assets/admin.css', array(), DARKROOT_CORE_VERSION);
    }
});
