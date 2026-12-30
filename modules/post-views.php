<?php
/**
 * View counter for posts and pages. Replaces Post Views Counter and merges
 * its history with the one from Independent Analytics.
 *
 * Counting needs no JavaScript and works behind the page cache: each post or
 * page prints a 1x1 image served by admin-ajax.php, which is never cached. A
 * cookie counts each browser once per post every 24 hours (configurable), and no personal
 * data is stored.
 *
 * Views live in {prefix}pknife_views, one row per post, month and source:
 *   own    views counted by this module
 *   pvc    Post Views Counter history
 *   iawp   Independent Analytics views above what pvc has for the same post
 *          and month. Both plugins counted the same visits, so adding them up
 *          would count people twice; the higher figure of each month is kept.
 *   legacy figures of old counters that used the custom field "views". Only added to the totals
 *          when enabled in the Views tab.
 *   total  the figure shown on the site (period 0)
 */

defined( 'ABSPATH' ) || exit;

const PKNIFE_VIEWS_DB_VERSION = 1;
const PKNIFE_VIEWS_COOKIE     = 'pknife_v';

/**
 * Post types whose views are counted.
 *
 * @return string[]
 */
function pknife_views_types() {
	return pknife_get( 'post-views', 'types' );
}

/**
 * Table name.
 */
function pknife_views_table() {
	return $GLOBALS['wpdb']->prefix . 'pknife_views';
}

add_action( 'init', 'pknife_views_install', 1 );

/**
 * Creates the table once. "start" is the moment this module began counting:
 * Independent Analytics views after it are already counted as own views.
 */
function pknife_views_install() {
	if ( PKNIFE_VIEWS_DB_VERSION === (int) get_option( 'pknife_views_db_version' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		'CREATE TABLE ' . pknife_views_table() . " (
			post_id bigint(20) unsigned NOT NULL,
			period mediumint(8) unsigned NOT NULL DEFAULT 0,
			source varchar(8) NOT NULL,
			count bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (post_id,source,period),
			KEY source_count (source,count)
		) {$GLOBALS['wpdb']->get_charset_collate()};"
	);
	add_option( 'pknife_views_start', time(), '', false );
	update_option( 'pknife_views_db_version', PKNIFE_VIEWS_DB_VERSION );
}

/**
 * Returns the total views of a post or page.
 *
 * @param int|WP_Post|null $post Post, defaults to the current one.
 */
function pknife_get_post_views( $post = null ) {
	global $wpdb;
	$post = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$views = wp_cache_get( $post->ID, 'pknife_views' );
	if ( false === $views ) {
		$views = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT count FROM ' . pknife_views_table() . " WHERE post_id = %d AND source = 'total' AND period = 0", $post->ID ) ); // phpcs:ignore WordPress.DB
		wp_cache_set( $post->ID, $views, 'pknife_views', 5 * MINUTE_IN_SECONDS );
	}
	return (int) $views;
}

// [pknife_views] prints the number of views; [pknife_views id="123"] those of another post.
add_shortcode(
	'pknife_views',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'pknife_views' );
		return '<span class="pknife-views">' . esc_html( number_format_i18n( pknife_get_post_views( absint( $atts['id'] ) ?: null ) ) ) . '</span>';
	}
);

// [pknife_total_views] prints the views of all the published entries together.
add_shortcode(
	'pknife_total_views',
	function () {
		global $wpdb;
		$views = wp_cache_get( 'sum', 'pknife_views' );
		if ( false === $views ) {
			$views = (int) $wpdb->get_var( 'SELECT SUM(v.count) FROM ' . pknife_views_table() . " v INNER JOIN {$wpdb->posts} p ON p.ID = v.post_id AND p.post_status = 'publish' WHERE v.source = 'total' AND v.period = 0" ); // phpcs:ignore WordPress.DB
			wp_cache_set( 'sum', $views, 'pknife_views', 5 * MINUTE_IN_SECONDS );
		}
		return '<span class="pknife-total-views">' . esc_html( number_format_i18n( $views ) ) . '</span>';
	}
);

// [pknife_most_viewed number="5"] prints a list of links.
add_shortcode(
	'pknife_most_viewed',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'number' => 5 ), $atts, 'pknife_most_viewed' );
		return function_exists( 'pknife_data_list' ) ? pknife_data_list( array( 'numberposts' => min( 50, max( 1, absint( $atts['number'] ) ) ), 'orderby' => 'post_views' ) ) : '';
	}
);

