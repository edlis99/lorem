<?php
/**
 * Plugin Name: Lorem Job Listings (Custom Admin + DB)
 * Description: Fully custom job listings manager using custom DB tables and custom admin UI. No CPT. Publishes/updates locked Pages at /darbas/{slug} managed by the plugin.
 * Version: 2.0.0
 * Author: Lovable AI
 * Text Domain: lorem-job-listings
 */

if (!defined('ABSPATH')) { exit; }

// -------------------------------------------------------------
// Constants & Globals
// -------------------------------------------------------------
const LOREM_JOBS_VERSION = '2.0.0';
const LOREM_JOBS_CAPABILITY = 'manage_lorem_jobs';

function lorem_jobs_table_jobs() { global $wpdb; return $wpdb->prefix . 'lorem_jobs'; }
function lorem_jobs_table_apps() { global $wpdb; return $wpdb->prefix . 'lorem_job_apps'; }

// Option keys
const LOREM_JOBS_OPTION_BASE_PATH = 'lorem_jobs_base_path'; // e.g., darbas
const LOREM_JOBS_OPTION_STORE_APPS = 'lorem_jobs_store_apps'; // yes/no
const LOREM_JOBS_OPTION_BRAND_COLOR = 'lorem_jobs_brand_color'; // hex
const LOREM_JOBS_OPTION_DISPLAY_CARDS_COUNT = 'lorem_jobs_display_cards_count'; // default: 6
const LOREM_JOBS_OPTION_DISPLAY_LAYOUT = 'lorem_jobs_display_layout'; // grid/list
const LOREM_JOBS_OPTION_DISPLAY_CARDS_PER_ROW = 'lorem_jobs_display_cards_per_row'; // 2,3,4
const LOREM_JOBS_OPTION_DISPLAY_SHOW_PAGINATION = 'lorem_jobs_display_show_pagination'; // yes/no
const LOREM_JOBS_OPTION_DISPLAY_CARD_HEIGHT = 'lorem_jobs_display_card_height'; // auto/fixed
const LOREM_JOBS_OPTION_DISPLAY_SHOW_EXCERPT = 'lorem_jobs_display_show_excerpt'; // yes/no
const LOREM_JOBS_OPTION_DISPLAY_SHOW_SALARY = 'lorem_jobs_display_show_salary'; // yes/no
const LOREM_JOBS_OPTION_DISPLAY_PRIMARY_COLOR = 'lorem_jobs_display_primary_color'; // hex
const LOREM_JOBS_OPTION_DISPLAY_ACCENT_COLOR = 'lorem_jobs_display_accent_color'; // hex
const LOREM_JOBS_OPTION_DISPLAY_ENABLE_FILTERS = 'lorem_jobs_display_enable_filters'; // yes/no
const LOREM_JOBS_OPTION_DISPLAY_ENABLE_SEARCH = 'lorem_jobs_display_enable_search'; // yes/no
const LOREM_JOBS_OPTION_DISPLAY_ENABLE_CACHING = 'lorem_jobs_display_enable_caching'; // yes/no
const LOREM_JOBS_OPTION_FORM_SHORTCODE = 'lorem_jobs_form_shortcode'; // default: [forminator_form id="6373"]
const LOREM_JOBS_OPTION_DISPLAY_MOBILE_CARDS_PER_ROW = 'lorem_jobs_display_mobile_cards_per_row'; // 1,2
const LOREM_JOBS_OPTION_DISPLAY_TABLET_CARDS_PER_ROW = 'lorem_jobs_display_tablet_cards_per_row'; // 2,3

// Page meta to lock
const LOREM_JOBS_MANAGED_META = '_lorem_job_managed';
const LOREM_JOBS_JOB_ID_META = '_lorem_job_id';

// -------------------------------------------------------------
// Activation / Deactivation
// -------------------------------------------------------------
register_activation_hook(__FILE__, function() {
    // Create DB tables
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset_collate = $wpdb->get_charset_collate();

    $jobs = lorem_jobs_table_jobs();
    $sql_jobs = "CREATE TABLE {$jobs} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(190) NOT NULL,
        title TEXT NOT NULL,
        excerpt TEXT NULL,
        location_country VARCHAR(100) NOT NULL DEFAULT 'Vokietija',
        duties LONGTEXT NULL,
        contract_type VARCHAR(50) NOT NULL DEFAULT 'lt_darbo_sutartis',
        adr_required TINYINT(1) NOT NULL DEFAULT 0,
        salary_from DECIMAL(10,2) NULL,
        salary_to DECIMAL(10,2) NULL,
        currency VARCHAR(10) NOT NULL DEFAULT 'EUR',
        salary_period VARCHAR(20) NOT NULL DEFAULT 'per_month',
        salary_notes LONGTEXT NULL,
        cadences LONGTEXT NULL,
        custom_schedule_available TINYINT(1) NOT NULL DEFAULT 0,
        rest_info LONGTEXT NULL,
        conditions LONGTEXT NULL,
        advances_available TINYINT(1) NOT NULL DEFAULT 0,
        base_facilities TEXT NULL,
        code_95_required TINYINT(1) NOT NULL DEFAULT 1,
        license_required TINYINT(1) NOT NULL DEFAULT 1,
        driver_card_required TINYINT(1) NOT NULL DEFAULT 1,
        experience_years_min INT(11) NOT NULL DEFAULT 1,
        languages LONGTEXT NULL,
        training_available TINYINT(1) NOT NULL DEFAULT 0,
        training_notes TEXT NULL,
        vehicle_make_model VARCHAR(191) NOT NULL DEFAULT 'MAN',
        emission_class VARCHAR(50) NOT NULL DEFAULT 'EURO 6',
        routes_type VARCHAR(50) NOT NULL DEFAULT 'pastovūs',
        comm_tools LONGTEXT NULL,
        contact_email VARCHAR(190) NULL,
        contact_phone VARCHAR(50) NULL,
        apply_url VARCHAR(255) NULL,
        show_apply_form TINYINT(1) NOT NULL DEFAULT 0,
        seo_title VARCHAR(255) NULL,
        seo_description TEXT NULL,
        page_id BIGINT(20) UNSIGNED NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        priority VARCHAR(20) NOT NULL DEFAULT 'įprastas',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY slug (slug),
        KEY is_active (is_active),
        KEY page_id (page_id)
    ) {$charset_collate};";

    $apps = lorem_jobs_table_apps();
    $sql_apps = "CREATE TABLE {$apps} (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        job_id BIGINT(20) UNSIGNED NOT NULL,
        name VARCHAR(190) NOT NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(100) NULL,
        message TEXT NULL,
        cv_url TEXT NULL,
        consent TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY job_id (job_id)
    ) {$charset_collate};";

    dbDelta($sql_jobs);
    dbDelta($sql_apps);

    // Default options
    add_option(LOREM_JOBS_OPTION_BASE_PATH, 'darbas');
    add_option(LOREM_JOBS_OPTION_STORE_APPS, 'yes');
    add_option(LOREM_JOBS_OPTION_BRAND_COLOR, '#0ea5e9');
    add_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_COUNT, '6');
    add_option(LOREM_JOBS_OPTION_DISPLAY_LAYOUT, 'grid');
    add_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_PER_ROW, '3');
    add_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_PAGINATION, 'yes');
    add_option(LOREM_JOBS_OPTION_DISPLAY_CARD_HEIGHT, 'auto');
    add_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_EXCERPT, 'yes');
    add_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_SALARY, 'yes');
    add_option(LOREM_JOBS_OPTION_DISPLAY_PRIMARY_COLOR, '#3b82f6');
    add_option(LOREM_JOBS_OPTION_DISPLAY_ACCENT_COLOR, '#10b981');
    add_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_FILTERS, 'yes');
    add_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_SEARCH, 'yes');
    add_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_CACHING, 'no');
    add_option(LOREM_JOBS_OPTION_FORM_SHORTCODE, '[forminator_form id="6373"]');
    add_option(LOREM_JOBS_OPTION_DISPLAY_MOBILE_CARDS_PER_ROW, '1');
    add_option(LOREM_JOBS_OPTION_DISPLAY_TABLET_CARDS_PER_ROW, '2');

    // Role & capability
    $role = add_role('hr_manager', __('HR Manager', 'lorem-job-listings'), ['read' => true]);
    if ($role instanceof WP_Role) {
        $role->add_cap(LOREM_JOBS_CAPABILITY);
    } else {
        // If role exists
        $role = get_role('hr_manager');
        if ($role) { $role->add_cap(LOREM_JOBS_CAPABILITY); }
    }
    // Ensure admins have it
    $admin = get_role('administrator');
    if ($admin && !$admin->has_cap(LOREM_JOBS_CAPABILITY)) {
        $admin->add_cap(LOREM_JOBS_CAPABILITY);
    }
});

register_deactivation_hook(__FILE__, function() {
    // keep data, nothing to do
});

// -------------------------------------------------------------
// Utilities
// -------------------------------------------------------------
function lorem_jobs_current_user_can() {
    return current_user_can(LOREM_JOBS_CAPABILITY) || current_user_can('manage_options');
}

