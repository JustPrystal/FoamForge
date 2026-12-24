<?php
add_theme_support('woocommerce');

add_filter('woocommerce_resize_images', static function () {
    return false;
});

function search_product_for_category($categories, $search_query)
{
    $match_found = false;
    foreach ($categories as $category) {
        $cat = get_term_by('id', $category, 'product_cat');
        if ($cat->slug == $search_query) {
            $match_found = $cat->slug;
            break;
        }
    }

    return $match_found;
}

// add_filter( 'woocommerce_breadcrumb_home_url', 'woo_custom_breadrumb_home_url' );
// function woo_custom_breadrumb_home_url() {
//     return get_permalink( wc_get_page_id( 'shop' ) );
// }

// add_filter( 'woocommerce_breadcrumb_defaults', 'wcc_change_breadcrumb_home_text' );
// function wcc_change_breadcrumb_home_text( $defaults ) {
//     // Change the breadcrumb home text from 'Home' to 'Apartment'
//     $defaults['home'] = 'Shop';
//     return $defaults;
// }

remove_action('woocommerce_before_single_product', 'woocommerce_output_all_notices', 10);

//shop edits
remove_action('woocommerce_before_shop_loop', 'woocommerce_output_all_notices', 10);
remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);

add_filter('woocommerce_catalog_orderby', 'custom_woocommerce_catalog_orderby');

function custom_woocommerce_catalog_orderby($options)
{
    $options['new'] = 'New';
    $options['alpha'] = 'Alphabetical';
    $options['b-sell'] = 'Best Sellers';
    $options['featured'] = 'Featured';
    $options['price-asc'] = 'Price: Low to High';
    $options['price-desc'] = 'Price: High to Low';
    // repositionArrayElement($options, "new", 1);
    // repositionArrayElement($options, "popularity", 1);
    // repositionArrayElement($options, "price", 2);
    // repositionArrayElement($options, "price-desc", 3);
    unset($options['date']);
    unset($options['price']);
    unset($options['menu_order']);
    unset($options['latest']);
    unset($options['rating']);
    unset($options['popularity']);

    return $options;
}





//best seller logic
// Function to count product sales from orders
function count_product_sales()
{
    $products_count = array();

    $orders = wc_get_orders(array('status' => 'completed'));

    foreach ($orders as $order) {
        $items = $order->get_items();
        foreach ($items as $item) {
            $product_id = $item->get_product_id();

            if (isset($products_count[$product_id])) {
                $products_count[$product_id]++;
            } else {
                $products_count[$product_id] = 1;
            }
        }
    }
    // var_dump($products_count);
    return $products_count;
}

// Function to update sales data
function update_sales_data()
{
    $sales_data = count_product_sales();
    foreach ($sales_data as $product_id => $count) {
        update_post_meta($product_id, '_sales_count', $count);

    }
}
add_action('update_product_sales_data', 'update_sales_data');

function custom_woocommerce_get_catalog_ordering_args($args)
{
    if (isset($_GET['orderby'])) {
        switch ($_GET['orderby']) {
            case 'alpha':
                $args['orderby'] = 'title';
                $args['order'] = 'asc';
                break;
            case 'b-sell':
                $args['orderby'] = 'meta_value_num';
                $args['order'] = 'DESC';
                $args['meta_key'] = '_sales_count';
                break;
            case 'featured':
                $args['meta_key'] = 'featured_product';
                $args['meta_value'] = '1';
                $args['meta_compare'] = "=";
                break;
            case 'new':
                $args['orderby'] = 'date';
                $args['order'] = 'desc';
                break;
        }
    }
    return $args;
}
add_filter('woocommerce_get_catalog_ordering_args', 'custom_woocommerce_get_catalog_ordering_args');









