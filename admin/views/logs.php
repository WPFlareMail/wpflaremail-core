<?php
if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( isset( $_POST['action'] ) && $_POST['action'] === 'flarepipe_email_clear_logs' && check_admin_referer( 'flarepipe_email_clear_logs' ) && current_user_can( 'manage_options' ) ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- emptying the plugin's own custom log table; name is $wpdb->prefix based.
	$wpdb->query( "TRUNCATE TABLE " . $wpdb->prefix . "flarepipe_email_logs" );
	wp_safe_redirect( admin_url( 'admin.php?page=flarepipe-email-logs' ) );
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

class Flarepipe_Email_Logs_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => __( 'log', 'flarepipe-email' ),
			'plural'   => __( 'logs', 'flarepipe-email' ),
			'ajax'     => false
		) );
	}

	public function get_columns() {
		$columns = array(
			'id'            => __( 'ID', 'flarepipe-email' ),
			'time_sent'     => __( 'Time Sent', 'flarepipe-email' ),
			'recipient'     => __( 'Recipient', 'flarepipe-email' ),
			'subject'       => __( 'Subject', 'flarepipe-email' ),
			'status'        => __( 'Status', 'flarepipe-email' ),
			'error_message' => __( 'Error Message', 'flarepipe-email' )
		);
		return apply_filters( 'flarepipe_email_logs_table_columns', $columns );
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
				return esc_html( $item[ $column_name ] );
			case 'status':
				$color = $item['status'] === 'sent' ? 'green' : 'red';
				return sprintf('<span style="color:%s; font-weight:bold;">%s</span>', $color, esc_html( strtoupper($item['status']) ) );
			default:
				return apply_filters( 'flarepipe_email_logs_table_column_render', '', $column_name, $item );
		}
	}

	protected function column_subject( $item ) {
		$actions = array();
		if ( !empty($item['status']) && $item['status'] === 'failed' ) {
			$actions['view_error'] = sprintf(
				'<a href="#" class="flarepipe-view-details" data-status="failed" data-error="%s" style="color: #d63638;">View Error</a>',
				esc_attr( $item['error_message'] ?? '' )
			);
		}
		
		return esc_html( $item['subject'] ) . ( !empty($actions) ? $this->row_actions( $actions ) : '' );
	}

	public function prepare_items() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'flarepipe_email_logs';

		$per_page = 20;
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array($columns, $hidden, $sortable);

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list-table sorting, filtering and search parameters; no state is changed.
		$valid_orderbys = array('id', 'time_sent', 'status');
		$orderby = ( ! empty( $_GET['orderby'] ) && in_array( sanitize_text_field( wp_unslash( $_GET['orderby'] ) ), $valid_orderbys, true ) ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'id';
		$order   = ( ! empty( $_GET['order'] ) && 'asc' === strtolower( sanitize_text_field( wp_unslash( $_GET['order'] ) ) ) ) ? 'ASC' : 'DESC';

		$where_clauses = array();
		if ( isset( $_REQUEST['view'] ) && 'woo' === sanitize_text_field( wp_unslash( $_REQUEST['view'] ) ) && class_exists( 'Flarepipe_Email_Pro_WooCommerce' ) ) {
			$where_clauses[] = "related_order_id IS NOT NULL";
		}

		if ( ! empty( $_REQUEST['s'] ) ) {
			$search = $wpdb->esc_like( sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) );
			$where_clauses[] = $wpdb->prepare( "(recipient LIKE %s OR subject LIKE %s OR error_message LIKE %s OR status LIKE %s)", '%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%' );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$where_sql = '';
		if ( ! empty( $where_clauses ) ) {
			$where_sql = " WHERE " . implode( " AND ", $where_clauses );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- counting rows in the plugin's own custom table; name is $wpdb->prefix based and each $where_sql clause is prepared above.
		$total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_name" . $where_sql);

		$paged = $this->get_pagenum();
		$offset = ( $paged - 1 ) * $per_page;

		// Safe interpolation: $table_name is $wpdb->prefix based, each $where_sql clause is prepared above,
		// and $orderby / $order are strictly whitelisted against fixed values.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$this->items = $wpdb->get_results( $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT * FROM $table_name" . $where_sql . " ORDER BY $orderby $order LIMIT %d OFFSET %d",
			$per_page, $offset
		), ARRAY_A );

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page )
		) );
	}
}

