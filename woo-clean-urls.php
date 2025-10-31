<?php
/**
 * Plugin Name: WooCommerce Clean URLs 
 * Description: Fullständig kontroll över WooCommerce URL-struktur med flexibla permalänkar för både kategorier och produkter
<<<<<<< HEAD
 * Version: 5.0
 * Author: Josef Bekir
=======
 * Version: 4.1
 * Author: Din Webbyrå
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
 * Text Domain: woo-clean-urls
 */

if ( ! defined('ABSPATH') ) exit;

/**
 * ============================================
 * HUVUDKLASS FÖR PLUGINET
 * ============================================
 */
class WooCommerce_Clean_URLs_Pro {

    private static $instance = null;

    // Kategori-inställningar
    private $use_woo_category_settings;
    private $category_slug_only;
    private $category_full_path;

    // Produkt-inställningar
    private $use_woo_product_settings;
    private $product_slug_only;
    private $product_with_category;
    private $product_full_path;
    private $use_primary_category;
    private $add_canonicals;
    private $create_redirects;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_settings();
        $this->init_hooks();
    }

    private function load_settings() {
        // Kategori-inställningar
        $this->use_woo_category_settings = get_option( 'cwp_use_woo_category_settings', false );
        $this->category_slug_only = get_option( 'cwp_category_slug_only', true );
        $this->category_full_path = get_option( 'cwp_category_full_path', false );

        // Produkt-inställningar
        $this->use_woo_product_settings = get_option( 'cwp_use_woo_product_settings', false );
        $this->product_slug_only = get_option( 'cwp_product_slug_only', false );
        $this->product_with_category = get_option( 'cwp_product_with_category', true );
        $this->product_full_path = get_option( 'cwp_product_full_path', false );

        // Ytterligare inställningar
        $this->use_primary_category = get_option( 'cwp_use_primary_category', true );
        $this->add_canonicals = get_option( 'cwp_add_canonicals', true );
        $this->create_redirects = get_option( 'cwp_create_redirects', true );
    }
