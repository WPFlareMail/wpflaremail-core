<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

class WP_FlareMail_Logs_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => __( 'log', 'wpflaremail' ),
			'plural'   => __( 'logs', 'wpflaremail' ),
			'ajax'     => false
		) );
	}

	public function get_columns() {
		$columns = array(
			'id'            => __( 'ID', 'wpflaremail' ),
			'time_sent'     => __( 'Time Sent', 'wpflaremail' ),
			'recipient'     => __( 'Recipient', 'wpflaremail' ),
			'subject'       => __( 'Subject', 'wpflaremail' ),
			'status'        => __( 'Status', 'wpflaremail' ),
			'error_message' => __( 'Error Message', 'wpflaremail' ),
			'cf_message_id' => __( 'WP Flare Mail Message ID', 'wpflaremail' )
		);
		return apply_filters( 'wpflaremail_logs_table_columns', $columns );
	}

	public function get_sortable_columns() {
		return array(
			'id'        => array( 'id', false ),
			'time_sent' => array( 'time_sent', false ),
			'status'    => array( 'status', false )
		);
	}

	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
			case 'time_sent':
			case 'recipient':
			case 'error_message':
			case 'cf_message_id':
				return esc_html( $item[ $column_name ] );
			case 'status':
				$color = $item['status'] === 'sent' ? 'green' : 'red';
				return sprintf('<span style="color:%s; font-weight:bold;">%s</span>', $color, esc_html( strtoupper($item['status']) ) );
			default:
				return apply_filters( 'wpflaremail_logs_table_column_render', '', $column_name, $item );
		}
	}

	protected function column_subject( $item ) {
		$actions = array();
		if ( !empty($item['status']) && $item['status'] === 'failed' ) {
			$actions['view_error'] = sprintf(
				'<a href="#" class="wpf-view-details" data-status="failed" data-error="%s" data-cfid="%s" style="color: #d63638;">View Error</a>',
				esc_attr( $item['error_message'] ?? '' ),
				esc_attr( $item['cf_message_id'] ?? '' )
			);
		} else {
			$actions['view_details'] = sprintf(
				'<a href="#" class="wpf-view-details" data-status="sent" data-cfid="%s">View Details</a>',
				esc_attr( $item['cf_message_id'] ?? '' )
			);
		}
		
		return esc_html( $item['subject'] ) . $this->row_actions( $actions );
	}

	public function prepare_items() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpflaremail_logs';

		$per_page = 20;
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array($columns, $hidden, $sortable);

		$valid_orderbys = array('id', 'time_sent', 'status');
		$orderby = ( ! empty( $_GET['orderby'] ) && in_array( $_GET['orderby'], $valid_orderbys ) ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'id';
		$order   = ( ! empty( $_GET['order'] ) && strtolower( wp_unslash( $_GET['order'] ) ) === 'asc' ) ? 'ASC' : 'DESC';

		$where_clause = '';
		if ( isset( $_GET['view'] ) && $_GET['view'] === 'woo' && class_exists( 'WP_FlareMail_Pro_WooCommerce' ) ) {
			$where_clause = " WHERE related_order_id IS NOT NULL";
		}

		$total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_name" . $where_clause);

		$paged = $this->get_pagenum();
		$offset = ( $paged - 1 ) * $per_page;

		// Safe interpolation since $orderby and $order are strictly whitelisted and validated
		$this->items = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table_name" . $where_clause . " ORDER BY $orderby $order LIMIT %d OFFSET %d",
			$per_page, $offset
		), ARRAY_A );

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page )
		) );
	}
}

