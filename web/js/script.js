let cartCount = 0;
let cartTotal = 0;

function addToCart(price) {
  cartCount++;
  cartTotal += Number(price || 0);

  const countEl = document.getElementById("cartCount");
  if (countEl) {
    countEl.innerText = cartCount;
  }

  const totalEl = document.getElementById("cartTotal");
  if (totalEl) {
    totalEl.innerText = cartTotal.toFixed(2);
  }

  alert("Product added to cart!");
}