function lorem_jobs_json_encode($data) {
    return wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function lorem_jobs_json_decode($json, $default = []) {
    $arr = json_decode((string)$json, true);
    return is_array($arr) ? $arr : $default;
}

function lorem_jobs_sanitize_bool($v) { return !empty($v) ? 1 : 0; }
function lorem_jobs_sanitize_textarea($v) { return wp_kses_post($v); }
function lorem_jobs_sanitize_varchar($v, $len=190) { return sanitize_text_field(mb_substr((string)$v, 0, $len)); }

function lorem_jobs_validate_slug_unique($slug, $exclude_id = 0) {
    global $wpdb; $table = lorem_jobs_table_jobs();
    $exists = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(1) FROM {$table} WHERE slug=%s AND id<>%d", $slug, $exclude_id));
    return $exists === 0;
}

function lorem_jobs_get($id) {
    global $wpdb; $table = lorem_jobs_table_jobs();
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id=%d", (int)$id), ARRAY_A);
    if (!$row) return null;
    // decode json fields
    foreach (['duties','salary_notes','cadences','rest_info','conditions','languages','comm_tools'] as $k) {
        $row[$k] = lorem_jobs_json_decode($row[$k], []);
    }
    return $row;
}

function lorem_jobs_get_by_slug($slug) {
    global $wpdb; $table = lorem_jobs_table_jobs();
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE slug=%s", $slug), ARRAY_A);
    if (!$row) return null;
    foreach (['duties','salary_notes','cadences','rest_info','conditions','languages','comm_tools'] as $k) {
        $row[$k] = lorem_jobs_json_decode($row[$k], []);
    }
    return $row;
}

function lorem_jobs_all($args = []) {
    global $wpdb; $table = lorem_jobs_table_jobs();
    $where = 'WHERE 1=1';
    $params = [];
    if (!empty($args['s'])) { $where .= ' AND (title LIKE %s OR excerpt LIKE %s)'; $like = '%' . $wpdb->esc_like($args['s']) . '%'; $params[]=$like; $params[]=$like; }
    if (isset($args['is_active'])) { $where .= ' AND is_active=%d'; $params[] = (int)$args['is_active']; }
    $sql = "SELECT * FROM {$table} {$where} ORDER BY updated_at DESC LIMIT 200";
    if ($params) { $sql = $wpdb->prepare($sql, ...$params); }
    $rows = $wpdb->get_results($sql, ARRAY_A);
    foreach ($rows as &$r) {
        foreach (['cadences','languages'] as $k) { $r[$k] = lorem_jobs_json_decode($r[$k], []); }
    }
    return $rows;
}

function lorem_jobs_save($data, $id = 0) {
    global $wpdb; $table = lorem_jobs_table_jobs();

    $payload = [
        'slug' => sanitize_title($data['slug'] ?? ''),
        'title' => sanitize_text_field($data['title'] ?? ''),
        'excerpt' => wp_kses_post($data['excerpt'] ?? ''),
        'location_country' => lorem_jobs_sanitize_varchar($data['location_country'] ?? 'Vokietija', 100),
        'duties' => lorem_jobs_json_encode($data['duties'] ?? []),
        'contract_type' => lorem_jobs_sanitize_varchar($data['contract_type'] ?? 'lt_darbo_sutartis', 50),
        'adr_required' => lorem_jobs_sanitize_bool($data['adr_required'] ?? 0),
        'salary_from' => isset($data['salary_from']) && $data['salary_from'] !== '' ? (float)$data['salary_from'] : null,
        'salary_to' => isset($data['salary_to']) && $data['salary_to'] !== '' ? (float)$data['salary_to'] : null,
        'currency' => lorem_jobs_sanitize_varchar($data['currency'] ?? 'EUR', 10),
        'salary_period' => lorem_jobs_sanitize_varchar($data['salary_period'] ?? 'per_month', 20),
        'salary_notes' => lorem_jobs_json_encode($data['salary_notes'] ?? []),
        'cadences' => lorem_jobs_json_encode($data['cadences'] ?? []),
        'custom_schedule_available' => lorem_jobs_sanitize_bool($data['custom_schedule_available'] ?? 0),
        'rest_info' => lorem_jobs_json_encode($data['rest_info'] ?? []),
        'conditions' => lorem_jobs_json_encode($data['conditions'] ?? []),
        'advances_available' => lorem_jobs_sanitize_bool($data['advances_available'] ?? 0),
        'base_facilities' => sanitize_text_field($data['base_facilities'] ?? ''),
        'code_95_required' => lorem_jobs_sanitize_bool($data['code_95_required'] ?? 1),
        'license_required' => lorem_jobs_sanitize_bool($data['license_required'] ?? 1),
        'driver_card_required' => lorem_jobs_sanitize_bool($data['driver_card_required'] ?? 1),
        'experience_years_min' => (int)($data['experience_years_min'] ?? 1),
        'languages' => lorem_jobs_json_encode($data['languages'] ?? []),
        'training_available' => lorem_jobs_sanitize_bool($data['training_available'] ?? 0),
        'training_notes' => sanitize_text_field($data['training_notes'] ?? ''),
        'vehicle_make_model' => lorem_jobs_sanitize_varchar($data['vehicle_make_model'] ?? 'MAN'),
        'emission_class' => lorem_jobs_sanitize_varchar($data['emission_class'] ?? 'EURO 6', 50),
        'routes_type' => lorem_jobs_sanitize_varchar($data['routes_type'] ?? 'pastovūs', 50),
        'comm_tools' => lorem_jobs_json_encode($data['comm_tools'] ?? []),
        'contact_email' => sanitize_email($data['contact_email'] ?? ''),
        'contact_phone' => lorem_jobs_sanitize_varchar($data['contact_phone'] ?? '', 50),
        'apply_url' => esc_url_raw($data['apply_url'] ?? ''),
        'show_apply_form' => lorem_jobs_sanitize_bool($data['show_apply_form'] ?? 0),
        'seo_title' => lorem_jobs_sanitize_varchar($data['seo_title'] ?? '', 255),
        'seo_description' => sanitize_text_field($data['seo_description'] ?? ''),
        'is_active' => lorem_jobs_sanitize_bool($data['is_active'] ?? 0),
        'priority' => lorem_jobs_sanitize_varchar($data['priority'] ?? 'įprastas', 20),
    ];

    // Validate
    $errors = [];
    if (!$payload['title']) { $errors[] = __('Pavadinimas privalomas', 'lorem-job-listings'); }
    if (!$payload['slug']) { $errors[] = __('Slug privalomas', 'lorem-job-listings'); }
    if ($payload['salary_from'] !== null && $payload['salary_to'] !== null && $payload['salary_from'] > $payload['salary_to']) {
        $errors[] = __('salary_from negali būti didesnis nei salary_to', 'lorem-job-listings');
    }
    if (empty($payload['show_apply_form'])) {
        if (empty($payload['contact_email']) && empty($payload['contact_phone']) && empty($payload['apply_url'])) {
            $errors[] = __('Reikalingas bent vienas kontaktas (el. paštas / telefonas / apply_url)', 'lorem-job-listings');
        }
    }
    if (!lorem_jobs_validate_slug_unique($payload['slug'], (int)$id)) {
        $errors[] = __('Slug turi būti unikalus', 'lorem-job-listings');
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    if ($id) {
        $wpdb->update($table, $payload, ['id' => (int)$id]);
        return ['ok' => true, 'id' => (int)$id];
    } else {
        $wpdb->insert($table, $payload);
        return ['ok' => true, 'id' => (int)$wpdb->insert_id];
    }
}

function lorem_jobs_delete($id, $also_trash_page = true) {
    global $wpdb; $table = lorem_jobs_table_jobs();
    $job = $wpdb->get_row($wpdb->prepare("SELECT page_id FROM {$table} WHERE id=%d", (int)$id));
    if ($job && $also_trash_page && $job->page_id) { wp_trash_post((int)$job->page_id); }
    $wpdb->delete($table, ['id' => (int)$id]);
}

// -------------------------------------------------------------
// Admin Menu & Router
// -------------------------------------------------------------
add_action('admin_menu', function() {
    $cap = LOREM_JOBS_CAPABILITY;
    add_menu_page(
        __('Lorem Job Listings', 'lorem-job-listings'),
        __('Lorem Job Listings', 'lorem-job-listings'),
        $cap,
        'lorem_jobs',
        'lorem_jobs_render_list',
        'dashicons-id',
        28
    );
add_submenu_page('lorem_jobs', __('All Jobs', 'lorem-job-listings'), __('All Jobs', 'lorem-job-listings'), $cap, 'lorem_jobs', 'lorem_jobs_render_list');
    add_submenu_page('lorem_jobs', __('Add New', 'lorem-job-listings'), __('Add New', 'lorem-job-listings'), $cap, 'lorem_jobs_add', 'lorem_jobs_render_edit');
    add_submenu_page('lorem_jobs', __('Rodymo nustatymai', 'lorem-job-listings'), __('Rodymo nustatymai', 'lorem-job-listings'), $cap, 'lorem_jobs_display', 'lorem_jobs_render_display_settings');
    add_submenu_page('lorem_jobs', __('Settings', 'lorem-job-listings'), __('Settings', 'lorem-job-listings'), $cap, 'lorem_jobs_settings', 'lorem_jobs_render_settings');
});

// -------------------------------------------------------------
// Admin: Shared UI helpers (zero dependency, minimal CSS)
// -------------------------------------------------------------
function lorem_jobs_admin_styles() {
    echo '<style>
    .lj-wrap{max-width:1080px}
    .lj-h{margin:12px 0 18px}
    .lj-table{width:100%;border-collapse:separate;border-spacing:0}
    .lj-table th,.lj-table td{padding:10px 12px;border-bottom:1px solid #e5e7eb;text-align:left}
    .lj-actions a{margin-right:8px}
    .lj-badge{display:inline-block;padding:4px 10px;border-radius:999px;background:#eef2ff}
    .lj-btn{display:inline-block;background:#0ea5e9;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none}
    .lj-btn.gray{background:#64748b}
    .lj-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .lj-grid .full{grid-column:1/-1}
    .lj-field label{font-weight:600;display:block;margin-bottom:6px}
    .lj-field input[type=text],.lj-field input[type=number],.lj-field input[type=email],.lj-field input[type=url], .lj-field textarea, .lj-field select{width:100%}
    .lj-sticky{position:sticky;top:12px;display:flex;gap:8px;align-items:center}
    .lj-notice{margin:8px 0;padding:10px 12px;border-left:4px solid #0ea5e9;background:#f0f9ff}
    @media (max-width: 900px){.lj-grid{grid-template-columns:1fr}}
    </style>';
}

function lorem_jobs_admin_nonce_field($action) {
    wp_nonce_field($action, $action . '_nonce');
}
function lorem_jobs_admin_check_nonce($action) {
    if (!isset($_POST[$action . '_nonce']) || !wp_verify_nonce($_POST[$action . '_nonce'], $action)) {
        wp_die(__('Neteisingas saugos raktas (nonce).', 'lorem-job-listings'));
    }
}

// -------------------------------------------------------------
// Admin: List screen
// -------------------------------------------------------------
function lorem_jobs_render_list() {
    if (!lorem_jobs_current_user_can()) { wp_die(__('Neturite teisių.', 'lorem-job-listings')); }

    // Handle actions
    if (isset($_GET['lj_action']) && $_GET['lj_action'] === 'delete' && isset($_GET['job'])) {
        check_admin_referer('lorem_jobs_delete_' . (int)$_GET['job']);
        $also = isset($_GET['also_page']) ? (int)$_GET['also_page'] : 1;
        lorem_jobs_delete((int)$_GET['job'], $also === 1);
        echo '<div class="notice notice-success"><p>' . esc_html__('Skelbimas ištrintas.', 'lorem-job-listings') . '</p></div>';
    }
    if (isset($_GET['lj_action']) && $_GET['lj_action'] === 'toggle' && isset($_GET['job'])) {
        check_admin_referer('lorem_jobs_toggle_' . (int)$_GET['job']);
        global $wpdb; $table = lorem_jobs_table_jobs();
        $row = $wpdb->get_row($wpdb->prepare("SELECT is_active FROM {$table} WHERE id=%d", (int)$_GET['job']));
        if ($row) { $wpdb->update($table, ['is_active' => $row->is_active ? 0 : 1], ['id' => (int)$_GET['job']]); }
    }

    $s = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
    $rows = lorem_jobs_all(['s' => $s]);

    echo '<div class="wrap lj-wrap">';
    echo '<h1 class="wp-heading-inline">' . esc_html__('Lorem Job Listings', 'lorem-job-listings') . '</h1> ';
    echo '<a class="page-title-action" href="' . esc_url(admin_url('admin.php?page=lorem_jobs_add')) . '">' . esc_html__('Add New', 'lorem-job-listings') . '</a>';
    echo '<hr class="wp-header-end" />';
    echo '<form method="get" style="margin:12px 0">';
    echo '<input type="hidden" name="page" value="lorem_jobs" />';
    echo '<input type="search" name="s" value="' . esc_attr($s) . '" placeholder="' . esc_attr__('Paieška…', 'lorem-job-listings') . '" /> ';
    submit_button(__('Search'), 'secondary', '', false);
    echo '</form>';

    lorem_jobs_admin_styles();

    echo '<table class="wp-list-table widefat fixed striped lj-table">';
    echo '<thead><tr>';
    echo '<th>' . esc_html__('Pavadinimas', 'lorem-job-listings') . '</th>';
    echo '<th>' . esc_html__('Atlyginimas', 'lorem-job-listings') . '</th>';
    echo '<th>' . esc_html__('Šalis', 'lorem-job-listings') . '</th>';
    echo '<th>' . esc_html__('Grafikas', 'lorem-job-listings') . '</th>';
    echo '<th>' . esc_html__('Nuoroda', 'lorem-job-listings') . '</th>';
    echo '<th>' . esc_html__('Statusas', 'lorem-job-listings') . '</th>';
    echo '<th>' . esc_html__('Data', 'lorem-job-listings') . '</th>';
    echo '</tr></thead><tbody>';

    if (empty($rows)) {
        echo '<tr><td colspan="7">' . esc_html__('Įrašų nėra.', 'lorem-job-listings') . '</td></tr>';
    } else {
        foreach ($rows as $r) {
            $salary = '';
            if ($r['salary_from'] !== null || $r['salary_to'] !== null) {
                $salary = sprintf(__('nuo %s – %s %s / mėn.', 'lorem-job-listings'),
                    $r['salary_from'] !== null ? number_format_i18n($r['salary_from']) : '—',
                    $r['salary_to'] !== null ? number_format_i18n($r['salary_to']) : '—',
                    esc_html($r['currency'])
                );
            }
            $sched = '';
            if (!empty($r['cadences'])) {
                $first = array_slice($r['cadences'], 0, 2);
                $more = max(0, count($r['cadences']) - 2);
                $sched = esc_html(implode(', ', $first)) . ($more ? ' +' . (int)$more : '');
            }
            $view_link = '';
            if (!empty($r['page_id'])) {
                $view_link = get_permalink((int)$r['page_id']);
            }
            $actions = [];
            $actions[] = '<a href="' . esc_url(admin_url('admin.php?page=lorem_jobs_edit&job=' . (int)$r['id'])) . '">' . esc_html__('Edit', 'lorem-job-listings') . '</a>';
            if ($view_link) { $actions[] = '<a href="' . esc_url($view_link) . '" target="_blank">' . esc_html__('View', 'lorem-job-listings') . '</a>'; }
            $toggle_url = wp_nonce_url(admin_url('admin.php?page=lorem_jobs&lj_action=toggle&job=' . (int)$r['id']), 'lorem_jobs_toggle_' . (int)$r['id']);
            $actions[] = '<a href="' . esc_url($toggle_url) . '">' . ($r['is_active'] ? esc_html__('Archyvuoti', 'lorem-job-listings') : esc_html__('Aktyvuoti', 'lorem-job-listings')) . '</a>';
            $del_url = wp_nonce_url(admin_url('admin.php?page=lorem_jobs&lj_action=delete&also_page=1&job=' . (int)$r['id']), 'lorem_jobs_delete_' . (int)$r['id']);
            $actions[] = '<a class="submitdelete" href="' . esc_url($del_url) . '" onclick="return confirm(\'' . esc_js(__('Taip pat ištrinti sugeneruotą puslapį?', 'lorem-job-listings')) . '\')">' . esc_html__('Delete', 'lorem-job-listings') . '</a>';

            echo '<tr>';
            echo '<td><strong><a href="' . esc_url(admin_url('admin.php?page=lorem_jobs_edit&job=' . (int)$r['id'])) . '">' . esc_html($r['title']) . '</a></strong><div class="row-actions lj-actions">' . implode(' | ', $actions) . '</div></td>';
            echo '<td>' . esc_html($salary) . '</td>';
            echo '<td>' . esc_html($r['location_country']) . '</td>';
            echo '<td>' . esc_html($sched) . '</td>';
            echo '<td>' . ($view_link ? '<a href="' . esc_url($view_link) . '" target="_blank">' . esc_html($view_link) . '</a>' : '—') . '</td>';
            echo '<td>' . ($r['is_active'] ? '<span class="lj-badge">' . esc_html__('Aktyvus', 'lorem-job-listings') . '</span>' : esc_html__('Archyvuotas', 'lorem-job-listings')) . '</td>';
            echo '<td>' . esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $r['updated_at'])) . '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody></table>';
    echo '</div>';
}

// -------------------------------------------------------------
// Admin: Add/Edit screen
// -------------------------------------------------------------
function lorem_jobs_render_edit() {
    if (!lorem_jobs_current_user_can()) { wp_die(__('Neturite teisių.', 'lorem-job-listings')); }

    $id = isset($_GET['job']) ? (int)$_GET['job'] : 0;
    $is_edit = $id > 0;
    $job = $is_edit ? lorem_jobs_get($id) : null;

    // Defaults
    $d = [
        'title' => 'Darbas su CE cisterna',
        'slug' => '',
        'excerpt' => '',
        'location_country' => 'Vokietija',
        'duties' => [],
        'contract_type' => 'lt_darbo_sutartis',
        'adr_required' => 0,
        'salary_from' => 3900,
        'salary_to' => 4030,
        'currency' => 'EUR',
        'salary_period' => 'per_month',
        'salary_notes' => ['komandiruotės + avansai pagal susitarimą'],
        'cadences' => ['6/3', '8/4', 'individualiai derinama'],
        'custom_schedule_available' => 0,
        'rest_info' => ['45 val. poilsis bazėje… (nemokamai)'],
        'conditions' => ['Lietuviška darbo sutartis', 'Apmokamos atostogos', 'Neatskaitome už žalas'],
        'advances_available' => 0,
        'base_facilities' => '',
        'code_95_required' => 1,
        'license_required' => 1,
        'driver_card_required' => 1,
        'experience_years_min' => 1,
        'languages' => ['ru','en','de'],
        'training_available' => 0,
        'training_notes' => '',
        'vehicle_make_model' => 'MAN',
        'emission_class' => 'EURO 6',
        'routes_type' => 'pastovūs',
        'comm_tools' => ['planšetė','navigacija','telefonas'],
        'contact_email' => '',
        'contact_phone' => '',
        'apply_url' => '',
        'show_apply_form' => 0,
        'seo_title' => '',
        'seo_description' => '',
        'is_active' => 1,
        'priority' => 'įprastas',
    ];
    if ($job) { $d = array_merge($d, $job); }

    // Handle submit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        lorem_jobs_admin_check_nonce('lorem_jobs_save');
        $data = [
            'title' => $_POST['title'] ?? '',
            'slug' => $_POST['slug'] ?: sanitize_title($_POST['title'] ?? ''),
            'excerpt' => $_POST['excerpt'] ?? '',
            'location_country' => $_POST['location_country'] ?? 'Vokietija',
            'duties' => array_filter(array_map('sanitize_text_field', array_map('trim', explode("\n", (string)($_POST['duties'] ?? ''))))),
            'contract_type' => $_POST['contract_type'] ?? 'lt_darbo_sutartis',
            'adr_required' => !empty($_POST['adr_required']) ? 1 : 0,
            'salary_from' => $_POST['salary_from'] ?? '',
            'salary_to' => $_POST['salary_to'] ?? '',
            'currency' => $_POST['currency'] ?? 'EUR',
            'salary_period' => $_POST['salary_period'] ?? 'per_month',
            'salary_notes' => array_filter(array_map('sanitize_text_field', array_map('trim', explode("\n", (string)($_POST['salary_notes'] ?? ''))))),
            'cadences' => array_filter(array_map('sanitize_text_field', array_map('trim', explode("\n", (string)($_POST['cadences'] ?? ''))))),
            'custom_schedule_available' => !empty($_POST['custom_schedule_available']) ? 1 : 0,
            'rest_info' => array_filter(array_map('sanitize_text_field', array_map('trim', explode("\n", (string)($_POST['rest_info'] ?? ''))))),
            'conditions' => array_filter(array_map('sanitize_text_field', array_map('trim', explode("\n", (string)($_POST['conditions'] ?? ''))))),
            'advances_available' => !empty($_POST['advances_available']) ? 1 : 0,
            'base_facilities' => $_POST['base_facilities'] ?? '',
            'code_95_required' => !empty($_POST['code_95_required']) ? 1 : 0,
            'license_required' => !empty($_POST['license_required']) ? 1 : 0,
            'driver_card_required' => !empty($_POST['driver_card_required']) ? 1 : 0,
            'experience_years_min' => (int)($_POST['experience_years_min'] ?? 1),
            'languages' => isset($_POST['languages']) ? array_values(array_map('sanitize_text_field', (array)$_POST['languages'])) : [],
            'training_available' => !empty($_POST['training_available']) ? 1 : 0,
            'training_notes' => $_POST['training_notes'] ?? '',
            'vehicle_make_model' => $_POST['vehicle_make_model'] ?? 'MAN',
            'emission_class' => $_POST['emission_class'] ?? 'EURO 6',
            'routes_type' => $_POST['routes_type'] ?? 'pastovūs',
            'comm_tools' => isset($_POST['comm_tools']) ? array_values(array_map('sanitize_text_field', (array)$_POST['comm_tools'])) : [],
            'contact_email' => $_POST['contact_email'] ?? '',
            'contact_phone' => $_POST['contact_phone'] ?? '',
            'apply_url' => $_POST['apply_url'] ?? '',
            'show_apply_form' => !empty($_POST['show_apply_form']) ? 1 : 0,
            'seo_title' => $_POST['seo_title'] ?? '',
            'seo_description' => $_POST['seo_description'] ?? '',
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
            'priority' => $_POST['priority'] ?? 'įprastas',
        ];
        $res = lorem_jobs_save($data, $is_edit ? $id : 0);
        if ($res['ok']) {
            $id = (int)$res['id'];
            // Publish/Update triggers page generation
            if (isset($_POST['publish'])) {
                $page_id = lorem_jobs_generate_or_update_page($id);
                if ($page_id) {
                    global $wpdb; $table = lorem_jobs_table_jobs();
                    $wpdb->update($table, ['page_id' => (int)$page_id], ['id' => $id]);
                }
            }
            $redir = admin_url('admin.php?page=lorem_jobs_edit&job=' . $id . '&updated=1');
            wp_safe_redirect($redir); exit;
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html(implode(' ', (array)$res['errors'])) . '</p></div>';
            $d = array_merge($d, $data);
        }
    }

    echo '<div class="wrap lj-wrap">';
    echo '<h1 class="wp-heading-inline">' . ($is_edit ? esc_html__('Redaguoti skelbimą', 'lorem-job-listings') : esc_html__('Naujas skelbimas', 'lorem-job-listings')) . '</h1>';
    echo ' <a class="page-title-action" href="' . esc_url(admin_url('admin.php?page=lorem_jobs')) . '">' . esc_html__('Atgal į sąrašą', 'lorem-job-listings') . '</a>';
    if (isset($_GET['updated'])) { echo '<div class="notice notice-success"><p>' . esc_html__('Išsaugota.', 'lorem-job-listings') . '</p></div>'; }

    lorem_jobs_admin_styles();

    echo '<form method="post" action="" style="margin-top:12px">';
    lorem_jobs_admin_nonce_field('lorem_jobs_save');

    echo '<div class="lj-grid">';

    // Left column main fields
    echo '<div>';
    echo '<div class="lj-field"><label>' . esc_html__('Pavadinimas', 'lorem-job-listings') . '</label><input type="text" name="title" value="' . esc_attr($d['title']) . '" required /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Slug', 'lorem-job-listings') . '</label><input type="text" name="slug" value="' . esc_attr($d['slug']) . '" placeholder="darbas-su-ce-cisterna" required /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Trumpas aprašas', 'lorem-job-listings') . '</label><textarea name="excerpt" rows="3">' . esc_textarea($d['excerpt']) . '</textarea></div>';

    echo '<h2 class="lj-h">' . esc_html__('Pagrindinė informacija', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-field"><label>' . esc_html__('Šalis', 'lorem-job-listings') . '</label><input type="text" name="location_country" value="' . esc_attr($d['location_country']) . '" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Darbo pobūdis (kiekviena eilutė – atskiras punktas)', 'lorem-job-listings') . '</label><textarea name="duties" rows="4">' . esc_textarea(implode("\n", (array)$d['duties'])) . '</textarea></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Sutarties tipas', 'lorem-job-listings') . '</label><select name="contract_type">';
    foreach ([ 'lt_darbo_sutartis' => 'LT darbo sutartis', 'kita' => 'Kita' ] as $k=>$lbl) {
        echo '<option value="' . esc_attr($k) . '" ' . selected($d['contract_type'], $k, false) . '>' . esc_html($lbl) . '</option>';
    }
    echo '</select></div>';
    echo '<label><input type="checkbox" name="adr_required" ' . checked($d['adr_required'], 1, false) . ' /> ' . esc_html__('ADR reikalingas', 'lorem-job-listings') . '</label>';

    echo '<h2 class="lj-h">' . esc_html__('Atlyginimas', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-grid">';
    echo '<div class="lj-field"><label>' . esc_html__('Nuo', 'lorem-job-listings') . '</label><input type="number" step="0.01" name="salary_from" value="' . esc_attr($d['salary_from']) . '" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Iki', 'lorem-job-listings') . '</label><input type="number" step="0.01" name="salary_to" value="' . esc_attr($d['salary_to']) . '" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Valiuta', 'lorem-job-listings') . '</label><select name="currency">';
    foreach (['EUR'=>'EUR'] as $k=>$lbl) { echo '<option value="' . esc_attr($k) . '" ' . selected($d['currency'],$k,false) . '>' . esc_html($lbl) . '</option>'; }
    echo '</select></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Laikotarpis', 'lorem-job-listings') . '</label><select name="salary_period">';
    foreach (['per_month'=>__('per mėn.', 'lorem-job-listings')] as $k=>$lbl) { echo '<option value="' . esc_attr($k) . '" ' . selected($d['salary_period'],$k,false) . '>' . esc_html($lbl) . '</option>'; }
    echo '</select></div>';
    echo '</div>';
    echo '<div class="lj-field"><label>' . esc_html__('Pastabos (eilutėmis)', 'lorem-job-listings') . '</label><textarea name="salary_notes" rows="3">' . esc_textarea(implode("\n", (array)$d['salary_notes'])) . '</textarea></div>';

    echo '<h2 class="lj-h">' . esc_html__('Grafikas / Poilsis', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-field"><label>' . esc_html__('Kadencijos (eilutėmis, pvz.: 6/3)', 'lorem-job-listings') . '</label><textarea name="cadences" rows="3">' . esc_textarea(implode("\n", (array)$d['cadences'])) . '</textarea></div>';
    echo '<label><input type="checkbox" name="custom_schedule_available" ' . checked($d['custom_schedule_available'], 1, false) . ' /> ' . esc_html__('Individualus grafikas galimas', 'lorem-job-listings') . '</label>';
    echo '<div class="lj-field"><label>' . esc_html__('Poilsio informacija', 'lorem-job-listings') . '</label><textarea name="rest_info" rows="3">' . esc_textarea(implode("\n", (array)$d['rest_info'])) . '</textarea></div>';

    echo '<h2 class="lj-h">' . esc_html__('Sąlygos / Nauda', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-field"><label>' . esc_html__('Sąlygos (eilutėmis)', 'lorem-job-listings') . '</label><textarea name="conditions" rows="4">' . esc_textarea(implode("\n", (array)$d['conditions'])) . '</textarea></div>';
    echo '<label><input type="checkbox" name="advances_available" ' . checked($d['advances_available'], 1, false) . ' /> ' . esc_html__('Avansai galimi', 'lorem-job-listings') . '</label>';
    echo '<div class="lj-field"><label>' . esc_html__('Bazės patogumai', 'lorem-job-listings') . '</label><input type="text" name="base_facilities" value="' . esc_attr($d['base_facilities']) . '" /></div>';

    echo '<h2 class="lj-h">' . esc_html__('Reikalavimai', 'lorem-job-listings') . '</h2>';
    echo '<label><input type="checkbox" name="code_95_required" ' . checked($d['code_95_required'], 1, false) . ' /> 95 kodas</label><br/>';
    echo '<label><input type="checkbox" name="license_required" ' . checked($d['license_required'], 1, false) . ' /> Vairuotojo pažymėjimas</label><br/>';
    echo '<label><input type="checkbox" name="driver_card_required" ' . checked($d['driver_card_required'], 1, false) . ' /> Vairuotojo kortelė</label><br/>';
    echo '<div class="lj-field"><label>' . esc_html__('Patirtis (metai, min)', 'lorem-job-listings') . '</label><input type="number" name="experience_years_min" value="' . esc_attr($d['experience_years_min']) . '" min="0" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Kalbos (Ctrl/⌘ pasirinkti kelias)', 'lorem-job-listings') . '</label><select name="languages[]" multiple size="4">';
    foreach ([ 'lt'=>'Lietuvių', 'ru'=>'Rusų', 'en'=>'Anglų', 'de'=>'Vokiečių' ] as $k=>$lbl) {
        $sel = in_array($k, (array)$d['languages'], true) ? 'selected' : '';
        echo '<option value="' . esc_attr($k) . '" ' . $sel . '>' . esc_html($lbl) . '</option>';
    }
    echo '</select></div>';
    echo '<label><input type="checkbox" name="training_available" ' . checked($d['training_available'], 1, false) . ' /> ' . esc_html__('Mokymai galimi', 'lorem-job-listings') . '</label>';
    echo '<div class="lj-field"><label>' . esc_html__('Mokymų pastabos', 'lorem-job-listings') . '</label><input type="text" name="training_notes" value="' . esc_attr($d['training_notes']) . '" /></div>';

    echo '<h2 class="lj-h">' . esc_html__('Transportas / Maršrutai', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-field"><label>' . esc_html__('Markė / modelis', 'lorem-job-listings') . '</label><input type="text" name="vehicle_make_model" value="' . esc_attr($d['vehicle_make_model']) . '" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Emisijos klasė', 'lorem-job-listings') . '</label><input type="text" name="emission_class" value="' . esc_attr($d['emission_class']) . '" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Maršrutai', 'lorem-job-listings') . '</label><select name="routes_type">';
    foreach ([ 'pastovūs'=>'Pastovūs', 'kintantys'=>'Kintantys' ] as $k=>$lbl) { echo '<option value="' . esc_attr($k) . '" ' . selected($d['routes_type'],$k,false) . '>' . esc_html($lbl) . '</option>'; }
    echo '</select></div>';
    echo '<div class="lj-field"><label>' . esc_html__('Bendravimo priemonės (Ctrl/⌘ pasirinkti kelias)', 'lorem-job-listings') . '</label><select name="comm_tools[]" multiple size="3">';
    foreach (['planšetė','navigacija','telefonas'] as $lbl) { $sel = in_array($lbl, (array)$d['comm_tools'], true) ? 'selected' : ''; echo '<option ' . $sel . '>' . esc_html($lbl) . '</option>'; }
    echo '</select></div>';

    echo '<h2 class="lj-h">' . esc_html__('Kontaktai / CTA', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-field"><label>El. paštas</label><input type="email" name="contact_email" value="' . esc_attr($d['contact_email']) . '" /></div>';
    echo '<div class="lj-field"><label>Telefonas</label><input type="text" name="contact_phone" value="' . esc_attr($d['contact_phone']) . '" /></div>';
    echo '<div class="lj-field"><label>Apply URL</label><input type="url" name="apply_url" value="' . esc_attr($d['apply_url']) . '" /></div>';
    echo '<label><input type="checkbox" name="show_apply_form" ' . checked($d['show_apply_form'], 1, false) . ' /> ' . esc_html__('Rodyti vidinę paraiškos formą', 'lorem-job-listings') . '</label>';

    echo '<h2 class="lj-h">' . esc_html__('SEO & Puslapis', 'lorem-job-listings') . '</h2>';
    echo '<div class="lj-field"><label>' . esc_html__('SEO pavadinimas', 'lorem-job-listings') . '</label><input type="text" name="seo_title" value="' . esc_attr($d['seo_title']) . '" /></div>';
    echo '<div class="lj-field"><label>' . esc_html__('SEO aprašymas', 'lorem-job-listings') . '</label><textarea name="seo_description" rows="2">' . esc_textarea($d['seo_description']) . '</textarea></div>';

    echo '</div>'; // end left

    // Right column actions
    echo '<div>';
    echo '<div class="lj-sticky">';
    echo '<label><input type="checkbox" name="is_active" ' . checked($d['is_active'], 1, false) . ' /> ' . esc_html__('Aktyvus', 'lorem-job-listings') . '</label>';
    echo '</div>';

    echo '<div class="postbox" style="padding:12px">';
    echo '<p><strong>' . esc_html__('Veiksmai', 'lorem-job-listings') . '</strong></p>';
    echo '<p><button type="submit" name="save" class="button button-secondary">' . esc_html__('Išsaugoti juodraštį', 'lorem-job-listings') . '</button></p>';
    echo '<p><button type="submit" name="publish" class="button button-primary">' . esc_html($is_edit ? __('Publikuoti/Atnaujinti', 'lorem-job-listings') : __('Publikuoti', 'lorem-job-listings')) . '</button></p>';
    if (!empty($d['page_id'])) {
        $link = get_permalink((int)$d['page_id']);
        if ($link) {
            echo '<p><a class="button" href="' . esc_url($link) . '" target="_blank">' . esc_html__('Peržiūra', 'lorem-job-listings') . '</a></p>';
        }
    }
    echo '</div>';

    echo '</div>'; // end right

    echo '</div>'; // grid

    echo '</form>';
    echo '</div>';
}

// Alias for edit route to support list action link
add_action('admin_menu', function(){
    add_submenu_page(null, __('Edit Job', 'lorem-job-listings'), __('Edit Job', 'lorem-job-listings'), LOREM_JOBS_CAPABILITY, 'lorem_jobs_edit', 'lorem_jobs_render_edit');
});

// -------------------------------------------------------------
// Admin: Settings
// -------------------------------------------------------------
function lorem_jobs_render_settings() {
    if (!lorem_jobs_current_user_can()) { wp_die(__('Neturite teisių.', 'lorem-job-listings')); }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        lorem_jobs_admin_check_nonce('lorem_jobs_settings');
        update_option(LOREM_JOBS_OPTION_BASE_PATH, sanitize_title($_POST['base_path'] ?? 'darbas'));
        update_option(LOREM_JOBS_OPTION_STORE_APPS, !empty($_POST['store_apps']) ? 'yes' : 'no');
        update_option(LOREM_JOBS_OPTION_BRAND_COLOR, sanitize_hex_color($_POST['brand_color'] ?? '#0ea5e9'));
        echo '<div class="notice notice-success"><p>' . esc_html__('Nustatymai išsaugoti.', 'lorem-job-listings') . '</p></div>';
    }

    $base = get_option(LOREM_JOBS_OPTION_BASE_PATH, 'darbas');
    $store = get_option(LOREM_JOBS_OPTION_STORE_APPS, 'yes');
    $color = get_option(LOREM_JOBS_OPTION_BRAND_COLOR, '#0ea5e9');

    echo '<div class="wrap lj-wrap">';
    echo '<h1>' . esc_html__('Nustatymai', 'lorem-job-listings') . '</h1>';
    lorem_jobs_admin_styles();
    echo '<form method="post">';
    lorem_jobs_admin_nonce_field('lorem_jobs_settings');
    echo '<div class="lj-field"><label>' . esc_html__('Puslapio bazinis kelias', 'lorem-job-listings') . ' (/darbas)</label><input type="text" name="base_path" value="' . esc_attr($base) . '" /></div>';
    echo '<label><input type="checkbox" name="store_apps" ' . checked($store, 'yes', false) . ' /> ' . esc_html__('Saugoti paraiškas DB', 'lorem-job-listings') . '</label>';
    echo '<div class="lj-field"><label>' . esc_html__('Prekinė spalva (hero/badge)', 'lorem-job-listings') . '</label><input type="text" name="brand_color" value="' . esc_attr($color) . '" /></div>';
    submit_button();
    echo '</form>';
    echo '</div>';
}

// -------------------------------------------------------------
// Page generation and locking
// -------------------------------------------------------------
function lorem_jobs_generate_or_update_page($job_id) {
    $job = lorem_jobs_get($job_id);
    if (!$job) { return 0; }

    $base = get_option(LOREM_JOBS_OPTION_BASE_PATH, 'darbas');
    $path = trailingslashit('/' . ltrim($base, '/')) . $job['slug'];

    // Find existing page by meta
    $page_id = (int)($job['page_id'] ?? 0);
    if ($page_id) {
        $p = get_post($page_id);
        if ($p && $p->post_type === 'page') {
            // Update
            wp_update_post([
                'ID' => $p->ID,
                'post_name' => $job['slug'],
                'post_title' => $job['seo_title'] ?: $job['title'],
                'post_status' => $job['is_active'] ? 'publish' : 'draft',
            ]);
            update_post_meta($p->ID, LOREM_JOBS_MANAGED_META, 1);
            update_post_meta($p->ID, LOREM_JOBS_JOB_ID_META, (int)$job_id);
            return $p->ID;
        }
    }

    // Create new page
    $page = [
        'post_type' => 'page',
        'post_status' => $job['is_active'] ? 'publish' : 'draft',
        'post_title' => $job['seo_title'] ?: $job['title'],
        'post_name' => $job['slug'],
        'post_parent' => 0,
        'post_content' => __('Šis puslapis valdomas Lorem Job Listings įskiepio.', 'lorem-job-listings'),
        'comment_status' => 'closed',
    ];
    $new_id = wp_insert_post($page);
    if (!is_wp_error($new_id)) {
        update_post_meta($new_id, LOREM_JOBS_MANAGED_META, 1);
        update_post_meta($new_id, LOREM_JOBS_JOB_ID_META, (int)$job_id);
        return (int)$new_id;
    }
    return 0;
}

// Disable block editor and editing UI for managed pages
add_filter('use_block_editor_for_post', function($use, $post){
    if ($post && $post->post_type === 'page' && (int)get_post_meta($post->ID, LOREM_JOBS_MANAGED_META, true) === 1) { return false; }
    return $use;
}, 10, 2);

add_filter('page_row_actions', function($actions, $post){
    if ($post->post_type === 'page' && (int)get_post_meta($post->ID, LOREM_JOBS_MANAGED_META, true) === 1) {
        unset($actions['edit']);
        $actions['managed'] = '<span style="color:#64748b">' . esc_html__('Tvarkoma įskiepio', 'lorem-job-listings') . '</span>';
    }
    return $actions;
}, 10, 2);

add_action('admin_notices', function(){
    global $pagenow, $post;
    if (in_array($pagenow, ['post.php','post-new.php'], true) && $post && $post->post_type==='page' && (int)get_post_meta($post->ID, LOREM_JOBS_MANAGED_META, true)===1) {
        echo '<div class="notice notice-info"><p>' . esc_html__('Šis puslapis valdomas Lorem Job Listings įskiepio ir negali būti redaguojamas rankiniu būdu.', 'lorem-job-listings') . '</p></div>';
    }
});

// Render managed page content
add_filter('the_content', function($content){
    if (!is_singular('page')) return $content;
    $post_id = get_queried_object_id();
    if ((int)get_post_meta($post_id, LOREM_JOBS_MANAGED_META, true) !== 1) return $content;

    $job_id = (int)get_post_meta($post_id, LOREM_JOBS_JOB_ID_META, true);
    $job = $job_id ? lorem_jobs_get($job_id) : null;
    if (!$job || !$job['is_active']) {
        return '<p>' . esc_html__('Skelbimas nerastas arba neaktyvus.', 'lorem-job-listings') . '</p>';
    }

    ob_start();
    lorem_jobs_render_modern_css();
    lorem_jobs_render_single_job_modern($job);
    
    // JSON-LD Schema.org JobPosting
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'JobPosting',
        'title' => $job['title'],
        'description' => wp_strip_all_tags($job['excerpt']),
        'employmentType' => 'FULL_TIME',
        'jobLocation' => [ 'addressCountry' => $job['location_country'] ],
        'datePosted' => mysql2date('c', $job['created_at']),
        'validThrough' => mysql2date('c', date('Y-m-d', strtotime('+6 months'))),
    ];
    if ($job['salary_from'] !== null || $job['salary_to'] !== null) {
        $schema['baseSalary'] = [
            '@type' => 'MonetaryAmount',
            'currency' => $job['currency'],
            'value' => [
                '@type' => 'QuantitativeValue',
                'minValue' => $job['salary_from'] !== null ? (float)$job['salary_from'] : null,
                'maxValue' => $job['salary_to'] !== null ? (float)$job['salary_to'] : null,
                'unitText' => 'MONTH',
            ],
        ];
    }
    ?>
    <script type="application/ld+json"><?php echo wp_json_encode($schema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT); ?></script>
    <?php
    return ob_get_clean();
});

// -------------------------------------------------------------
// Handle Applications (admin-post)
// -------------------------------------------------------------
add_action('admin_post_nopriv_lorem_job_apply', 'lorem_jobs_handle_apply');
add_action('admin_post_lorem_job_apply', 'lorem_jobs_handle_apply');
function lorem_jobs_handle_apply() {
    $job_id = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;
    if (!$job_id || !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'lorem_job_apply_' . $job_id)) { wp_die(__('Neleistina užklausa.', 'lorem-job-listings')); }

    $name = sanitize_text_field($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $phone = sanitize_text_field($_POST['phone'] ?? '');
    $message = sanitize_textarea_field($_POST['message'] ?? '');
    $consent = !empty($_POST['consent']);

    $cv_url = '';
    if (!empty($_FILES['cv']['name'])) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $overrides = ['test_form' => false];
        $file = wp_handle_upload($_FILES['cv'], $overrides);
        if (!isset($file['error'])) { $cv_url = $file['url']; }
    }

    $job = lorem_jobs_get($job_id);
    if ($job && get_option(LOREM_JOBS_OPTION_STORE_APPS, 'yes') === 'yes') {
        global $wpdb; $table = lorem_jobs_table_apps();
        $wpdb->insert($table, [
            'job_id' => $job_id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'cv_url' => $cv_url,
            'consent' => $consent ? 1 : 0,
        ]);
    }

    // Send email
    $to = $job && $job['contact_email'] ? $job['contact_email'] : get_option('admin_email');
    $subject = sprintf(__('Nauja paraiška: %s', 'lorem-job-listings'), $job ? $job['title'] : '');
    $body = "Vardas: {$name}\nEmail: {$email}\nTel.: {$phone}\n\nŽinutė:\n{$message}\n\nCV: {$cv_url}";
    wp_mail($to, $subject, $body);

    wp_safe_redirect(add_query_arg('applied', '1', wp_get_referer() ?: home_url()));
    exit;
}

// -------------------------------------------------------------
// Display Settings Admin Page
// -------------------------------------------------------------
function lorem_jobs_render_display_settings() {
    if (!lorem_jobs_current_user_can()) { wp_die(__('Neturite teisių.', 'lorem-job-listings')); }

    if (isset($_POST['lj_save_display'])) {
        lorem_jobs_admin_check_nonce('lj_save_display');
        
        // Basic shortcode settings
        update_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_COUNT, (int)($_POST['cards_count'] ?? 6));
        update_option(LOREM_JOBS_OPTION_DISPLAY_LAYOUT, sanitize_text_field($_POST['layout'] ?? 'grid'));
        update_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_PER_ROW, (int)($_POST['cards_per_row'] ?? 3));
        update_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_PAGINATION, !empty($_POST['show_pagination']) ? 'yes' : 'no');
        
        // Card appearance settings
        update_option(LOREM_JOBS_OPTION_DISPLAY_CARD_HEIGHT, sanitize_text_field($_POST['card_height'] ?? 'auto'));
        update_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_EXCERPT, !empty($_POST['show_excerpt']) ? 'yes' : 'no');
        update_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_SALARY, !empty($_POST['show_salary']) ? 'yes' : 'no');
        
        // Colors and branding - fix hex validation to ensure color is saved
        $primary_color = sanitize_text_field($_POST['primary_color'] ?? '#3b82f6');
        $accent_color = sanitize_text_field($_POST['accent_color'] ?? '#10b981');
        if (!preg_match('/^#[a-f0-9]{6}$/i', $primary_color)) $primary_color = '#3b82f6';
        if (!preg_match('/^#[a-f0-9]{6}$/i', $accent_color)) $accent_color = '#10b981';
        update_option(LOREM_JOBS_OPTION_DISPLAY_PRIMARY_COLOR, $primary_color);
        update_option(LOREM_JOBS_OPTION_DISPLAY_ACCENT_COLOR, $accent_color);
        
        // Filter and search options
        update_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_FILTERS, !empty($_POST['enable_filters']) ? 'yes' : 'no');
        update_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_SEARCH, !empty($_POST['enable_search']) ? 'yes' : 'no');
        
        // Form integration - strip quotes to prevent issues
        $form_shortcode = sanitize_text_field($_POST['form_shortcode'] ?? '[forminator_form id=6373]');
        $form_shortcode = str_replace(['"', "'"], '', $form_shortcode);
        update_option(LOREM_JOBS_OPTION_FORM_SHORTCODE, $form_shortcode);
        
        // Card interaction settings
        update_option('lorem_jobs_enable_card_click', !empty($_POST['enable_card_click']) ? 'yes' : 'no');
        update_option('lorem_jobs_open_in_new_tab', !empty($_POST['open_in_new_tab']) ? 'yes' : 'no');
        
        // Mobile responsiveness
        update_option(LOREM_JOBS_OPTION_DISPLAY_MOBILE_CARDS_PER_ROW, (int)($_POST['mobile_cards_per_row'] ?? 1));
        update_option(LOREM_JOBS_OPTION_DISPLAY_TABLET_CARDS_PER_ROW, (int)($_POST['tablet_cards_per_row'] ?? 2));
        
        // Performance
        update_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_CACHING, !empty($_POST['enable_caching']) ? 'yes' : 'no');
        
        echo '<div class="notice notice-success"><p>' . esc_html__('Nustatymai išsaugoti.', 'lorem-job-listings') . '</p></div>';
    }

    // Get current values
    $cards_count = get_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_COUNT, '6');
    $layout = get_option(LOREM_JOBS_OPTION_DISPLAY_LAYOUT, 'grid');
    $cards_per_row = get_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_PER_ROW, '3');
    $show_pagination = get_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_PAGINATION, 'yes');
    $card_height = get_option(LOREM_JOBS_OPTION_DISPLAY_CARD_HEIGHT, 'auto');
    $show_excerpt = get_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_EXCERPT, 'yes');
    $show_salary = get_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_SALARY, 'yes');
    $primary_color = get_option(LOREM_JOBS_OPTION_DISPLAY_PRIMARY_COLOR, '#3b82f6');
    $accent_color = get_option(LOREM_JOBS_OPTION_DISPLAY_ACCENT_COLOR, '#10b981');
    $enable_filters = get_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_FILTERS, 'yes');
    $enable_search = get_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_SEARCH, 'yes');
    $form_shortcode = get_option(LOREM_JOBS_OPTION_FORM_SHORTCODE, '[forminator_form id="6373"]');
    $mobile_cards_per_row = get_option(LOREM_JOBS_OPTION_DISPLAY_MOBILE_CARDS_PER_ROW, '1');
    $tablet_cards_per_row = get_option(LOREM_JOBS_OPTION_DISPLAY_TABLET_CARDS_PER_ROW, '2');
    $enable_caching = get_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_CACHING, 'no');

    lorem_jobs_admin_styles();
    ?>
    <div class="wrap lj-wrap">
        <h1><?php echo esc_html__('Rodymo nustatymai', 'lorem-job-listings'); ?></h1>
        
        <form method="post">
            <?php lorem_jobs_admin_nonce_field('lj_save_display'); ?>
            
            <!-- Shortcode Settings -->
            <h2 class="lj-h"><?php echo esc_html__('Shortcode nustatymai', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><?php echo esc_html__('Numatytų kortelių skaičius', 'lorem-job-listings'); ?></label>
                    <input type="number" name="cards_count" value="<?php echo esc_attr($cards_count); ?>" min="1" max="50" />
                </div>
                <div class="lj-field">
                    <label><?php echo esc_html__('Kortelių eilėje (desktop)', 'lorem-job-listings'); ?></label>
                    <select name="cards_per_row">
                        <option value="2" <?php selected($cards_per_row, '2'); ?>>2</option>
                        <option value="3" <?php selected($cards_per_row, '3'); ?>>3</option>
                        <option value="4" <?php selected($cards_per_row, '4'); ?>>4</option>
                    </select>
                </div>
                <div class="lj-field">
                    <label><?php echo esc_html__('Išdėstymo tipas', 'lorem-job-listings'); ?></label>
                    <label><input type="radio" name="layout" value="grid" <?php checked($layout, 'grid'); ?> /> <?php echo esc_html__('Tinklelis', 'lorem-job-listings'); ?></label><br/>
                    <label><input type="radio" name="layout" value="list" <?php checked($layout, 'list'); ?> /> <?php echo esc_html__('Sąrašas', 'lorem-job-listings'); ?></label>
                </div>
                <div class="lj-field">
                    <label><input type="checkbox" name="show_pagination" <?php checked($show_pagination, 'yes'); ?> /> <?php echo esc_html__('Rodyti "Rodyti daugiau" mygtuką', 'lorem-job-listings'); ?></label>
                </div>
            </div>

            <!-- Card Appearance -->
            <h2 class="lj-h"><?php echo esc_html__('Kortelių išvaizda', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><?php echo esc_html__('Kortelių aukštis', 'lorem-job-listings'); ?></label>
                    <select name="card_height">
                        <option value="auto" <?php selected($card_height, 'auto'); ?>><?php echo esc_html__('Automatinis', 'lorem-job-listings'); ?></option>
                        <option value="fixed" <?php selected($card_height, 'fixed'); ?>><?php echo esc_html__('Fiksuotas', 'lorem-job-listings'); ?></option>
                    </select>
                </div>
                <div class="lj-field">
                    <label><input type="checkbox" name="show_excerpt" <?php checked($show_excerpt, 'yes'); ?> /> <?php echo esc_html__('Rodyti aprašymo ištrauka', 'lorem-job-listings'); ?></label>
                </div>
                <div class="lj-field">
                    <label><input type="checkbox" name="show_salary" <?php checked($show_salary, 'yes'); ?> /> <?php echo esc_html__('Visada rodyti atlyginimą', 'lorem-job-listings'); ?></label>
                </div>
            </div>

            <!-- Colors & Branding -->
            <h2 class="lj-h"><?php echo esc_html__('Spalvos ir prekės ženklas', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><?php echo esc_html__('Pagrindinė spalva', 'lorem-job-listings'); ?></label>
                    <input type="color" name="primary_color" value="<?php echo esc_attr($primary_color); ?>" />
                </div>
                <div class="lj-field">
                    <label><?php echo esc_html__('Akcento spalva', 'lorem-job-listings'); ?></label>
                    <input type="color" name="accent_color" value="<?php echo esc_attr($accent_color); ?>" />
                </div>
            </div>

            <!-- Form Integration -->
            <h2 class="lj-h"><?php echo esc_html__('Formų integracija', 'lorem-job-listings'); ?></h2>
            <div class="lj-field full">
                <label><?php echo esc_html__('Formos shortcode darbo puslapiuose', 'lorem-job-listings'); ?></label>
                <input type="text" name="form_shortcode" value="<?php echo esc_attr(str_replace('"', '&quot;', $form_shortcode)); ?>" placeholder="[forminator_form id=6373]" />
                <p style="color:#666;font-size:13px;"><?php echo esc_html__('Šis shortcode bus automatiškai įtrauktas į kiekvieną darbo skelbimo puslapį (nenaudokite &quot; simbolių)', 'lorem-job-listings'); ?></p>
            </div>
            
            <!-- Card Interaction -->
            <h2 class="lj-h"><?php echo esc_html__('Kortelių sąveikos nustatymai', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><input type="checkbox" name="enable_card_click" <?php checked(get_option('lorem_jobs_enable_card_click', 'no'), 'yes'); ?> /> <?php echo esc_html__('Visa kortelė paspaudžiama', 'lorem-job-listings'); ?></label>
                </div>
                <div class="lj-field">
                    <label><input type="checkbox" name="open_in_new_tab" <?php checked(get_option('lorem_jobs_open_in_new_tab', 'no'), 'yes'); ?> /> <?php echo esc_html__('Atidaryti naujame lange', 'lorem-job-listings'); ?></label>
                </div>
            </div>

            <!-- Layout Options -->
            <h2 class="lj-h"><?php echo esc_html__('Responzyvaus dizaino nustatymai', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><?php echo esc_html__('Kortelių eilėje (mobilus)', 'lorem-job-listings'); ?></label>
                    <select name="mobile_cards_per_row">
                        <option value="1" <?php selected($mobile_cards_per_row, '1'); ?>>1</option>
                        <option value="2" <?php selected($mobile_cards_per_row, '2'); ?>>2</option>
                    </select>
                </div>
                <div class="lj-field">
                    <label><?php echo esc_html__('Kortelių eilėje (planšetės)', 'lorem-job-listings'); ?></label>
                    <select name="tablet_cards_per_row">
                        <option value="2" <?php selected($tablet_cards_per_row, '2'); ?>>2</option>
                        <option value="3" <?php selected($tablet_cards_per_row, '3'); ?>>3</option>
                    </select>
                </div>
            </div>

            <!-- Filter Options -->
            <h2 class="lj-h"><?php echo esc_html__('Filtravimo galimybės', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><input type="checkbox" name="enable_filters" <?php checked($enable_filters, 'yes'); ?> /> <?php echo esc_html__('Įjungti šalies filtravimą', 'lorem-job-listings'); ?></label>
                </div>
                <div class="lj-field">
                    <label><input type="checkbox" name="enable_search" <?php checked($enable_search, 'yes'); ?> /> <?php echo esc_html__('Įjungti paieškos lauką', 'lorem-job-listings'); ?></label>
                </div>
            </div>

            <!-- Performance -->
            <h2 class="lj-h"><?php echo esc_html__('Našumo nustatymai', 'lorem-job-listings'); ?></h2>
            <div class="lj-grid">
                <div class="lj-field">
                    <label><input type="checkbox" name="enable_caching" <?php checked($enable_caching, 'yes'); ?> /> <?php echo esc_html__('Įjungti shortcode talpinimą', 'lorem-job-listings'); ?></label>
                </div>
            </div>

            <p><?php submit_button(__('Išsaugoti nustatymus', 'lorem-job-listings'), 'primary', 'lj_save_display'); ?></p>
        </form>
        
        <div class="lj-notice">
            <h3><?php echo esc_html__('Shortcode naudojimas', 'lorem-job-listings'); ?></h3>
            <p><strong>[lorem_summary]</strong> - <?php echo esc_html__('Rodo kortelių sąrašą su numatytais nustatymais', 'lorem-job-listings'); ?></p>
            <p><strong>[lorem_summary limit="12" layout="list"]</strong> - <?php echo esc_html__('Rodo 12 kortelių sąrašo forma', 'lorem-job-listings'); ?></p>
            <p><strong>[lorem_jobs]</strong> - <?php echo esc_html__('Rodo visus aktyvius darbo skelbimus', 'lorem-job-listings'); ?></p>
            <p><strong>[lorem_jobs limit="20" show_filters="true"]</strong> - <?php echo esc_html__('Rodo 20 skelbimų su filtrais', 'lorem-job-listings'); ?></p>
        </div>
    </div>
    <?php
}

// -------------------------------------------------------------
// Shortcodes
// -------------------------------------------------------------
add_shortcode('lorem_summary', 'lorem_jobs_shortcode_summary');
function lorem_jobs_shortcode_summary($atts) {
    $atts = shortcode_atts([
        'limit' => get_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_COUNT, '6'),
        'layout' => get_option(LOREM_JOBS_OPTION_DISPLAY_LAYOUT, 'grid'),
        'cards_per_row' => get_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_PER_ROW, '3'),
        'show_more' => 'true',
        'show_layout_switcher' => 'true',
        'offset' => '0'
    ], $atts);

    $limit = (int)$atts['limit'];
    $layout = sanitize_text_field($atts['layout']);
    $cards_per_row = (int)$atts['cards_per_row'];
    $show_more = $atts['show_more'] === 'true';
    $show_layout_switcher = $atts['show_layout_switcher'] === 'true';
    $offset = (int)$atts['offset'];

    global $wpdb;
    $table = lorem_jobs_table_jobs();
    $jobs = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE is_active = 1 AND location_country = 'Vokietija' ORDER BY priority = 'skubus' DESC, priority = 'vip' DESC, updated_at DESC LIMIT %d OFFSET %d",
        $limit, $offset
    ), ARRAY_A);

    if (empty($jobs)) {
        return '<p>' . esc_html__('Darbo skelbimų nėra.', 'lorem-job-listings') . '</p>';
    }

    ob_start();
    ?>
    <div class="lorem-jobs-container" data-layout="<?php echo esc_attr($layout); ?>" data-cards-per-row="<?php echo esc_attr($cards_per_row); ?>">
        <?php lorem_jobs_render_modern_css(); ?>
        
        <?php if ($show_layout_switcher): ?>
            <div class="lorem-layout-switcher">
                <div class="lorem-layout-buttons">
                    <button class="lorem-layout-btn <?php echo $layout === 'grid' ? 'active' : ''; ?>" data-layout="grid">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M3 11h8V3H3v8zm2-6h4v4H5V5zM13 3v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zM18 13h-2v2h2v-2zM18 17h-2v2h2v-2zM16 15h2v2h-2v-2zM18 19h2v2h-2v-2z"/></svg>
                        <?php echo esc_html__('Tinklelis', 'lorem-job-listings'); ?>
                    </button>
                    <button class="lorem-layout-btn <?php echo $layout === 'list' ? 'active' : ''; ?>" data-layout="list">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M4 6h2v2H4zm0 5h2v2H4zm0 5h2v2H4zm16-8V6H8.023v2H18.8zM8 11h12v2H8zm0 5h12v2H8z"/></svg>
                        <?php echo esc_html__('Sąrašas', 'lorem-job-listings'); ?>
                    </button>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="lorem-jobs-grid <?php echo esc_attr($layout); ?> cols-<?php echo esc_attr($cards_per_row); ?>">
            <?php foreach ($jobs as $job): ?>
                <?php lorem_jobs_render_job_card($job); ?>
            <?php endforeach; ?>
        </div>
        <?php if ($show_more): ?>
            <div class="lorem-jobs-actions">
                <button class="lorem-btn lorem-btn-outline" onclick="loremJobsLoadMore(this)" data-offset="<?php echo $limit + $offset; ?>" data-limit="<?php echo $limit; ?>" data-layout="<?php echo esc_attr($layout); ?>" data-cards-per-row="<?php echo esc_attr($cards_per_row); ?>">
                    <?php echo esc_html__('Rodyti daugiau', 'lorem-job-listings'); ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// Add [lorem_jobs] shortcode (new) and maintain backward compatibility with [lorem_services]
add_shortcode('lorem_jobs', 'lorem_jobs_shortcode_jobs');
add_shortcode('lorem_services', 'lorem_jobs_shortcode_services'); // Backward compatibility

function lorem_jobs_shortcode_jobs($atts) {
    $atts = shortcode_atts([
        'limit' => get_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_COUNT, '6'),
        'layout' => get_option(LOREM_JOBS_OPTION_DISPLAY_LAYOUT, 'grid'),
        'cards_per_row' => get_option(LOREM_JOBS_OPTION_DISPLAY_CARDS_PER_ROW, '3'),
        'show_filters' => get_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_FILTERS, 'yes') === 'yes' ? 'true' : 'false',
        'show_search' => get_option(LOREM_JOBS_OPTION_DISPLAY_ENABLE_SEARCH, 'yes') === 'yes' ? 'true' : 'false',
        'show_more' => 'true',
        'offset' => '0',
        'country' => '',
        'priority' => ''
    ], $atts);

    $limit = (int)$atts['limit'];
    $layout = sanitize_text_field($atts['layout']);
    $cards_per_row = (int)$atts['cards_per_row'];
    $show_filters = $atts['show_filters'] === 'true';
    $show_search = $atts['show_search'] === 'true';
    $show_more = $atts['show_more'] === 'true';
    $offset = (int)$atts['offset'];
    $country = sanitize_text_field($atts['country']);
    $priority = sanitize_text_field($atts['priority']);

    global $wpdb;
    $table = lorem_jobs_table_jobs();
    
    // Force Germany only filter since we only provide jobs in Germany
    $where = "WHERE is_active = 1 AND location_country = 'Vokietija'";
    $params = [];
    
    if (!empty($priority)) {
        $where .= " AND priority = %s";
        $params[] = $priority;
    }
    
    $sql = "SELECT * FROM {$table} {$where} ORDER BY priority = 'skubus' DESC, priority = 'vip' DESC, updated_at DESC LIMIT %d OFFSET %d";
    $params[] = $limit;
    $params[] = $offset;
    
    $jobs = $wpdb->get_results($wpdb->prepare($sql, ...$params), ARRAY_A);

    if (empty($jobs) && $offset === 0) {
        return '<p>' . esc_html__('Darbo skelbimų nėra.', 'lorem-job-listings') . '</p>';
    }

    ob_start();
    ?>
    <div class="lorem-jobs-container" data-layout="<?php echo esc_attr($layout); ?>" data-cards-per-row="<?php echo esc_attr($cards_per_row); ?>">
        <?php lorem_jobs_render_modern_css(); ?>
        
        <?php if ($show_filters || $show_search): ?>
            <div class="lorem-jobs-filters">
                <?php if ($show_search): ?>
                    <div class="lorem-search-box">
                        <input type="text" id="lorem-job-search" placeholder="<?php echo esc_attr__('Ieškoti darbo...', 'lorem-job-listings'); ?>" />
                    </div>
                <?php endif; ?>
                
                <?php if ($show_filters): ?>
                    <div class="lorem-filter-buttons">
                        <button class="lorem-filter-btn active" data-country="Vokietija"><?php echo esc_html__('Vokietija', 'lorem-job-listings'); ?></button>
                    </div>
                    <p style="font-size:12px;color:#64748b;margin:8px 0 0;font-style:italic;"><?php echo esc_html__('Šiuo metu siūlome darbus tik Vokietijoje', 'lorem-job-listings'); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="lorem-jobs-grid <?php echo esc_attr($layout); ?> cols-<?php echo esc_attr($cards_per_row); ?>">
            <?php foreach ($jobs as $job): ?>
                <?php lorem_jobs_render_job_card($job); ?>
            <?php endforeach; ?>
        </div>
        
        <?php if ($show_more && count($jobs) === $limit): ?>
            <div class="lorem-jobs-actions">
                <button class="lorem-btn lorem-btn-outline" onclick="loremJobsLoadMore(this)" data-offset="<?php echo $limit + $offset; ?>" data-limit="<?php echo $limit; ?>" data-layout="<?php echo esc_attr($layout); ?>" data-cards-per-row="<?php echo esc_attr($cards_per_row); ?>">
                    <?php echo esc_html__('Rodyti daugiau', 'lorem-job-listings'); ?>
                </button>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function lorem_jobs_shortcode_services($atts) {
    $atts = shortcode_atts([
        'slug' => '',
        'id' => ''
    ], $atts);

    $job = null;
    if (!empty($atts['id'])) {
        $job = lorem_jobs_get((int)$atts['id']);
    } elseif (!empty($atts['slug'])) {
        $job = lorem_jobs_get_by_slug(sanitize_text_field($atts['slug']));
    }

    if (!$job || !$job['is_active']) {
        return '<p>' . esc_html__('Skelbimas nerastas arba neaktyvus.', 'lorem-job-listings') . '</p>';
    }

    ob_start();
    lorem_jobs_render_modern_css();
    lorem_jobs_render_single_job_modern($job);
    return ob_get_clean();
}

// -------------------------------------------------------------
// Modern CSS Styles
// -------------------------------------------------------------
function lorem_jobs_render_modern_css() {
    static $css_rendered = false;
    if ($css_rendered) return;
    $css_rendered = true;
    
    $primary_color = get_option(LOREM_JOBS_OPTION_DISPLAY_PRIMARY_COLOR, '#3b82f6');
    $accent_color = get_option(LOREM_JOBS_OPTION_DISPLAY_ACCENT_COLOR, '#10b981');
    $mobile_cards = get_option(LOREM_JOBS_OPTION_DISPLAY_MOBILE_CARDS_PER_ROW, '1');
    $tablet_cards = get_option(LOREM_JOBS_OPTION_DISPLAY_TABLET_CARDS_PER_ROW, '2');
    ?>
    <style>
    .lorem-jobs-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 16px;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    
    /* Layout Switcher */
    .lorem-layout-switcher {
        margin-bottom: 24px;
        display: flex;
        justify-content: flex-end;
        align-items: center;
    }
    
    .lorem-layout-buttons {
        display: flex;
        background: #f8fafc;
        border-radius: 8px;
        padding: 4px;
        border: 1px solid #e2e8f0;
    }
    
    .lorem-layout-btn {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 8px 12px;
        border: none;
        background: transparent;
        color: #64748b;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .lorem-layout-btn:hover,
    .lorem-layout-btn.active {
        background: <?php echo $primary_color; ?>;
        color: white;
    }
    
    /* Filters */
    .lorem-jobs-filters {
        margin-bottom: 32px;
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        align-items: center;
    }
    
    .lorem-search-box input {
        width: 300px;
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
        outline: none;
        transition: border-color 0.2s;
    }
    
    .lorem-search-box input:focus {
        border-color: <?php echo $primary_color; ?>;
    }
    
    .lorem-filter-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    
    .lorem-filter-btn {
        padding: 8px 16px;
        border: 1px solid #e2e8f0;
        background: white;
        color: #64748b;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .lorem-filter-btn:hover,
    .lorem-filter-btn.active {
        background: <?php echo $primary_color; ?>;
        color: white;
        border-color: <?php echo $primary_color; ?>;
    }
    
    /* Grid */
    .lorem-jobs-grid {
        display: grid;
        gap: 20px;
        margin-bottom: 32px;
    }
    
    .lorem-jobs-grid.grid.cols-2 { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .lorem-jobs-grid.grid.cols-3 { grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
    .lorem-jobs-grid.grid.cols-4 { grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); }
    .lorem-jobs-grid.list { grid-template-columns: 1fr; }
    
    /* Ultra Minimalistic Card Design - Bubble Style */
    .lorem-job-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #f1f5f9;
        transition: all 0.15s ease;
        overflow: hidden;
        position: relative;
        padding: 16px;
        box-shadow: none;
        display: flex;
        flex-direction: column;
        min-height: 200px;
    }
    
    .lorem-job-card:hover {
        border-color: #e2e8f0;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        transform: translateY(-1px);
    }
    
    .lorem-job-card.list {
        display: flex;
        align-items: center;
        padding: 20px;
    }
    
    .lorem-job-card-header {
        flex: 1;
        position: relative;
        margin-bottom: 12px;
    }
    
    .lorem-job-priority {
        position: absolute;
        top: 12px;
        right: 12px;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .lorem-job-priority.skubus {
        background: #fef3c7;
        color: #92400e;
    }
    
    .lorem-job-priority.vip {
        background: #ede9fe;
        color: #7c3aed;
    }
    
    .lorem-job-title {
        font-size: 15px;
        font-weight: 600;
        color: #1e293b;
        margin: 0 0 12px;
        line-height: 1.3;
        padding-right: 40px;
    }
    
    /* Key Info Bubbles */
    .lorem-job-bubbles {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }
    
    .lorem-job-bubble {
        display: inline-flex;
        align-items: center;
        background: #f8fafc;
        color: #475569;
        padding: 4px 10px;
        border-radius: 16px;
        font-size: 11px;
        font-weight: 500;
        border: 1px solid #e2e8f0;
    }
    
    .lorem-job-bubble.location {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    
    .lorem-job-bubble.truck {
        background: #f0f9ff;
        color: #0369a1;
        border-color: #bae6fd;
    }
    
    .lorem-job-bubble.duration {
        background: #fefce8;
        color: #a16207;
        border-color: #fde047;
    }
    
    .lorem-job-excerpt {
        color: #64748b;
        font-size: 13px;
        line-height: 1.4;
        margin-bottom: auto;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .lorem-job-salary {
        background: <?php echo $primary_color; ?>;
        color: white;
        padding: 10px 14px;
        margin: 0 -20px 16px;
        font-weight: 600;
        font-size: 13px;
        text-align: center;
    }
    
    .lorem-job-card.list .lorem-job-salary {
        margin: 0;
        padding: 6px 12px;
        border-radius: 4px;
        background: <?php echo $primary_color; ?>;
        white-space: nowrap;
        min-width: 160px;
        text-align: center;
        font-size: 12px;
    }
    
    .lorem-job-footer {
        padding: 0 16px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-top: auto;
    }
    
    .lorem-job-card.list .lorem-job-footer {
        padding: 0;
        margin-left: 20px;
    }
    
    /* Clickable card styles */
    .lorem-job-card.clickable {
        cursor: pointer;
        position: relative;
    }
    
    .lorem-job-card.clickable .lorem-btn {
        position: relative;
        z-index: 2;
    }
    
    .lorem-btn {
        display: inline-flex;
        align-items: center;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 500;
        font-size: 13px;
        text-decoration: none;
        transition: all 0.2s ease;
        cursor: pointer;
        border: none;
        white-space: nowrap;
    }
    
    .lorem-btn-primary {
        background: <?php echo $primary_color; ?>;
        color: white;
    }
    
    .lorem-btn-primary:hover {
        background: <?php echo $primary_color; ?>e6;
        transform: translateY(-1px);
    }
    
    .lorem-btn-outline {
        background: transparent;
        color: <?php echo $primary_color; ?>;
        border: 1px solid #e2e8f0;
    }
    
    .lorem-btn-outline:hover {
        background: #f8fafc;
        border-color: <?php echo $primary_color; ?>;
    }
    
    .lorem-job-meta {
        display: flex;
        gap: 8px;
        font-size: 11px;
        color: #94a3b8;
        align-items: center;
    }
    
    .lorem-jobs-actions {
        text-align: center;
        padding: 20px 0;
    }
    
    /* Modern Single Job Design */
    .lorem-single-job {
        max-width: 900px;
        margin: 0 auto;
        background: white;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    
    .lorem-single-hero {
        background: #f8fafc;
        padding: 32px 24px;
        text-align: center;
        position: relative;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .lorem-single-title {
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
        margin: 0 0 12px;
    }
    
    .lorem-single-content {
        padding: 24px;
    }
    
    .lorem-section {
        margin-bottom: 24px;
        padding: 20px;
        background: #f8fafc;
        border-radius: 8px;
        border-left: 3px solid <?php echo $primary_color; ?>;
    }
    
    .lorem-section h3 {
        font-size: 16px;
        font-weight: 600;
        color: #1e293b;
        margin: 0 0 12px;
    }
    
    .lorem-section ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .lorem-section li {
        padding: 4px 0;
        position: relative;
        padding-left: 16px;
        font-size: 14px;
        color: #475569;
    }
    
    .lorem-section li:before {
        content: "•";
        position: absolute;
        left: 0;
        color: <?php echo $primary_color; ?>;
        font-weight: bold;
    }
    
    .lorem-apply-section {
        background: <?php echo $primary_color; ?>0a;
        border: 1px solid <?php echo $primary_color; ?>20;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
    }
    
    @media (max-width: 1024px) {
        .lorem-jobs-grid.grid.cols-3,
        .lorem-jobs-grid.grid.cols-4 { 
            grid-template-columns: repeat(<?php echo $tablet_cards; ?>, 1fr); 
        }
        
        .lorem-search-box input {
            width: 250px;
        }
    }
    
    @media (max-width: 768px) {
        .lorem-jobs-container {
            padding: 12px;
        }
        
        .lorem-jobs-grid.grid {
            grid-template-columns: repeat(<?php echo $mobile_cards; ?>, 1fr);
        }
        
        .lorem-job-card.list {
            flex-direction: column;
            text-align: center;
        }
        
        .lorem-job-card.list .lorem-job-card-header {
            padding: 0 0 16px;
        }
        
        .lorem-job-card.list .lorem-job-footer {
            margin-left: 0;
            justify-content: center;
        }
        
        .lorem-single-hero {
            padding: 20px 16px;
        }
        
        .lorem-single-content {
            padding: 16px;
        }
        
        .lorem-section {
            padding: 16px;
        }
        
        .lorem-search-box input {
            width: 100%;
        }
        
        .lorem-jobs-filters {
            flex-direction: column;
            align-items: flex-start;
        }
    }
    </style>
    
    <script>
    // Layout switcher functionality
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.lorem-layout-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const layout = this.dataset.layout;
                const container = this.closest('.lorem-jobs-container');
                const grid = container.querySelector('.lorem-jobs-grid');
                
                // Update active button
                container.querySelectorAll('.lorem-layout-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Update grid layout
                grid.className = `lorem-jobs-grid ${layout} cols-${container.dataset.cardsPerRow}`;
                
                // Update container data
                container.dataset.layout = layout;
            });
        });
        
        // Card click functionality
        const enableCardClick = <?php echo get_option('lorem_jobs_enable_card_click', 'no') === 'yes' ? 'true' : 'false'; ?>;
        const openInNewTab = <?php echo get_option('lorem_jobs_open_in_new_tab', 'no') === 'yes' ? 'true' : 'false'; ?>;
        
        if (enableCardClick) {
            document.addEventListener('click', function(e) {
                const card = e.target.closest('.lorem-job-card');
                if (card && !e.target.closest('.lorem-btn')) {
                    const link = card.querySelector('.lorem-btn');
                    if (link && link.href) {
                        if (openInNewTab) {
                            window.open(link.href, '_blank');
                        } else {
                            window.location.href = link.href;
                        }
                    }
                }
            });
            
            // Add clickable class to cards
            document.querySelectorAll('.lorem-job-card').forEach(card => {
                card.classList.add('clickable');
            });
        }
    });
    
    function loremJobsLoadMore(button) {
        const offset = parseInt(button.dataset.offset);
        const limit = parseInt(button.dataset.limit);
        const layout = button.dataset.layout;
        const cardsPerRow = button.dataset.cardsPerRow;
        
        button.innerHTML = '<?php echo esc_js(__('Kraunama...', 'lorem-job-listings')); ?>';
        button.disabled = true;
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'lorem_jobs_load_more',
                offset: offset,
                limit: limit,
                layout: layout,
                cards_per_row: cardsPerRow,
                nonce: '<?php echo wp_create_nonce('lorem_jobs_load_more'); ?>'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.html) {
                const grid = button.parentElement.previousElementSibling;
                grid.insertAdjacentHTML('beforeend', data.data.html);
                button.dataset.offset = parseInt(offset) + parseInt(limit);
                button.innerHTML = '<?php echo esc_js(__('Rodyti daugiau', 'lorem-job-listings')); ?>';
                button.disabled = false;
                
                if (data.data.has_more === false) {
                    button.style.display = 'none';
                }
                
                // Apply card click functionality to new cards
                const enableCardClick = <?php echo get_option('lorem_jobs_enable_card_click', 'no') === 'yes' ? 'true' : 'false'; ?>;
                if (enableCardClick) {
                    grid.querySelectorAll('.lorem-job-card:not(.clickable)').forEach(card => {
                        card.classList.add('clickable');
                    });
                }
            }
        })
        .catch(() => {
            button.innerHTML = '<?php echo esc_js(__('Klaida', 'lorem-job-listings')); ?>';
        });
    }
    </script>
    <?php
}