//addon
// Display fields in the product variation settings
function display_variation_addons_fields($loop, $variation_data, $variation)
{
    echo '<div class="options_group">';
    $qty_of_addons = get_post_meta($variation->ID, "quantity_of_addons", true) ? get_post_meta($variation->ID, "quantity_of_addons", true) : 0;
    $selected_product_value = get_post_meta($variation->ID, "addon_product", true) ? get_post_meta($variation->ID, "addon_product", true) : 0;
    $addons_enabled = get_post_meta($variation->ID, 'addons_enabled', true);

    echo "<br>";
    echo "<hr>";
    echo "<br>";

    woocommerce_wp_checkbox(
        array(
            'id' => 'addons_enabled_' . $loop,
            'class' => 'checkbox',
            'label' => __('Enable Addons', 'woocommerce'),
            'value' => $addons_enabled,
        )
    );

    $select_args = array(
        'id' => '_addon_product' . $loop,
        'label' => __('Addon Product', 'woocommerce'),
        'options' => get_products_as_options(),
    );

    if ($selected_product_value !== 0) {
        $select_args['value'] = $selected_product_value;
    }

    woocommerce_wp_select($select_args);


    woocommerce_wp_text_input(
        array(
            'id' => '_quantity_of_addons' . $loop,
            'label' => __('Quantity of Addons', 'woocommerce'),
            'desc_tip' => 'true',
            'value' => $qty_of_addons,
            'description' => __('Enter the quantity of addons for this variation.', 'woocommerce'),
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '1',
                'min' => '0',
            ),
        )
    );

    echo '</div>';
}
add_action('woocommerce_product_after_variable_attributes', 'display_variation_addons_fields', 10, 3);

// Save custom fields for each variation
function save_variation_addons_fields($variation_id, $loop)
{
    $addon_product = $_POST['_addon_product' . $loop];
    $quantity_of_addons = $_POST['_quantity_of_addons' . $loop];
    $addons_enabled = isset($_POST['addons_enabled_' . $loop]) ? 'yes' : 'no';
    // $closeup = $_POST['upload_my_custom_image_field' . $loop];

    // update_post_meta($variation_id, 'my_custom_image_field', esc_attr( $closeup ));
    update_post_meta($variation_id, 'addons_enabled', $addons_enabled);
    update_post_meta($variation_id, 'addon_product', esc_attr($addon_product));
    update_post_meta($variation_id, 'quantity_of_addons', esc_attr($quantity_of_addons));


}
add_action('woocommerce_save_product_variation', 'save_variation_addons_fields', 10, 2);

// Helper function to get products as options
function get_products_as_options()
{
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1,
    );

    $products = get_posts($args);
    $options = array();

    foreach ($products as $product) {
        $options[$product->ID] = $product->post_title;
    }

    return $options;
}

add_action("wp_ajax_ff_load_product_meta_box", "load_product_meta_box_callback");
add_action("wp_ajax_nopriv_ff_load_product_meta_box", "load_product_meta_box_callback");