/**
 * Prints the counting image on posts and pages.
 */
add_action(
	'wp_footer',
	function () {
		// An empty list would match every post type in is_singular().
		if ( ! pknife_views_types() || ! is_singular( pknife_views_types() ) || is_preview() ) {
			return;
		}
		$src = add_query_arg(
			array(
				'action' => 'pknife_hit',
				'id'     => get_queried_object_id(),
			),
			admin_url( 'admin-ajax.php', 'relative' )
		);
		printf( '<img src="%s" width="1" height="1" alt="" aria-hidden="true" style="position:absolute;left:-9999px">', esc_url( $src ) );
	}
);

add_action( 'wp_ajax_pknife_hit', 'pknife_views_hit' );
add_action( 'wp_ajax_nopriv_pknife_hit', 'pknife_views_hit' );

/**
 * Counts one view and answers with a transparent GIF.
 */
function pknife_views_hit() {
	nocache_headers();
	$post_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$agent   = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$seen    = pknife_views_seen();

	if ( $post_id
		&& ! isset( $seen[ $post_id ] )
		&& '' !== $agent
		&& ! preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python|headless/i', $agent )
		&& 'publish' === get_post_status( $post_id )
		&& in_array( get_post_type( $post_id ), pknife_views_types(), true )
		&& ! ( pknife_get( 'post-views', 'editors' ) && current_user_can( 'edit_posts' ) )
	) {
		pknife_views_add( $post_id );
		$lifetime         = HOUR_IN_SECONDS * pknife_get( 'post-views', 'hours' );
		$seen[ $post_id ] = time() + $lifetime;
		$seen             = array_slice( $seen, -100, null, true );
		$value            = implode( '_', array_map( fn( $id, $expires ) => "$id-$expires", array_keys( $seen ), $seen ) );
		setcookie(
			PKNIFE_VIEWS_COOKIE,
			$value,
			array(
				'expires'  => time() + $lifetime,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	header( 'Content-Type: image/gif' );
	echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ); // phpcs:ignore
	exit;
}

/**
 * Reads the cookie: posts this browser has seen recently.
 *
 * @return array<int,int> Post ID => expiry time.
 */
function pknife_views_seen() {
	$seen = array();
	preg_match_all( '/(\d+)-(\d+)/', (string) ( $_COOKIE[ PKNIFE_VIEWS_COOKIE ] ?? '' ), $pairs, PREG_SET_ORDER ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	foreach ( $pairs as $pair ) {
		if ( (int) $pair[2] > time() ) {
			$seen[ (int) $pair[1] ] = (int) $pair[2];
		}
	}
	return $seen;
}

/**
 * Adds one view to the current month and to the total, in one atomic query.
 *
 * @param int $post_id Post ID.
 */
function pknife_views_add( $post_id ) {
	global $wpdb;
	$wpdb->query( // phpcs:ignore WordPress.DB
		$wpdb->prepare(
			'INSERT INTO ' . pknife_views_table() . " (post_id, period, source, count) VALUES (%d, %d, 'own', 1), (%d, 0, 'total', 1) ON DUPLICATE KEY UPDATE count = count + 1", // phpcs:ignore WordPress.DB
			$post_id,
			(int) current_time( 'Ym' ),
			$post_id
		)
	);
	wp_cache_delete( $post_id, 'pknife_views' );
}

/**
 * Imports the history of the previous counters and rebuilds the totals. It can
 * run any number of times: imported rows are replaced, own views are kept.
 *
 * @param bool $reset Also forget the own views and restart counting now.
 * @return true|WP_Error
 */
function pknife_views_import( $reset = false ) {
	global $wpdb;
	$table  = pknife_views_table();
	$exists = fn( $name ) => $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name;
	$pvc    = $wpdb->prefix . 'post_views';
	$iawp   = $wpdb->prefix . 'independent_analytics_';
	$start  = $reset ? time() : (int) get_option( 'pknife_views_start', time() );
	$offset = (int) round( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );

	$queries = array( "DELETE FROM $table WHERE source " . ( $reset ? "<> ''" : "<> 'own'" ) );

	if ( $exists( $pvc ) ) {
		// Type 2 holds the monthly figures.
		$queries[] = "INSERT INTO $table (post_id, period, source, count)
			SELECT id, CAST(period AS UNSIGNED), 'pvc', SUM(count) FROM $pvc WHERE type = 2 AND count > 0 GROUP BY id, period";
	}

	if ( $exists( $iawp . 'views' ) && $exists( $iawp . 'resources' ) ) {
		$queries[] = $wpdb->prepare(
			"INSERT INTO $table (post_id, period, source, count)
			SELECT i.post_id, i.period, 'iawp', i.views - COALESCE(p.count, 0)
			FROM (
				SELECT r.singular_id AS post_id, CAST(DATE_FORMAT(DATE_ADD(v.viewed_at, INTERVAL %d SECOND), '%%Y%%m') AS UNSIGNED) AS period, COUNT(*) AS views
				FROM {$iawp}views v
				INNER JOIN {$iawp}resources r ON r.id = v.resource_id
				INNER JOIN {$wpdb->posts} t ON t.ID = r.singular_id AND t.post_type IN ('post', 'page')
				WHERE v.viewed_at < %s
				GROUP BY 1, 2
			) i
			LEFT JOIN (SELECT post_id, period, count FROM $table WHERE source = 'pvc') p ON p.post_id = i.post_id AND p.period = i.period
			WHERE i.views > COALESCE(p.count, 0)",
			$offset,
			gmdate( 'Y-m-d H:i:s', $start )
		);
	}

	$queries[] = "INSERT INTO $table (post_id, period, source, count)
		SELECT m.post_id, 0, 'legacy', MAX(CAST(m.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} m
		INNER JOIN {$wpdb->posts} t ON t.ID = m.post_id
		WHERE m.meta_key = 'views' AND m.meta_value REGEXP '^[0-9]+$' GROUP BY m.post_id";

	$sources   = get_option( 'pknife_views_legacy' ) ? "'own', 'pvc', 'iawp', 'legacy'" : "'own', 'pvc', 'iawp'";
	$queries[] = "INSERT INTO $table (post_id, period, source, count)
		SELECT s.post_id, 0, 'total', s.views FROM (SELECT post_id, SUM(count) AS views FROM $table WHERE source IN ($sources) GROUP BY post_id) s";

	// All or nothing: a failed import leaves the previous figures in place.
	$wpdb->query( 'START TRANSACTION' );
	foreach ( $queries as $query ) {
		if ( false === $wpdb->query( $query ) ) { // phpcs:ignore WordPress.DB
			$error = $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'pknife_views_import', $error );
		}
	}
	$wpdb->query( 'COMMIT' );

	if ( $reset ) {
		update_option( 'pknife_views_start', $start, false );
	}
	update_option( 'pknife_views_imported', time(), false );
	if ( function_exists( 'wp_cache_flush_group' ) && wp_cache_supports( 'flush_group' ) ) {
		wp_cache_flush_group( 'pknife_views' );
	} else {
		wp_cache_flush();
	}
	return true;
}

// First import, on the first admin page after the switch.
add_action(
	'admin_init',
	function () {
		if ( ! wp_doing_ajax() && current_user_can( 'manage_options' ) && ! get_option( 'pknife_views_imported' ) ) {
			pknife_views_import();
		}
	}
);

// Forget the views of deleted posts.
add_action(
	'deleted_post',
	function ( $post_id ) {
		$GLOBALS['wpdb']->delete( pknife_views_table(), array( 'post_id' => $post_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB
	}
);

/*
 * orderby => 'post_views' in any WP_Query, as other view counters offer.
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		global $wpdb;
		if ( 'post_views' !== $query->get( 'orderby' ) ) {
			return $clauses;
		}
		$order               = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';
		$clauses['join']    .= ' LEFT JOIN ' . pknife_views_table() . " pknife_v ON pknife_v.post_id = {$wpdb->posts}.ID AND pknife_v.source = 'total' AND pknife_v.period = 0";
		$clauses['orderby']  = "COALESCE(pknife_v.count, 0) $order, {$wpdb->posts}.ID $order";
		if ( $clauses['groupby'] ) {
			$clauses['groupby'] .= ', pknife_v.count';
		}
		return $clauses;
	},
	10,
	2
);

/*
 * Sortable "Views" column in the lists of the types counted.
 */
foreach ( pknife_get( 'post-views', 'column' ) ? pknife_views_types() : array() as $pknife_type ) {
	add_filter( "manage_{$pknife_type}_posts_columns", fn( $columns ) => $columns + array( 'pknife_views' => __( 'Views', 'pocket-knife' ) ) );
	add_filter( "manage_edit-{$pknife_type}_sortable_columns", fn( $columns ) => $columns + array( 'pknife_views' => array( 'post_views', true ) ) );
	add_action(
		"manage_{$pknife_type}_posts_custom_column",
		function ( $column, $post_id ) {
			if ( 'pknife_views' === $column ) {
				echo esc_html( number_format_i18n( pknife_get_post_views( $post_id ) ) );
			}
		},
		10,
		2
	);
}
unset( $pknife_type );
add_action( 'admin_head-edit.php', fn() => print( '<style>.fixed .column-pknife_views{width:6em}</style>' ) );

/*
 * The Views tab: where the figures come from, and a new import.
 */
add_action( 'admin_post_pknife_views_import', 'pknife_views_handle_import' );

/**
 * Handles the import form.
 */
function pknife_views_handle_import() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'pocket-knife' ), 403 );
	}
	check_admin_referer( 'pknife_views_import' );
	update_option( 'pknife_views_legacy', empty( $_POST['legacy'] ) ? 0 : 1, false );
	$result = pknife_views_import( ! empty( $_POST['reset'] ) );
	wp_safe_redirect( add_query_arg( 'pknife_result', is_wp_error( $result ) ? 'error' : 'ok', pknife_url( 'views' ) ) );
	exit;
}

/**
 * Renders the page.
 */
function pknife_views_page() {
	global $wpdb;
	$rows   = $wpdb->get_results( 'SELECT v.source, p.post_type, SUM(v.count) AS views FROM ' . pknife_views_table() . " v INNER JOIN {$wpdb->posts} p ON p.ID = v.post_id GROUP BY 1, 2" ); // phpcs:ignore WordPress.DB
	$totals = array();
	foreach ( $rows as $row ) {
		$totals[ $row->source ][ $row->post_type ] = (int) $row->views;
	}
	$legacy  = (bool) get_option( 'pknife_views_legacy' );
	$types   = array_intersect_key( pknife_types(), array_flip( pknife_views_types() ) );
	$sources = array(
		'own'    => __( 'Counted by this plugin', 'pocket-knife' ),
		'pvc'    => 'Post Views Counter',
		'iawp'   => __( 'Independent Analytics (only what Post Views Counter did not have)', 'pocket-knife' ),
		'legacy' => $legacy ? __( 'Old counter (custom field “views”)', 'pocket-knife' ) : __( 'Old counter (custom field “views”): not added', 'pocket-knife' ),
		'total'  => __( 'Total shown', 'pocket-knife' ),
	);
	$result  = sanitize_key( $_GET['pknife_result'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div>
		<h2><?php esc_html_e( 'Views', 'pocket-knife' ); ?></h2>
		<?php if ( 'ok' === $result ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'History imported and totals recalculated.', 'pocket-knife' ); ?></p></div>
		<?php elseif ( 'error' === $result ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'The history could not be imported. The previous figures have not changed.', 'pocket-knife' ); ?></p></div>
		<?php endif; ?>
		<table class="widefat striped" style="max-width:50em">
			<thead><tr><th scope="col"><?php esc_html_e( 'Source', 'pocket-knife' ); ?></th><?php foreach ( $types as $label ) : ?><th scope="col"><?php echo esc_html( $label ); ?></th><?php endforeach; ?></tr></thead>
			<tbody>
			<?php foreach ( $sources as $source => $label ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $label ); ?></th>
					<?php foreach ( array_keys( $types ) as $type ) : ?>
						<td><?php echo esc_html( number_format_i18n( $totals[ $source ][ $type ] ?? 0 ) ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<h2><?php esc_html_e( 'Import the history of other counters', 'pocket-knife' ); ?></h2>
		<p><?php esc_html_e( 'The views of Post Views Counter and Independent Analytics are imported. If you used both, they counted the same visits, so they are not added up: the higher figure of each entry and month is kept.', 'pocket-knife' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="pknife_views_import">
			<?php wp_nonce_field( 'pknife_views_import' ); ?>
			<p><label><input type="checkbox" name="legacy" value="1" <?php checked( $legacy ); ?>> <?php esc_html_e( 'Add the views of an old counter saved in the custom field “views”', 'pocket-knife' ); ?></label></p>
			<p><label><input type="checkbox" name="reset" value="1"> <?php esc_html_e( 'Delete the views counted by this plugin and start counting from now on (useful when moving the site)', 'pocket-knife' ); ?></label></p>
			<?php submit_button( __( 'Import and recalculate', 'pocket-knife' ) ); ?>
		</form>
	</div>
	<?php
}
