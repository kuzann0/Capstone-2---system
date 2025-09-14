// User Roles Management JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Load initial data
    loadUsersByRole();

    // Set up event listeners
    setupEventListeners();
});

function setupEventListeners() {
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            closeModal();
        }
    };

    // Password strength validation
    document.getElementById('password').addEventListener('input', checkPasswordStrength);
}

function loadUsersByRole() {
    const roles = [2, 3, 4]; // Admin, Crew, Customer
    
    roles.forEach(roleId => {
        fetch(`api/get_users_by_role.php?role_id=${roleId}`)
            .then(response => response.json())
            .then(data => {
                displayUsers(roleId, data);
            })
            .catch(error => console.error('Error loading users:', error));
    });
}

function displayUsers(roleId, users) {
    const containerId = getRoleContainerId(roleId);
    const container = document.getElementById(containerId);
    
    if (!container) return;

    container.innerHTML = users.map(user => `
        <div class="user-card">
            <div class="user-info">
                <h3>${user.username}</h3>
                <p>${user.email}</p>
            </div>
            <div class="user-actions">
                <button onclick="editUser(${user.id})" class="btn-edit">
                    <i class="fas fa-edit"></i>
                </button>
                <button onclick="deleteUser(${user.id})" class="btn-delete">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
}

function getRoleContainerId(roleId) {
    switch (roleId) {
        case 2: return 'adminCards';
        case 3: return 'crewCards';
        case 4: return 'customerCards';
        default: return '';
    }
}

// Crew Account Management
function showCrewAccountForm() {
    const modal = document.getElementById('crewAccountModal');
    modal.style.display = 'block';
    
    // Reset form
    document.getElementById('crewAccountForm').reset();
    document.querySelector('.form-message').style.display = 'none';
    document.querySelector('.password-strength-meter').className = 'password-strength-meter';
}

function closeCrewModal() {
    const modal = document.getElementById('crewAccountModal');
    modal.style.display = 'none';
}

function checkPasswordStrength(password) {
    let strength = 0;
    
    // Length check
    if (password.length >= 8) strength++;
    
    // Uppercase check
    if (/[A-Z]/.test(password)) strength++;
    
    // Lowercase check
    if (/[a-z]/.test(password)) strength++;
    
    // Number check
    if (/[0-9]/.test(password)) strength++;
    
    // Special character check
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    return strength;
}

document.getElementById('crewPassword').addEventListener('input', function(e) {
    const strength = checkPasswordStrength(this.value);
    const meter = document.querySelector('.password-strength-meter');
    
    meter.className = 'password-strength-meter';
    if (strength >= 4) meter.classList.add('strong');
    else if (strength >= 3) meter.classList.add('medium');
    else if (strength >= 1) meter.classList.add('weak');
});

function showFormMessage(message, type = 'error') {
    const messageDiv = document.querySelector('.form-message');
    messageDiv.textContent = message;
    messageDiv.className = `form-message ${type}`;
    messageDiv.style.display = 'block';
}

async function submitCrewAccount(event) {
    event.preventDefault();
    
    // Get form values
    const form = document.getElementById('crewAccountForm');
    const formData = new FormData(form);
    
    // Get password confirmation for validation
    const password = document.getElementById('crewPassword').value;
    const confirmPassword = document.getElementById('crewConfirmPassword').value;
    
    // Validate passwords match
    if (password !== confirmPassword) {
        showFormMessage('Passwords do not match');
        return false;
    }
    
    // Validate password strength
    if (checkPasswordStrength(password) < 3) {
        showFormMessage('Password is not strong enough');
        return false;
    }
    
    try {
        const response = await fetch('api/create_crew_account.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showFormMessage(data.message, 'success');
            setTimeout(() => {
                closeCrewModal();
                loadUsersByRole(); // Refresh the user list
            }, 1500);
        } else {
            showFormMessage(data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        showFormMessage('An error occurred while creating the account');
    }
    
    return false;
}

function showCreateForm(roleId) {
    const modal = document.getElementById('createAccountModal');
    const roleInput = document.getElementById('roleId');
    const modalTitle = document.getElementById('modalTitle');
    const additionalFields = document.getElementById('additionalFields');
    
    roleInput.value = roleId;
    modalTitle.textContent = `Create ${getRoleName(roleId)} Account`;
    
    // Add role-specific fields
    additionalFields.innerHTML = getAdditionalFields(roleId);
    
    modal.style.display = 'block';
}

function getRoleName(roleId) {
    switch (roleId) {
        case 2: return 'Admin';
        case 3: return 'Crew';
        case 4: return 'Customer';
        default: return 'User';
    }
}

function getAdditionalFields(roleId) {
    switch (roleId) {
        case 2:
            return `
                <div class="form-group">
                    <label for="adminPermissions">Admin Permissions</label>
                    <select id="adminPermissions" name="permissions[]" multiple required>
                        <option value="manage_users">Manage Users</option>
                        <option value="manage_inventory">Manage Inventory</option>
                        <option value="manage_orders">Manage Orders</option>
                    </select>
                </div>
            `;
        case 3:
            return `
                <div class="form-group">
                    <label for="shift">Shift Schedule</label>
                    <select id="shift" name="shift" required>
                        <option value="morning">Morning</option>
                        <option value="afternoon">Afternoon</option>
                        <option value="evening">Evening</option>
                    </select>
                </div>
            `;
        case 4:
            return `
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <label for="address">Delivery Address</label>
                    <textarea id="address" name="address" required></textarea>
                </div>
            `;
        default:
            return '';
    }
}

function closeModal() {
    const modal = document.getElementById('createAccountModal');
    modal.style.display = 'none';
    document.getElementById('createAccountForm').reset();
}

function createAccount() {
    const form = document.getElementById('createAccountForm');
    const formData = new FormData(form);

    // Validate form
    if (!validateForm(formData)) return;

    // Send to server
    fetch('api/create_user.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Account created successfully', 'success');
            closeModal();
            loadUsersByRole();
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error creating account:', error);
        showNotification('Failed to create account', 'error');
    });
}

function validateForm(formData) {
    const password = formData.get('password');
    const confirmPassword = formData.get('confirmPassword');
    
    if (password !== confirmPassword) {
        showNotification('Passwords do not match', 'error');
        return false;
    }
    
    if (password.length < 8) {
        showNotification('Password must be at least 8 characters long', 'error');
        return false;
    }
    
    return true;
}

function checkPasswordStrength(event) {
    const password = event.target.value;
    const strengthBar = document.querySelector('.password-strength');
    
    // Calculate strength
    let strength = 0;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    // Update strength bar
    const colors = ['#ff4b2b', '#ffa500', '#00c853'];
    strengthBar.style.width = `${(strength / 4) * 100}%`;
    strengthBar.style.backgroundColor = colors[strength - 1] || '#eee';
}

function showNotification(message, type) {
    // Implementation of notification system
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Edit and Delete functions
function editUser(userId) {
    // Implement edit functionality
}

function deleteUser(userId) {
    if (confirm('Are you sure you want to delete this user?')) {
        fetch(`api/delete_user.php?id=${userId}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('User deleted successfully', 'success');
                loadUsersByRole();
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error deleting user:', error);
            showNotification('Failed to delete user', 'error');
        });
    }
}