function load_product_meta_box_callback()
{
    $variation_id = $_REQUEST['id'];
    $variation = wc_get_product($variation_id);
    $addon_enabled = get_post_meta($variation_id, 'addons_enabled', true);
    $variation_image = $variation->get_image_id();
    $variation_closeup = get_post_meta($variation_id, 'closeup_image_field', true);
    $extra_info = get_post_meta($variation_id, 'extra_information', true);

    ob_start();
    ?>
    <div class="add-to-cart-btn-wrap">
        <div class="product-meta-description-box">
            <div class="row product">
                <div class="item-name">
                    <strong>SKU:</strong> <?php echo $variation->get_sku(); ?>
                </div>
                <div class="item-price">
                    <strong>EACH:</strong> <?php echo wc_price($variation->get_price()); ?>
                </div>
            </div>

            <?php if ($addon_enabled === "yes") {
                $addon_id = get_post_meta($variation_id, 'addon_product', true);
                $addon_qty = get_post_meta($variation_id, 'quantity_of_addons', true);
                $addon = wc_get_product($addon_id);
                $s = (intval($addon_qty) > 1) ? "s" : "";

                $title = $addon->get_title();
                $unit_price = $addon->get_price();
                $price_per_variation = floatval($unit_price) * floatval($addon_qty);

                ?>
                <div class="row addon addons-available" data-addon_id="<?php echo $addon_id ?>"
                    data-addon_qty="<?php echo $addon_qty ?>">
                    <div class="addon-message">
                        <label class="ff_checkbox" for="addon_checkbox_<?php echo $variation_id; ?>">
                            <input type="checkbox" id="addon_checkbox_<?php echo $variation_id; ?>" name="addon_checkbox"
                                value="1" />
                            ADD
                            <?php echo trim(str_replace(array('The', 'the'), '', $title)) . $s . "(x" . $addon_qty . ")" . " FOR " . $variation->attributes["style"] . "?"; ?>
                            <span class="checkmark"></span>
                        </label>
                    </div>
                    <div class="item-price">
                        <strong>EACH:</strong> <?php echo wc_price($unit_price); ?>
                    </div>
                </div>

            <?php } ?>
            <?php if ($variation_closeup) {
                $image_closeup = wp_get_attachment_image_src($variation_closeup, 'full')[0] ?>
                <img class="closeup-image" src="<?php echo $image_closeup; ?>" alt="">
            <?php } ?>
            <?php if ($extra_info) { ?>
                <p class="extra-info"><?php echo $extra_info ?></p>
            <?php } ?>
        </div>
        <?php if ($variation->get_stock_status() === 'outofstock' || $variation->get_stock_quantity === 0) {
            ?>
            <button disabled class="add-to-cart-btn single_add_to_cart_button button disabled">
                Out of Stock
            </button>
            <?php
        } else { ?>
            <button type="submit"
                class="add-to-cart-btn single_add_to_cart_button active button alt<?php echo esc_attr(wc_wp_theme_get_element_class_name('button') ? ' ' . wc_wp_theme_get_element_class_name('button') : ''); ?>"><?php echo "Add Selection to Cart" ?>
                <span class="product-price"><?php echo wc_price($variation->get_price()); ?></span></button>
        <?php } ?>
    </div>
    <?php
    $meta_html = ob_get_clean();

    $fragments = array(
        '.add-to-cart-btn-wrap' => $meta_html,
    );

    if ($variation_image) {
        $image = wp_get_attachment_image_src($variation_image, 'full')[0];

        ob_start();
        ?>
        <div class="image-wrap">
            <div class="product-slider">
                <div class="slide-item">
                    <img src="<?php echo $image; ?>" alt="">
                </div>
            </div>
        </div>
        <?php
        $product_image = ob_get_clean();

        $fragments['.product-template .image-col .image-wrap'] = $product_image;
    }

    wp_send_json_success(array(
        'fragments' => $fragments,
        'addon_price' => $price_per_variation,
        'addon_checked' => isset($_POST['addon_checkbox']) ? $_POST['addon_checkbox'] : 0
    ), 200);


    exit();
}

function inventory_check()
{

}
// Reads a posted quantity. Returns 0 when it isn't a whole number above zero.
function ff_parse_quantity($quantity)
{
    $quantity = is_scalar($quantity) ? trim((string) $quantity) : '';

    return preg_match('/^\d{1,9}$/', $quantity) ? (int) $quantity : 0;
}

// Returns the WooCommerce errors raised since $notices_before as plain text, and takes them
// back out of the session so they don't show up again on the next page.
function ff_take_new_cart_errors($notices_before)
{
    $errors_before = isset($notices_before['error']) ? count($notices_before['error']) : 0;
    $messages = array();

    foreach (array_slice(wc_get_notices('error'), $errors_before) as $notice) {
        $messages[] = trim(html_entity_decode(wp_strip_all_tags($notice['notice']), ENT_QUOTES, 'UTF-8'));
    }
    wc_set_notices($notices_before);

    return implode(' ', array_filter($messages));
}

