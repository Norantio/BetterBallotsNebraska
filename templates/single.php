<?php
/**
 * A single news post.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

BBN_Layout::open();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'bbn-article bbn-article--post' ); ?>>
		<header class="bbn-article__head">
			<div class="bbn-wrap bbn-wrap--text">
				<p class="bbn-eyebrow"><a href="<?php echo esc_url( BBN_Layout::news_url() ); ?>">← <?php esc_html_e( 'All news', 'bbn-site' ); ?></a></p>
				<div class="bbn-meta"><?php echo BBN_Layout::topic_tag( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></div>
				<h1 class="bbn-article__title"><?php the_title(); ?></h1>
			</div>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="bbn-wrap bbn-wrap--wide bbn-article__image"><?php the_post_thumbnail( 'large' ); ?></figure>
		<?php endif; ?>
		<div class="bbn-wrap bbn-wrap--text bbn-prose">
			<?php the_content(); ?>
			<?php wp_link_pages(); ?>
		</div>
	</article>
	<?php
	$bbn_more = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ), 'post_status' => 'publish', 'ignore_sticky_posts' => true ) );
	if ( $bbn_more ) :
		?>
		<section class="bbn-more">
			<div class="bbn-wrap">
				<h2 class="bbn-h3"><?php esc_html_e( 'Keep reading', 'bbn-site' ); ?></h2>
				<div class="bbn-grid3">
					<?php
					foreach ( $bbn_more as $bbn_p ) {
						echo BBN_Layout::post_row( $bbn_p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			</div>
		</section>
		<?php
	endif;
endwhile;
BBN_Layout::close();