<<<<<<< HEAD
    
	private function init_hooks() {
		// Admin
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );

		// Viktigt: efter att WooCommerce har registrerat CPT/taxonomier
		add_action( 'init', array( $this, 'setup_rewrite_rules' ), 20 );

		// Template redirect
		add_action( 'template_redirect', array( $this, 'handle_redirects' ), 1 );
		add_action( 'template_redirect', array( $this, 'handle_product_slug_only' ), 2 );

		// Permalänkar
		add_filter( 'post_type_link', array( $this, 'modify_product_permalink' ), 10, 4 );
		add_filter( 'term_link', array( $this, 'modify_term_link' ), 10, 3 );

		// Query vars
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'parse_request', array( $this, 'parse_request' ), 1 );

		// Ta bort Woo basregler när vi kör custom
		add_filter( 'rewrite_rules_array', array( $this, 'filter_rewrite_rules' ), 99 );

		// SEO
		add_action( 'wp_head', array( $this, 'add_canonical' ), 1 );

		// Notices
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );

		// AJAX
		add_action( 'wp_ajax_cwp_preview_urls', array( $this, 'ajax_preview_urls' ) );
		add_action( 'wp_ajax_cwp_check_conflicts', array( $this, 'ajax_check_conflicts' ) );

		// Flush vid ändringar i produkter/kategorier
		add_action( 'created_product_cat', array( $this, 'flush_on_change' ) );
		add_action( 'edited_product_cat', array( $this, 'flush_on_change' ) );
		add_action( 'delete_product_cat', array( $this, 'flush_on_change' ) );
		add_action( 'save_post_product', array( $this, 'flush_on_change' ) );

		// Flush direkt efter att inställningar sparats
		add_action( 'admin_init', array( $this, 'maybe_flush_after_settings' ) );
	}


    
    /**
     * ============================================
     * QUERY HANDLING - KRITISK FÖR PRODUCT SLUG
     * ============================================
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'cwp_product_name';
        return $vars;
    }
    
    public function parse_request( $wp ) {
        // Hantera product slug only direkt
        if ( $this->product_slug_only && ! $this->use_woo_product_settings ) {
            if ( ! empty( $wp->request ) ) {
                $request_parts = explode( '/', trim( $wp->request, '/' ) );
                
                // Om det bara är ett segment, kolla om det är en produkt
                if ( count( $request_parts ) === 1 ) {
                    $possible_product = $request_parts[0];
                    
                    // Kolla först om det är en sida
                    $page = get_page_by_path( $possible_product );
                    if ( $page ) {
                        return; // Låt WordPress hantera sidan
                    }
                    
                    // Kolla om det är en kategori
                    $category = get_term_by( 'slug', $possible_product, 'product_cat' );
                    if ( $category ) {
                        return; // Låt WordPress hantera kategorin
                    }
                    
                    // Kolla om det är en produkt
                    global $wpdb;
                    $product_id = $wpdb->get_var( $wpdb->prepare(
                        "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = 'product' AND post_status = 'publish' LIMIT 1",
                        $possible_product
                    ) );
                    
                    if ( $product_id ) {
                        $wp->query_vars['post_type'] = 'product';
                        $wp->query_vars['name'] = $possible_product;
                        $wp->query_vars['product'] = $possible_product;
                    }
                }
            }
        }
    }
    
	 public function handle_product_slug_only() {
		// Extra hantering för product slug only om parse_request missade något
		if ( $this->product_slug_only && ! $this->use_woo_product_settings && is_404() ) {
			global $wp;
			$request = trim( $wp->request, '/' );
			$parts = explode( '/', $request );

			if ( count( $parts ) === 1 ) {

				// Låt sidor vinna över "nakna" produkt-slugs
				$page = get_page_by_path( $parts[0], OBJECT, 'page' );
				if ( $page ) {
					return; // låt WP hantera sidan → ingen hijack
				}

				// (valfritt men bra) Låt även produktkategorier vinna
				$cat = get_term_by( 'slug', $parts[0], 'product_cat' );
				if ( $cat ) {
					return; // låt WP hantera kategorin
				}

				//  Falla tillbaka till produkt om slug matchar en produkt
				$product = get_page_by_path( $parts[0], OBJECT, 'product' );
				if ( $product && 'publish' === $product->post_status ) {
					global $wp_query;

					// Återställ 404
					$wp_query->is_404     = false;
					$wp_query->is_single  = true;
					$wp_query->is_singular= true;
					status_header( 200 );

					// Sätt upp query
					$wp_query->queried_object    = $product;
					$wp_query->queried_object_id = $product->ID;
					$wp_query->post              = $product;
					$wp_query->posts             = array( $product );
					$wp_query->post_count        = 1;
					$wp_query->found_posts       = 1;

					// Ladda single-template
					add_filter( 'template_include', function( $template ) {
						// Låt WooCommerce hantera single-product template
						if ( function_exists( 'wc_get_template_part' ) ) {
							// Använd standard-resolver – behåll befintligt template-urval
							return $template;
						}
						return get_single_template();
					});
				}
			}
		}
	}

    
=======

    private function init_hooks() {
        // Admin
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );

        // Kärnfunktionalitet
        add_action( 'init', array( $this, 'setup_rewrite_rules' ), 20 );
        add_action( 'template_redirect', array( $this, 'handle_redirects' ), 1 );
        add_filter( 'post_type_link', array( $this, 'modify_product_permalink' ), 10, 4 );
        add_filter( 'term_link', array( $this, 'modify_term_link' ), 10, 3 );
        add_filter( 'rewrite_rules_array', array( $this, 'filter_rewrite_rules' ) );

        // SEO
        add_action( 'wp_head', array( $this, 'add_canonical' ), 1 );

        // Admin notices
        add_action( 'admin_notices', array( $this, 'admin_notices' ) );

        // AJAX
        add_action( 'wp_ajax_cwp_preview_urls', array( $this, 'ajax_preview_urls' ) );
        add_action( 'wp_ajax_cwp_check_conflicts', array( $this, 'ajax_check_conflicts' ) );

        // Cache-hantering
        add_action( 'created_product_cat', array( $this, 'flush_on_change' ) );
        add_action( 'edited_product_cat', array( $this, 'flush_on_change' ) );
        add_action( 'delete_product_cat', array( $this, 'flush_on_change' ) );
        add_action( 'save_post_product', array( $this, 'flush_on_change' ) );
    }

>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
    /**
     * ============================================
     * ADMIN INTERFACE
     * ============================================
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            'Clean URLs Inställningar',
            'Clean URLs',
            'manage_options',
            'cwp-settings',
            array( $this, 'settings_page' )
        );
    }

    public function register_settings() {
        // Kategori-inställningar
        register_setting( 'cwp_settings_group', 'cwp_use_woo_category_settings' );
        register_setting( 'cwp_settings_group', 'cwp_category_slug_only' );
        register_setting( 'cwp_settings_group', 'cwp_category_full_path' );

        // Produkt-inställningar
        register_setting( 'cwp_settings_group', 'cwp_use_woo_product_settings' );
        register_setting( 'cwp_settings_group', 'cwp_product_slug_only' );
        register_setting( 'cwp_settings_group', 'cwp_product_with_category' );
        register_setting( 'cwp_settings_group', 'cwp_product_full_path' );

        // Ytterligare inställningar
        register_setting( 'cwp_settings_group', 'cwp_use_primary_category' );
        register_setting( 'cwp_settings_group', 'cwp_add_canonicals' );
        register_setting( 'cwp_settings_group', 'cwp_create_redirects' );
    }

    public function admin_scripts( $hook ) {
        if ( 'woocommerce_page_cwp-settings' !== $hook ) {
            return;
        }

        wp_enqueue_script( 'jquery' );
    }

    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>WooCommerce Clean URLs Pro - Inställningar</h1>

            <?php if ( isset( $_GET['settings-updated'] ) ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p>Inställningar sparade! Permalänkar har uppdaterats.</p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php settings_fields( 'cwp_settings_group' ); ?>

                <!-- Kategori-inställningar -->
                <h2>Kategorier</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Kategori URL-struktur</th>
                        <td>
                            <label>
                                <input type="checkbox" name="cwp_use_woo_category_settings" value="1"
                                       <?php checked( get_option( 'cwp_use_woo_category_settings' ), 1 ); ?>
                                       id="use-woo-category">
                                Använd WooCommerce standardinställningar
                            </label>

                            <div id="category-options" style="margin-top: 15px; <?php echo get_option( 'cwp_use_woo_category_settings' ) ? 'display:none;' : ''; ?>">
                                <label style="display: block; margin-bottom: 10px;">
                                    <input type="radio" name="cwp_category_structure" value="slug_only"
                                           <?php checked( get_option( 'cwp_category_slug_only' ), 1 ); ?>
                                           class="category-structure">
                                    <strong>Category slug</strong><br>
                                    <code class="preview">https://exempel.se/kategori</code>
                                </label>

                                <label style="display: block;">
                                    <input type="radio" name="cwp_category_structure" value="full_path"
                                           <?php checked( get_option( 'cwp_category_full_path' ), 1 ); ?>
                                           class="category-structure">
                                    <strong>Full category path</strong><br>
                                    <code class="preview">https://exempel.se/parent-kategori/kategori</code>
                                </label>
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Produkt-inställningar -->
                <h2>Produkter</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Produkt URL-struktur</th>
                        <td>
                            <label>
                                <input type="checkbox" name="cwp_use_woo_product_settings" value="1"
                                       <?php checked( get_option( 'cwp_use_woo_product_settings' ), 1 ); ?>
                                       id="use-woo-product">
                                Använd WooCommerce standardinställningar
                            </label>

                            <div id="product-options" style="margin-top: 15px; <?php echo get_option( 'cwp_use_woo_product_settings' ) ? 'display:none;' : ''; ?>">
                                <label style="display: block; margin-bottom: 10px;">
                                    <input type="radio" name="cwp_product_structure" value="slug_only"
                                           <?php checked( get_option( 'cwp_product_slug_only' ), 1 ); ?>
                                           class="product-structure">
                                    <strong>Product slug</strong><br>
                                    <code class="preview">https://exempel.se/sample-product</code>
                                    <span style="color: #d63638; display: block; margin-top: 5px;">
                                        ⚠️ Kan orsaka konflikter med sidor
                                    </span>
                                </label>

                                <label style="display: block; margin-bottom: 10px;">
                                    <input type="radio" name="cwp_product_structure" value="with_category"
                                           <?php checked( get_option( 'cwp_product_with_category' ), 1 ); ?>
                                           class="product-structure">
                                    <strong>Product slug with primary category</strong><br>
                                    <code class="preview">https://exempel.se/kategori/sample-product</code>
                                    <span style="color: #00a32a; display: block; margin-top: 5px;">
                                        ✓ Rekommenderad för SEO
                                    </span>
                                </label>

                                <label style="display: block;">
                                    <input type="radio" name="cwp_product_structure" value="full_path"
                                           <?php checked( get_option( 'cwp_product_full_path' ), 1 ); ?>
                                           class="product-structure">
                                    <strong>Full product path</strong><br>
                                    <code class="preview">https://exempel.se/parent-kategori/kategori/sample-product</code>
                                </label>
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- Ytterligare inställningar -->
                <h2>Ytterligare inställningar</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">SEO-optimering</th>
                        <td>
                            <label style="display: block; margin-bottom: 10px;">
                                <input type="checkbox" name="cwp_use_primary_category" value="1"
                                       <?php checked( get_option( 'cwp_use_primary_category' ), 1 ); ?>>
                                Använd primär kategori (Yoast SEO / Rank Math) för att bygga produkt-URL
                            </label>

                            <label style="display: block; margin-bottom: 10px;">
                                <input type="checkbox" name="cwp_add_canonicals" value="1"
                                       <?php checked( get_option( 'cwp_add_canonicals' ), 1 ); ?>>
                                Lägg till canonical meta-tagg för att undvika dubletter
                            </label>

                            <label style="display: block;">
                                <input type="checkbox" name="cwp_create_redirects" value="1"
                                       <?php checked( get_option( 'cwp_create_redirects' ), 1 ); ?>>
                                Skapa 301 redirects från gamla/dublerade URLs
                            </label>
                        </td>
                    </tr>
                </table>

                <!-- Live Preview -->
                <div style="background: #f0f0f1; padding: 20px; margin: 20px 0; border-left: 4px solid #2271b1;">
                    <h3 style="margin-top: 0;">Live URL Preview</h3>
                    <div id="url-preview">
                        <p>Laddar exempel...</p>
                    </div>
                </div>

                <!-- Konflikt-kontroll -->
                <div id="conflict-check" style="display: none; background: #fff; padding: 15px; border: 1px solid #c3c4c7; margin: 20px 0;">
                    <h3>Konflikt-kontroll</h3>
                    <div id="conflict-results"></div>
                </div>

                <?php submit_button( 'Spara inställningar' ); ?>
            </form>

            <hr>

            <!-- Verktyg -->
            <h2>Verktyg</h2>
            <div style="background: #fff; padding: 15px; border: 1px solid #c3c4c7;">
                <p>
                    <a href="<?php echo wp_nonce_url( admin_url( 'admin.php?page=cwp-settings&action=flush' ), 'cwp_flush' ); ?>"
                       class="button">Rensa permalänk-cache</a>
                    <span class="description">Använd om URLs inte uppdateras korrekt</span>
                </p>
<<<<<<< HEAD
                
                <p>
                    <a href="<?php echo wp_nonce_url( admin_url( 'admin.php?page=cwp-settings&action=test' ), 'cwp_test' ); ?>" 
                       class="button">Testa URL-strukturer</a>
                    <span class="description">Visar aktiva rewrite rules</span>
                </p>
=======

                <?php if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) : ?>
                    <p>
                        <a href="<?php echo wp_nonce_url( admin_url( 'admin.php?page=cwp-settings&action=debug' ), 'cwp_debug' ); ?>"
                           class="button">Visa debug-information</a>
                    </p>
                <?php endif; ?>
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
            </div>

            <!-- Status -->
            <h2>Status</h2>
            <?php $this->display_status(); ?>
            
            <!-- Debug info om test körs -->
            <?php if ( isset( $_GET['action'] ) && $_GET['action'] === 'test' && wp_verify_nonce( $_GET['_wpnonce'], 'cwp_test' ) ) : ?>
                <h2>Debug: Aktiva Rewrite Rules</h2>
                <div style="background: #fff; padding: 15px; border: 1px solid #c3c4c7; max-height: 400px; overflow: auto;">
                    <pre><?php 
                    global $wp_rewrite;
                    $rules = get_option( 'rewrite_rules' );
                    $product_rules = array();
                    foreach ( $rules as $pattern => $query ) {
                        if ( strpos( $query, 'product' ) !== false || strpos( $pattern, 'product' ) !== false ) {
                            $product_rules[$pattern] = $query;
                        }
                    }
                    print_r( $product_rules );
                    ?></pre>
                </div>
            <?php endif; ?>
        </div>

        <script>
        jQuery(document).ready(function($) {
            // Toggle kategori-alternativ
            $('#use-woo-category').change(function() {
                if ($(this).is(':checked')) {
                    $('#category-options').hide();
                } else {
                    $('#category-options').show();
                }
                updatePreview();
            });

            // Toggle produkt-alternativ
            $('#use-woo-product').change(function() {
                if ($(this).is(':checked')) {
                    $('#product-options').hide();
                } else {
                    $('#product-options').show();
                }
                updatePreview();
                checkConflicts();
            });

            // Uppdatera radio buttons baserat på sparade värden
            $('.category-structure').change(function() {
                var val = $(this).val();
                $('input[name="cwp_category_slug_only"]').val(val === 'slug_only' ? '1' : '0');
                $('input[name="cwp_category_full_path"]').val(val === 'full_path' ? '1' : '0');
                updatePreview();
            });

            $('.product-structure').change(function() {
                var val = $(this).val();
                $('input[name="cwp_product_slug_only"]').val(val === 'slug_only' ? '1' : '0');
                $('input[name="cwp_product_with_category"]').val(val === 'with_category' ? '1' : '0');
                $('input[name="cwp_product_full_path"]').val(val === 'full_path' ? '1' : '0');
                updatePreview();
                checkConflicts();
            });

            // Live preview
            function updatePreview() {
                var data = {
                    action: 'cwp_preview_urls',
                    use_woo_category: $('#use-woo-category').is(':checked'),
                    use_woo_product: $('#use-woo-product').is(':checked'),
                    category_structure: $('input[name="cwp_category_structure"]:checked').val(),
                    product_structure: $('input[name="cwp_product_structure"]:checked').val(),
                    _wpnonce: '<?php echo wp_create_nonce( 'cwp_preview' ); ?>'
                };

                $.post(ajaxurl, data, function(response) {
                    if (response.success) {
                        $('#url-preview').html(response.data);
                    }
                });
            }

            // Konflikt-kontroll
            function checkConflicts() {
                var productStructure = $('input[name="cwp_product_structure"]:checked').val();

                if (productStructure === 'slug_only' && !$('#use-woo-product').is(':checked')) {
                    $('#conflict-check').show();

                    $.post(ajaxurl, {
                        action: 'cwp_check_conflicts',
                        _wpnonce: '<?php echo wp_create_nonce( 'cwp_conflicts' ); ?>'
                    }, function(response) {
                        if (response.success) {
                            $('#conflict-results').html(response.data);
                        }
                    });
                } else {
                    $('#conflict-check').hide();
                }
            }

            // Initial load
            updatePreview();
            checkConflicts();

            // Hidden fields för radio states
            $('form').append('<input type="hidden" name="cwp_category_slug_only" value="' + ($('input[name="cwp_category_structure"]:checked').val() === 'slug_only' ? '1' : '0') + '">');
            $('form').append('<input type="hidden" name="cwp_category_full_path" value="' + ($('input[name="cwp_category_structure"]:checked').val() === 'full_path' ? '1' : '0') + '">');
            $('form').append('<input type="hidden" name="cwp_product_slug_only" value="' + ($('input[name="cwp_product_structure"]:checked').val() === 'slug_only' ? '1' : '0') + '">');
            $('form').append('<input type="hidden" name="cwp_product_with_category" value="' + ($('input[name="cwp_product_structure"]:checked').val() === 'with_category' ? '1' : '0') + '">');
            $('form').append('<input type="hidden" name="cwp_product_full_path" value="' + ($('input[name="cwp_product_structure"]:checked').val() === 'full_path' ? '1' : '0') + '">');
        });
        </script>
        <?php
    }

    /**
     * ============================================
     * AJAX HANDLERS
     * ============================================
     */
    public function ajax_preview_urls() {
        check_ajax_referer( 'cwp_preview' );

        $html = '<table class="widefat">';
        $html .= '<thead><tr><th>Typ</th><th>Exempel URL</th></tr></thead>';
        $html .= '<tbody>';

        // Kategori exempel
        $cat_example = 'exempel-kategori';
        if ( $_POST['use_woo_category'] === 'true' ) {
            $html .= '<tr><td>Kategori</td><td><code>https://exempel.se/produkt-kategori/' . $cat_example . '/</code> (WooCommerce standard)</td></tr>';
        } else {
            if ( $_POST['category_structure'] === 'full_path' ) {
                $html .= '<tr><td>Kategori</td><td><code>https://exempel.se/parent-kategori/' . $cat_example . '/</code></td></tr>';
            } else {
                $html .= '<tr><td>Kategori</td><td><code>https://exempel.se/' . $cat_example . '/</code></td></tr>';
            }
        }

        // Produkt exempel
        $prod_example = 'exempel-produkt';
        if ( $_POST['use_woo_product'] === 'true' ) {
            $html .= '<tr><td>Produkt</td><td><code>https://exempel.se/produkt/' . $prod_example . '/</code> (WooCommerce standard)</td></tr>';
        } else {
            if ( $_POST['product_structure'] === 'full_path' ) {
                $html .= '<tr><td>Produkt</td><td><code>https://exempel.se/parent-kategori/kategori/' . $prod_example . '/</code></td></tr>';
            } elseif ( $_POST['product_structure'] === 'with_category' ) {
                $html .= '<tr><td>Produkt</td><td><code>https://exempel.se/kategori/' . $prod_example . '/</code></td></tr>';
            } else {
                $html .= '<tr><td>Produkt</td><td><code>https://exempel.se/' . $prod_example . '/</code></td></tr>';
            }
        }

        $html .= '</tbody></table>';

        wp_send_json_success( $html );
    }

    public function ajax_check_conflicts() {
        check_ajax_referer( 'cwp_conflicts' );

        $conflicts = $this->find_potential_conflicts();

        if ( empty( $conflicts ) ) {
            wp_send_json_success( '<div class="notice notice-success inline"><p>✅ Inga konflikter hittades!</p></div>' );
        } else {
            $html = '<div class="notice notice-warning inline">';
            $html .= '<p><strong>⚠️ Potentiella konflikter hittade:</strong></p>';
            $html .= '<ul>';
            foreach ( array_slice( $conflicts, 0, 5 ) as $conflict ) {
                $html .= '<li>' . esc_html( $conflict ) . '</li>';
            }
            if ( count( $conflicts ) > 5 ) {
                $html .= '<li><em>...och ' . ( count( $conflicts ) - 5 ) . ' till</em></li>';
            }
            $html .= '</ul>';
            $html .= '<p><em>Överväg att använda "Product slug with primary category" istället.</em></p>';
            $html .= '</div>';

            wp_send_json_success( $html );
        }
    }

    /**
     * ============================================
<<<<<<< HEAD
     * REWRITE RULES - FÖRBÄTTRAD VERSION
     * ============================================
     */
	public function setup_rewrite_rules() {
		// Säkerställ att Woo finns
		if ( ! taxonomy_exists( 'product_cat' ) || ! post_type_exists( 'product' ) ) {
			return;
		}

		// 1) Registrera ALLTID våra regler i varje request
		if ( ! $this->use_woo_category_settings ) {
			$this->add_category_rewrite_rules();
		}
		if ( ! $this->use_woo_product_settings ) {
			$this->add_product_rewrite_rules();
		}

		// 2) Bestäm om vi behöver flush
		$current_hash = md5( serialize( array(
			(bool) $this->use_woo_category_settings,
			(bool) $this->category_slug_only,
			(bool) $this->category_full_path,
			(bool) $this->use_woo_product_settings,
			(bool) $this->product_slug_only,
			(bool) $this->product_with_category,
			(bool) $this->product_full_path,
		) ) );

		$saved_hash = get_option( 'cwp_rules_hash' );
		$force      = get_option( 'cwp_force_rebuild' );

		if ( $force || $saved_hash !== $current_hash ) {
			update_option( 'cwp_rules_hash', $current_hash );
			delete_option( 'cwp_force_rebuild' );
			flush_rewrite_rules( false );
		}
	}

    
	private function add_category_rewrite_rules() {
		$terms = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		) );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}

		foreach ( $terms as $term ) {
			$path = $this->category_full_path
				? $this->get_term_full_path( $term->term_id )
				: $term->slug;

			if ( ! $path ) continue;

			$quoted = preg_quote( $path, '/' );

			// Kategori
			add_rewrite_rule(
				'^' . $quoted . '/?$',
				'index.php?product_cat=' . $term->slug,
				'top'
			);

			// Pagination
			add_rewrite_rule(
				'^' . $quoted . '/page/([0-9]+)/?$',
				'index.php?product_cat=' . $term->slug . '&paged=$matches[1]',
				'top'
			);

			// Feeds
			add_rewrite_rule(
				'^' . $quoted . '/feed/(feed|rdf|rss|rss2|atom)/?$',
				'index.php?product_cat=' . $term->slug . '&feed=$matches[1]',
				'top'
			);
			add_rewrite_rule(
				'^' . $quoted . '/(feed|rdf|rss|rss2|atom)/?$',
				'index.php?product_cat=' . $term->slug . '&feed=$matches[1]',
				'top'
			);

			// Produkt under kategori-stig: /kategori/produkt/
			add_rewrite_rule(
				'^' . $quoted . '/([^/]+)/?$',
				'index.php?post_type=product&name=$matches[1]',
				'top'
			);
		}
	}



    
	private function add_product_rewrite_rules() {
		if ( $this->product_slug_only ) {
			add_rewrite_rule(
				'^([^/]+)/?$',
				'index.php?post_type=product&name=$matches[1]&cwp_product_name=$matches[1]',
				'top'
			);
			add_rewrite_endpoint( 'cwp_product', EP_ROOT );
		}
	}


    
