<?php
/**
 * Checkout Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-checkout.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}?>
<div class="checkout-wrapper">

<?php

// The coupon form sits in the order summary, and payment has its own section.
remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );

// The billing and shipping fields are printed below instead of by WooCommerce's own templates.
remove_action( 'woocommerce_checkout_billing', array( $checkout, 'checkout_form_billing' ) );
remove_action( 'woocommerce_checkout_shipping', array( $checkout, 'checkout_form_shipping' ) );

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	echo '</div>';
	return;
}

$order_fields = $checkout->get_checkout_fields( 'order' );
$fields  = $checkout->get_checkout_fields( 'billing' );
$contact = array_filter( array( 'billing_email' => $fields['billing_email'] ?? null, 'billing_phone' => $fields['billing_phone'] ?? null ) );
$address = array_diff_key( $fields, $contact );

?>

<div class="ff-checkout">

	<form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" novalidate="novalidate" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>">

		<h1>Checkout</h1>

		<?php if ( $checkout->get_checkout_fields() ) : ?>

			<?php // Stripe prints Apple Pay / Google Pay here. The divider only shows once a button does. ?>
			<div class="ff-express">
				<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
				<p class="ff-express__divider"><span>or enter your details</span></p>
			</div>

			<div id="customer_details">
				<div class="woocommerce-billing-fields">

					<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

					<?php if ( $contact ) : ?>
						<section class="ff-section">
							<h2>Contact</h2>
							<div class="ff-fields ff-fields--contact">
								<?php
								foreach ( $contact as $key => $field ) {
									woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
								}
								?>
							</div>
						</section>
					<?php endif; ?>

					<section class="ff-section">
						<h2>Billing address</h2>
						<div class="ff-fields woocommerce-billing-fields__field-wrapper">
							<?php
							foreach ( $address as $key => $field ) {
								woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
							}
							?>
						</div>
					</section>

					<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
				</div>

				<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
					<div class="woocommerce-account-fields">
						<?php if ( ! $checkout->is_registration_required() ) : ?>

							<p class="form-row form-row-wide create-account">
								<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
									<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?> type="checkbox" name="createaccount" value="1" /> <span><?php esc_html_e( 'Create an account?', 'woocommerce' ); ?></span>
								</label>
							</p>

						<?php endif; ?>

						<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>

						<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>

							<div class="create-account">
								<?php foreach ( $checkout->get_checkout_fields( 'account' ) as $key => $field ) : ?>
									<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
								<?php endforeach; ?>
								<div class="clear"></div>
							</div>

						<?php endif; ?>

						<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
					</div>
				<?php endif; ?>

				<?php do_action( 'woocommerce_checkout_billing' ); ?>

				<div class="woocommerce-shipping-fields">
					<?php if ( true === WC()->cart->needs_shipping_address() ) : ?>

						<div id="ship-to-different-address">
							<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
								<input id="ship-to-different-address-checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" <?php checked( apply_filters( 'woocommerce_ship_to_different_address_checked', 'shipping' === get_option( 'woocommerce_ship_to_destination' ) ? 1 : 0 ), 1 ); ?> type="checkbox" name="ship_to_different_address" value="1" /> <span>Ship to a different address</span>
							</label>
						</div>

						<div class="shipping_address">

							<?php do_action( 'woocommerce_before_checkout_shipping_form', $checkout ); ?>

							<div class="ff-fields woocommerce-shipping-fields__field-wrapper">
								<?php
								foreach ( $checkout->get_checkout_fields( 'shipping' ) as $key => $field ) {
									woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
								}
								?>
							</div>

							<?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>

						</div>

					<?php endif; ?>
				</div>

				<?php do_action( 'woocommerce_checkout_shipping' ); ?>
			</div>

			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

		<?php endif; ?>

		<?php ff_checkout_shipping(); ?>

		<section class="ff-section ff-payment">
			<h2>Payment</h2>

			<?php do_action( 'woocommerce_before_order_notes', $checkout ); ?>

			<?php // WooCommerce replaces the payment block on every update, so the note stays outside it. CSS places it above the button. ?>
			<?php if ( $order_fields ) : ?>
				<div class="ff-note woocommerce-additional-fields">
					<button type="button" class="ff-link" aria-expanded="false" aria-controls="ff-note-fields">Add a note to your order</button>
					<div id="ff-note-fields" class="woocommerce-additional-fields__field-wrapper" hidden>
						<?php foreach ( $order_fields as $key => $field ) : ?>
							<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php do_action( 'woocommerce_after_order_notes', $checkout ); ?>

			<?php woocommerce_checkout_payment(); ?>
		</section>

	</form>

	<aside class="ff-summary" aria-label="<?php esc_attr_e( 'Your order', 'woocommerce' ); ?>">

		<button type="button" class="ff-summary__toggle" aria-expanded="false" aria-controls="ff-summary-body">
			<span class="ff-link">Show order</span>
			<?php ff_checkout_toggle_total(); ?>
		</button>

		<div class="ff-summary__body" id="ff-summary-body">

			<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

			<div class="ff-summary__head">
				<h2 id="order_review_heading"><?php esc_html_e( 'Your order', 'woocommerce' ); ?></h2>
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>">Edit</a>
			</div>

			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

			<div id="order_review" class="woocommerce-checkout-review-order">
				<?php do_action( 'woocommerce_checkout_order_review' ); ?>
			</div>

			<?php if ( wc_coupons_enabled() ) : ?>
				<div class="ff-coupon">
					<a href="#" role="button" class="showcoupon ff-link" aria-controls="woocommerce-checkout-form-coupon" aria-expanded="false">Add a coupon code</a>

					<form class="checkout_coupon woocommerce-form-coupon" method="post" style="display:none" id="woocommerce-checkout-form-coupon">
						<div class="ff-coupon__row">
							<div class="form-row">
								<label for="coupon_code"><?php esc_html_e( 'Coupon code', 'woocommerce' ); ?></label>
								<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" />
							</div>
							<button type="submit" class="ff-coupon__apply" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>">Apply</button>
						</div>
					</form>
				</div>
			<?php endif; ?>

			<?php ff_checkout_totals(); ?>

			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

			<?php ff_checkout_total_bar(); ?>

		</div>

	</aside>

</div>

<script>
	jQuery( function ( $ ) {
		// WooCommerce only styles dropdowns it can see, so style the shipping ones when that section opens
		$( '#ship-to-different-address-checkbox' ).on( 'change', function () {
			setTimeout( function () {
				$( document.body ).trigger( 'country_to_state_changed' );
			}, 0 );
		} );

		$( '.ff-note > button' ).on( 'click', function () {
			$( this ).hide();
			$( '#ff-note-fields' ).prop( 'hidden', false ).find( ':input' ).first().trigger( 'focus' );
		} );

		$( '.ff-summary__toggle' ).on( 'click', function () {
			var open = $( this ).attr( 'aria-expanded' ) !== 'true';
			$( this ).attr( 'aria-expanded', open ).find( '.ff-link' ).text( open ? 'Hide order' : 'Show order' );
		} );
	} );
</script>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
</div>