// -------------------------------------------------------------
// Job Card Renderer
// -------------------------------------------------------------
function lorem_jobs_render_job_card($job) {
    $base_path = get_option(LOREM_JOBS_OPTION_BASE_PATH, 'darbas');
    $job_url = home_url("/{$base_path}/{$job['slug']}");
    
    $salary_text = '';
    $show_salary = get_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_SALARY, 'yes') === 'yes';
    
    if (($job['salary_from'] || $job['salary_to']) && $show_salary) {
        $currency = $job['currency'] ?: 'EUR';
        $period = $job['salary_period'] === 'per_month' ? 'mėn.' : 'val.';
        
        if ($job['salary_from'] && $job['salary_to']) {
            $salary_text = "{$job['salary_from']}–{$job['salary_to']} {$currency}/{$period}";
        } elseif ($job['salary_from']) {
            $salary_text = "nuo {$job['salary_from']} {$currency}/{$period}";
        } elseif ($job['salary_to']) {
            $salary_text = "iki {$job['salary_to']} {$currency}/{$period}";
        }
    }
    
    // Extract key info for bubbles
    $mission_length = $job['routes_type'] === 'pastovūs' ? 'Pastovūs' : 'Kintantys';
    $truck_info = $job['vehicle_make_model'] ?: 'MAN';
    $emission_info = $job['emission_class'] ?: 'EURO 6';
    
    $open_in_new_tab = get_option('lorem_jobs_open_in_new_tab', 'no') === 'yes';
    $target_attr = $open_in_new_tab ? 'target="_blank" rel="noopener"' : '';
    ?>
    <article class="lorem-job-card">
        <?php if ($job['priority'] !== 'įprastas'): ?>
            <div class="lorem-job-priority <?php echo esc_attr($job['priority']); ?>">
                <?php echo esc_html(ucfirst($job['priority'])); ?>
            </div>
        <?php endif; ?>
        
        <div class="lorem-job-card-header">
            <h3 class="lorem-job-title"><?php echo esc_html($job['title']); ?></h3>
            
            <!-- Key Info Bubbles -->
            <div class="lorem-job-bubbles">
                <span class="lorem-job-bubble location">📍 <?php echo esc_html($job['location_country']); ?></span>
                <span class="lorem-job-bubble truck">🚛 <?php echo esc_html($truck_info); ?> <?php echo esc_html($emission_info); ?></span>
                <span class="lorem-job-bubble duration">📅 <?php echo esc_html($mission_length); ?></span>
            </div>
            
            <?php if (!empty($job['excerpt']) && get_option(LOREM_JOBS_OPTION_DISPLAY_SHOW_EXCERPT, 'yes') === 'yes'): ?>
                <div class="lorem-job-excerpt"><?php echo esc_html(wp_trim_words($job['excerpt'], 12)); ?></div>
            <?php endif; ?>
        </div>
        
        <?php if ($salary_text): ?>
            <div class="lorem-job-salary"><?php echo esc_html($salary_text); ?></div>
        <?php endif; ?>
        
        <div class="lorem-job-footer">
            <div class="lorem-job-meta">
                <span><?php echo esc_html(date('Y-m-d', strtotime($job['updated_at']))); ?></span>
            </div>
            <a href="<?php echo esc_url($job_url); ?>" class="lorem-btn lorem-btn-primary" <?php echo $target_attr; ?>>
                <?php echo esc_html__('Plačiau', 'lorem-job-listings'); ?>
            </a>
        </div>
    </article>
    <?php
}

