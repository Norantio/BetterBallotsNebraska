<?php
/**
 * News listing: all posts, a topic (category), a tag, or search results.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

$bbn_term  = ( is_category() || is_tag() ) ? get_queried_object() : null;
$bbn_title = __( 'Stay informed', 'bbn-site' );
if ( $bbn_term ) {
	$bbn_title = $bbn_term->name;
} elseif ( is_search() ) {
	/* translators: %s: search words */
	$bbn_title = sprintf( __( 'Results for “%s”', 'bbn-site' ), get_search_query() );
} elseif ( is_archive() && ! is_home() ) {
	$bbn_title = wp_strip_all_tags( get_the_archive_title() );
}

BBN_Layout::open();
?>
<section class="bbn-news bbn-news--archive">
	<div class="bbn-wrap">
		<div class="bbn-sechead">
			<div>
				<p class="bbn-eyebrow bbn-eyebrow--red"><?php esc_html_e( 'News & updates', 'bbn-site' ); ?></p>
				<h1 class="bbn-h2"><?php echo esc_html( $bbn_title ); ?></h1>
				<?php if ( $bbn_term && $bbn_term->description ) : ?>
					<p class="bbn-sechead__intro"><?php echo esc_html( $bbn_term->description ); ?></p>
				<?php endif; ?>
			</div>
			<?php echo BBN_Layout::topic_chips( ( $bbn_term && is_category() ) ? (int) $bbn_term->term_id : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php if ( have_posts() ) : ?>
			<div class="bbn-grid3 bbn-postgrid">
				<?php
				while ( have_posts() ) :
					the_post();
					echo BBN_Layout::post_row( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				endwhile;
				?>
			</div>
			<nav class="bbn-pager" aria-label="<?php esc_attr_e( 'More posts', 'bbn-site' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'prev_text' => '← ' . __( 'Newer', 'bbn-site' ),
							'next_text' => __( 'Older', 'bbn-site' ) . ' →',
						)
					)
				);
				?>
			</nav>
		<?php else : ?>
			<p class="bbn-empty"><?php esc_html_e( 'Nothing here yet.', 'bbn-site' ); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php
BBN_Layout::close();