$logs_table = new WP_FlareMail_Logs_Table();
$logs_table->prepare_items();
?>
<?php
$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'wpflaremail-settings';
?>
<div class="wrap wpflaremail-admin">
	<style>
		.wpf-admin-wrap {
			font-family: system-ui, -apple-system, sans-serif;
			width: 100%;
			margin-top: 20px;
			color: #0f172a;
		}
		.wpf-header {
			display: flex;
			flex-direction: column;
			align-items: flex-start;
			gap: 16px;
			margin-bottom: 24px;
		}
		.wpf-brand {
			display: flex;
			align-items: center;
			gap: 12px;
		}
		.wpf-brand h1 {
			margin: 0;
			color: #025483;
			font-size: 24px;
			font-weight: 700;
			letter-spacing: -0.02em;
			line-height: 1;
		}
		.wpf-brand svg {
			width: 36px;
			height: 36px;
			flex-shrink: 0;
		}
		.wpf-tabs {
			display: inline-flex;
			background: #f1f5f9;
			padding: 4px;
			border-radius: 8px;
			gap: 4px;
		}
		.wpf-tab {
			padding: 8px 16px;
			color: #475569;
			font-weight: 500;
			font-size: 14px;
			text-decoration: none;
			border-radius: 6px;
			transition: all 0.15s ease;
		}
		.wpf-tab:hover {
			color: #1e293b;
			background: rgba(255,255,255,0.5);
		}
		.wpf-tab.active {
			background: #ffffff;
			color: #025483;
			font-weight: 600;
			box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.1);
		}
		.wpf-layout {
			display: flex;
			gap: 32px;
			align-items: flex-start;
		}
		.wpf-content {
			flex: 1;
			min-width: 0;
		}
		.wpf-card {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.02), 0 2px 4px -2px rgb(0 0 0 / 0.02);
			padding: 32px;
			margin-bottom: 24px;
		}
		.wpf-card h2 {
			margin-top: 0;
			font-size: 18px;
			font-weight: 600;
			color: #0f172a;
			margin-bottom: 20px;
			border-bottom: 1px solid #f1f5f9;
			padding-bottom: 16px;
		}
		.wpf-card p {
			color: #475569;
			font-size: 14px;
			margin-top: 0;
		}
		.wpf-sidebar {
			width: 300px;
			flex-shrink: 0;
			display: flex;
			flex-direction: column;
			gap: 20px;
		}
		.wpf-widget {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			padding: 24px;
		}
		.wpf-widget h3 {
			margin-top: 0;
			font-size: 13px;
			text-transform: uppercase;
			letter-spacing: 0.05em;
			color: #64748b;
			font-weight: 700;
			margin-bottom: 16px;
		}
		.wpf-link-list {
			list-style: none;
			padding: 0;
			margin: 0;
		}
		.wpf-link-list li { margin-bottom: 12px; }
		.wpf-link-list li:last-child { margin-bottom: 0; }
		.wpf-link-list a {
			display: flex;
			align-items: center;
			color: #025483;
			font-weight: 500;
			text-decoration: none;
			font-size: 14px;
			gap: 8px;
		}
		.wpf-link-list a:hover {
			color: #013e63;
			text-decoration: underline;
		}
		.wpf-widget-pro {
			background: linear-gradient(135deg, #025483 0%, #2271b1 100%);
			color: white;
			border: none;
		}
		.wpf-widget-pro h3 {
			color: rgba(255,255,255,0.9);
		}
		.wpf-widget-pro p {
			font-size: 14px;
			color: rgba(255,255,255,0.9);
			line-height: 1.5;
			margin-bottom: 20px;
		}
		.wpf-btn-upgrade {
			display: block;
			text-align: center;
			background: #fb9002;
			color: white;
			border: none;
			padding: 10px 16px;
			border-radius: 6px;
			font-weight: 600;
			font-size: 14px;
			text-decoration: none;
			transition: transform 0.15s ease;
		}
		.wpf-btn-upgrade:hover {
			transform: translateY(-1px);
			color: white;
			text-decoration: none;
		}
		/* Table overrides */
		.wpflaremail-admin .wp-list-table {
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			overflow: hidden;
			box-shadow: none;
			margin-top: 0;
			border-bottom: 0;
		}
		.wpflaremail-admin .wp-list-table th {
			font-weight: 600;
			color: #334155;
			background: #f8fafc;
		}
		.wpflaremail-admin .wp-list-table td {
			font-size: 13px;
			color: #475569;
		}
		/* Modal overrides */
		.wpf-modal-overlay {
			position: fixed; top: 0; left: 0; right: 0; bottom: 0;
			background: rgba(15, 23, 42, 0.4);
			backdrop-filter: blur(4px);
			z-index: 100000;
			display: flex; align-items: center; justify-content: center;
		}
		.wpf-modal-content {
			background: #ffffff;
			border-radius: 12px;
			width: 100%; max-width: 500px;
			box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
			overflow: hidden;
		}
		.wpf-modal-header {
			padding: 20px 24px;
			border-bottom: 1px solid #f1f5f9;
			display: flex; justify-content: space-between; align-items: center;
		}
		.wpf-modal-header h3 { margin: 0; font-size: 18px; font-weight: 600; color: #0f172a; }
		.wpf-modal-close { font-size: 24px; color: #94a3b8; cursor: pointer; line-height: 1; }
		.wpf-modal-close:hover { color: #0f172a; }
		.wpf-modal-body { padding: 24px; }
		.wpf-field { margin-bottom: 16px; }
		.wpf-field:last-child { margin-bottom: 0; }
		.wpf-field label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.05em; }
		.wpf-field code { display: block; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; color: #0f172a; word-break: break-all; }
	</style>

	<div class="wpf-admin-wrap">
		<div class="wpf-header">
			<div class="wpf-brand">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 163.29 166.15">
					<path fill="#025483" d="M80.76,92.4s50.21-59.39,51.05-60.23.92-1.79.35-2.37-1.59-.76-2.65.08-66.33,52.05-66.33,52.05l-58.55-12.98s-4.03-.65-4.58-4.24,3.35-5.22,3.35-5.22L93.33,24.48,156.18.21s2.68-.91,5.31,1.08,1.59,6.02,1.59,6.02l-40.03,140.64s-.95,4.65-4.5,4.65-5.62-3.33-5.62-3.33l-32.17-56.86Z"/>
					<path fill="#fb9002" d="M49.65,144.52c-11.07,10.19-24.1,16.88-39.62,21.63.43-17.57,8.01-33,17.84-47.35-6.34.97-11.12,2.5-17.39,4.56,6.79-22.05,25.93-35.99,47.55-28.18,5.25,1.9,10.61,4.57,13.75,9.48,12.74,19.96,3.42,44.49-18.7,54.29l.97-17.19c-1.3.19-2.73,1.23-4.39,2.76Z"/>
				</svg>
				<h1>WP FlairMail<?php if ( class_exists( 'WP_FlareMail_License_Manager' ) && (new WP_FlareMail_License_Manager())->is_valid() ) { echo '<span style="background:#fb9002;color:#fff;font-size:10px;padding:2px 6px;border-radius:4px;vertical-align:middle;margin-left:8px;position:relative;top:-2px;font-weight:bold;">PRO</span>'; } ?></h1>
			</div>

			<nav class="wpf-tabs">
				<a href="?page=wpflaremail-settings" class="wpf-tab <?php echo $current_page === 'wpflaremail-settings' ? 'active' : ''; ?>">Settings</a>
				<a href="?page=wpflaremail-logs" class="wpf-tab <?php echo $current_page === 'wpflaremail-logs' ? 'active' : ''; ?>">Email Logs</a>
				<a href="?page=wpflaremail-documentation" class="wpf-tab <?php echo $current_page === 'wpflaremail-documentation' ? 'active' : ''; ?>">Documentation</a>
				<?php if ( class_exists( 'WP_FlareMail_Pro_Analytics' ) ) : ?>
				<a href="?page=wpflaremail-pro-dashboard" class="wpf-tab <?php echo $current_page === 'wpflaremail-pro-dashboard' ? 'active' : ''; ?>">Deliverability</a>
				<a href="?page=wpflaremail-pro-routing" class="wpf-tab <?php echo $current_page === 'wpflaremail-pro-routing' ? 'active' : ''; ?>">Routing Rules</a>
				<?php endif; ?>
			</nav>
		</div>

		<div class="wpf-layout">
			<div class="wpf-content">
				<div class="wpf-card">
					<h2>
						<?php esc_html_e( 'Transactional Email Logs', 'wpflaremail' ); ?>
						<?php if ( class_exists( 'WP_FlareMail_Pro_WooCommerce' ) ) : ?>
							<span style="font-size:14px; font-weight:normal; margin-left:16px;">
								<a href="?page=wpflaremail-logs" style="<?php echo empty($_GET['view']) ? 'font-weight:bold;color:#025483;text-decoration:none;' : 'color:#64748b;text-decoration:none;'; ?>">All</a> | 
								<a href="?page=wpflaremail-logs&view=woo" style="<?php echo (isset($_GET['view']) && $_GET['view']==='woo') ? 'font-weight:bold;color:#025483;text-decoration:none;' : 'color:#64748b;text-decoration:none;'; ?>">WooCommerce Orders</a>
							</span>
						<?php endif; ?>
					</h2>
					<p style="margin-bottom: 20px;"><?php esc_html_e( 'View the recent transactional email logs sent through the WP Flare Mail API.', 'wpflaremail' ); ?></p>
					<form method="get">
						<input type="hidden" name="page" value="<?php echo isset($_REQUEST['page']) ? esc_attr(wp_unslash($_REQUEST['page'])) : ''; ?>" />
						<?php if ( isset($_REQUEST['view']) ) : ?>
							<input type="hidden" name="view" value="<?php echo esc_attr(wp_unslash($_REQUEST['view'])); ?>" />
						<?php endif; ?>
						<?php $logs_table->display(); ?>
					</form>
				</div>
			</div>
			
			<aside class="wpf-sidebar">
				<div class="wpf-widget">
					<h3>Helpful Links</h3>
					<ul class="wpf-link-list">
						<li><a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard</a></li>
						<li><a href="https://developers.cloudflare.com/email-service/" target="_blank">Email Service Docs</a></li>
					</ul>
				</div>
				<?php if ( ! class_exists( 'WP_FlareMail_Pro_Analytics' ) ) : ?>
				<div class="wpf-widget wpf-widget-pro">
					<h3>Upgrade to Pro</h3>
					<p>Unlock Analytics, WooCommerce Injection, and Advanced Routing Rules.</p>
					<a href="https://wpflaremail.com/pro" target="_blank" class="wpf-btn-upgrade">Get WP Flare Mail Pro</a>
				</div>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</div>

<!-- Log Details Modal -->
<div id="wpf-log-modal" class="wpf-modal-overlay" style="display: none;">
	<div class="wpf-modal-content">
		<div class="wpf-modal-header">
			<h3 id="wpf-modal-title">Log Details</h3>
			<span class="wpf-modal-close" onclick="document.getElementById('wpf-log-modal').style.display='none'">&times;</span>
		</div>
		<div class="wpf-modal-body">
			<div class="wpf-field">
				<label>Cloudflare Message ID:</label>
				<code id="wpf-modal-cfid"></code>
			</div>
			<div class="wpf-field" id="wpf-error-field" style="display: none;">
				<label>Error Message:</label>
				<code id="wpf-modal-error" style="color: #d63638; background: #fef2f2; border-color: #fecaca;"></code>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var modal = document.getElementById('wpf-log-modal');
	var detailLinks = document.querySelectorAll('.wpf-view-details');
	var title = document.getElementById('wpf-modal-title');
	var fieldCfid = document.getElementById('wpf-modal-cfid');
	var fieldError = document.getElementById('wpf-modal-error');
	var errorContainer = document.getElementById('wpf-error-field');

	detailLinks.forEach(function(link) {
		link.addEventListener('click', function(e) {
			e.preventDefault();
			
			var status = this.getAttribute('data-status');
			var cfid = this.getAttribute('data-cfid');
			var error = this.getAttribute('data-error');

			fieldCfid.textContent = cfid ? cfid : 'N/A';
			
			if (status === 'failed') {
				title.textContent = 'Delivery Error';
				errorContainer.style.display = 'block';
				fieldError.textContent = error ? error : 'Unknown error occurred.';
			} else {
				title.textContent = 'Delivery Details';
				errorContainer.style.display = 'none';
			}

			modal.style.display = 'flex';
		});
	});

	// Close when clicking outside
	modal.addEventListener('click', function(e) {
		if (e.target === modal) {
			modal.style.display = 'none';
		}
	});
});
</script>