// -------------------------------------------------------------
// Modern Single Job Renderer
// -------------------------------------------------------------
function lorem_jobs_render_single_job_modern($job) {
    $salary_text = '';
    if ($job['salary_from'] || $job['salary_to']) {
        $currency = $job['currency'] ?: 'EUR';
        $period = $job['salary_period'] === 'per_month' ? 'per mėnesį' : 'per valandą';
        
        if ($job['salary_from'] && $job['salary_to']) {
            $salary_text = "{$job['salary_from']} – {$job['salary_to']} {$currency} {$period}";
        } elseif ($job['salary_from']) {
            $salary_text = "nuo {$job['salary_from']} {$currency} {$period}";
        } elseif ($job['salary_to']) {
            $salary_text = "iki {$job['salary_to']} {$currency} {$period}";
        }
    }
    
    $form_shortcode = get_option(LOREM_JOBS_OPTION_FORM_SHORTCODE, '[forminator_form id=6373]');
    // Clean the shortcode to prevent rendering issues
    $form_shortcode = str_replace(['"', "'"], '', $form_shortcode);
    if (!preg_match('/\[forminator_form\s+id=\d+\]/', $form_shortcode)) {
        $form_shortcode = '[forminator_form id=6373]';
    }
    ?>
    <article class="lorem-single-job">
        <div class="lorem-single-hero">
            <h1 class="lorem-single-title"><?php echo esc_html($job['title']); ?></h1>
            <div class="lorem-job-location" style="display:inline-flex;margin-bottom:8px;">📍 <?php echo esc_html($job['location_country']); ?></div>
            <?php if ($salary_text): ?>
                <div class="lorem-job-salary"><?php echo esc_html($salary_text); ?></div>
            <?php endif; ?>
        </div>
        
        <div class="lorem-single-content">
            <?php if (!empty($job['excerpt'])): ?>
                <div class="lorem-section">
                    <h3><?php echo esc_html__('Aprašymas', 'lorem-job-listings'); ?></h3>
                    <div style="color:#475569;font-size:15px;line-height:1.6;"><?php echo wp_kses_post($job['excerpt']); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($job['duties'])): ?>
                <div class="lorem-section">
                    <h3><?php echo esc_html__('Darbo pobūdis', 'lorem-job-listings'); ?></h3>
                    <ul><?php foreach ((array)$job['duties'] as $duty): ?><li><?php echo esc_html($duty); ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($job['conditions'])): ?>
                <div class="lorem-section">
                    <h3><?php echo esc_html__('Sąlygos', 'lorem-job-listings'); ?></h3>
                    <ul><?php foreach ((array)$job['conditions'] as $condition): ?><li><?php echo esc_html($condition); ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            
            <div class="lorem-section">
                <h3><?php echo esc_html__('Reikalavimai', 'lorem-job-listings'); ?></h3>
                <ul>
                    <li><?php echo esc_html__('95 kodas', 'lorem-job-listings'); ?>: <?php echo $job['code_95_required'] ? esc_html__('taip', 'lorem-job-listings') : esc_html__('ne', 'lorem-job-listings'); ?></li>
                    <li><?php echo esc_html__('Vairuotojo pažymėjimas', 'lorem-job-listings'); ?>: <?php echo $job['license_required'] ? esc_html__('taip', 'lorem-job-listings') : esc_html__('ne', 'lorem-job-listings'); ?></li>
                    <li><?php echo esc_html__('Patirtis', 'lorem-job-listings'); ?>: ≥ <?php echo (int)$job['experience_years_min']; ?> <?php echo esc_html__('metai', 'lorem-job-listings'); ?></li>
                </ul>
            </div>
            
            <div class="lorem-apply-section">
                <h3><?php echo esc_html__('Kandidatuoti', 'lorem-job-listings'); ?></h3>
                <?php if ($job['show_apply_form']): ?>
                    <p style="margin-bottom:20px;"><strong><?php echo esc_html__('Užpildykite formą žemiau', 'lorem-job-listings'); ?></strong></p>
                <?php else: ?>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center;margin-bottom:20px;">
                        <?php if ($job['apply_url']): ?><a class="lorem-btn lorem-btn-primary" href="<?php echo esc_url($job['apply_url']); ?>" target="_blank"><?php echo esc_html__('Pildyti paraišką', 'lorem-job-listings'); ?></a><?php endif; ?>
                        <?php if ($job['contact_phone']): ?><a class="lorem-btn lorem-btn-outline" href="tel:<?php echo esc_attr($job['contact_phone']); ?>"><?php echo esc_html($job['contact_phone']); ?></a><?php endif; ?>
                        <?php if ($job['contact_email']): ?><a class="lorem-btn lorem-btn-outline" href="mailto:<?php echo esc_attr($job['contact_email']); ?>"><?php echo esc_html($job['contact_email']); ?></a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </article>
    
    <?php if (!empty($form_shortcode)): ?>
        <div style="max-width:900px;margin:32px auto;padding:0 16px;">
            <div style="background:white;border-radius:8px;border:1px solid #e2e8f0;padding:24px;">
                <h3 style="text-align:center;margin-bottom:20px;color:#1e293b;font-size:18px;"><?php echo esc_html__('Paraiškos forma', 'lorem-job-listings'); ?></h3>
                <?php echo do_shortcode($form_shortcode); ?>
            </div>
        </div>
    <?php endif; ?>
    <?php
}

