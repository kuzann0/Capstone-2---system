// Function to display order items
function displayOrderItems(items) {
  const orderItems = document.getElementById("orderItems");
  if (!items || items.length === 0) {
    orderItems.innerHTML = '<div class="empty-cart">Your cart is empty</div>';
    return;
  }

  let subtotal = 0;
  orderItems.innerHTML = items
    .map((item) => {
      const itemTotal = item.price * item.quantity;
      subtotal += itemTotal;
      return `
            <div class="order-item">
                <div class="order-item-details">
                    <h3 class="item-name">${item.name}</h3>
                    <p class="item-price">Price: ₱${item.price.toFixed(2)}</p>
                    <p class="item-quantity">Quantity: ${item.quantity}</p>
                </div>
                <div class="order-item-price">
                    <strong>₱${itemTotal.toFixed(2)}</strong>
                </div>
            </div>
        `;
    })
    .join("");

  // Update totals
  const deliveryFee = 50; // Fixed delivery fee
  const total = subtotal + deliveryFee;

  document.getElementById("subtotal").textContent = `₱${subtotal.toFixed(2)}`;
  document.getElementById("deliveryFee").textContent = `₱${deliveryFee.toFixed(
    2
  )}`;
  document.getElementById("totalAmount").textContent = `₱${total.toFixed(2)}`;
}

// Load cart items and initialize functionality when page loads
document.addEventListener("DOMContentLoaded", function () {
  // Check if cart exists and has items
  const savedCart = localStorage.getItem("cart");
  if (!savedCart) {
    alert("Your cart is empty!");
    window.location.href = "menu.php";
    return;
  }

  // Display cart items
  const cartItems = JSON.parse(savedCart);
  if (cartItems.length === 0) {
    alert("Your cart is empty!");
    window.location.href = "menu.php";
    return;
  }
  displayOrderItems(cartItems);

  // Initialize payment method selection
  document.querySelectorAll(".payment-method").forEach((method) => {
    method.addEventListener("click", function () {
      document
        .querySelectorAll(".payment-method")
        .forEach((m) => m.classList.remove("selected"));
      this.classList.add("selected");
      const gcashDetails = document.getElementById("gcash-details");
      if (this.dataset.method === "gcash") {
        gcashDetails.classList.add("active");
        document.getElementById("gcashReference").required = true;
      } else {
        gcashDetails.classList.remove("active");
        document.getElementById("gcashReference").required = false;
      }
    });
  });

  // Auto-fill user information if available
  if (typeof userData !== "undefined" && userData) {
    document.getElementById("fullName").value =
      userData.firstName + " " + userData.lastName;
    document.getElementById("email").value = userData.email;
    document.getElementById("phone").value = userData.phone || "";
    document.getElementById("address").value = userData.address || "";
  }
});

// Confirmation Modal Functions
function showConfirmationModal() {
  document.getElementById("confirmationModal").style.display = "block";
}

function hideConfirmationModal() {
  document.getElementById("confirmationModal").style.display = "none";
}

function returnToHome() {
  localStorage.removeItem("cart");
  window.location.href = "index.php";
}

// Close modal when clicking outside
window.onclick = function (event) {
  const modal = document.getElementById("confirmationModal");
  if (event.target === modal) {
    hideConfirmationModal();
  }
};

// Place Order Function
function placeOrder() {
  const form = document.getElementById("checkoutForm");
  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }

  const selectedPayment = document.querySelector(".payment-method.selected");
  if (!selectedPayment) {
    alert("Please select a payment method");
    return;
  }

  const paymentMethod = selectedPayment.dataset.method;
  if (paymentMethod === "gcash") {
    const reference = document.getElementById("gcashReference").value;
    if (!reference) {
      alert("Please enter GCash reference number");
      return;
    }
  }

  // Show loading state
  const orderButton = document.querySelector(".place-order-btn");
  const originalText = orderButton.textContent;
  orderButton.textContent = "Processing...";
  orderButton.disabled = true;

  // Prepare order data
  const orderData = {
    customerName: document.getElementById("fullName").value,
    email: document.getElementById("email").value,
    phone: document.getElementById("phone").value,
    address: document.getElementById("address").value,
    deliveryInstructions: document.getElementById("deliveryInstructions").value,
    paymentMethod: paymentMethod,
    gcashReference:
      paymentMethod === "gcash"
        ? document.getElementById("gcashReference").value
        : "",
    cartItems: JSON.parse(localStorage.getItem("cart")),
    subtotal: parseFloat(
      document.getElementById("subtotal").textContent.replace("₱", "")
    ),
    deliveryFee: parseFloat(
      document.getElementById("deliveryFee").textContent.replace("₱", "")
    ),
    totalAmount: parseFloat(
      document.getElementById("totalAmount").textContent.replace("₱", "")
    ),
  };

  // Submit order
  fetch("process_order.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(orderData),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        localStorage.removeItem("cart");
        window.location.href =
          "order_confirmation.php?order_id=" + data.orderId;
      } else {
        throw new Error(data.message || "Error placing order");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      alert("Error placing order: " + error.message);
      // Reset button state
      orderButton.textContent = originalText;
      orderButton.disabled = false;
    });
}
