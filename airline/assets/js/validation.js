/**
 * AeroReserve - Client-side validation scripts
 */

document.addEventListener('DOMContentLoaded', () => {
    // Helper: Show validation error
    const showError = (inputElement, message) => {
        // Remove existing error message if any
        removeError(inputElement);
        
        inputElement.style.borderColor = '#ef4444';
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error-msg';
        errorDiv.style.color = '#ef4444';
        errorDiv.style.fontSize = '0.8rem';
        errorDiv.style.marginTop = '4px';
        errorDiv.style.fontWeight = '500';
        errorDiv.innerText = message;
        
        inputElement.parentNode.appendChild(errorDiv);
    };

    // Helper: Remove validation error
    const removeError = (inputElement) => {
        inputElement.style.borderColor = '';
        const parent = inputElement.parentNode;
        const errorMsg = parent.querySelector('.field-error-msg');
        if (errorMsg) {
            parent.removeChild(errorMsg);
        }
    };

    // Setup input listeners to clear errors on type
    const inputs = document.querySelectorAll('input, select');
    inputs.forEach(input => {
        input.addEventListener('input', () => removeError(input));
        input.addEventListener('change', () => removeError(input));
    });

    // 1. User Registration Form Validation
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            let isValid = true;
            
            const username = document.getElementById('username');
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');

            // Username Check
            if (username.value.trim().length < 3) {
                showError(username, 'Username must be at least 3 characters long.');
                isValid = false;
            }

            // Email Check
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email.value.trim())) {
                showError(email, 'Please enter a valid email address.');
                isValid = false;
            }

            // Password Check
            if (password.value.length < 6) {
                showError(password, 'Password must be at least 6 characters long.');
                isValid = false;
            }

            // Confirm Password Check
            if (password.value !== confirmPassword.value) {
                showError(confirmPassword, 'Passwords do not match.');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // 2. User Login Form Validation
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            let isValid = true;
            const email = document.getElementById('email');
            const password = document.getElementById('password');

            if (!email.value.trim()) {
                showError(email, 'Email is required.');
                isValid = false;
            }

            if (!password.value) {
                showError(password, 'Password is required.');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // 3. Flight Search Form Validation
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            let isValid = true;
            const from = document.getElementById('departure_city');
            const to = document.getElementById('arrival_city');
            const date = document.getElementById('departure_date');

            if (from.value.trim().toLowerCase() === to.value.trim().toLowerCase() && from.value.trim() !== '') {
                showError(to, 'Departure and arrival cities cannot be the same.');
                isValid = false;
            }

            if (date.value) {
                const selectedDate = new Date(date.value);
                const today = new Date();
                today.setHours(0,0,0,0);
                if (selectedDate < today) {
                    showError(date, 'Departure date cannot be in the past.');
                    isValid = false;
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // 4. Passenger Booking Form Validation
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', (e) => {
            let isValid = true;
            const name = document.getElementById('passenger_name');
            const passport = document.getElementById('passenger_passport');
            const seat = document.getElementById('seat_number');

            if (name.value.trim().length < 2) {
                showError(name, 'Please enter a valid passenger name.');
                isValid = false;
            }

            if (passport.value.trim().length < 5) {
                showError(passport, 'Please enter a valid passport or ID number.');
                isValid = false;
            }

            if (seat && !seat.value) {
                showError(seat, 'Please select a seat.');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // 5. Admin Add / Edit Flight Form Validation
    const flightForm = document.getElementById('flightForm');
    if (flightForm) {
        flightForm.addEventListener('submit', (e) => {
            let isValid = true;
            const flightNum = document.getElementById('flight_number');
            const airline = document.getElementById('airline');
            const depCity = document.getElementById('departure_city');
            const arrCity = document.getElementById('arrival_city');
            const depTime = document.getElementById('departure_time');
            const arrTime = document.getElementById('arrival_time');
            const price = document.getElementById('price');
            const seats = document.getElementById('available_seats');

            if (!flightNum.value.trim()) {
                showError(flightNum, 'Flight number is required.');
                isValid = false;
            }

            if (!airline.value.trim()) {
                showError(airline, 'Airline name is required.');
                isValid = false;
            }

            if (!depCity.value.trim()) {
                showError(depCity, 'Departure city is required.');
                isValid = false;
            }

            if (!arrCity.value.trim()) {
                showError(arrCity, 'Arrival city is required.');
                isValid = false;
            }

            if (depCity.value.trim().toLowerCase() === arrCity.value.trim().toLowerCase() && depCity.value.trim() !== '') {
                showError(arrCity, 'Departure and arrival cities cannot be the same.');
                isValid = false;
            }

            if (!depTime.value) {
                showError(depTime, 'Departure date and time are required.');
                isValid = false;
            }

            if (!arrTime.value) {
                showError(arrTime, 'Arrival date and time are required.');
                isValid = false;
            }

            if (depTime.value && arrTime.value) {
                const departure = new Date(depTime.value);
                const arrival = new Date(arrTime.value);
                if (arrival <= departure) {
                    showError(arrTime, 'Arrival time must be after departure time.');
                    isValid = false;
                }
            }

            if (parseFloat(price.value) <= 0 || isNaN(price.value)) {
                showError(price, 'Please enter a valid positive price.');
                isValid = false;
            }

            if (parseInt(seats.value) <= 0 || isNaN(seats.value)) {
                showError(seats, 'Please enter a valid seat quantity.');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }
});