// Server-side function to handle the AJAX request for multiple products
function add_products_to_cart()
{
    $products = isset($_POST['products']) && is_array($_POST['products']) ? wp_unslash($_POST['products']) : array();
    $data = array();

    if (empty($products)) {
        wp_send_json(array(array('error' => 'Something went wrong.')));
    }

    foreach ($products as $key => $item) {
        $quantity = ff_parse_quantity(isset($item['quantity']) ? $item['quantity'] : '');

        if (!$quantity) {
            // A variation can be set up with no addons to add.
            if ($key === 'addon') {
                continue;
            }
            $data[] = array('error' => 'Please enter a quantity of 1 or more.');
            break;
        }

        $product_id = isset($item['ID']) && is_scalar($item['ID']) ? absint($item['ID']) : 0;
        $product = $product_id ? wc_get_product($product_id) : false;

        if (!$product || $product->is_type('variable')) {
            $data[] = array('error' => 'Please choose your product options first.');
            break;
        }

        $product_cart_qty = 0;
        foreach (WC()->cart->get_cart() as $cart_item) {
            $cart_product_id = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
            if ($cart_product_id == $product_id) {
                $product_cart_qty += $cart_item['quantity'];
            }
        }

        $product_stock_status = $product->get_stock_status();
        $product_stock_qty = $product->get_stock_quantity();
        $product_available_qty = is_null($product_stock_qty) ? null : max(0, $product_stock_qty - $product_cart_qty);

        if ($product_stock_status == 'outofstock' || (!is_null($product_available_qty) && $product_available_qty < $quantity)) {
            if ($product_stock_status == 'outofstock' || $product_available_qty == 0) {
                $error = 'No more "' . $product->get_name() . '" available.';
            } else if ($product_available_qty == 1) {
                $error = 'Only ' . $product_available_qty . ' "' . $product->get_name() . '" left to add to cart.';
            } else {
                $error = 'Please select a quantity less than or equal to ' . $product_available_qty . ' for "' . $product->get_name() . '" .';
            }
            $data[] = array('error' => $error);
            break;
        }

        $notices_before = wc_get_notices();
        $added = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity)
            && WC()->cart->add_to_cart($product_id, $quantity);

        if (!$added) {
            $error = ff_take_new_cart_errors($notices_before);
            $data[] = array('error' => $error ? $error : 'Something went wrong with adding "' . $product->get_name() . '" to cart.');
            break;
        }

        $data[] = array(
            'message' => '"' . $product->get_name() . '" (x' . $quantity . ') added to cart.',
            'redirect_to' => wc_get_cart_url(),
        );
    }

    wp_send_json($data);
}


// Hook to add the server-side function
add_action('wp_ajax_add_products_to_cart', 'add_products_to_cart');
add_action('wp_ajax_nopriv_add_products_to_cart', 'add_products_to_cart'); // For non-logged-in users

// Setting a cart quantity to 0 removes the item. The Tiered Price Table plugin rejects 0 as below
// its minimum quantity, so take those items out just before WooCommerce updates the cart (priority 20).
function ff_remove_zero_quantity_cart_items()
{
    if (empty($_POST['update_cart']) && empty($_POST['apply_coupon']) && empty($_POST['proceed'])) {
        return;
    }
    if (empty($_POST['cart']) || !is_array($_POST['cart']) || !function_exists('WC') || !WC()->cart) {
        return;
    }

    $nonce = isset($_POST['woocommerce-cart-nonce']) && is_string($_POST['woocommerce-cart-nonce']) ? $_POST['woocommerce-cart-nonce'] : '';
    if (!wp_verify_nonce($nonce, 'woocommerce-cart')) {
        return;
    }

    $removed = false;
    foreach (array_keys(WC()->cart->get_cart()) as $cart_item_key) {
        $quantity = isset($_POST['cart'][$cart_item_key]['qty']) ? $_POST['cart'][$cart_item_key]['qty'] : '';

        // An emptied box is not a 0, so it doesn't remove anything.
        if (is_string($quantity) && preg_match('/^0+$/', trim($quantity))) {
            $removed = WC()->cart->remove_cart_item($cart_item_key) || $removed;
            unset($_POST['cart'][$cart_item_key]);
        }
    }

    if ($removed) {
        // Tells WooCommerce to recalculate the totals and show "Cart updated."
        add_filter('woocommerce_update_cart_action_cart_updated', '__return_true');
    }
}
add_action('wp_loaded', 'ff_remove_zero_quantity_cart_items', 19);