=======
     * REWRITE RULES - HELT OMSKRIVEN
     * ============================================
     */
    public function setup_rewrite_rules() {
        // Hoppa över om vi använder WooCommerce standard för allt
        if ( $this->use_woo_category_settings && $this->use_woo_product_settings ) {
            return;
        }

        // Bygg om regler om inställningar har ändrats
        $current_hash = md5( serialize( array(
            $this->use_woo_category_settings,
            $this->category_slug_only,
            $this->category_full_path,
            $this->use_woo_product_settings,
            $this->product_slug_only,
            $this->product_with_category,
            $this->product_full_path
        ) ) );

        if ( get_option( 'cwp_rules_hash' ) === $current_hash && ! get_option( 'cwp_force_rebuild' ) ) {
            return;
        }

        // Lägg till nya regler
        if ( ! $this->use_woo_category_settings || ! $this->use_woo_product_settings ) {
            $this->add_all_rewrite_rules();
        }

        // Spara hash och flush
        update_option( 'cwp_rules_hash', $current_hash );
        delete_option( 'cwp_force_rebuild' );
        flush_rewrite_rules();
    }

    /**
     * Ny metod som hanterar alla rewrite rules på ett bättre sätt
     */
    private function add_all_rewrite_rules() {
        $terms = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ));

        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            return;
        }

        // Samla alla kategori-paths
        $category_paths = array();

        foreach ( $terms as $term ) {
            if ( $this->use_woo_category_settings ) {
                // Skippa kategoriregler om vi använder WooCommerce standard
                continue;
            }

            $path = '';
            if ( $this->category_full_path ) {
                $path = $this->get_term_full_path( $term->term_id );
            } else {
                $path = $term->slug;
            }

            if ( ! $path ) {
                continue;
            }

            $category_paths[ $path ] = $term->slug;

            // Lägg till kategoriregler (högsta prioritet)
            add_rewrite_rule(
                '^' . preg_quote( $path, '/' ) . '/?$',
                'index.php?product_cat=' . $term->slug,
                'top'
            );

            // Pagination för kategorier
            add_rewrite_rule(
                '^' . preg_quote( $path, '/' ) . '/page/([0-9]{1,})/?$',
                'index.php?product_cat=' . $term->slug . '&paged=$matches[1]',
                'top'
            );
        }

        // Lägg till produktregler baserat på vald struktur
        if ( ! $this->use_woo_product_settings ) {
            if ( $this->product_slug_only ) {
                // Produkt direkt under domän
                add_rewrite_rule(
                    '^([^/]+)/?$',
                    'index.php?post_type=product&name=$matches[1]',
                    'bottom'
                );
            } elseif ( $this->product_with_category ) {
                // Produkt med en nivå kategori: /kategori/produkt
                foreach ( $category_paths as $path => $term_slug ) {
                    add_rewrite_rule(
                        '^' . preg_quote( $path, '/' ) . '/([^/]+)/?$',
                        'index.php?post_type=product&name=$matches[1]&product_cat=' . $term_slug,
                        'top'
                    );
                }
            } elseif ( $this->product_full_path ) {
                // Full path: /parent/child/produkt - flera nivåer
                // Lägg till regler för alla längder av kategori-paths
                foreach ( $category_paths as $path => $term_slug ) {
                    // Matcha produkt efter kategori-path
                    add_rewrite_rule(
                        '^' . preg_quote( $path, '/' ) . '/([^/]+)/?$',
                        'index.php?post_type=product&name=$matches[1]&product_cat=' . $term_slug,
                        'top'
                    );
                }

                // Lägg även till generisk multi-level regel för produkter
                // Detta fångar upp alla multi-level paths
                add_rewrite_rule(
                    '^(.+)/([^/]+)/?$',
                    'index.php?post_type=product&name=$matches[2]',
                    'bottom'
                );
            }
        }
    }

