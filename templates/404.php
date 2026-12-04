<?php
/**
 * Page not found.
 *
 * @package BBN_Site
 */

defined( 'ABSPATH' ) || exit;

BBN_Layout::open();
?>
<section class="bbn-article">
	<div class="bbn-wrap bbn-wrap--text bbn-prose">
		<h1 class="bbn-article__title"><?php esc_html_e( 'We couldn’t find that page', 'bbn-site' ); ?></h1>
		<p><?php esc_html_e( 'It may have moved. Try the homepage or the voter guide.', 'bbn-site' ); ?></p>
		<p class="bbn-actions">
			<a class="bbn-btn bbn-btn--solid" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the homepage', 'bbn-site' ); ?></a>
		</p>
		<?php get_search_form(); ?>
	</div>
</section>
<?php
BBN_Layout::close();
