
<?php
$cartPage = true;
?>

<div class="cart-page">
    <div class="cart-container">

        <!-- Breadcrumb -->
        <div class="cart-breadcrumb">
            <a href="index.php?page=products">CATALOG</a>
            <span>></span>
            <strong>SHOPPING BAG</strong>
            <span>></span>
            <span>FULFILLMENT</span>
        </div>

        <!-- Page heading -->
        <div class="cart-heading">
            <h1>Your Cart</h1>
            <span id="cartItemCount">0 Items</span>
        </div>

        <!-- Cart content -->
        <div class="cart-layout">

            <!-- Left: Cart items -->
            <section class="cart-items-card">
                <div class="cart-table-heading">
                    <span class="cart-product-heading">STATIONERY ITEM</span>
                    <span>UNIT PRICE</span>
                    <span>QUANTITY</span>
                    <span>SUBTOTAL</span>
                </div>

                <div id="cartItemsList"></div>

                <div class="cart-continue">
                    <a href="index.php?page=products">
                        <span>←</span> Continue Shopping
                    </a>
                </div>
            </section>

            <!-- Right: Order summary -->
            <aside class="cart-summary-card">
                <h2>Order Summary</h2>

                <div class="cart-summary-row">
                    <span>Subtotal</span>
                    <strong id="cartSubtotal">0.00</strong>
                </div>

                <div class="cart-summary-row">
                    <span>Shipping</span>
                    <span class="cart-shipping-note">Calculated at checkout</span>
                </div>

                <div class="cart-summary-divider"></div>

                <div class="cart-total-row">
                    <span>Estimated Total</span>
                    <strong id="cartTotal">0.00</strong>
                </div>

                <p class="cart-tax-note">
                    Taxes and shipping calculated at checkout.
                </p>

                <a href="index.php?page=checkout"
                   class="cart-checkout-btn"
                   id="cartCheckoutBtn">
                    Proceed to Checkout <span>→</span>
                </a>

                <div class="cart-payment-note">
                    Secure checkout
                </div>
            </aside>

        </div>
    </div>
</div>