>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
    /**
     * ============================================
     * PERMALINK FILTERS
     * ============================================
     */
    public function modify_product_permalink( $permalink, $post, $leavename ) {
        if ( 'product' !== $post->post_type || $this->use_woo_product_settings ) {
            return $permalink;
        }

        if ( $this->product_slug_only ) {
            return home_url( '/' . $post->post_name . '/' );
        }

        if ( $this->product_with_category || $this->product_full_path ) {
            $primary_term = $this->get_primary_term( $post->ID );

            if ( $primary_term ) {
                if ( $this->product_full_path ) {
                    $path = $this->get_term_full_path( $primary_term );
                } else {
                    $term = get_term( $primary_term, 'product_cat' );
                    $path = $term ? $term->slug : '';
                }

                if ( $path ) {
                    return home_url( '/' . $path . '/' . $post->post_name . '/' );
                }
            }
            
            // Fallback om ingen kategori
            return home_url( '/' . $post->post_name . '/' );
        }

        return $permalink;
    }

    public function modify_term_link( $url, $term, $taxonomy ) {
        if ( 'product_cat' !== $taxonomy || $this->use_woo_category_settings ) {
            return $url;
        }

        if ( $this->category_full_path ) {
            $path = $this->get_term_full_path( $term->term_id );
        } else {
            $path = $term->slug;
        }

        if ( $path ) {
            return home_url( '/' . $path . '/' );
        }

        return $url;
    }

    /**
     * ============================================
     * REDIRECTS
     * ============================================
     */
    public function handle_redirects() {
        if ( ! $this->create_redirects || is_404() ) {
            return;
        }

        global $wp;
        $current_url = home_url( add_query_arg( array(), $wp->request ) );
<<<<<<< HEAD
        
        // Redirect gamla WooCommerce URLs
=======

        // Gamla WooCommerce baser
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
        $old_bases = array(
            '/product-category/',
            '/produkt-kategori/',
            '/product_cat/',
            '/product/',
            '/produkt/',
            '/produkter/',
            '/shop/'
        );

        foreach ( $old_bases as $base ) {
<<<<<<< HEAD
            if ( strpos( $current_url, $base ) !== false ) {
                $new_url = str_replace( $base, '/', $current_url );
                
                // Kontrollera att nya URL:en existerar
                $path = str_replace( home_url( '/' ), '', $new_url );
                $path = trim( $path, '/' );
                
                // Försök hitta produkten eller kategorin
                $found = false;
                
                // Kolla produkt
                $product = get_page_by_path( $path, OBJECT, 'product' );
                if ( $product ) $found = true;
                
                // Kolla kategori
                if ( ! $found ) {
                    $category = get_term_by( 'slug', $path, 'product_cat' );
                    if ( $category ) $found = true;
                }
                
                if ( $found && $new_url !== $current_url ) {
=======
            if ( strpos( $current_url, '/' . $base . '/' ) !== false ) {
                $new_url = str_replace( '/' . $base . '/', '/', $current_url );

                if ( $new_url !== $current_url ) {
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
                    wp_redirect( $new_url, 301 );
                    exit;
                }
            }
        }
    }

    /**
     * ============================================
     * CANONICAL & SEO
     * ============================================
     */
    public function add_canonical() {
        if ( ! $this->add_canonicals ) {
            return;
        }

        // Skip om SEO-plugin hanterar detta
        if ( defined( 'WPSEO_VERSION' ) || class_exists( '\RankMath\SEO' ) ) {
            return;
        }

        if ( is_singular( 'product' ) ) {
            global $post;
            $url = get_permalink( $post->ID );
            echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
        } elseif ( is_product_category() ) {
            $term = get_queried_object();
            if ( $term ) {
                $url = get_term_link( $term );
                if ( ! is_wp_error( $url ) ) {
                    echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
                }
            }
        }
    }

    /**
     * ============================================
     * HJÄLPFUNKTIONER
     * ============================================
     */
    private function get_primary_term( $product_id ) {
        if ( ! $this->use_primary_category ) {
            $terms = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
            return ! empty( $terms ) && ! is_wp_error( $terms ) ? $terms[0] : 0;
        }

        // Rank Math
        if ( class_exists( '\RankMath\SEO' ) ) {
            $primary = get_post_meta( $product_id, 'rank_math_primary_product_cat', true );
            if ( $primary ) return (int) $primary;
        }

        // Yoast
        if ( class_exists( 'WPSEO_Primary_Term' ) ) {
            $primary_term = new WPSEO_Primary_Term( 'product_cat', $product_id );
            $primary = $primary_term->get_primary_term();
            if ( $primary ) return (int) $primary;
        }
<<<<<<< HEAD
        
        // Fallback - välj djupaste kategorin
=======

        // Fallback
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
        $terms = wp_get_post_terms( $product_id, 'product_cat' );
        if ( empty( $terms ) || is_wp_error( $terms ) ) {
            return 0;
        }
        
        // Sortera efter djup (flest förfäder först)
        usort( $terms, function( $a, $b ) {
            $depth_a = count( get_ancestors( $a->term_id, 'product_cat', 'taxonomy' ) );
            $depth_b = count( get_ancestors( $b->term_id, 'product_cat', 'taxonomy' ) );
            return $depth_b - $depth_a;
        });
        
        return $terms[0]->term_id;
    }

    private function get_term_full_path( $term_id ) {
        $term = get_term( $term_id, 'product_cat' );
        if ( ! $term || is_wp_error( $term ) ) return '';

        $pieces = array( $term->slug );

        $ancestors = get_ancestors( $term_id, 'product_cat', 'taxonomy' );
        foreach ( array_reverse( $ancestors ) as $ancestor_id ) {
            $ancestor = get_term( $ancestor_id, 'product_cat' );
            if ( $ancestor && ! is_wp_error( $ancestor ) ) {
                array_unshift( $pieces, $ancestor->slug );
            }
        }

        return implode( '/', $pieces );
    }

    private function find_potential_conflicts() {
        $conflicts = array();
<<<<<<< HEAD
        
        // Hämta alla sidor
        $pages = get_pages( array( 'post_status' => 'publish' ) );
        
        // Hämta alla produkter
        $products = get_posts( array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1
        ) );
        
        // Hämta alla kategorier
        $categories = get_terms( array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false
        ) );
        
        // Kontrollera sidor vs produkter
=======

        // Kontrollera sidor vs produkter
        $pages = get_pages();
        $products = get_posts( array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));

