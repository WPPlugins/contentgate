<?php
defined( 'ABSPATH' ) || exit;

// Set default values if not provided
$contentgate_restriction_message = isset( $message ) ? $message : '';
?>
<div class="contentgate-access-card">
	<?php echo wp_kses_post( $contentgate_restriction_message ); ?>
</div>