if ( defined( 'FLAREPIPE_EMAIL_PRO_DIR' ) ) {
	if ( file_exists( FLAREPIPE_EMAIL_PRO_DIR . 'admin/class-pro-graphql-logs-table.php' ) ) {
		require_once FLAREPIPE_EMAIL_PRO_DIR . 'admin/class-pro-graphql-logs-table.php';
	}
}

if ( class_exists( 'Flarepipe_Email_Pro_GraphQL_Logs_Table' ) ) {
	$flarepipe_email_logs_table = new Flarepipe_Email_Pro_GraphQL_Logs_Table();
} else {
	$flarepipe_email_logs_table = new Flarepipe_Email_Logs_Table();
}
$flarepipe_email_logs_table->prepare_items();

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing check for the AJAX search response.
if ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && $_REQUEST['action'] === 'flarepipe_email_search_logs' ) {
	$flarepipe_email_logs_table->display();
	wp_die();
}
?>
<?php
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only menu page slug used for tab highlighting.
$flarepipe_email_current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'flarepipe-email-settings';
?>
<div class="wrap flarepipe-email-admin">
	<style>
		.flarepipe-admin-wrap {
			font-family: system-ui, -apple-system, sans-serif;
			width: 100%;
			margin-top: 20px;
			color: #0f172a;
		}
		.flarepipe-header {
			display: flex;
			flex-direction: column;
			align-items: flex-start;
			gap: 16px;
			margin-bottom: 24px;
		}
		.flarepipe-brand {
			display: flex;
			align-items: center;
			gap: 12px;
		}
		.flarepipe-brand h1 {
			margin: 0;
			color: #025483;
			font-size: 24px;
			font-weight: 700;
			letter-spacing: -0.02em;
			line-height: 1;
		}
		.flarepipe-brand svg {
			flex-shrink: 0;
		}
		.flarepipe-tabs {
			display: inline-flex;
			background: #f1f5f9;
			padding: 4px;
			border-radius: 8px;
			gap: 4px;
		}
		.flarepipe-tab {
			padding: 8px 16px;
			color: #475569;
			font-weight: 500;
			font-size: 14px;
			text-decoration: none;
			border-radius: 6px;
			transition: all 0.15s ease;
		}
		.flarepipe-tab:hover {
			color: #1e293b;
			background: rgba(255,255,255,0.5);
		}
		.flarepipe-tab.active {
			background: #ffffff;
			color: #025483;
			font-weight: 600;
			box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.1);
		}
		.flarepipe-layout {
			display: flex;
			gap: 32px;
			align-items: flex-start;
		}
		.flarepipe-content {
			flex: 1;
			min-width: 0;
		}
		.flarepipe-card {
			background: #ffffff;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.02), 0 2px 4px -2px rgb(0 0 0 / 0.02);
			padding: 32px;
			margin-bottom: 24px;
		}
		.flarepipe-card h2 {
			margin-top: 0;
			font-size: 18px;
			font-weight: 600;
			color: #0f172a;
			margin-bottom: 20px;
			border-bottom: 1px solid #f1f5f9;
			padding-bottom: 16px;
		}
		.flarepipe-card p {
			color: #475569;
			font-size: 14px;
			margin-top: 0;
		}
		.flarepipe-sidebar {
			width: 300px;
			flex-shrink: 0;
			display: flex;
			flex-direction: column;
			gap: 20px;
		}
		.flarepipe-widget {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			padding: 24px;
		}
		.flarepipe-widget h3 {
			margin-top: 0;
			font-size: 13px;
			text-transform: uppercase;
			letter-spacing: 0.05em;
			color: #64748b;
			font-weight: 700;
			margin-bottom: 16px;
		}
		.flarepipe-link-list {
			list-style: none;
			padding: 0;
			margin: 0;
		}
		.flarepipe-link-list li { margin-bottom: 12px; }
		.flarepipe-link-list li:last-child { margin-bottom: 0; }
		.flarepipe-link-list a {
			display: flex;
			align-items: center;
			color: #025483;
			font-weight: 500;
			text-decoration: none;
			font-size: 14px;
			gap: 8px;
		}
		.flarepipe-link-list a:hover {
			color: #013e63;
			text-decoration: underline;
		}
		.flarepipe-widget-pro {
			background: linear-gradient(135deg, #025483 0%, #2271b1 100%);
			color: white;
			border: none;
		}
		.flarepipe-widget-pro h3 {
			color: rgba(255,255,255,0.9);
		}
		.flarepipe-widget-pro p {
			font-size: 14px;
			color: rgba(255,255,255,0.9);
			line-height: 1.5;
			margin-bottom: 20px;
		}
		.flarepipe-btn-upgrade {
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
		.flarepipe-btn-upgrade:hover {
			transform: translateY(-1px);
			color: white;
			text-decoration: none;
		}
		/* Table overrides */
		.flarepipe-email-admin .wp-list-table {
			border: 1px solid #e2e8f0;
			border-radius: 8px;
			overflow: hidden;
			box-shadow: none;
			margin-top: 0;
			border-bottom: 0;
		}
		.flarepipe-email-admin .wp-list-table th {
			font-weight: 600;
			color: #334155;
			background: #f8fafc;
		}
		.flarepipe-email-admin .wp-list-table td {
			font-size: 13px;
			color: #475569;
		}
		/* Modal overrides */
		.flarepipe-modal-overlay {
			position: fixed; top: 0; left: 0; right: 0; bottom: 0;
			background: rgba(15, 23, 42, 0.4);
			backdrop-filter: blur(4px);
			z-index: 100000;
			display: flex; align-items: center; justify-content: center;
		}
		.flarepipe-modal-content {
			background: #ffffff;
			border-radius: 12px;
			width: 100%; max-width: 500px;
			box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
			overflow: hidden;
		}
		.flarepipe-modal-header {
			padding: 20px 24px;
			border-bottom: 1px solid #f1f5f9;
			display: flex; justify-content: space-between; align-items: center;
		}
		.flarepipe-modal-header h3 { margin: 0; font-size: 18px; font-weight: 600; color: #0f172a; }
		.flarepipe-modal-close { font-size: 24px; color: #94a3b8; cursor: pointer; line-height: 1; }
		.flarepipe-modal-close:hover { color: #0f172a; }
		.flarepipe-modal-body { padding: 24px; }
		.flarepipe-field { margin-bottom: 16px; }
		.flarepipe-field:last-child { margin-bottom: 0; }
		.flarepipe-field label { display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.05em; }
		.flarepipe-field code { display: block; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; color: #0f172a; word-break: break-all; }
	</style>

	<div class="flarepipe-admin-wrap">
		<div class="flarepipe-header">
			<div class="flarepipe-brand">
				<h1 style="display:flex; align-items:center; margin:0;">
					<img src="<?php echo esc_url( FLAREPIPE_EMAIL_PLUGIN_URL . 'admin/assets/wordmark.svg?ver=' . FLAREPIPE_EMAIL_VERSION ); ?>" style="height: 36px; width: auto;" alt="Flarepipe" />
					<span style="margin-left:8px; color:#025483; font-weight:700; font-size:26px; line-height:1; letter-spacing:-0.02em;">Email</span>
					<?php if ( class_exists( 'Flarepipe_Email_License_Manager' ) && (new Flarepipe_Email_License_Manager())->is_valid() ) { echo '<span style="background:#fb9002;color:#fff;font-size:10px;padding:2px 6px;border-radius:4px;vertical-align:middle;margin-left:8px;position:relative;top:-2px;font-weight:bold;">PRO</span>'; } ?>
				</h1>
			</div>

			<nav class="flarepipe-tabs">
				<a href="?page=flarepipe-email-settings" class="flarepipe-tab <?php echo $flarepipe_email_current_page === 'flarepipe-email-settings' ? 'active' : ''; ?>">Settings</a>
				<a href="?page=flarepipe-email-logs" class="flarepipe-tab <?php echo $flarepipe_email_current_page === 'flarepipe-email-logs' ? 'active' : ''; ?>">Email Logs</a>
				<?php if ( class_exists( 'Flarepipe_Email_Pro_Analytics' ) ) : ?>
				<a href="?page=flarepipe-email-pro-dashboard" class="flarepipe-tab <?php echo $flarepipe_email_current_page === 'flarepipe-email-pro-dashboard' ? 'active' : ''; ?>">Deliverability</a>
				<a href="?page=flarepipe-email-pro-routing" class="flarepipe-tab <?php echo $flarepipe_email_current_page === 'flarepipe-email-pro-routing' ? 'active' : ''; ?>">Routing Rules</a>
				<?php endif; ?>
			</nav>
		</div>

		<div class="flarepipe-layout">
			<div class="flarepipe-content">
				<div class="flarepipe-card">
					<h2>
						<?php esc_html_e( 'Transactional Email Logs', 'flarepipe-email' ); ?>
						<?php if ( class_exists( 'Flarepipe_Email_Pro_WooCommerce' ) ) : ?>
							<span style="font-size:14px; font-weight:normal; margin-left:16px;">
								<a href="?page=flarepipe-email-logs" style="<?php echo empty($_GET['view']) ? 'font-weight:bold;color:#025483;text-decoration:none;' : 'color:#64748b;text-decoration:none;'; ?>">All</a> | 
								<a href="?page=flarepipe-email-logs&view=woo" style="<?php echo (isset($_GET['view']) && $_GET['view']==='woo') ? 'font-weight:bold;color:#025483;text-decoration:none;' : 'color:#64748b;text-decoration:none;'; ?>">WooCommerce Orders</a>
							</span>
						<?php endif; ?>
					</h2>
					<?php
					global $wpdb;
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- counting rows in the plugin's own custom table; name is $wpdb->prefix based.
					$flarepipe_email_log_count = $wpdb->get_var( "SELECT COUNT(*) FROM " . $wpdb->prefix . "flarepipe_email_logs" );
					?>
					<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
						<div>
							<p style="margin-bottom: 4px; font-weight: 500;">
								<?php esc_html_e( 'Recent transactional emails sent through Flarepipe Email.', 'flarepipe-email' ); ?>
								<span style="background: #e2e8f0; padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; margin-left: 8px;"><?php echo intval( $flarepipe_email_log_count ); ?><?php $flarepipe_email_retention = Flarepipe_Email_Logger::get_retention_limit(); if ( $flarepipe_email_retention > 0 ) { echo ' / ' . intval( $flarepipe_email_retention ); } ?></span>
							</p>
							<p style="font-size: 13px; color: #64748b; margin: 0;"><?php
							if ( $flarepipe_email_retention > 0 ) {
								printf(
									/* translators: %d: number of log entries kept. */
									esc_html__( 'To keep your database lean, the most recent %d emails are kept. Developers can change this with the flarepipe_email_log_retention_limit filter. Use Export CSV to keep a permanent copy.', 'flarepipe-email' ),
									intval( $flarepipe_email_retention )
								);
							} else {
								esc_html_e( 'Log pruning is disabled; all emails are kept. Use Export CSV to keep a permanent copy.', 'flarepipe-email' );
							}
							?></p>
						</div>
						<div style="display: flex; gap: 8px;">
							<a href="?page=flarepipe-email-logs" class="button button-secondary">Refresh Logs</a>
							<form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
								<input type="hidden" name="action" value="flarepipe_email_export_logs">
								<?php wp_nonce_field( 'flarepipe_email_export_logs' ); ?>
								<button type="submit" class="button button-secondary">Export CSV</button>
							</form>
							<form method="post" onsubmit="return confirm('Are you sure you want to delete all logs?');">
								<input type="hidden" name="action" value="flarepipe_email_clear_logs">
								<?php wp_nonce_field( 'flarepipe_email_clear_logs' ); ?>
								<button type="submit" class="button button-secondary" style="color: #d63638; border-color: transparent;">Clear Logs</button>
							</form>
						</div>
					</div>
					<form method="get" id="flarepipe-logs-form">
						<?php // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only params echoed back into the search form. ?>
						<input type="hidden" name="page" value="<?php echo isset($_REQUEST['page']) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) : ''; ?>" />
						<?php if ( isset($_REQUEST['view']) ) : ?>
							<input type="hidden" name="view" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['view'] ) ) ); ?>" />
						<?php endif; ?>
						<?php // phpcs:enable WordPress.Security.NonceVerification.Recommended ?>
						<div style="margin-bottom: 12px;">
							<?php $flarepipe_email_logs_table->search_box( __( 'Search Logs', 'flarepipe-email' ), 'flarepipe-email-logs-search' ); ?>
						</div>
						<div id="flarepipe-logs-table-wrapper">
							<?php $flarepipe_email_logs_table->display(); ?>
						</div>
					</form>
				</div>
			</div>
			
			<aside class="flarepipe-sidebar">
				<div class="flarepipe-widget">
					<h3><?php esc_html_e( 'Test Email', 'flarepipe-email' ); ?></h3>
					<p style="font-size: 13px; color: #475569; margin-bottom: 12px;"><?php esc_html_e( 'Send a quick test string to verify your Cloudflare API credentials are valid.', 'flarepipe-email' ); ?></p>
					<div style="display:flex; flex-direction:column; gap:8px;">
						<input type="email" id="cf_test_email" class="regular-text" value="<?php echo esc_attr( get_option('admin_email') ); ?>" style="width:100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 12px;" />
						<label style="font-size:13px; color:#475569; display:flex; align-items:center; gap:6px;">
							<input type="checkbox" id="cf_test_format" value="1" />
							<?php esc_html_e( 'Send as HTML (Default is Plaintext)', 'flarepipe-email' ); ?>
						</label>
						<button type="button" class="button button-secondary" id="cf_send_test_btn" style="width:100%; justify-content:center;"><?php esc_html_e( 'Send Test Email', 'flarepipe-email' ); ?></button>
					</div>
					<div style="margin-top: 10px; display:flex; align-items:center;">
						<span id="cf_test_spinner" class="spinner" style="float:none; margin:0 8px 0 0;"></span>
						<p class="description" id="cf_test_response" style="margin:0; font-weight: bold; font-size: 13px; line-height: 1.2;"></p>
					</div>
				</div>

				<div class="flarepipe-widget">
					<h3>Helpful Links</h3>
					<ul class="flarepipe-link-list">
						<li><a href="https://flarepipe.com/email/docs/installation" target="_blank">Getting Started & Setup <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
						<li><a href="https://flarepipe.com/email/docs/cloudflare-setup" target="_blank">Creating API Tokens <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
						<li><a href="https://flarepipe.com/email/docs/troubleshooting" target="_blank">Troubleshooting Guide <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
						<li><a href="https://dash.cloudflare.com" target="_blank">Cloudflare Dashboard <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px; opacity: 0.6;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg></a></li>
					</ul>
				</div>
				<?php if ( ! class_exists( 'Flarepipe_Email_Pro_Analytics' ) ) : ?>
				<div class="flarepipe-widget flarepipe-widget-pro">
					<h3>Upgrade to Pro</h3>
					<p>Unlock Analytics, WooCommerce Injection, and Advanced Routing Rules.</p>
					<a href="https://flarepipe.com/email/pricing" target="_blank" class="flarepipe-btn-upgrade">Get Flarepipe Email Pro</a>
				</div>
				<?php endif; ?>
			</aside>
		</div>
	</div>
</div>

<!-- Log Details Modal -->
<div id="flarepipe-log-modal" class="flarepipe-modal-overlay" style="display: none;">
	<div class="flarepipe-modal-content">
		<div class="flarepipe-modal-header">
			<h3 id="flarepipe-modal-title">Log Details</h3>
			<span class="flarepipe-modal-close" onclick="document.getElementById('flarepipe-log-modal').style.display='none'">&times;</span>
		</div>
		<div class="flarepipe-modal-body">
			<div class="flarepipe-field" id="flarepipe-error-field">
				<label>Error Message:</label>
				<code id="flarepipe-modal-error" style="color: #d63638; background: #fef2f2; border-color: #fecaca;"></code>
			</div>
		</div>
	</div>
</div>

<script>
	var flarepipeRestUrl = <?php echo wp_json_encode( untrailingslashit( rest_url( 'flarepipe-email/v1' ) ) ); ?>;
	var flarepipeRestNonce = '<?php echo esc_js( wp_create_nonce( "wp_rest" ) ); ?>';
</script>
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
	var modal = document.getElementById('flarepipe-log-modal');
	var detailLinks = document.querySelectorAll('.flarepipe-view-details');
	var title = document.getElementById('flarepipe-modal-title');
	var fieldError = document.getElementById('flarepipe-modal-error');
	var errorContainer = document.getElementById('flarepipe-error-field');

	detailLinks.forEach(function(link) {
		link.addEventListener('click', function(e) {
			e.preventDefault();
			
			var status = this.getAttribute('data-status');
			var error = this.getAttribute('data-error');

			if (status === 'failed') {
				title.textContent = 'Delivery Error';
				errorContainer.style.display = 'block';
				fieldError.textContent = error ? error : 'Unknown error occurred.';
				modal.style.display = 'flex';
			}
		});
	});

	// Close when clicking outside
	modal.addEventListener('click', function(e) {
		if (e.target === modal) {
			modal.style.display = 'none';
		}
	});

	// Test Email Widget AJAX
	var testBtn = document.getElementById('cf_send_test_btn');
	if (testBtn) {
		testBtn.addEventListener('click', function() {
			var email = document.getElementById('cf_test_email').value;
			var formatCb = document.getElementById('cf_test_format');
			var is_html = (formatCb && formatCb.checked) ? 1 : 0;
			if (!email) {
				alert('<?php echo esc_js( __( 'Please enter an email address.', 'flarepipe-email' ) ); ?>');
				return;
			}
			
			var spinner = document.getElementById('cf_test_spinner');
			var response = document.getElementById('cf_test_response');
			
			testBtn.disabled = true;
			spinner.classList.add('is-active');
			response.textContent = '';
			
			var data = new URLSearchParams();
			data.append('email', email);
			data.append('is_html', is_html);
			
			fetch(flarepipeRestUrl + '/test-email', {
				method: 'POST',
				headers: {
					'X-WP-Nonce': flarepipeRestNonce
				},
				body: data
			})
			.then(res => res.json())
			.then(res => {
				testBtn.disabled = false;
				spinner.classList.remove('is-active');
				if (res && res.success) {
					response.style.color = '#10b981';
					response.textContent = res.data ? res.data : 'Success';
				} else {
					response.style.color = '#ef4444';
					var errMsg = (res && res.data) ? (typeof res.data === 'string' ? res.data : (res.message || 'Error occurred.')) : (res && res.message ? res.message : 'Unknown Error');
					response.textContent = errMsg;
				}
			})
			.catch(err => {
				testBtn.disabled = false;
				spinner.classList.remove('is-active');
				response.style.color = '#ef4444';
				response.textContent = '<?php echo esc_js( __( 'An unexpected server error occurred.', 'flarepipe-email' ) ); ?>';
			});
		});
	}

	// AJAX Search Setup
	var searchInput = document.getElementById('flarepipe-email-logs-search-search-input');
	var searchBtn = document.getElementById('search-submit');
	var searchTimer;

	if (searchInput) {
		function performSearch() {
			var wrapper = document.getElementById('flarepipe-logs-table-wrapper');
			if (wrapper) wrapper.style.opacity = '0.5';

			var data = new URLSearchParams();
			data.append('s', searchInput.value);
			
			var viewParam = new URLSearchParams(window.location.search).get('view');
			if (viewParam) data.append('view', viewParam);

			fetch(flarepipeRestUrl + '/search-logs', { 
					method: 'POST', 
					headers: { 'X-WP-Nonce': flarepipeRestNonce },
					body: data 
			})
			.then(res => res.text())
			.then(html => {
				if (wrapper) {
					wrapper.innerHTML = html;
					wrapper.style.opacity = '1';
				}
			})
			.catch(() => { if(wrapper) wrapper.style.opacity = '1'; });
		}

		searchInput.addEventListener('input', function(e) {
			clearTimeout(searchTimer);
			searchTimer = setTimeout(performSearch, 400);
		});

		searchInput.addEventListener('keydown', function(e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				clearTimeout(searchTimer);
				performSearch();
			}
		});

		if (searchBtn) {
			searchBtn.addEventListener('click', function(e) {
				e.preventDefault();
				performSearch();
			});
		}
	}
});
</script>

if ( ! class_exists( 'Flarepipe_Email_Logs_Table', false ) ) {
}