>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
        foreach ( $pages as $page ) {
            foreach ( $products as $product ) {
                if ( $page->post_name === $product->post_name ) {
                    $conflicts[] = sprintf(
                        'Sida "%s" och Produkt "%s" har samma URL: /%s/',
                        $page->post_title,
                        $product->post_title,
                        $page->post_name
                    );
                }
            }
            
            // Kontrollera sidor vs kategorier
            foreach ( $categories as $category ) {
                if ( $page->post_name === $category->slug ) {
                    $conflicts[] = sprintf(
                        'Sida "%s" och Kategori "%s" har samma URL: /%s/',
                        $page->post_title,
                        $category->name,
                        $page->post_name
                    );
                }
            }
        }

        return $conflicts;
    }

    /**
     * ============================================
     * ADMIN NOTICES & STATUS
     * ============================================
     */
<<<<<<< HEAD
	public function admin_notices() {
		if ( isset( $_GET['action'] ) && $_GET['action'] === 'flush' && isset( $_GET['_wpnonce'] ) ) {
			if ( wp_verify_nonce( $_GET['_wpnonce'], 'cwp_flush' ) ) {
				update_option( 'cwp_force_rebuild', 1 );
				// Registrera regler nu
				$this->setup_rewrite_rules();
				// Extra säkerhetsflush
				flush_rewrite_rules( false );
				echo '<div class="notice notice-success is-dismissible"><p>✅ Permalänk-cache rensad och regler återbyggda.</p></div>';
			}
		}

		if ( $this->product_slug_only && ! $this->use_woo_product_settings ) {
			$screen = get_current_screen();
			if ( $screen && in_array( $screen->id, array( 'edit-product', 'product' ) ) ) {
				echo '<div class="notice notice-info"><p><strong>Info:</strong> Produkter använder nu direkt URL-struktur (utan kategori-bas). <a href="' . admin_url( 'admin.php?page=cwp-settings' ) . '">Ändra</a></p></div>';
			}
		}
	}


    
