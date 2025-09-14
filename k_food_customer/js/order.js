document.addEventListener("DOMContentLoaded", function () {
  // Get modal elements
  const modal = document.getElementById("orderModal");
  const closeBtn = document.getElementsByClassName("close")[0];
  const orderForm = document.getElementById("orderForm");

  // Product prices mapping
  const productPrices = {
    1: 170.0, // Pastil
    2: 250.0, // Sushi
    3: 300.0, // Lasagna
  };

  const productNames = {
    1: "Pastil",
    2: "Sushi",
    3: "Lasagna",
  };

  // Add click event to all order buttons
  document.querySelectorAll(".order-btn").forEach((button) => {
    button.addEventListener("click", function () {
      const productId = this.getAttribute("data-product-id");
      const productName = productNames[productId];
      const price = productPrices[productId];
      openOrderModal(productName, price);
    });
  });

  // Set minimum date for delivery date picker (tomorrow)
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  document.getElementById("deliveryDate").min = tomorrow
    .toISOString()
    .split("T")[0];

  // Store the current product price
  let currentProductPrice = 0;

  // Function to open modal
  window.openOrderModal = function (productName, price) {
    modal.style.display = "block";
    document.getElementById("product").value = productName;
    currentProductPrice = price;
    updateTotal(price);
  };

  // Form validation
  orderForm.addEventListener("submit", async function (e) {
    e.preventDefault();

    // Validate required fields
    const requiredFields = {
      customerName: "Customer Name",
      email: "Email",
      phone: "Phone",
      address: "Delivery Address",
      quantity: "Quantity",
    };

    for (const [field, label] of Object.entries(requiredFields)) {
      const input = document.getElementById(field);
      if (!input.value.trim()) {
        alert(`${label} is required`);
        input.focus();
        return;
      }
    }

    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(document.getElementById("email").value)) {
      alert("Please enter a valid email address");
      document.getElementById("email").focus();
      return;
    }

    // Validate phone format (basic validation)
    const phoneRegex = /^[0-9+\-\s()]*$/;
    if (!phoneRegex.test(document.getElementById("phone").value)) {
      alert("Please enter a valid phone number");
      document.getElementById("phone").focus();
      return;
    }

    // Check if logged in first
    try {
      const loginCheckResponse = await fetch("api/check_session.php");
      const loginStatus = await loginCheckResponse.json();

      if (!loginStatus.loggedIn) {
        alert("Please login to place an order");
        window.location.href = "login.php";
        return;
      }
    } catch (error) {
      console.error("Error checking login status:", error);
      alert("Error checking login status. Please try again.");
      return;
    }

    // Gather form data
    const formData = {
      customerName: document.getElementById("customerName").value,
      email: document.getElementById("email").value,
      phone: document.getElementById("phone").value,
      address: document.getElementById("address").value,
      deliveryInstructions:
        document.getElementById("deliveryInstructions")?.value || "",
      paymentMethod:
        document.querySelector('input[name="paymentMethod"]:checked')?.value ||
        "cash",
      cartItems: [
        {
          name: document.getElementById("product").value,
          quantity: parseInt(document.getElementById("quantity").value),
          price: currentProductPrice,
        },
      ],
      totalAmount: parseFloat(
        document.getElementById("totalPrice").value.replace("₱", "")
      ),
    };

    try {
      const response = await fetch("process_order.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(formData),
      });

      const result = await response.json();

      if (result.success) {
        alert(
          "Order placed successfully!\nOrder Number: " + result.orderNumber
        );
        modal.style.display = "none";
        orderForm.reset();
      } else {
        alert("Error placing order: " + result.message);
      }
    } catch (error) {
      console.error("Error:", error);
      alert("Error placing order. Please try again later.");
    }
  });

  // Close modal when clicking (x)
  closeBtn.onclick = function () {
    modal.style.display = "none";
  };

  // Close modal when clicking outside
  window.onclick = function (event) {
    if (event.target == modal) {
      modal.style.display = "none";
    }
  };

  // Update total price when quantity changes
  document.getElementById("quantity").addEventListener("change", function () {
    updateTotal(currentProductPrice);
  });

  function updateTotal(unitPrice) {
    const quantity = document.getElementById("quantity").value;
    const total = (unitPrice * quantity).toFixed(2);
    document.getElementById("totalPrice").value = "₱" + total;
  }

  // Handle form submission
  orderForm.addEventListener("submit", function (e) {
    e.preventDefault();

    if (!isLoggedIn()) {
      showLoginPrompt();
      return;
    }

    const formData = new FormData(orderForm);
    const orderData = {
      customerName: formData.get("customerName"),
      email: formData.get("email"),
      phone: formData.get("phone"),
      address: formData.get("address"),
      product: formData.get("product"),
      quantity: parseInt(formData.get("quantity")),
      totalPrice: formData.get("totalPrice"),
      deliveryDate: formData.get("deliveryDate"),
      order_date: new Date().toISOString().slice(0, 19).replace("T", " "),
    };

    // Send order to server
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
          showNotification("Order placed successfully!");
          modal.style.display = "none";
          orderForm.reset();
        } else {
          showNotification(data.message || "Error placing order", "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showNotification("Error placing order", "error");
      });
  });
});