function cptui_register_my_cpts()
{

    /**
     * Post Type: Help & Support.
     */

    $general_args = [
        "label" => esc_html__("Help & Support", "custom-post-type-ui"),
        "labels" => [
            "name" => esc_html__("Help & Support", "custom-post-type-ui"),
            "singular_name" => esc_html__("Help & Support", "custom-post-type-ui"),
        ],
        "description" => "",
        "public" => true,
        "publicly_queryable" => true,
        "show_ui" => true,
        "show_in_rest" => true,
        "rest_base" => "",
        "rest_controller_class" => "WP_REST_Posts_Controller",
        "rest_namespace" => "wp/v2",
        "has_archive" => true,
        "show_in_menu" => true,
        "show_in_nav_menus" => true,
        "delete_with_user" => false,
        "exclude_from_search" => false,
        "capability_type" => "post",
        "map_meta_cap" => true,
        "hierarchical" => true,
        "can_export" => false,
        "rewrite" => ["slug" => "help", "with_front" => false],
        "query_var" => true,
        "supports" => ["title", "editor", "thumbnail", "page-attributes"],
        "show_in_graphql" => false,
    ];

    register_post_type("help-support", $general_args);

    // $legal_args = [
    // 	"label" => esc_html__( "Legal Support", "custom-post-type-ui" ),
    // 	"labels" => [
    //         "name" => esc_html__( "Legal Support", "custom-post-type-ui" ),
    //         "singular_name" => esc_html__( "Legal Support", "custom-post-type-ui" ),
    //     ],
    // 	"description" => "",
    // 	"public" => true,
    // 	"publicly_queryable" => true,
    // 	"show_ui" => true,
    // 	"show_in_rest" => true,
    // 	"rest_base" => "",
    // 	"rest_controller_class" => "WP_REST_Posts_Controller",
    // 	"rest_namespace" => "wp/v2",
    // 	"has_archive" => false,
    // 	"show_in_menu" => true,
    // 	"show_in_nav_menus" => true,
    // 	"delete_with_user" => false,
    // 	"exclude_from_search" => false,
    // 	"capability_type" => "post",
    // 	"map_meta_cap" => true,
    // 	"hierarchical" => true,
    // 	"can_export" => false,
    // 	"rewrite" => [ "slug" => "legal-support", "with_front" => true ],
    // 	"query_var" => true,
    // 	"supports" => [ "title", "editor", "thumbnail", "page-attributes" ],
    // 	"show_in_graphql" => false,
    // ];

    // register_post_type( "legal-support", $legal_args );
}

add_action('init', 'cptui_register_my_cpts');


// custom taxonomies

function cptui_register_my_taxes()
{

    /**
     * Taxonomy: Craft Focus.
     */

    $labels = [
        "name" => esc_html__("Craft Focus", "custom-post-type-ui"),
        "singular_name" => esc_html__("Craft Focus", "custom-post-type-ui"),
    ];


    $args = [
        "label" => esc_html__("Craft Focus", "custom-post-type-ui"),
        "labels" => $labels,
        "public" => true,
        "publicly_queryable" => true,
        "hierarchical" => true,
        "show_ui" => true,
        "show_in_menu" => true,
        "show_in_nav_menus" => true,
        "query_var" => true,
        "rewrite" => ['slug' => 'craft-focus', 'with_front' => true,],
        "show_admin_column" => false,
        "show_in_rest" => true,
        "show_tagcloud" => false,
        "rest_base" => "craft-focus",
        "rest_controller_class" => "WP_REST_Terms_Controller",
        "rest_namespace" => "wp/v2",
        "show_in_quick_edit" => false,
        "sort" => false,
        "show_in_graphql" => false,
    ];
    register_taxonomy("craft-focus", ["product"], $args);

    /**
     * Taxonomy: Materials.
     */

    $labels = [
        "name" => esc_html__("Materials", "custom-post-type-ui"),
        "singular_name" => esc_html__("Material", "custom-post-type-ui"),
    ];


    $args = [
        "label" => esc_html__("Materials", "custom-post-type-ui"),
        "labels" => $labels,
        "public" => true,
        "publicly_queryable" => true,
        "hierarchical" => false,
        "show_ui" => true,
        "show_in_menu" => true,
        "show_in_nav_menus" => true,
        "query_var" => true,
        "rewrite" => ['slug' => 'materials', 'with_front' => true,],
        "show_admin_column" => false,
        "show_in_rest" => true,
        "show_tagcloud" => false,
        "rest_base" => "materials",
        "rest_controller_class" => "WP_REST_Terms_Controller",
        "rest_namespace" => "wp/v2",
        "show_in_quick_edit" => false,
        "sort" => false,
        "show_in_graphql" => false,
    ];
    register_taxonomy("materials", ["product"], $args);

    /**
     * Taxonomy: Categories.
     */

    $labels = [
        "name" => esc_html__("Categories", "custom-post-type-ui"),
        "singular_name" => esc_html__("Category", "custom-post-type-ui"),
    ];


    $args = [
        "label" => esc_html__("Categories", "custom-post-type-ui"),
        "labels" => $labels,
        "public" => true,
        "publicly_queryable" => true,
        "hierarchical" => false,
        "show_ui" => true,
        "show_in_menu" => true,
        "show_in_nav_menus" => true,
        "query_var" => true,
        "rewrite" => ['slug' => 'help_and_support__category', 'with_front' => true,],
        "show_admin_column" => false,
        "show_in_rest" => true,
        "show_tagcloud" => false,
        "rest_base" => "help_and_support__category",
        "rest_controller_class" => "WP_REST_Terms_Controller",
        "rest_namespace" => "wp/v2",
        "show_in_quick_edit" => false,
        "sort" => false,
        "show_in_graphql" => false,
    ];
    register_taxonomy("help_and_support__category", ["help_and_support"], $args);
}
add_action('init', 'cptui_register_my_taxes');

