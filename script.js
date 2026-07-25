// MedHelp - Online Medicine Donation Platform JavaScript

// DOM Elements
const medicineDonationForm = document.getElementById('medicineDonationForm');
const medicinePhotoInput = document.getElementById('medicinePhoto');
const photoPreview = document.getElementById('photoPreview');
const donationsGrid = document.getElementById('donationsGrid');

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    loadDonations();
    setupEventListeners();
    setMinExpiryDate();
});

// Set up event listeners
function setupEventListeners() {
    // Form submission
    if (medicineDonationForm) {
        medicineDonationForm.addEventListener('submit', handleFormSubmit);
    }
    
    // Image preview
    if (medicinePhotoInput) {
        medicinePhotoInput.addEventListener('change', handleImagePreview);
    }
    
    // Smooth scrolling for navigation links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Set minimum expiry date to today
function setMinExpiryDate() {
    const expiryDateInput = document.getElementById('expiryDate');
    if (expiryDateInput) {
        const today = new Date().toISOString().split('T')[0];
        expiryDateInput.setAttribute('min', today);
    }
}

// Handle image preview
function handleImagePreview(event) {
    const file = event.target.files[0];
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            photoPreview.innerHTML = `
                <img src="${e.target.result}" alt="Medicine Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px; margin-top: 10px;">
            `;
        };
        
        reader.readAsDataURL(file);
    } else {
        photoPreview.innerHTML = '';
        showMessage('Please select a valid image file.', 'error');
    }
}

// Handle form submission
function handleFormSubmit(event) {
    event.preventDefault();
    
    // Validate form
    if (!validateForm()) {
        return;
    }
    
    // Create FormData object
    const formData = new FormData(medicineDonationForm);
    
    // Show loading state
    const submitButton = medicineDonationForm.querySelector('.submit-button');
    const originalText = submitButton.textContent;
    submitButton.textContent = 'Submitting...';
    submitButton.disabled = true;
    
    // Send AJAX request
    fetch('submit_donation.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage('Thank you for your donation! Your medicine donation has been submitted successfully.', 'success');
            medicineDonationForm.reset();
            photoPreview.innerHTML = '';
            loadDonations(); // Reload donations list
        } else {
            showMessage(data.message || 'An error occurred while submitting your donation. Please try again.', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('An error occurred while submitting your donation. Please try again.', 'error');
    })
    .finally(() => {
        submitButton.textContent = originalText;
        submitButton.disabled = false;
    });
}

// Validate form data
function validateForm() {
    const requiredFields = [
        'donorName', 'donorEmail', 'donorPhone', 'medicineName', 
        'medicineType', 'quantity', 'expiryDate', 'medicinePhoto', 'pickupAddress'
    ];
    
    for (let field of requiredFields) {
        const element = document.getElementById(field);
        if (!element || !element.value.trim()) {
            showMessage(`Please fill in all required fields.`, 'error');
            element.focus();
            return false;
        }
    }
    
    // Validate email
    const email = document.getElementById('donorEmail').value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showMessage('Please enter a valid email address.', 'error');
        document.getElementById('donorEmail').focus();
        return false;
    }
    
    // Validate phone number (basic validation)
    const phone = document.getElementById('donorPhone').value;
    const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
    if (!phoneRegex.test(phone.replace(/[\s\-\(\)]/g, ''))) {
        showMessage('Please enter a valid phone number.', 'error');
        document.getElementById('donorPhone').focus();
        return false;
    }
    
    // Validate quantity
    const quantity = document.getElementById('quantity').value;
    if (quantity <= 0 || quantity > 1000) {
        showMessage('Please enter a valid quantity (1-1000).', 'error');
        document.getElementById('quantity').focus();
        return false;
    }
    
    // Validate expiry date
    const expiryDate = new Date(document.getElementById('expiryDate').value);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    if (expiryDate <= today) {
        showMessage('Medicine expiry date must be in the future.', 'error');
        document.getElementById('expiryDate').focus();
        return false;
    }
    
    // Validate image file
    const photoInput = document.getElementById('medicinePhoto');
    if (photoInput.files.length > 0) {
        const file = photoInput.files[0];
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        const maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!validTypes.includes(file.type)) {
            showMessage('Please select a valid image file (JPEG, PNG, or GIF).', 'error');
            return false;
        }
        
        if (file.size > maxSize) {
            showMessage('Image file size must be less than 5MB.', 'error');
            return false;
        }
    }
    
    return true;
}

// Load donations from server
function loadDonations() {
    if (!donationsGrid) return;
    
    donationsGrid.innerHTML = '<div class="loading">Loading donations...</div>';
    
    fetch('get_donations.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.donations) {
                displayDonations(data.donations);
            } else {
                donationsGrid.innerHTML = '<p>No donations found.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading donations:', error);
            donationsGrid.innerHTML = '<p>Error loading donations. Please refresh the page.</p>';
        });
}

// Display donations in the grid
function displayDonations(donations) {
    if (!donationsGrid) return;
    
    if (!donations || donations.length === 0) {
        donationsGrid.innerHTML = '<p>No donations available at the moment.</p>';
        return;
    }
    
    donationsGrid.innerHTML = '';
    
    donations.forEach(donation => {
        const donationCard = createDonationCard(donation);
        donationsGrid.appendChild(donationCard);
    });
}

// Create donation card element
function createDonationCard(donation) {
    const card = document.createElement('div');
    card.className = 'donation-card';
    
    const statusClass = `status-${donation.status}`;
    const statusText = donation.status.charAt(0).toUpperCase() + donation.status.slice(1);
    
    card.innerHTML = `
        ${donation.photo_path ? `<img src="${donation.photo_path}" alt="${donation.medicine_name}">` : '<div style="height: 200px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; color: #666;">No Image</div>'}
        <h3>${donation.medicine_name}</h3>
        <p><strong>Type:</strong> ${donation.medicine_type}</p>
        <p><strong>Quantity:</strong> ${donation.quantity}</p>
        <p><strong>Expiry:</strong> ${formatDate(donation.expiry_date)}</p>
        <p><strong>Donor:</strong> ${donation.donor_name}</p>
        <p><strong>Date:</strong> ${formatDate(donation.created_at)}</p>
        <span class="status-badge ${statusClass}">${statusText}</span>
    `;
    
    return card;
}

// Utility function to format dates
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Show message to user
function showMessage(message, type) {
    // Remove existing messages
    const existingMessages = document.querySelectorAll('.success-message, .error-message');
    existingMessages.forEach(msg => msg.remove());
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = type === 'success' ? 'success-message' : 'error-message';
    messageDiv.textContent = message;
    
    // Insert after the form or at the top of the page
    const form = document.querySelector('.donation-form');
    if (form) {
        form.parentNode.insertBefore(messageDiv, form);
    } else {
        document.body.insertBefore(messageDiv, document.body.firstChild);
    }
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.parentNode.removeChild(messageDiv);
        }
    }, 5000);
    
    // Scroll to message
    messageDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// Smooth scroll to section
function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (section) {
        section.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// Handle page visibility change to reload donations when user returns
 document.addEventListener('visibilitychange', function() {
    if (!document.hidden) {
        loadDonations();
    }
});