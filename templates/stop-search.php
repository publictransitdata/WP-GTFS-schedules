<?php
/**
 * Search for a stop by name. Without JavaScript it is a plain form that lists the stops found on the stop page.
 *
 * The script stop-search.js shows the stops as riders type; it relies on data-gtfs-stop-search,
 * data-gtfs-stop-results and data-gtfs-stop-status.
 *
 * Copy to your-theme/ptd-gtfs-schedules/stop-search.php to customise.
 *
 * @var array $args {
 *     @type string                $search             What the rider searched for; empty at first.
 *     @type string                $results            Escaped HTML of stop-results.php; empty without a search.
 *     @type string                $action             Address of the stop page.
 *     @type array<string, string> $action_args        Query arguments of that address, which a GET form would drop.
 *     @type string                $results_url        Where the script gets the stops from.
 *     @type string                $field_id           Unique on the page.
 *     @type string                $wrapper_attributes Escaped HTML attributes.
 * }
 */

use PtdGtfsSchedules\Frontend\StopPage;
use PtdGtfsSchedules\Schedule\StopSearch;

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $args['wrapper_attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes() or Renderer. ?>>
	<form class="gtfs-stop-search__form" role="search" method="get" action="<?php echo esc_url( $args['action'] ); ?>" data-gtfs-stop-search="<?php echo esc_url( $args['results_url'] ); ?>" data-min-length="<?php echo esc_attr( (string) StopSearch::MIN_LENGTH ); ?>">
		<?php foreach ( $args['action_args'] as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>

		<label class="gtfs-stop-search__label" for="<?php echo esc_attr( $args['field_id'] ); ?>"><?php esc_html_e( 'Find your stop', 'ptd-gtfs-schedules' ); ?></label>
		<div class="gtfs-stop-search__row">
			<input class="gtfs-stop-search__field" type="search" id="<?php echo esc_attr( $args['field_id'] ); ?>" name="<?php echo esc_attr( StopPage::SEARCH_ARG ); ?>" value="<?php echo esc_attr( $args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Stop name', 'ptd-gtfs-schedules' ); ?>" maxlength="100" autocomplete="off" required>
			<button class="gtfs-stop-search__button wp-element-button" type="submit"><?php esc_html_e( 'Search', 'ptd-gtfs-schedules' ); ?></button>
		</div>
		<p class="gtfs-visually-hidden" role="status" data-gtfs-stop-status></p>
		<div class="gtfs-stop-search__suggestions" data-gtfs-stop-results hidden></div>
	</form>

	<?php echo $args['results']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in stop-results.php. ?>
</div>