function get_top_level_parent($post)
{

    while ($post->post_parent != 0) {
        // Get the parent post
        $parent_post = get_post($post->post_parent);
        // Update $post to the parent post
        $post = $parent_post;
    }

    return $post->ID;
}

?>
<?php


add_filter('woocommerce_pagination_args', 'change_woo_pagination');
function change_woo_pagination($args)
{
    $left = get_field('left', 'options');
    $right = get_field('right', 'options');

    ?>
    <?php $args['prev_text'] = '<img src="' . $left . '" alt="arrow">'; ?>
    <?php $args['next_text'] = '<img src="' . $right . '" alt="arrow">'; ?>


    <?php
    return $args;
}

// remove Stamps.com from checkout shipping options

add_filter('woocommerce_cart_shipping_method_full_label', function ($label, $method) {
    $remove_strings = ["Stamps.com", "UPS by ShipStation"]; // List of strings to remove
    $label = trim(str_replace($remove_strings, "", $method->get_label()));
    $has_cost = 0 < $method->cost;
    $hide_cost = !$has_cost && in_array($method->get_method_id(), array('free_shipping', 'local_pickup'), true);

    if ($has_cost && !$hide_cost) {
        if (WC()->cart->display_prices_including_tax()) {
            $label .= ': ' . wc_price($method->cost + $method->get_shipping_tax());
            if ($method->get_shipping_tax() > 0 && !wc_prices_include_tax()) {
                $label .= ' <small class="tax_label">' . WC()->countries->inc_tax_or_vat() . '</small>';
            }
        } else {
            $label .= ': ' . wc_price($method->cost);
            if ($method->get_shipping_tax() > 0 && wc_prices_include_tax()) {
                $label .= ' <small class="tax_label">' . WC()->countries->ex_tax_or_vat() . '</small>';
            }
        }
    }

    return $label;
}, 10, 2);

// ---- Checkout page. The template is woocommerce/checkout/form-checkout.php ----

// True on the page where the customer fills in the checkout, not on "order received" or "pay for order"
function ff_is_checkout_form() {
    return function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url();
}

// "Ship to a different address" always starts closed
add_filter('woocommerce_ship_to_different_address_checked', '__return_zero');

// Every address field has a visible label, so none needs a placeholder
add_filter('woocommerce_default_address_fields', function ($fields) {
    if (!did_action('wp') || !is_checkout()) {
        return $fields;
    }

    if (isset($fields['address_1'])) {
        $fields['address_1']['placeholder'] = '';
    }
    if (isset($fields['address_2'])) {
        $fields['address_2']['label'] = 'Apartment, suite, unit';
        $fields['address_2']['label_class'] = [];
        $fields['address_2']['placeholder'] = '';
    }

    return $fields;
});

