<?php
/**
 * Pages: voter guide, about, join, and any other page.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

BBN_Layout::open();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'bbn-article' ); ?>>
		<header class="bbn-article__head">
			<div class="bbn-wrap bbn-wrap--text">
				<?php
				$bbn_parent = wp_get_post_parent_id( get_the_ID() );
				if ( $bbn_parent ) :
					?>
					<p class="bbn-eyebrow"><a href="<?php echo esc_url( get_permalink( $bbn_parent ) ); ?>"><?php echo esc_html( get_the_title( $bbn_parent ) ); ?></a></p>
				<?php endif; ?>
				<h1 class="bbn-article__title"><?php the_title(); ?></h1>
			</div>
		</header>
		<div class="bbn-wrap bbn-wrap--text bbn-prose">
			<?php the_content(); ?>
			<?php wp_link_pages(); ?>
		</div>
	</article>
	<?php
endwhile;
BBN_Layout::close();