// -------------------------------------------------------------
// AJAX Load More Handler
// -------------------------------------------------------------
add_action('wp_ajax_lorem_jobs_load_more', 'lorem_jobs_ajax_load_more');
add_action('wp_ajax_nopriv_lorem_jobs_load_more', 'lorem_jobs_ajax_load_more');
function lorem_jobs_ajax_load_more() {
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'lorem_jobs_load_more')) {
        wp_die('Invalid nonce');
    }
    
    $offset = (int)($_POST['offset'] ?? 0);
    $limit = (int)($_POST['limit'] ?? 6);
    $layout = sanitize_text_field($_POST['layout'] ?? 'grid');
    $cards_per_row = (int)($_POST['cards_per_row'] ?? 3);
    
    global $wpdb;
    $table = lorem_jobs_table_jobs();
    $jobs = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY priority = 'skubus' DESC, priority = 'vip' DESC, updated_at DESC LIMIT %d OFFSET %d",
        $limit, $offset
    ), ARRAY_A);
    
    ob_start();
    foreach ($jobs as $job) {
        lorem_jobs_render_job_card($job);
    }
    $html = ob_get_clean();
    
    $has_more = count($jobs) === $limit;
    
    wp_send_json_success([
        'html' => $html,
        'has_more' => $has_more
    ]);
}