// Plain-text cart total, e.g. "$899.82"
function ff_checkout_total_text() {
    return html_entity_decode(wp_strip_all_tags(WC()->cart->get_total()), ENT_QUOTES, 'UTF-8');
}

function ff_checkout_rate_price($rate) {
    $cost = (float) $rate->get_cost();
    if (WC()->cart->display_prices_including_tax()) {
        $cost += (float) $rate->get_shipping_tax();
    }

    return $cost > 0 ? wc_price($cost) : 'Free';
}

// The "Shipping method" section
function ff_checkout_shipping() {
    $needs_shipping = WC()->cart->needs_shipping();
    $packages = $needs_shipping && WC()->cart->show_shipping() ? WC()->shipping()->get_packages() : [];
    $chosen = (array) WC()->session->get('chosen_shipping_methods', []);
    ?>
    <section class="ff-section ff-shipping"<?php echo $needs_shipping ? '' : ' hidden'; ?>>
        <h2>Shipping method</h2>
        <?php if (!$packages) { ?>
            <p class="ff-shipping__none">Enter your address to see shipping options.</p>
        <?php } ?>
        <?php foreach ($packages as $i => $package) {
            $rates = $package['rates'] ?? [];
            $selected = isset($chosen[$i], $rates[$chosen[$i]]) ? $chosen[$i] : array_key_first($rates);

            if (!$rates) { ?>
                <p class="ff-shipping__none"><?php echo wp_kses_post(apply_filters('woocommerce_no_shipping_available_html', 'We have no shipping option for this address. Check the address, or contact us for help.')); ?></p>
            <?php }

            foreach ($rates as $rate) {
                $id = 'shipping_method_' . $i . '_' . sanitize_title($rate->get_id()); ?>
                <div class="ff-shipping__option">
                    <label for="<?php echo esc_attr($id); ?>">
                        <input type="radio" class="shipping_method" name="shipping_method[<?php echo esc_attr($i); ?>]" data-index="<?php echo esc_attr($i); ?>" id="<?php echo esc_attr($id); ?>" value="<?php echo esc_attr($rate->get_id()); ?>" <?php checked($rate->get_id(), $selected); ?>>
                        <span><?php echo wp_kses_post($rate->get_label()); ?></span>
                        <strong><?php echo wp_kses_post(ff_checkout_rate_price($rate)); ?></strong>
                    </label>
                    <?php do_action('woocommerce_after_shipping_rate', $rate, $i); ?>
                </div>
            <?php }
        } ?>
    </section>
    <?php
}

// What the summary shows next to "Shipping"
function ff_checkout_shipping_summary() {
    if (!WC()->cart->show_shipping()) {
        return 'Enter address';
    }
    foreach (WC()->shipping()->get_packages() as $package) {
        if (empty($package['rates'])) {
            return 'Not available';
        }
    }

    return (float) WC()->cart->get_shipping_total() > 0 ? WC()->cart->get_cart_shipping_total() : 'Free';
}

// Subtotal, coupons, shipping, fees and tax
function ff_checkout_totals() {
    $cart = WC()->cart;
    ?>
    <table class="ff-totals">
        <tbody>
            <tr class="cart-subtotal"><th>Subtotal</th><td><?php wc_cart_totals_subtotal_html(); ?></td></tr>

            <?php foreach ($cart->get_coupons() as $code => $coupon) { ?>
                <tr class="cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>"><th><?php wc_cart_totals_coupon_label($coupon); ?></th><td><?php wc_cart_totals_coupon_html($coupon); ?></td></tr>
            <?php } ?>

            <?php if ($cart->needs_shipping()) {
                do_action('woocommerce_review_order_before_shipping'); ?>
                <tr class="shipping"><th>Shipping</th><td><?php echo wp_kses_post(ff_checkout_shipping_summary()); ?></td></tr>
                <?php do_action('woocommerce_review_order_after_shipping');
            } ?>

            <?php foreach ($cart->get_fees() as $fee) { ?>
                <tr class="fee"><th><?php echo esc_html($fee->name); ?></th><td><?php wc_cart_totals_fee_html($fee); ?></td></tr>
            <?php } ?>

            <?php if (wc_tax_enabled() && !$cart->display_prices_including_tax()) {
                if ('itemized' === get_option('woocommerce_tax_total_display')) {
                    foreach ($cart->get_tax_totals() as $tax) { ?>
                        <tr class="tax-rate"><th><?php echo esc_html($tax->label); ?></th><td><?php echo wp_kses_post($tax->formatted_amount); ?></td></tr>
                    <?php }
                } else { ?>
                    <tr class="tax-total"><th><?php echo esc_html(WC()->countries->tax_or_vat()); ?></th><td><?php wc_cart_totals_taxes_total_html(); ?></td></tr>
                <?php }
            } ?>

            <?php do_action('woocommerce_review_order_before_order_total'); ?>
            <?php do_action('woocommerce_review_order_after_order_total'); ?>
        </tbody>
    </table>
    <?php
}

