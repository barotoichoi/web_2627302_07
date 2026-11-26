let cartCount = 3;
let cartTotal = 56.5;

function addToCart(price) {
  cartCount++;
  cartTotal += price;

  document.getElementById("cartCount").innerText = cartCount;

  document.getElementById("cartTotal").innerText = cartTotal.toFixed(2);

  alert("Product added to cart!");
}
