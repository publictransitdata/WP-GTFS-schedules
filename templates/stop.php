<?php
/**
 * The page of one stop: its next departures and the lines that call there, each linking to the
 * line's timetable at this stop.
 *
 * Copy to your-theme/ptd-gtfs-schedules/stop.php to customise.
 *
 * @var array $args {
 *     @type object                               $stop               Row from the stops table.
 *     @type string                               $departures         Escaped HTML of departures.php, with the stop's name.
 *     @type \PtdGtfsSchedules\Network\StopLine[] $lines
 *     @type callable                             $line_url           StopLine => address; empty without a line page.
 *     @type string                               $wrapper_attributes Escaped HTML attributes.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo $args['wrapper_attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes() or Renderer. ?>>
	<?php echo $args['departures']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in departures.php. ?>

	<?php if ( $args['lines'] ) : ?>
		<section class="gtfs-stop__lines">
			<h3><?php esc_html_e( 'Timetables from this stop', 'ptd-gtfs-schedules' ); ?></h3>
			<ul class="gtfs-stop__list">
				<?php foreach ( $args['lines'] as $stop_line ) : ?>
					<?php
					$url         = $args['line_url']( $stop_line );
					$destination = '' !== $stop_line->headsign ? $stop_line->headsign : implode( ' – ', $stop_line->line->destinations );
					$element     = '' !== $url ? 'a' : 'span';
					?>
					<li>
						<<?php echo tag_escape( $element ); ?> class="gtfs-stop__line"<?php echo '' !== $url ? ' href="' . esc_url( $url ) . '"' : ''; ?>>
							<span class="gtfs-route" style="<?php echo esc_attr( $stop_line->line->badge->inline_style() ); ?>"><?php echo esc_html( $stop_line->line->name() ); ?></span>
							<span>
								<span class="gtfs-stop__destination"><?php echo esc_html( $destination ); ?></span>
								<?php if ( $stop_line->ends_here ) : ?>
									<span class="gtfs-stop__note"><?php esc_html_e( 'ends at this stop', 'ptd-gtfs-schedules' ); ?></span>
								<?php elseif ( ! $stop_line->can_board ) : ?>
									<span class="gtfs-stop__note"><?php esc_html_e( 'getting off only', 'ptd-gtfs-schedules' ); ?></span>
								<?php endif; ?>
							</span>
						</<?php echo tag_escape( $element ); ?>>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</div>
