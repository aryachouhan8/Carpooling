/**
 * assets/js/validation.js
 * Vanilla JavaScript client-side validation, confirmation prompts,
 * and fetch()-based City -> Station cascading dropdowns.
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

    // Clear error highlight as the user edits
    document.querySelectorAll('input, select, textarea').forEach(function (field) {
        field.addEventListener('input', function () {
            field.classList.remove('is-invalid');
        });
        field.addEventListener('change', function () {
            field.classList.remove('is-invalid');
        });
    });

    // Helper to toggle custom address input visibility
    function syncCustomAddressWrap(stationSelect) {
        const wrapSelector = stationSelect.getAttribute('data-custom-wrap');
        if (!wrapSelector) return;
        const wrap = document.querySelector(wrapSelector);
        if (!wrap) return;
        const input = wrap.querySelector('input');
        if (stationSelect.value === 'custom') {
            wrap.classList.remove('d-none');
            if (input) input.focus();
        } else {
            wrap.classList.add('d-none');
            if (input) {
                input.classList.remove('is-invalid');
            }
        }
    }

    // Initialize custom address wrappers on page load
    document.querySelectorAll('select[data-custom-wrap]').forEach(function (stationSelect) {
        syncCustomAddressWrap(stationSelect);
    });

    // Dynamic City -> Station dropdown loader using fetch() (event delegation)
    document.addEventListener('change', function (event) {
        const target = event.target;

        // If a station dropdown changed, toggle its custom address input
        if (target && target.matches && target.matches('select[data-custom-wrap]')) {
            syncCustomAddressWrap(target);
        }

        // If a city dropdown changed, load stations for that city
        if (!target || !target.matches || !target.matches('select[data-station-target]')) {
            return;
        }

        const citySelect = target;
        const targetSelector = citySelect.getAttribute('data-station-target');
        const stationSelect = document.querySelector(targetSelector);
        if (!stationSelect) return;

        const emptyLabel = stationSelect.getAttribute('data-empty-label') || '-- Select Station --';
        const allowCustom = stationSelect.getAttribute('data-allow-custom') === 'true';
        const customLabel = stationSelect.getAttribute('data-custom-label') || '-- Other / Custom Address --';
        const cityId = citySelect.value;

        stationSelect.innerHTML = '';
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';

        if (!cityId) {
            defaultOpt.textContent = emptyLabel;
            stationSelect.appendChild(defaultOpt);
            if (allowCustom) {
                const customOpt = document.createElement('option');
                customOpt.value = 'custom';
                customOpt.textContent = customLabel;
                stationSelect.appendChild(customOpt);
                stationSelect.disabled = false;
            } else {
                stationSelect.disabled = true;
            }
            syncCustomAddressWrap(stationSelect);
            return;
        }

        defaultOpt.textContent = 'Loading stations...';
        stationSelect.appendChild(defaultOpt);
        stationSelect.disabled = true;

        const baseUrl = (typeof window.CARPOOL_BASE_URL === 'string') ? window.CARPOOL_BASE_URL : '/carpool/';
        const fetchUrl = baseUrl + 'get_stations.php?city_id=' + encodeURIComponent(cityId);

        fetch(fetchUrl)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Failed to load stations');
                }
                return response.json();
            })
            .then(function (stations) {
                stationSelect.innerHTML = '';
                const firstOpt = document.createElement('option');
                firstOpt.value = '';
                firstOpt.textContent = emptyLabel;
                stationSelect.appendChild(firstOpt);

                if (Array.isArray(stations)) {
                    stations.forEach(function (st) {
                        const opt = document.createElement('option');
                        opt.value = st.id;
                        opt.textContent = st.name;
                        stationSelect.appendChild(opt);
                    });
                }

                if (allowCustom) {
                    const customOpt = document.createElement('option');
                    customOpt.value = 'custom';
                    customOpt.textContent = customLabel;
                    stationSelect.appendChild(customOpt);
                }

                stationSelect.disabled = false;
                syncCustomAddressWrap(stationSelect);
            })
            .catch(function () {
                stationSelect.innerHTML = '';
                const errOpt = document.createElement('option');
                errOpt.value = '';
                errOpt.textContent = emptyLabel;
                stationSelect.appendChild(errOpt);

                if (allowCustom) {
                    const customOpt = document.createElement('option');
                    customOpt.value = 'custom';
                    customOpt.textContent = customLabel;
                    stationSelect.appendChild(customOpt);
                }

                stationSelect.disabled = false;
                syncCustomAddressWrap(stationSelect);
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
            const city = registerForm.querySelector('#city_id');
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

            if (city && !city.value) {
                setFieldError(city, 'Please select your city.');
                isValid = false;
            } else if (city) {
                clearFieldError(city);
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

    // Select City Form Validation
    const cityForm = document.getElementById('cityForm');
    if (cityForm) {
        cityForm.addEventListener('submit', function (e) {
            const city = cityForm.querySelector('#city_id');
            if (!city.value) {
                setFieldError(city, 'Please select your city.');
                e.preventDefault();
            } else {
                clearFieldError(city);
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

    // Post / Edit Ride Form Validation (City + Station Dropdowns or Custom Address)
    const rideForm = document.getElementById('rideForm');
    if (rideForm) {
        rideForm.addEventListener('submit', function (e) {
            let isValid = true;
            const pickupCity = rideForm.querySelector('#pickup_city_id');
            const pickupStation = rideForm.querySelector('#pickup_station_id');
            const pickupCustom = rideForm.querySelector('#pickup_custom');
            const dropCity = rideForm.querySelector('#drop_city_id');
            const dropStation = rideForm.querySelector('#drop_station_id');
            const dropCustom = rideForm.querySelector('#drop_custom');
            const rideDate = rideForm.querySelector('#ride_date');
            const rideTime = rideForm.querySelector('#ride_time');
            const seats = rideForm.querySelector('#seats_available');
            const price = rideForm.querySelector('#price');
            const carDetails = rideForm.querySelector('#car_details');

            if (!pickupCity.value) {
                setFieldError(pickupCity, 'Please select a pickup city.');
                isValid = false;
            } else {
                clearFieldError(pickupCity);
            }

            if (!pickupStation.value) {
                setFieldError(pickupStation, 'Please select a pickup station or choose Custom Address.');
                isValid = false;
            } else if (pickupStation.value === 'custom') {
                clearFieldError(pickupStation);
                if (!pickupCustom || pickupCustom.value.trim().length < 3) {
                    setFieldError(pickupCustom, 'Please enter a valid custom pickup address (at least 3 characters).');
                    isValid = false;
                } else {
                    clearFieldError(pickupCustom);
                }
            } else {
                clearFieldError(pickupStation);
            }

            if (!dropCity.value) {
                setFieldError(dropCity, 'Please select a drop city.');
                isValid = false;
            } else {
                clearFieldError(dropCity);
            }

            if (!dropStation.value) {
                setFieldError(dropStation, 'Please select a drop station or choose Custom Address.');
                isValid = false;
            } else if (dropStation.value === 'custom') {
                clearFieldError(dropStation);
                if (!dropCustom || dropCustom.value.trim().length < 3) {
                    setFieldError(dropCustom, 'Please enter a valid custom drop address (at least 3 characters).');
                    isValid = false;
                } else if (
                    pickupStation.value === 'custom' &&
                    pickupCity.value === dropCity.value &&
                    pickupCustom.value.trim().toLowerCase() === dropCustom.value.trim().toLowerCase()
                ) {
                    setFieldError(dropCustom, 'Drop address must be different from pickup address.');
                    isValid = false;
                } else {
                    clearFieldError(dropCustom);
                }
            } else if (pickupStation.value && pickupStation.value !== 'custom' && pickupStation.value === dropStation.value) {
                setFieldError(dropStation, 'Drop station must be different from pickup station.');
                isValid = false;
            } else {
                clearFieldError(dropStation);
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

    // Search Rides Form Validation (at least one filter chosen)
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function (e) {
            const pickupCity = searchForm.querySelector('#pickup_city_id').value;
            const pickupStation = searchForm.querySelector('#pickup_station_id').value;
            const pickupCustom = searchForm.querySelector('#pickup_custom') ? searchForm.querySelector('#pickup_custom').value.trim() : '';
            const dropCity = searchForm.querySelector('#drop_city_id').value;
            const dropStation = searchForm.querySelector('#drop_station_id').value;
            const dropCustom = searchForm.querySelector('#drop_custom') ? searchForm.querySelector('#drop_custom').value.trim() : '';
            const rideDate = searchForm.querySelector('#ride_date').value.trim();
            const alertBox = document.getElementById('searchClientError');

            const hasPickup = pickupCity || (pickupStation && pickupStation !== 'custom') || pickupCustom !== '';
            const hasDrop = dropCity || (dropStation && dropStation !== 'custom') || dropCustom !== '';

            if (!hasPickup && !hasDrop && rideDate === '') {
                e.preventDefault();
                if (alertBox) {
                    alertBox.textContent = 'Please select at least one search filter (Pickup, Drop, or Date).';
                    alertBox.classList.remove('d-none');
                }
            } else if (
                pickupStation &&
                dropStation &&
                pickupStation !== 'custom' &&
                dropStation !== 'custom' &&
                pickupStation === dropStation
            ) {
                e.preventDefault();
                if (alertBox) {
                    alertBox.textContent = 'Pickup and drop stations must be different.';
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

    // Make Offer Form Validation + live total preview
    const offerForm = document.getElementById('offerForm');
    if (offerForm) {
        const offerSeats = offerForm.querySelector('#offer_seats');
        const offerPrice = offerForm.querySelector('#offered_price');
        const offerTotalEl = document.getElementById('offerTotalCost');

        function updateOfferTotal() {
            if (!offerTotalEl || !offerSeats || !offerPrice) return;
            const s = parseInt(offerSeats.value, 10);
            const p = parseFloat(offerPrice.value);
            if (!isNaN(s) && s > 0 && !isNaN(p) && p > 0) {
                offerTotalEl.innerHTML = '&#8377;' + (s * p).toFixed(2);
            } else {
                offerTotalEl.innerHTML = '&#8377;0.00';
            }
        }

        if (offerSeats) offerSeats.addEventListener('input', updateOfferTotal);
        if (offerPrice) offerPrice.addEventListener('input', updateOfferTotal);

        offerForm.addEventListener('submit', function (e) {
            let isValid = true;
            const maxSeats = parseInt(offerSeats.getAttribute('max') || '1', 10);
            const requested = parseInt(offerSeats.value, 10);
            const minOffer = parseFloat(offerPrice.getAttribute('min') || '0');
            const listedPrice = parseFloat(offerPrice.getAttribute('data-listed-price') || '0');
            const offered = parseFloat(offerPrice.value);

            if (isNaN(requested) || requested < 1 || requested > maxSeats) {
                setFieldError(offerSeats, 'Please enter between 1 and ' + maxSeats + ' seat(s).');
                isValid = false;
            } else {
                clearFieldError(offerSeats);
            }

            if (isNaN(offered) || offered < minOffer || offered >= listedPrice) {
                setFieldError(
                    offerPrice,
                    'Offer must be at least ₹' + minOffer.toFixed(2) + ' and below ₹' + listedPrice.toFixed(2) + '.'
                );
                isValid = false;
            } else {
                clearFieldError(offerPrice);
            }

            if (!isValid) {
                e.preventDefault();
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
