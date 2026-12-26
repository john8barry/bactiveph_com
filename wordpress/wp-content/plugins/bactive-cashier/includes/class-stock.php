<?php
namespace BActive\Cashier;

use Automattic\WooCommerce\Checkout\Helpers\ReserveStock;

defined('ABSPATH') || exit;

/** Keep a cashier hold effective until stock effects or cancellation are verified. */
final class Stock {
    const SENTINEL = '9999-12-31 23:59:59';

    private static ?int $verified_release = null;

    public static function boot(): void {
        add_filter('woocommerce_query_for_reserved_stock', array(self::class, 'reservation_query'), 100, 3);
        add_filter('query', array(self::class, 'protect_direct_release'));
        $hooks = array('woocommerce_payment_complete', 'woocommerce_order_status_cancelled', 'woocommerce_order_status_completed', 'woocommerce_order_status_processing', 'woocommerce_order_status_on-hold');
        // Older Woo versions do not release failed orders automatically.
        if (has_action('woocommerce_order_status_failed', 'wc_release_stock_for_order') === 11) {
            $hooks[] = 'woocommerce_order_status_failed';
        }
        foreach ($hooks as $hook) {
            remove_action($hook, 'wc_release_stock_for_order', 11);
            add_action($hook, array(self::class, 'maybe_release'), 11);
        }
        remove_action('woocommerce_checkout_order_exception', 'wc_release_stock_for_order', 10);
        add_action('woocommerce_checkout_order_exception', array(self::class, 'maybe_release'), 10);
        register_deactivation_hook(FILE, array(self::class, 'guard_deactivation'));
    }

    /**
     * Preserve Woo's entire status condition, including the additional statuses
     * in 11.3.1+. Only a claimed cashier hold may outlive those statuses.
     * The expiry, product, order exclusions and locks must still apply to both.
     */
    public static function reservation_query(string $query, $product_id, $exclude_order_id): string {
        global $wpdb;
        $legacy = "'wc-checkout-draft', 'wc-pending'";
        $extra = "'wc-failed', 'wc-processing', 'wc-on-hold', 'wc-completed'";
        $hold = $wpdb->prepare(
            'stock_table.expires = %s AND EXISTS (SELECT 1 FROM %i cashier_hold WHERE cashier_hold.order_id = stock_table.order_id)',
            self::SENTINEL, Plugin::table()
        );
        foreach (array('orders.status', 'posts.post_status') as $column) {
            $base = "$column IN ( $legacy )";
            foreach (array($base, "( $base OR $column IN ( $extra ) )") as $condition) {
                $pattern = '/\bWHERE\s+' . preg_quote($condition, '/') . '(?=\s+AND stock_table\.`expires` > NOW\(\))/';
                $result = preg_replace($pattern, "WHERE ($condition OR ($hold))", $query, -1, $count);
                if ($count === 1 && is_string($result)) {
                    return $result;
                }
            }
        }
        throw new \RuntimeException('The cashier inventory hold query needs a compatibility review.');
    }

    /**
     * Woo 11.3.1+ calls release_stock_for_order() directly after its reduction
     * loop, even when a line failed. Protect the remaining sentinel rows in the
     * same DELETE, without a read/delete race. Ordinary holds still expire/release.
     */
    public static function protect_direct_release(string $query): string {
        global $wpdb;
        if (!str_starts_with($query, 'DELETE FROM `') || empty($wpdb->wc_reserved_stock)) {
            return $query;
        }
        $prefix = "DELETE FROM `{$wpdb->wc_reserved_stock}` WHERE `order_id` = ";
        if (!str_starts_with($query, $prefix)) {
            return $query;
        }
        $value = substr($query, strlen($prefix));
        if (!preg_match("/^('?)([0-9]+)\\1$/D", $value, $match)) {
            throw new \RuntimeException('The cashier stock release needs a compatibility review.');
        }
        if (self::$verified_release === (int) $match[2]) {
            return $query;
        }
        return $query . $wpdb->prepare(' AND `expires` <> %s', self::SENTINEL);
    }

    private static function release_verified(\WC_Order $order): void {
        $previous = self::$verified_release;
        self::$verified_release = $order->get_id();
        try {
            (new ReserveStock())->release_stock_for_order($order);
        } finally {
            self::$verified_release = $previous;
        }
    }

    public static function maybe_release($order): void {
        $order = $order instanceof \WC_Order ? $order : wc_get_order($order);
        if (!$order) return;
        if (!Plugin::is_sale($order)) {
            wc_release_stock_for_order($order);
            return;
        }
        // Fresh storage, rather than the status-hook object's in-memory fields.
        $fresh = wc_get_order($order->get_id());
        if (!$fresh instanceof \WC_Order) return;
        $fresh->read_meta_data(true);
        if (Plugin::stock_done($fresh)) {
            self::release_verified($fresh);
        }
        // Cancellation status alone never proves that a PayMongo URL is unpayable.
        // The manager's verified cancellation path calls release_verified_cancel.
    }

    /** Caller must hold the order fence and verify every payment attempt closed. */
    public static function release_verified_cancel(\WC_Order $order): void {
        if (!Plugin::is_sale($order) || !$order->has_status('cancelled')
            || !\BActive\PayMongo\Order_Lock::held_by_request($order->get_id())) {
            throw new \RuntimeException('Verified cancellation requires the cashier order lock.');
        }
        self::release_verified($order);
    }

    public static function guard_deactivation(): void {
        global $wpdb;
        $table = Plugin::table();
        $active = $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE active_owner IS NOT NULL");
        $held = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->wc_reserved_stock} stock_table INNER JOIN {$table} cashier_hold ON cashier_hold.order_id = stock_table.order_id WHERE stock_table.expires=%s", self::SENTINEL));
        if ($active === null || $held === null || (int)$active > 0 || (int)$held > 0) {
            wp_die('Pause new cashier sales in Setup, then resolve all active sales and stock holds before deactivating B Active Cashier. Payment callbacks and inventory protection must remain running.', 'Cashier has unresolved sales', array('response' => 409));
        }
    }
}