function ff_checkout_total_bar() {
    ?>
    <div class="ff-total"><span>Total</span><span class="ff-total__amount"><?php wc_cart_totals_order_total_html(); ?></span></div>
    <?php
}

function ff_checkout_toggle_total() {
    echo '<span class="ff-toggle-total">' . esc_html(ff_checkout_total_text()) . '</span>';
}

// Refresh the parts above whenever WooCommerce recalculates the order
add_filter('woocommerce_update_order_review_fragments', function ($fragments) {
    $parts = [
        '.ff-shipping' => 'ff_checkout_shipping',
        '.ff-totals' => 'ff_checkout_totals',
        '.ff-total' => 'ff_checkout_total_bar',
        '.ff-toggle-total' => 'ff_checkout_toggle_total',
    ];
    foreach ($parts as $selector => $print) {
        ob_start();
        $print();
        $fragments[$selector] = trim(ob_get_clean());
    }

    return $fragments;
});

// The total on the Place order button. It's an attribute because WooCommerce's script rewrites the button's text.
add_filter('woocommerce_order_button_html', function ($button) {
    return str_replace('<button ', '<button data-total="' . esc_attr(ff_checkout_total_text()) . '" ', $button);
});

// Only shown once an order attempt fails on missing details
add_action('woocommerce_review_order_before_submit', function () {
    echo '<p class="ff-missing">Some details are missing. Check the fields marked in red.</p>';
});

add_action('woocommerce_review_order_after_submit', function () {
    echo '<p class="ff-fineprint">Payment is processed by Stripe. See our <a href="' . esc_url(home_url('/help/help/returns/returns/')) . '">returns policy</a>.</p>';
});

// The product list in the order summary. Replaces WooCommerce's own version, also when it refreshes the order.
if (!function_exists('woocommerce_order_review')) {
function woocommerce_order_review($deprecated = false) {
    ?>
<ul class="woocommerce-checkout-review-order-table ff-items">
	<?php
	foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
		$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

		if ( ! $_product instanceof WC_Product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
			continue;
		}

		// The chosen options get their own line, so keep them out of the name and the extra details.
		$options = empty( $cart_item['variation'] ) ? '' : wc_get_formatted_variation( $cart_item['variation'], true, false );
		$extras  = wc_get_formatted_cart_item_data( array_merge( $cart_item, array( 'variation' => array() ) ) );
		?>
		<li class="<?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
			<?php echo $_product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<div class="ff-item">
				<div class="ff-item__name"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_title(), $cart_item, $cart_item_key ) ); ?></div>
				<?php if ( $options ) : ?>
					<div class="ff-item__meta"><?php echo wp_kses_post( $options ); ?></div>
				<?php endif; ?>
				<?php echo $extras; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div class="ff-item__meta"><?php echo esc_html( $cart_item['quantity'] ); ?> &times; <?php echo WC()->cart->get_product_price( $_product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php do_action( 'woocommerce_checkout_after_cart_item_meta', $cart_item, $cart_item_key ); ?>
			</div>
			<div class="ff-item__total"><?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</li>
		<?php
	}
	?>
</ul>
    <?php
}
}
?>