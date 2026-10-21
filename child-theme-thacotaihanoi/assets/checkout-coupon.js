/* TTHN3.5 — dời form mã giảm giá xuống dưới dòng "Tổng" (link toggle bị CSS ẩn, form luôn hiện).
   WooCommerce in khối này TRƯỚC form.checkout; <form> không lồng được trong PHP nên dời bằng JS
   (chỉ đổi vị trí DOM, handler apply-coupon của WC bind kiểu delegate nên vẫn chạy).
   Chèn TRƯỚC `.woocommerce-checkout-payment` (fragment này không bị AJAX update_order_review ghi đè vị trí). */
( function () {
	var toggle = document.querySelector( '.woocommerce-form-coupon-toggle' );
	var form = document.querySelector( 'form.checkout_coupon' );
	var payment = document.querySelector( '#order_review .woocommerce-checkout-payment' );
	if ( ! toggle || ! form || ! payment ) {
		return;
	}
	var box = document.createElement( 'div' );
	box.className = 'tthn-coupon-box';
	box.appendChild( toggle );
	box.appendChild( form );
	payment.parentNode.insertBefore( box, payment );
} )();
