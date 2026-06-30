// Fix & Go - Frontend Controller Script

const API_BASE = '/api';

// ----------------------------------------------------
// Authentication Helpers
// ----------------------------------------------------
function getLoggedInUser() {
    const userStr = localStorage.getItem('fxg_user');
    if (!userStr) return null;
    try {
        return JSON.parse(userStr);
    } catch(e) {
        localStorage.removeItem('fxg_user');
        return null;
    }
}

function isLoggedIn() {
    return getLoggedInUser() !== null;
}

function getApiKey() {
    const user = getLoggedInUser();
    return user ? user.api_key : '';
}

function checkAuthentication(redirectIfMissing = true) {
    if (!isLoggedIn()) {
        if (redirectIfMissing) {
            window.location.href = 'login.html';
        }
        return false;
    }
    return true;
}

function logoutUser() {
    localStorage.removeItem('fxg_user');
    window.location.href = 'index.html';
}

// ----------------------------------------------------
// Navigation & Navbar UI Updater
// ----------------------------------------------------
function updateNavbarUI() {
    const navLinks = document.getElementById('navbar-links');
    if (!navLinks) return;

    const user = getLoggedInUser();
    let linksHtml = `
        <li class="nav-item"><a href="index.html">Home</a></li>
    `;

    if (user) {
        linksHtml += `
            <li class="nav-item"><a href="dashboard.html">My Dashboard</a></li>
            <li class="nav-item"><a href="book.html" class="btn btn-primary btn-sm" style="color:white; padding: 0.4rem 1rem;">Book Now</a></li>
            <li class="nav-item"><a href="#" onclick="logoutUser(); return false;" style="color:#fca5a5;">Logout</a></li>
        `;
    } else {
        linksHtml += `
            <li class="nav-item"><a href="login.html">Login</a></li>
            <li class="nav-item"><a href="register.html">Register</a></li>
            <li class="nav-item"><a href="../admin/login.php" style="border: 1px solid rgba(255,255,255,0.2); padding: 0.35rem 0.75rem; border-radius: 6px;">Admin Panel</a></li>
        `;
    }

    navLinks.innerHTML = linksHtml;

    // Highlight current page active link
    const currentPath = window.location.pathname;
    const pageName = currentPath.substring(currentPath.lastIndexOf('/') + 1);
    
    const items = navLinks.querySelectorAll('.nav-item');
    items.forEach(item => {
        const link = item.querySelector('a');
        if (link && link.getAttribute('href') === pageName) {
            item.classList.add('active');
        }
    });
}

// ----------------------------------------------------
// Service API Actions
// ----------------------------------------------------
async function fetchServices(search = '') {
    try {
        let url = `${API_BASE}/services.php`;
        if (search) {
            url += `?search=${encodeURIComponent(search)}`;
        }
        const res = await fetch(url);
        if (!res.ok) throw new Error('Failed to load services data.');
        const data = await res.json();
        return data.services || [];
    } catch (err) {
        console.error(err);
        return [];
    }
}

// ----------------------------------------------------
// Booking API Actions
// ----------------------------------------------------
async function createBooking(serviceId, date, time, address, notes) {
    if (!checkAuthentication()) return null;

    try {
        const res = await fetch(`${API_BASE}/bookings.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': getApiKey()
            },
            body: JSON.stringify({
                service_id: serviceId,
                booking_date: date,
                booking_time: time,
                address: address,
                notes: notes
            })
        });

        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Booking submission failed.');
        }
        return data;
    } catch (err) {
        alert(err.message);
        return null;
    }
}

async function fetchUserBookings() {
    if (!checkAuthentication()) return [];

    try {
        const res = await fetch(`${API_BASE}/bookings.php`, {
            method: 'GET',
            headers: {
                'X-API-KEY': getApiKey()
            }
        });

        if (!res.ok) {
            const data = await res.json();
            throw new Error(data.message || 'Failed to load bookings.');
        }
        const data = await res.json();
        return data.bookings || [];
    } catch (err) {
        console.error(err);
        return [];
    }
}

async function cancelBooking(bookingId) {
    if (!checkAuthentication()) return false;

    try {
        const res = await fetch(`${API_BASE}/bookings.php`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': getApiKey()
            },
            body: JSON.stringify({
                booking_id: bookingId,
                status: 'cancelled'
            })
        });

        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Failed to cancel booking.');
        }
        return true;
    } catch (err) {
        alert(err.message);
        return false;
    }
}

async function deleteBookingRecord(bookingId) {
    if (!checkAuthentication()) return false;

    try {
        const res = await fetch(`${API_BASE}/bookings.php`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': getApiKey()
            },
            body: JSON.stringify({
                booking_id: bookingId
            })
        });

        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Failed to delete record.');
        }
        return true;
    } catch (err) {
        alert(err.message);
        return false;
    }
}

// Automatically run navbar logic when document loads
document.addEventListener('DOMContentLoaded', () => {
    updateNavbarUI();
});
