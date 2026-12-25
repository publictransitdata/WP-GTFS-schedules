<?php
/**
 * Stops found by name, each linking to its page.
 *
 * Copy to your-theme/ptd-gtfs-schedules/stop-results.php to customise.
 *
 * @var array $args {
 *     @type \PtdGtfsSchedules\Frontend\StopResults $results
 *     @type callable                               $stop_url Stop id => address of its page.
 * }
 */

defined( 'ABSPATH' ) || exit;

$results = $args['results'];
?>
<div class="gtfs-stop-results">
	<?php if ( $results->stops ) : ?>
		<ul class="gtfs-stop-results__list">
			<?php foreach ( $results->stops as $stop ) : ?>
				<?php $code = $results->code_to_tell_apart( $stop ); ?>
				<li>
					<a class="gtfs-stop-results__link" href="<?php echo esc_url( $args['stop_url']( $stop->stop_id ) ); ?>">
						<?php echo esc_html( $stop->stop_name ); ?>
						<?php if ( '' !== $code ) : ?>
							<span class="gtfs-stop-results__code"><?php echo esc_html( $code ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( ! $results->stops || $results->has_more ) : ?>
		<p class="gtfs-notice"><?php echo esc_html( $results->summary() ); ?></p>
	<?php endif; ?>
</div>