=======
    public function admin_notices() {
        // Flush permalinks om begärt
        if ( isset( $_GET['action'] ) && $_GET['action'] === 'flush' && isset( $_GET['_wpnonce'] ) ) {
            if ( wp_verify_nonce( $_GET['_wpnonce'], 'cwp_flush' ) ) {
                flush_rewrite_rules();
                ?>
                <div class="notice notice-success is-dismissible">
                    <p>Permalänk-cache har rensats!</p>
                </div>
                <?php
            }
        }

        // Varning om product slug only
        if ( $this->product_slug_only && ! $this->use_woo_product_settings ) {
            $screen = get_current_screen();
            if ( $screen && $screen->id === 'woocommerce_page_cwp-settings' ) {
                $conflicts = $this->find_potential_conflicts();
                if ( ! empty( $conflicts ) ) {
                    ?>
                    <div class="notice notice-warning">
                        <p><strong>Varning:</strong> URL-konflikter upptäckta. Se konflikt-kontrollen nedan.</p>
                    </div>
                    <?php
                }
            }
        }
    }

>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
    private function display_status() {
        $product_count = wp_count_posts( 'product' );
        $published_products = isset( $product_count->publish ) ? $product_count->publish : 0;
        
        ?>
        <div style="background: #fff; padding: 15px; border: 1px solid #c3c4c7;">
            <table class="widefat">
                <tr>
                    <td><strong>Kategori-struktur:</strong></td>
                    <td>
                        <?php
                        if ( $this->use_woo_category_settings ) {
                            echo 'WooCommerce standard (/produkt-kategori/)';
                        } elseif ( $this->category_full_path ) {
                            echo 'Full kategori-sökväg (/parent/child/)';
                        } else {
                            echo 'Endast kategori-slug (/kategori/)';
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong>Produkt-struktur:</strong></td>
                    <td>
                        <?php
                        if ( $this->use_woo_product_settings ) {
                            echo 'WooCommerce standard (/produkt/)';
                        } elseif ( $this->product_slug_only ) {
                            echo 'Endast produkt-slug (/produkt-namn/)';
                        } elseif ( $this->product_with_category ) {
                            echo 'Med primär kategori (/kategori/produkt/)';
                        } else {
                            echo 'Full produkt-sökväg (/parent/kategori/produkt/)';
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td><strong>Antal produkter:</strong></td>
                    <td><?php echo $published_products; ?></td>
                </tr>
                <tr>
                    <td><strong>Antal kategorier:</strong></td>
                    <td><?php echo wp_count_terms( 'product_cat' ); ?></td>
                </tr>
                <tr>
                    <td><strong>Permalänk-struktur:</strong></td>
                    <td><?php echo get_option( 'permalink_structure' ) ?: 'Enkel'; ?></td>
                </tr>
            </table>
            
            <?php if ( $this->product_slug_only && ! $this->use_woo_product_settings ) : ?>
                <div style="margin-top: 15px; padding: 10px; background: #fff8e5; border-left: 4px solid #ffb900;">
                    <strong>OBS:</strong> Product slug only är aktiverat. Detta kan orsaka konflikter med sidor som har samma URL.
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * ============================================
     * FILTER CLEANUP
     * ============================================
     */
<<<<<<< HEAD
	public function filter_rewrite_rules( $rules ) {
		if ( $this->use_woo_category_settings && $this->use_woo_product_settings ) {
			return $rules;
		}
		$new = array();
		foreach ( $rules as $pattern => $query ) {
			$skip = false;

			if ( ! $this->use_woo_category_settings ) {
				if ( preg_match( '#^(product-category|produkt-kategori)/#', $pattern ) ) {
					$skip = true;
				}
			}
			if ( ! $this->use_woo_product_settings ) {
				if ( preg_match( '#^(product|produkt)/#', $pattern ) ) {
					$skip = true;
				}
			}

			if ( ! $skip ) {
				$new[ $pattern ] = $query;
			}
		}
		return $new;
	}



    
	public function flush_on_change() {
		// Flagga för säkerhets skull (om något körs tidigt)
		update_option( 'cwp_force_rebuild', 1 );
		// Flush direkt så kategorier/produkter fungerar utan manuellt spar
		flush_rewrite_rules( false );
	}
	
	public function maybe_flush_after_settings() {
		if ( isset( $_GET['page'], $_GET['settings-updated'] )
			&& $_GET['page'] === 'cwp-settings'
			&& '1' === $_GET['settings-updated'] ) {

			update_option( 'cwp_force_rebuild', 1 );
			$this->setup_rewrite_rules();
			flush_rewrite_rules( false );
		}
	}



=======
    public function filter_rewrite_rules( $rules ) {
        if ( ! $this->use_woo_category_settings || ! $this->use_woo_product_settings ) {
            $remove_patterns = array();

            if ( ! $this->use_woo_category_settings ) {
                $remove_patterns[] = '#^produkt-kategori/.+$#';
                $remove_patterns[] = '#^product-category/.+$#';
            }

            if ( ! $this->use_woo_product_settings ) {
                $remove_patterns[] = '#^produkt/[^$]+$#';
                $remove_patterns[] = '#^product/[^$]+$#';
            }

            foreach ( array_keys( $rules ) as $rule ) {
                foreach ( $remove_patterns as $pattern ) {
                    if ( preg_match( $pattern, $rule ) ) {
                        unset( $rules[ $rule ] );
                    }
                }
            }
        }

        return $rules;
    }

    public function flush_on_change() {
        update_option( 'cwp_force_rebuild', 1 );
    }
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
}

/**
 * ============================================
 * AKTIVERING & AVINSTALLATION
 * ============================================
 */
register_activation_hook( __FILE__, 'cwp_activate' );
function cwp_activate() {
    // Sätt standardvärden
    add_option( 'cwp_use_woo_category_settings', 0 );
    add_option( 'cwp_category_slug_only', 1 );
    add_option( 'cwp_category_full_path', 0 );

    add_option( 'cwp_use_woo_product_settings', 0 );
    add_option( 'cwp_product_slug_only', 0 );
    add_option( 'cwp_product_with_category', 1 );
    add_option( 'cwp_product_full_path', 0 );

    add_option( 'cwp_use_primary_category', 1 );
    add_option( 'cwp_add_canonicals', 1 );
    add_option( 'cwp_create_redirects', 1 );
<<<<<<< HEAD
    
    // Tvinga rebuild
    add_option( 'cwp_force_rebuild', 1 );
    
    // Flush rewrite rules
    flush_rewrite_rules( true );
=======

    flush_rewrite_rules();
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
}

register_deactivation_hook( __FILE__, 'cwp_deactivate' );
function cwp_deactivate() {
    // Återställ till WooCommerce standard
    flush_rewrite_rules( true );
}

register_uninstall_hook( __FILE__, 'cwp_uninstall' );
function cwp_uninstall() {
    // Ta bort alla options
    $options = array(
        'cwp_use_woo_category_settings',
        'cwp_category_slug_only', 
        'cwp_category_full_path',
        'cwp_use_woo_product_settings',
        'cwp_product_slug_only',
        'cwp_product_with_category',
        'cwp_product_full_path',
        'cwp_use_primary_category',
        'cwp_add_canonicals',
        'cwp_create_redirects',
        'cwp_rules_hash',
        'cwp_force_rebuild'
    );

    foreach ( $options as $option ) {
        delete_option( $option );
    }
<<<<<<< HEAD
    
    // Återställ permalänkar
    flush_rewrite_rules( true );
=======

    flush_rewrite_rules();
>>>>>>> 10b9ad6822659e9c8460ab5f6aae32aecc72060d
}

// Initiera pluginet
add_action( 'plugins_loaded', function() {
    if ( class_exists( 'WooCommerce' ) ) {
        WooCommerce_Clean_URLs_Pro::get_instance();
    } else {
        add_action( 'admin_notices', function() {
            ?>
            <div class="notice notice-error">
                <p><strong>WooCommerce Clean URLs Pro:</strong> WooCommerce måste vara installerat och aktiverat.</p>
            </div>
            <?php
        });
    }
});
