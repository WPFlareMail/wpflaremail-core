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
			'cf_message_id' => __( 'WPFlairMail Message ID', 'wpflaremail' )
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
			case 'subject':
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

		$total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");

		$paged = $this->get_pagenum();
		$offset = ( $paged - 1 ) * $per_page;

		// Safe interpolation since $orderby and $order are strictly whitelisted and validated
		$this->items = $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM $table_name ORDER BY $orderby $order LIMIT %d OFFSET %d",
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
<div class="wrap wpflaremail-admin">
	<style>
		.wpflaremail-admin h1 { color: #1e1b4b; font-weight: 600; margin-bottom: 5px; }
		.wpflaremail-admin .wp-list-table th { font-weight: 600; color: #334155; }
	</style>
	<h1><?php esc_html_e( 'WP FlareMail Logs', 'wpflaremail' ); ?></h1>
	<p style="color: #475569; margin-bottom: 20px;"><?php esc_html_e( 'View the recent transactional email logs sent through the WPFlairMail API.', 'wpflaremail' ); ?></p>
	<form method="get">
		<input type="hidden" name="page" value="<?php echo isset($_REQUEST['page']) ? esc_attr(wp_unslash($_REQUEST['page'])) : ''; ?>" />
		<?php $logs_table->display(); ?>
	</form>
</div>
