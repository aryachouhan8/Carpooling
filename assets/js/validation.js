/**
 * assets/js/validation.js
 * Vanilla JavaScript client-side validation and confirmation prompts.
 */

document.addEventListener('DOMContentLoaded', function () {
    function setFieldError(input, message) {
        if (!input) return;
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');
        const feedback = input.parentElement.querySelector('.invalid-feedback');
        if (feedback && message) {
            feedback.textContent = message;
        }
    }

    function clearFieldError(input) {
        if (!input) return;
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
    }

    // Clear error highlight as the user types
    document.querySelectorAll('input, select, textarea').forEach(function (field) {
        field.addEventListener('input', function () {
            field.classList.remove('is-invalid');
        });
    });

    // Registration Form Validation
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            let isValid = true;
            const name = registerForm.querySelector('#name');
            const email = registerForm.querySelector('#email');
            const phone = registerForm.querySelector('#phone');
            const password = registerForm.querySelector('#password');
            const confirmPassword = registerForm.querySelector('#confirm_password');

            if (!name.value.trim() || name.value.trim().length < 2) {
                setFieldError(name, 'Please enter your full name (at least 2 characters).');
                isValid = false;
            } else {
                clearFieldError(name);
            }

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email.value.trim())) {
                setFieldError(email, 'Please enter a valid email address.');
                isValid = false;
            } else {
                clearFieldError(email);
            }

            const phonePattern = /^[0-9+\-\s]{10,15}$/;
            if (!phonePattern.test(phone.value.trim())) {
                setFieldError(phone, 'Please enter a valid phone number (10-15 digits).');
                isValid = false;
            } else {
                clearFieldError(phone);
            }

            if (password.value.length < 6) {
                setFieldError(password, 'Password must be at least 6 characters long.');
                isValid = false;
            } else {
                clearFieldError(password);
            }

            if (confirmPassword.value === '' || confirmPassword.value !== password.value) {
                setFieldError(confirmPassword, 'Passwords do not match.');
                isValid = false;
            } else {
                clearFieldError(confirmPassword);
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // Login Form Validation
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            let isValid = true;
            const email = loginForm.querySelector('#email');
            const password = loginForm.querySelector('#password');

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email.value.trim())) {
                setFieldError(email, 'Please enter a valid email address.');
                isValid = false;
            } else {
                clearFieldError(email);
            }

            if (password.value === '') {
                setFieldError(password, 'Please enter your password.');
                isValid = false;
            } else {
                clearFieldError(password);
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // Post / Edit Ride Form Validation
    const rideForm = document.getElementById('rideForm');
    if (rideForm) {
        rideForm.addEventListener('submit', function (e) {
            let isValid = true;
            const source = rideForm.querySelector('#source');
            const destination = rideForm.querySelector('#destination');
            const rideDate = rideForm.querySelector('#ride_date');
            const rideTime = rideForm.querySelector('#ride_time');
            const seats = rideForm.querySelector('#seats_available');
            const price = rideForm.querySelector('#price');
            const carDetails = rideForm.querySelector('#car_details');

            if (!source.value.trim()) {
                setFieldError(source, 'Source location is required.');
                isValid = false;
            } else {
                clearFieldError(source);
            }

            if (!destination.value.trim()) {
                setFieldError(destination, 'Destination location is required.');
                isValid = false;
            } else if (source.value.trim().toLowerCase() === destination.value.trim().toLowerCase()) {
                setFieldError(destination, 'Destination must be different from source.');
                isValid = false;
            } else {
                clearFieldError(destination);
            }

            const now = new Date();
            const todayStr = now.getFullYear() + '-' +
                String(now.getMonth() + 1).padStart(2, '0') + '-' +
                String(now.getDate()).padStart(2, '0');

            if (!rideDate.value) {
                setFieldError(rideDate, 'Please select a ride date.');
                isValid = false;
            } else if (rideDate.value < todayStr) {
                setFieldError(rideDate, 'Ride date cannot be in the past.');
                isValid = false;
            } else {
                clearFieldError(rideDate);
            }

            if (!rideTime.value) {
                setFieldError(rideTime, 'Please select a departure time.');
                isValid = false;
            } else if (rideDate.value === todayStr) {
                const currentHHMM = String(now.getHours()).padStart(2, '0') + ':' +
                    String(now.getMinutes()).padStart(2, '0');
                if (rideTime.value < currentHHMM) {
                    setFieldError(rideTime, 'Departure time cannot be in the past for today.');
                    isValid = false;
                } else {
                    clearFieldError(rideTime);
                }
            } else {
                clearFieldError(rideTime);
            }

            const minSeats = parseInt(seats.getAttribute('min') || '1', 10);
            const seatsVal = parseInt(seats.value, 10);
            if (isNaN(seatsVal) || seatsVal < minSeats || seatsVal > 10) {
                setFieldError(seats, 'Seats available must be between ' + minSeats + ' and 10.');
                isValid = false;
            } else {
                clearFieldError(seats);
            }

            const priceVal = parseFloat(price.value);
            if (isNaN(priceVal) || priceVal < 1) {
                setFieldError(price, 'Price per seat must be at least 1.');
                isValid = false;
            } else {
                clearFieldError(price);
            }

            if (!carDetails.value.trim() || carDetails.value.trim().length < 3) {
                setFieldError(carDetails, 'Please enter valid car details (at least 3 characters).');
                isValid = false;
            } else {
                clearFieldError(carDetails);
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // Search Rides Form Validation (at least one field filled)
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function (e) {
            const source = searchForm.querySelector('#source').value.trim();
            const destination = searchForm.querySelector('#destination').value.trim();
            const rideDate = searchForm.querySelector('#ride_date').value.trim();
            const alertBox = document.getElementById('searchClientError');

            if (source === '' && destination === '' && rideDate === '') {
                e.preventDefault();
                if (alertBox) {
                    alertBox.textContent = 'Please enter at least one search filter (Source, Destination, or Date).';
                    alertBox.classList.remove('d-none');
                }
            } else if (alertBox) {
                alertBox.classList.add('d-none');
            }
        });
    }

    // Book Ride Form Validation + live total cost preview
    const bookForm = document.getElementById('bookForm');
    if (bookForm) {
        const seatsInput = bookForm.querySelector('#seats_booked');
        const totalEl = document.getElementById('bookingTotalCost');
        const seatPrice = seatsInput ? parseFloat(seatsInput.getAttribute('data-price') || '0') : 0;

        if (seatsInput && totalEl && !isNaN(seatPrice)) {
            seatsInput.addEventListener('input', function () {
                const count = parseInt(seatsInput.value, 10);
                if (!isNaN(count) && count > 0) {
                    totalEl.innerHTML = '&#8377;' + (count * seatPrice).toFixed(2);
                } else {
                    totalEl.innerHTML = '&#8377;0.00';
                }
            });
        }

        bookForm.addEventListener('submit', function (e) {
            const maxSeats = parseInt(seatsInput.getAttribute('max') || '1', 10);
            const requested = parseInt(seatsInput.value, 10);

            if (isNaN(requested) || requested < 1) {
                setFieldError(seatsInput, 'Please select at least 1 seat.');
                e.preventDefault();
            } else if (requested > maxSeats) {
                setFieldError(seatsInput, 'Only ' + maxSeats + ' seat(s) available.');
                e.preventDefault();
            } else {
                clearFieldError(seatsInput);
            }
        });
    }

    // Review Form Validation
    const reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            let isValid = true;
            const rating = reviewForm.querySelector('#rating');
            const comment = reviewForm.querySelector('#comment');

            const ratingVal = parseInt(rating.value, 10);
            if (isNaN(ratingVal) || ratingVal < 1 || ratingVal > 5) {
                setFieldError(rating, 'Please select a rating between 1 and 5.');
                isValid = false;
            } else {
                clearFieldError(rating);
            }

            if (!comment.value.trim() || comment.value.trim().length < 3) {
                setFieldError(comment, 'Please enter a comment (at least 3 characters).');
                isValid = false;
            } else {
                clearFieldError(comment);
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    }

    // JavaScript confirm() dialog for delete/cancel forms
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const msg = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
