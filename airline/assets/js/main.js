/**
 * AeroReserve - General Interactivity JavaScript & Dynamic Navigation Render
 */

document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Fetch Session Status and Render Dynamic Navigation
    fetch('session_check.php')
        .then(res => res.json())
        .then(data => {
            const navMenu = document.getElementById('navMenu');
            if (navMenu) {
                let menuHTML = `<li><a href="index.html" class="nav-link">Search Flights</a></li>`;
                
                if (data.is_admin) {
                    menuHTML += `
                        <li><a href="admin_dashboard.php" class="nav-link">Admin Dashboard</a></li>
                        <li><a href="admin_add_flight.php" class="nav-link">Add Flight</a></li>
                        <li style="color: #818cf8; font-weight: 600; font-size: 0.9rem; padding: 8px 12px; list-style: none;">Admin: ${data.username}</li>
                        <li><a href="logout.php" class="nav-btn">Logout</a></li>
                    `;
                } else if (data.logged_in) {
                    menuHTML += `
                        <li><a href="bookings.php" class="nav-link">My Bookings</a></li>
                        <li style="color: #818cf8; font-weight: 600; font-size: 0.9rem; padding: 8px 12px; list-style: none;">Hello, ${data.username}</li>
                        <li><a href="logout.php" class="nav-btn">Logout</a></li>
                    `;
                } else {
                    menuHTML += `
                        <li><a href="login.html" class="nav-link">Login</a></li>
                        <li><a href="register.html" class="nav-link">Register</a></li>
                        <li><a href="admin_login.html" class="nav-link" style="border: 1px dashed rgba(255,255,255,0.2)">Admin Panel</a></li>
                    `;
                }
                navMenu.innerHTML = menuHTML;
                
                // Highlight the active page in the navigation bar
                highlightActivePage();
            }
        })
        .catch(err => console.error("Error loading session:", err));

    // 2. Responsive Navigation Menu Toggle
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            if (navMenu.classList.contains('active')) {
                navToggle.innerHTML = '✕';
            } else {
                navToggle.innerHTML = '☰';
            }
        });
    }

    // 3. Highlight Active Page Helper
    function highlightActivePage() {
        const currentPath = window.location.pathname.split('/').pop();
        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (currentPath === href || (currentPath === '' && href === 'index.html')) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });
    }

    // 4. Confirmations for Action Buttons
    document.addEventListener('click', (e) => {
        // Confirmation for ticket cancellations
        if (e.target.classList.contains('btn-cancel-trigger')) {
            const confirmed = confirm('Are you sure you want to cancel this flight booking? This action is permanent.');
            if (!confirmed) {
                e.preventDefault();
            }
        }
        
        // Confirmation for deleting flight schedules (Admin)
        if (e.target.classList.contains('btn-delete-trigger')) {
            const confirmed = confirm('Are you sure you want to delete this flight schedule? This will affect any related bookings.');
            if (!confirmed) {
                e.preventDefault();
            }
        }
    });

    // 5. Autohide Notification Alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 500);
        }, 5000);
    });
});
