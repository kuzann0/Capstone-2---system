// Profile management functionality
document.addEventListener("DOMContentLoaded", function () {
  const profileForm = document.getElementById("profileForm");
  const passwordForm = document.getElementById("passwordForm");
  const profilePictureInput = document.getElementById("profilePicture");

  // Handle profile picture change
  profilePictureInput.addEventListener("change", function (e) {
    if (e.target.files && e.target.files[0]) {
      const formData = new FormData();
      formData.append("profile_picture", e.target.files[0]);

      fetch("api/update_profile_picture.php", {
        method: "POST",
        body: formData,
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            showToast("Profile picture updated successfully!", "success");
            // Update the profile picture display
            document.querySelector(".profile-picture img").src =
              "uploads/profile/" + data.filename;
          } else {
            showToast(
              data.message || "Error updating profile picture",
              "error"
            );
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          showToast("Error updating profile picture", "error");
        });
    }
  });

  // Handle profile form submission
  profileForm.addEventListener("submit", function (e) {
    e.preventDefault();

    // Validate input
    const email = document.getElementById("email").value;
    const phone = document.getElementById("phone").value;

    if (!isValidEmail(email)) {
      showToast("Please enter a valid email address", "error");
      return;
    }

    if (phone && !isValidPhone(phone)) {
      showToast("Please enter a valid phone number", "error");
      return;
    }

    // Collect form data
    const formData = new FormData(profileForm);

    // Send update request
    fetch("api/update_profile.php", {
      method: "POST",
      body: formData,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          showToast("Profile updated successfully!", "success");
        } else {
          showToast(data.message || "Error updating profile", "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showToast("Error updating profile", "error");
      });
  });

  // Handle password form submission
  passwordForm.addEventListener("submit", function (e) {
    e.preventDefault();

    const newPassword = document.getElementById("newPassword").value;
    const confirmPassword = document.getElementById("confirmPassword").value;

    if (!isValidPassword(newPassword)) {
      showToast(
        "Password must be at least 8 characters with numbers and letters",
        "error"
      );
      return;
    }

    if (newPassword !== confirmPassword) {
      showToast("Passwords do not match", "error");
      return;
    }

    // Collect form data
    const formData = new FormData(passwordForm);

    // Send update request
    fetch("api/update_password.php", {
      method: "POST",
      body: formData,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          showToast("Password updated successfully!", "success");
          passwordForm.reset();
        } else {
          showToast(data.message || "Error updating password", "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showToast("Error updating password", "error");
      });
  });

  // Handle password strength indicator
  const newPasswordInput = document.getElementById("newPassword");
  const strengthIndicator = document.querySelector(".password-strength");

  newPasswordInput.addEventListener("input", function () {
    const strength = getPasswordStrength(this.value);
    updateStrengthIndicator(strength);
  });
});

// Utility functions
function isValidEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function isValidPhone(phone) {
  return /^[0-9+\-\s()]*$/.test(phone);
}

function isValidPassword(password) {
  return (
    password.length >= 8 &&
    /[A-Z]/.test(password) &&
    /[a-z]/.test(password) &&
    /[0-9]/.test(password)
  );
}

function getPasswordStrength(password) {
  let strength = 0;

  if (password.length >= 8) strength++;
  if (/[A-Z]/.test(password)) strength++;
  if (/[a-z]/.test(password)) strength++;
  if (/[0-9]/.test(password)) strength++;
  if (/[^A-Za-z0-9]/.test(password)) strength++;

  return strength;
}

function updateStrengthIndicator(strength) {
  const strengthIndicator = document.querySelector(".password-strength");
  const colors = ["#ff4444", "#ffbb33", "#00C851", "#33b5e5", "#2BBBAD"];
  const widths = ["20%", "40%", "60%", "80%", "100%"];

  strengthIndicator.style.width = widths[strength - 1] || "0%";
  strengthIndicator.style.backgroundColor = colors[strength - 1] || "#ddd";
}

function showToast(message, type = "success") {
  const toast = document.getElementById("toast");
  toast.textContent = message;
  toast.className = "toast " + type + " show";

  setTimeout(() => {
    toast.className = toast.className.replace("show", "");
  }, 3000);
}

function confirmDeleteAccount() {
  if (
    confirm(
      "Are you sure you want to delete your account? This action cannot be undone."
    )
  ) {
    fetch("api/delete_account.php", {
      method: "POST",
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          window.location.href = "logout.php";
        } else {
          showToast(data.message || "Error deleting account", "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showToast("Error deleting account", "error");
      });
  }
}
