<?php
/*
Plugin Name: XShift
Description: API plugin to transfer your data to Avandora
Version: 1.0
Author: xStack
*/

if (!defined('ABSPATH')) {
    exit; // Prevent direct access.
}

class XShift
{

    /**
     * Register REST routes.
     */
    public static function init()
    {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
    }

    /**
     * Register the two endpoints.
     */
    public static function register_routes()
    {
        // /wp-json/xshift/v1/categories
        register_rest_route(
            'xshift/v1',
            '/categories',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_categories'],
                'permission_callback' => '__return_true',
            ]
        );

        // /wp-json/xshift/v1/posts
        register_rest_route(
            'xshift/v1',
            '/posts',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_posts'],
                'permission_callback' => '__return_true',
            ]
        );
        register_rest_route(
            'xshift/v1',
            '/product-categories',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_woocommerce_categories'],
                'permission_callback' => '__return_true',
            ]
        );
        register_rest_route(
            'xshift/v1',
            '/products',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_woocommerce_products'],
                'permission_callback' => '__return_true',
            ]
        );

        // /wp-json/xshift/v1/customers
        register_rest_route(
            'xshift/v1',
            '/customers',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_customers'],
                'permission_callback' => '__return_true',
            ]
        );

        // /wp-json/xshift/v1/orders
        register_rest_route(
            'xshift/v1',
            '/orders',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_orders'],
                'permission_callback' => '__return_true',
            ]
        );

        // /wp-json/xshift/v1/comments
        register_rest_route(
            'xshift/v1',
            '/comments',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [__CLASS__, 'get_comments'],
                'permission_callback' => '__return_true',
            ]
        );
    }

    /**
     * Return all shop customers (all WordPress users except administrators).
     *
     * Fields: id, name, email, mobile, registered_at, billing, shipping
     *
     * @return WP_REST_Response
     */
    public static function get_customers()
    {
        $users = get_users();
        $data = [];

        foreach ($users as $user) {
            // Skip administrators: they are staff, not shop customers.
            if (in_array('administrator', (array) $user->roles, true)) {
                continue;
            }

            // Use the full name, fall back to the display name when it is empty.
            $full_name = trim($user->first_name . ' ' . $user->last_name);

            $data[] = [
                'id' => (int) $user->ID,
                'username' => $user->user_login,
                'name' => $full_name !== '' ? $full_name : $user->display_name,
                'email' => $user->user_email,
                'mobile' => get_user_meta($user->ID, 'billing_phone', true),
                'registered_at' => $user->user_registered,
                'billing' => self::get_user_address($user->ID, 'billing'),
                'shipping' => self::get_user_address($user->ID, 'shipping'),
            ];
        }

        return new WP_REST_Response($data, 200);
    }

    /**
     * Read a billing or shipping address from the user meta.
     *
     * @param int    $user_id WordPress user ID.
     * @param string $type    Either "billing" or "shipping".
     * @return array
     */
    private static function get_user_address($user_id, $type)
    {
        $fields = ['first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country'];
        $address = [];

        // WooCommerce stores address fields as {type}_{field} in the user meta.
        foreach ($fields as $field) {
            $address[$field] = get_user_meta($user_id, $type . '_' . $field, true);
        }

        // Only billing stores an email; both types may store a phone.
        $address['email'] = $type === 'billing' ? get_user_meta($user_id, 'billing_email', true) : '';
        $address['phone'] = get_user_meta($user_id, $type . '_phone', true);

        return $address;
    }

    /**
     * Return all WooCommerce orders with their line items and addresses.
     *
     * Fields: id, number, status, currency, total, customer_id, billing_email,
     *         payment_method, date, items, billing, shipping
     *
     * @return WP_REST_Response
     */
    public static function get_orders()
    {
        // Exit if WooCommerce is not active.
        if (!class_exists('WooCommerce')) {
            return new WP_REST_Response([], 200);
        }

        // wc_get_orders returns every registered order status by default.
        $orders = wc_get_orders([
            'limit' => -1,
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);

        $data = [];

        foreach ($orders as $order) {
            // wc_get_orders can also return refund objects; migrate only real orders.
            if ($order->get_type() !== 'shop_order') {
                continue;
            }

            $items = [];

            foreach ($order->get_items() as $item) {
                // Collect custom line item meta such as variation attributes.
                $meta = [];
                foreach ($item->get_meta_data() as $meta_data) {
                    $row = $meta_data->get_data();
                    // Skip internal WooCommerce keys that start with an underscore.
                    if (isset($row['key']) && strpos($row['key'], '_') !== 0) {
                        $meta[$row['key']] = $row['value'];
                    }
                }

                $items[] = [
                    'product_id' => (int) $item->get_product_id(),
                    'variation_id' => (int) $item->get_variation_id(),
                    'name' => $item->get_name(),
                    'quantity' => (int) $item->get_quantity(),
                    'total' => (float) $item->get_total(),
                    'meta' => $meta,
                ];
            }

            $data[] = [
                'id' => (int) $order->get_id(),
                'number' => $order->get_order_number(),
                'status' => $order->get_status(),
                'currency' => $order->get_currency(),
                'total' => (float) $order->get_total(),
                'customer_id' => (int) $order->get_customer_id(),
                'billing_email' => $order->get_billing_email(),
                'payment_method' => $order->get_payment_method(),
                'date' => $order->get_date_created() ? $order->get_date_created()->date('Y-m-d H:i:s') : null,
                'items' => $items,
                'billing' => self::get_order_address($order, 'billing'),
                'shipping' => self::get_order_address($order, 'shipping'),
            ];
        }

        return new WP_REST_Response($data, 200);
    }

    /**
     * Read a billing or shipping address from a WooCommerce order.
     *
     * @param WC_Order $order WooCommerce order object.
     * @param string   $type  Either "billing" or "shipping".
     * @return array
     */
    private static function get_order_address($order, $type)
    {
        $fields = ['first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country'];
        $address = [];

        // WooCommerce exposes address fields through getters like get_billing_city().
        foreach ($fields as $field) {
            $getter = 'get_' . $type . '_' . $field;
            $address[$field] = method_exists($order, $getter) ? $order->{$getter}() : '';
        }

        $email_getter = 'get_' . $type . '_email';
        $phone_getter = 'get_' . $type . '_phone';

        $address['email'] = method_exists($order, $email_getter) ? $order->{$email_getter}() : '';
        $address['phone'] = method_exists($order, $phone_getter) ? $order->{$phone_getter}() : '';

        return $address;
    }

    /**
     * Return comments and reviews attached to published posts and products.
     *
     * Fields: id, post_id, post_type, author, email, content, approved,
     *         parent_id, date, ip
     *
     * @return WP_REST_Response
     */
    public static function get_comments()
    {
        $comments = get_comments([
            'status' => ['approve', 'hold'],
            'type' => ['comment', 'review'],
            'orderby' => 'comment_ID',
            'order' => 'ASC',
        ]);

        $data = [];

        foreach ($comments as $comment) {
            $post_type = get_post_type($comment->comment_post_ID);

            // Only migrate comments for published posts and products.
            if (!in_array($post_type, ['post', 'product'], true)) {
                continue;
            }
            if (get_post_status($comment->comment_post_ID) !== 'publish') {
                continue;
            }

            $data[] = [
                'id' => (int) $comment->comment_ID,
                'post_id' => (int) $comment->comment_post_ID,
                'post_type' => $post_type,
                'author' => $comment->comment_author,
                'email' => $comment->comment_author_email,
                'content' => $comment->comment_content,
                'approved' => (int) $comment->comment_approved === 1 ? 1 : 0,
                'parent_id' => (int) $comment->comment_parent,
                'date' => $comment->comment_date,
                'ip' => $comment->comment_author_IP ?: '',
            ];
        }

        return new WP_REST_Response($data, 200);
    }

    /**
     * Return a complete list of categories.
     *
     * Fields: id, title, slug, parent_id, description
     *
     * @return WP_REST_Response
     */
    public static function get_categories()
    {
        $terms = get_terms([
            'taxonomy' => 'category',
            'hide_empty' => false,
        ]);

        $data = [];

        foreach ($terms as $term) {
            $data[] = [
                'id' => $term->term_id,
                'title' => $term->name,
                'link' => get_term_link($term),
                'slug' => $term->slug,
                'parent_id' => $term->parent,
                'description' => $term->description,
            ];
        }

        return new WP_REST_Response($data, 200);
    }

    /**
     * Return all published posts.
     *
     * Fields: id, title, slug, content, excerpt, featured_image, tags, categories
     *
     * @return WP_REST_Response
     */
    public static function get_posts()
    {
        $posts = get_posts([
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => -1, // No pagination – fetch everything.
        ]);

        $data = [];

        foreach ($posts as $post) {
            // Featured image URL (fallback to null if none).
            $featured_image = get_the_post_thumbnail_url($post->ID, 'full');

            // Tags (array of tag names).
            $tag_terms = wp_get_post_terms($post->ID, 'post_tag', ['fields' => 'names']);

            // Categories (array of category IDs).
            $cat_terms = wp_get_post_terms($post->ID, 'category', ['fields' => 'ids']);

            $data[] = [
                'id' => $post->ID,
                'title' => get_the_title($post),
                'link' => get_permalink($post),
                'slug' => $post->post_name,
                'content' => apply_filters('the_content', $post->post_content),
                'excerpt' => get_the_excerpt($post),
                'featured_image' => $featured_image,
                'tags' => $tag_terms,
                'categories' => $cat_terms,
                'date' => get_the_date('Y-m-d H:i:s', $post),
            ];
        }

        return new WP_REST_Response($data, 200);
    }

    /**
     * Return WooCommerce product categories (if WooCommerce is active).
     *
     * Fields: id, title, slug, parent_id, description, thumbnail (high‑resolution URL)
     *
     * @return WP_REST_Response
     */
    public static function get_woocommerce_categories()
    {
        // Bail if WooCommerce is not active.
        if (!class_exists('WooCommerce')) {
            return new WP_REST_Response([], 200);
        }

        $terms = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ]);

        $data = [];

        foreach ($terms as $term) {
            // Get the thumbnail ID set for the product category.
            $thumb_id = get_term_meta($term->term_id, 'thumbnail_id', true);

            // Retrieve the full‑size image URL (fallback to null).
            $thumbnail_url = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'full') : null;

            $data[] = [
                'id' => $term->term_id,
                'title' => $term->name,
                'slug' => $term->slug,
                'parent_id' => $term->parent,
                'description' => $term->description,
                'thumbnail' => $thumbnail_url,
                'link' => get_term_link($term),
            ];
        }

        return new WP_REST_Response($data, 200);
    }


    /**
     * Return all WooCommerce products (if WooCommerce is active).
     *
     * Fields:
     *   id, name, short_description, description, slug, link, images,
     *   tags, product_category_ids, brands, additional_informations,
     *   stock, sku, price
     *
     * @return WP_REST_Response
     */
    public static function get_woocommerce_products()
    {
        // Exit if WooCommerce is not active.
        if (!class_exists('WooCommerce')) {
            return new WP_REST_Response([], 200);
        }


        $args = [
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1, // No pagination.
        ];

        $products = get_posts($args);
        $data = [];

        foreach ($products as $product_post) {
            $product = wc_get_product($product_post->ID);

            // Main image (full size) – fallback to null.
            $main_image_id = $product->get_image_id();
            $main_image = $main_image_id
                ? wp_get_attachment_image_url($main_image_id, 'full')
                : null;

            // Gallery images (full size), include main image as first item.
            $gallery_ids = $product->get_gallery_image_ids();
            $images = $main_image ? [$main_image] : [];
            foreach ($gallery_ids as $img_id) {
                $url = wp_get_attachment_image_url($img_id, 'full');
                if ($url) {
                    $images[] = $url;
                }
            }

            // Tags (array of tag names).
            $tag_terms = wp_get_post_terms($product->get_id(), 'product_tag', ['fields' => 'names']);

            // Category IDs.
            $cat_terms = wp_get_post_terms($product->get_id(), 'product_cat', ['fields' => 'ids']);

//			// Brands – assumes a taxonomy named 'brand' (common in many setups).
//			$brand_terms = wp_get_post_terms( $product->get_id(), 'brand', [ 'fields' => 'all' ] );
//			$brands      = [];
//			foreach ( $brand_terms as $brand ) {
//				$brands[] = [
//					'id'   => $brand->term_id,
//					'slug' => $brand->slug,
//					'name' => $brand->name,
//				];
//			}


            // Additional informations – product attributes.
            $attributes = $product->get_attributes();
            $additional = [];
            foreach ($attributes as $attr) {
                $name = wc_attribute_label($attr->get_name());
                $values = [];

                if ($attr->is_taxonomy()) {
                    $terms = wp_get_post_terms($product->get_id(), $attr->get_name(), ['fields' => 'names']);
                    $values = $terms;
                } else {
                    $values = $attr->get_options(); // plain values.
                }

                $additional[] = [
                    'key' => $name,
                    'value' => $values,
                ];
            }

            $data[] = [
                'id' => $product->get_id(),
                'name' => $product->get_name(),
                'short_description' => $product->get_short_description(),
                'description' => $product->get_description(),
                'slug' => $product->get_slug(),
                'link' => $product->get_permalink(),
                'images' => $images,
                'tags' => $tag_terms,
                'product_category_ids' => $cat_terms,
//				'brands'                 => $brands,
                'additional_informations' => $additional,
                'stock' => $product->get_stock_status(),
                'count' => $product->get_stock_quantity(),
                'sku' => trim($product->get_sku()) == '' ? null : $product->get_sku(),
                'price' => $product->get_price(), // numeric string, no currency.
                'date' => $product->get_date_created('Y-m-d H:i:s')->date('Y-m-d H:i:s'),
            ];
        }

        return new WP_REST_Response($data, 200);
    }


}

// Initialise the plugin.
XShift::init();
