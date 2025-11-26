document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded - script.js started.');

    // --- Utility Functions for Form Messages ---
    function displayFormMessage(formElement, message, type) {
        let messageDiv = formElement.querySelector('.form-message-container');
        if (!messageDiv) {
            messageDiv = document.createElement('div');
            messageDiv.classList.add('mt-3', 'alert', 'd-none', 'form-message-container');
            formElement.prepend(messageDiv); // Add to the top of the form
        }
        messageDiv.textContent = message;
        messageDiv.className = `mt-3 alert alert-${type} form-message-container`;
        messageDiv.classList.remove('d-none');
        console.log(`Form Message Displayed for ${formElement.id}: ${message} (${type})`);
    }

    function hideFormMessage(formElement) {
        const messageDiv = formElement.querySelector('.form-message-container');
        if (messageDiv) {
            messageDiv.classList.add('d-none');
            messageDiv.textContent = '';
            console.log(`Form Message Hidden for ${formElement.id}`);
        }
    }

    // --- General Password Validation Function (Now globally accessible within DOMContentLoaded) ---
    function validatePasswords(passwordField, confirmPasswordField, errorDiv) {
        // Retrieve raw values using the specific keypad getters
        let rawPasswordFieldValue = '';
        let rawConfirmPasswordFieldValue = '';

        if (passwordField && passwordField.id === 'signupPassword') {
            rawPasswordFieldValue = getSignupPasswordValue('signupPassword');
            rawConfirmPasswordFieldValue = getSignupPasswordValue('confirmPassword');
        } else if (passwordField && passwordField.id === 'newPassword') {
            rawPasswordFieldValue = getResetPasswordValue('newPassword');
            rawConfirmPasswordFieldValue = getResetPasswordValue('confirmNewPassword');
        }
        
        console.log('Raw keypad values for validation:', { rawPasswordFieldValue, rawConfirmPasswordFieldValue });

        // Reset validation states first
        passwordField?.classList.remove('is-invalid', 'is-valid');
        confirmPasswordField?.classList.remove('is-invalid', 'is-valid');
        errorDiv.classList.add('d-none');
        errorDiv.textContent = '';

        if (!rawPasswordFieldValue && !rawConfirmPasswordFieldValue) {
            // If both are empty, don't show an error yet, let 'required' handle it visually
            return true;
        }

        if (rawPasswordFieldValue.length < 6) { // Example: minimum password length
            errorDiv.classList.remove('d-none');
            errorDiv.textContent = 'Password must be at least 6 characters.';
            passwordField.classList.add('is-invalid');
            return false;
        }

        if (rawPasswordFieldValue !== rawConfirmPasswordFieldValue) {
            errorDiv.classList.remove('d-none');
            errorDiv.textContent = 'Passwords do not match.';
            passwordField.classList.add('is-invalid');
            confirmPasswordField.classList.add('is-invalid');
            return false;
        }

        // If validation passes
        passwordField.classList.add('is-valid');
        confirmPasswordField.classList.add('is-valid');
        return true;
    }


    // --- Virtual Keypad Logic ---
    function setupKeypad(keypadId, inputIds) {
        const keypad = document.getElementById(keypadId);
        if (!keypad) {
            console.log(`Keypad ID: ${keypadId} not found.`);
            return;
        }
        console.log(`Keypad ID: ${keypadId} found and setting up.`);

        const inputMap = {};
        inputIds.forEach(id => {
            inputMap[id] = {
                element: document.getElementById(id),
                rawValue: ''
            };
        });

        let activeInputId = inputIds[0]; // Default active input

        inputIds.forEach(id => {
            const inputEl = document.getElementById(id);
            if (inputEl) {
                inputEl.addEventListener('focus', () => {
                    activeInputId = id;
                    console.log(`Keypad active input set to: ${activeInputId}`);
                });
            }
        });

        keypad.addEventListener('click', (event) => {
            const button = event.target.closest('.keypad-btn');
            if (!button || !activeInputId || !inputMap[activeInputId]) {
                console.log('Keypad click ignored: no button or active input.', { button, activeInputId });
                return;
            }

            const activeInput = inputMap[activeInputId];
            const key = button.dataset.key;
            const value = button.textContent.trim();

            console.log(`Keypad click: key=${key}, value=${value}, activeInput=${activeInputId}`);

            if (key === 'num') {
                activeInput.rawValue += value;
            } else if (key === 'clr') {
                activeInput.rawValue = '';
            } else if (key === 'del') {
                activeInput.rawValue = activeInput.rawValue.slice(0, -1);
            }

            // Update the display (show asterisks for password fields)
            if (activeInput.element.type === 'password') {
                activeInput.element.value = '*'.repeat(activeInput.rawValue.length);
            } else {
                activeInput.element.value = activeInput.rawValue;
            }

            // Trigger general password validation if relevant fields are involved
            if (inputIds.includes('signupPassword') && inputIds.includes('confirmPassword') &&
                (activeInputId === 'signupPassword' || activeInputId === 'confirmPassword')) {
                // This calls the unified validatePasswords with signup form's fields
                validatePasswords(document.getElementById('signupPassword'), document.getElementById('confirmPassword'), document.getElementById('passwordError'));
            } else if (inputIds.includes('newPassword') && inputIds.includes('confirmNewPassword') &&
                       (activeInputId === 'newPassword' || activeInputId === 'confirmNewPassword')) {
                // This calls the unified validatePasswords with reset password form's fields
                validatePasswords(document.getElementById('newPassword'), document.getElementById('confirmNewPassword'), document.getElementById('resetPasswordError'));
            }
        });

        // Return a function to get the actual (unmasked) value for a specific input by its ID
        return (id) => inputMap[id] ? inputMap[id].rawValue : '';
    }

    // Initialize keypads. These getters now retrieve the rawValue from the keypad's internal state.
    const getLoginPinValue = setupKeypad('loginKeypad', ['loginPin']);
    const getSignupPasswordValue = setupKeypad('signupKeypad', ['signupPassword', 'confirmPassword']);
    const getResetPasswordValue = setupKeypad('resetKeypad', ['newPassword', 'confirmNewPassword']);


    // --- Login Form Logic ---
    const loginForm = document.getElementById('pills-login')?.querySelector('form');
    if (loginForm) {
        console.log('Login form found.');
        const loginUserIdInput = document.getElementById('loginUserId');
        const loginPinInput = document.getElementById('loginPin'); // Refers to the displayed input

        // OTP Modal elements
        const otpModalEl = document.getElementById('otpVerificationModal');
        const otpModal = otpModalEl ? new bootstrap.Modal(otpModalEl) : null;
        const otpInput = document.getElementById('otpCodeInput');
        const otpVerifyButton = document.getElementById('verifyOtpBtn');
        const otpMessageDiv = document.getElementById('otpMessage');

        // Store user_id from successful initial login for OTP verification
        let currentOtpUserId = null;

        loginForm.addEventListener('submit', async(event) => {
            event.preventDefault();
            console.log('Login form submitted.');
            hideFormMessage(loginForm);

            const userId = loginUserIdInput.value.trim();
            const password = getLoginPinValue('loginPin'); // Get actual password from keypad handler

            if (!userId || !password) {
                displayFormMessage(loginForm, 'Please enter both User ID and Password.', 'danger');
                return;
            }

            try {
                const response = await fetch('backend/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        password: password
                    })
                });

                const data = await response.json();
                console.log('Login API response:', data);

                if (response.ok) {
                    if (data.success) {
                        if (data.otp_required) {
                            // OTP is required for first-time login
                            currentOtpUserId = data.user_id; // Store user_id for OTP verification
                            if (otpModal) {
                                otpMessageDiv.textContent = data.message;
                                otpMessageDiv.className = 'alert alert-info';
                                otpInput.value = ''; // Clear previous OTP
                                otpModal.show();
                                console.log('OTP verification modal shown.');
                            } else {
                                displayFormMessage(loginForm, data.message, 'info'); // Fallback if modal not found
                            }
                        } else {
                            // Standard successful login (email verified and first login completed)
                            displayFormMessage(loginForm, data.message || 'Login successful! Redirecting...', 'success');
                            window.location.href = 'dashboard.php';
                        }
                    } else {
                        // Backend returned success: false
                        displayFormMessage(loginForm, data.message || 'Login failed. Please check your credentials.', 'danger');
                        console.error('Login failed:', data.message);
                    }
                } else {
                    // Non-OK HTTP response (e.g., 400, 500)
                    displayFormMessage(loginForm, data.message || 'An error occurred during login. Please try again.', 'danger');
                    console.error('HTTP Error during login:', response.status, data);
                }
            } catch (error) {
                console.error('Login fetch error:', error);
                // Display specific error message to user
                displayFormMessage(loginForm, `Network error: ${error.message || 'Please try again later.'}`, 'danger');
            }
        });

        // OTP Modal Submission Logic
        if (otpVerifyButton) {
            otpVerifyButton.addEventListener('click', async () => {
                const otpCode = otpInput.value.trim();
                if (!otpCode || !currentOtpUserId) {
                    otpMessageDiv.textContent = 'Please enter the OTP code.';
                    otpMessageDiv.className = 'alert alert-danger';
                    return;
                }

                otpMessageDiv.textContent = 'Verifying OTP...';
                otpMessageDiv.className = 'alert alert-info';

                try {
                    const response = await fetch('backend/verify_otp.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ user_id: currentOtpUserId, otp_code: otpCode })
                    });
                    const data = await response.json();

                    if (response.ok && data.success) {
                        otpMessageDiv.textContent = data.message;
                        otpMessageDiv.className = 'alert alert-success';
                        console.log('OTP verified successfully. Redirecting to dashboard.');
                        otpModal.hide(); // Hide OTP modal
                        // Ensure login form is cleared to prevent re-submitting old credentials
                        loginForm.reset(); 
                        window.location.href = 'dashboard.php'; // Redirect to dashboard
                    } else {
                        otpMessageDiv.textContent = data.message || 'OTP verification failed. Please try again.';
                        otpMessageDiv.className = 'alert alert-danger';
                        console.error('OTP verification failed:', data.message);
                    }
                } catch (error) {
                    console.error('OTP verification fetch error:', error);
                    otpMessageDiv.textContent = `Network error: ${error.message || 'Please try again later.'}`;
                    otpMessageDiv.className = 'alert alert-danger';
                }
            });
        }
    }

    // --- Password Reset Page Logic ---
    const passwordResetForm = document.getElementById('passwordResetForm');
    if (passwordResetForm) {
        console.log('Password reset form found.');
        const newPasswordInput = document.getElementById('newPassword');
        const confirmNewPasswordInput = document.getElementById('confirmNewPassword');
        const passwordErrorDiv = document.getElementById('resetPasswordError');

        // Input event listeners for real-time validation feedback (calls the unified validatePasswords)
        newPasswordInput?.addEventListener('input', () => validatePasswords(newPasswordInput, confirmNewPasswordInput, passwordErrorDiv));
        confirmNewPasswordInput?.addEventListener('input', () => validatePasswords(newPasswordInput, confirmNewPasswordInput, passwordErrorDiv));


        passwordResetForm.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('Password reset form submitted.');
            hideFormMessage(passwordResetForm);

            // Directly call the unified validatePasswords function
            if (validatePasswords(newPasswordInput, confirmNewPasswordInput, passwordErrorDiv)) {
                displayFormMessage(passwordResetForm, 'Your password has been successfully reset. Redirecting to login...', 'success');
                setTimeout(() => {
                    window.location.href = 'account-hub.html'; // Adjust to your login page
                }, 2000); // Redirect after 2 seconds
            } else {
                displayFormMessage(passwordResetForm, 'Please ensure passwords match and meet requirements.', 'danger');
            }
        });
    }

    // --- Multi-Step Account Hub/Registration Form Logic ---
    const signupForm = document.getElementById('signupForm');
    if (signupForm) {
        console.log('Signup form found.');
        const formSteps = Array.from(document.querySelectorAll('.form-step'));
        const nextButtons = document.querySelectorAll('.btn-next');
        const backButtons = document.querySelectorAll('.btn-back');
        const accountTypeCards = document.querySelectorAll('.account-type-card');
        const progressBar = document.getElementById('progressBar');
        const stepTitleContainer = document.getElementById('stepTitleContainer');
        const stepTitles = ["Account Selection", "Personal & Contact Info", "Residential & ID", "Employment & Financials", "Account Usage", "Additional Parties Info", "Consent & Finalize"];
        const step1NextButton = document.getElementById('step1NextButton');
        const signupPasswordInput = document.getElementById('signupPassword');
        const confirmPasswordInput = document.getElementById('confirmPassword');
        const passwordErrorDiv = document.getElementById('passwordError');
        const signupSuccessModal = new bootstrap.Modal(document.getElementById('signupSuccessModal'));
        const modalTextContent = document.getElementById('modal-text-content');
        const switchToRegister = document.getElementById('switchToRegister');

        // New email input and its associated error/feedback element for Step 2
        const emailInput = document.getElementById('email'); 
        const emailFeedbackDiv = document.createElement('div');
        emailFeedbackDiv.classList.add('invalid-feedback');
        emailInput.parentNode.appendChild(emailFeedbackDiv);

        let isEmailUnique = true; // Track email uniqueness status
        let emailCheckInProgress = false; // Prevent multiple checks

        // DOB input and its associated error/feedback element for Step 2
        const dobInput = document.querySelector('input[name="dob"]');
        const dobFeedbackDiv = document.createElement('div');
        dobFeedbackDiv.classList.add('invalid-feedback');
        if (dobInput) dobInput.parentNode.appendChild(dobFeedbackDiv); // Ensure dobInput exists before appending

        // Set max attribute for DOB input (16 years ago from current date)
        const today = new Date();
        const minDateOfBirth = new Date(today.getFullYear() - 16, today.getMonth(), today.getDate());
        const maxDobString = minDateOfBirth.toISOString().split('T')[0]; // Format to YYYY-MM-DD
        if (dobInput) {
            dobInput.setAttribute('max', maxDobString);
        }

        // ID Issue & Expiry Date inputs for Step 3
        const idIssueDateInput = document.querySelector('input[name="id_issue_date"]');
        const idExpiryDateInput = document.querySelector('input[name="id_expiry_date"]');
        const idDateFeedbackDiv = document.createElement('div');
        idDateFeedbackDiv.classList.add('invalid-feedback');
        if (idExpiryDateInput) idExpiryDateInput.parentNode.appendChild(idDateFeedbackDiv); // Ensure idExpiryDateInput exists


        // Function to check age (16 years or older)
        function checkAge(dobString) {
            if (!dobString) {
                dobFeedbackDiv.textContent = 'Date of Birth is required.';
                dobInput.classList.add('is-invalid');
                dobInput.classList.remove('is-valid');
                return false;
            }
            const dob = new Date(dobString);
            const ageDiffMs = Date.now() - dob.getTime();
            const ageDate = new Date(ageDiffMs); 
            const age = Math.abs(ageDate.getUTCFullYear() - 1970); // Calculates age

            if (age < 16) {
                dobFeedbackDiv.textContent = 'Applicant must be 16 years or older.';
                dobInput.classList.add('is-invalid');
                dobInput.classList.remove('is-valid');
                return false;
            } else {
                dobFeedbackDiv.textContent = '';
                dobInput.classList.remove('is-invalid');
                dobInput.classList.add('is-valid');
                return true;
            }
        }

        // Function to check ID issue/expiry dates
        function checkIdDates(issueDateString, expiryDateString) {
            if (!issueDateString || !expiryDateString) {
                idDateFeedbackDiv.textContent = 'Both Issue Date and Expiry Date are required.';
                idIssueDateInput.classList.add('is-invalid');
                idExpiryDateInput.classList.add('is-invalid');
                return false;
            }
            const issueDate = new Date(issueDateString);
            const expiryDate = new Date(expiryDateString);

            if (expiryDate <= issueDate) {
                idDateFeedbackDiv.textContent = 'Expiry Date must be after Issue Date.';
                idIssueDateInput.classList.add('is-invalid');
                idExpiryDateInput.classList.add('is-invalid');
                return false;
            } else {
                idDateFeedbackDiv.textContent = '';
                idIssueDateInput.classList.remove('is-invalid');
                idExpiryDateInput.classList.remove('is-invalid');
                idIssueDateInput.classList.add('is-valid');
                idExpiryDateInput.classList.add('is-valid');
                return true;
            }
        }


        // Function to check email uniqueness via backend
        async function checkEmailUniqueness(email) {
            if (!email || emailCheckInProgress) {
                emailFeedbackDiv.textContent = '';
                emailInput.classList.remove('is-invalid', 'is-valid');
                isEmailUnique = false; // Assume not unique if empty or check in progress
                return;
            }
            // Basic browser validation for email format before sending to backend
            if (!emailInput.checkValidity()) { 
                emailFeedbackDiv.textContent = 'Please enter a valid email address.';
                emailInput.classList.add('is-invalid');
                emailInput.classList.remove('is-valid');
                isEmailUnique = false;
                return;
            }

            emailCheckInProgress = true;
            emailInput.classList.remove('is-invalid', 'is-valid');
            emailFeedbackDiv.textContent = 'Checking email...';
            emailFeedbackDiv.style.display = 'block'; // Ensure it's visible

            try {
                const response = await fetch('backend/check_email.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `email=${encodeURIComponent(email)}`
                });
                const data = await response.json();

                if (data.exists) {
                    emailFeedbackDiv.textContent = 'This email is already registered.';
                    emailInput.classList.add('is-invalid');
                    emailInput.classList.remove('is-valid');
                    isEmailUnique = false;
                } else {
                    emailFeedbackDiv.textContent = '';
                    emailInput.classList.remove('is-invalid');
                    emailInput.classList.add('is-valid');
                    isEmailUnique = true;
                }
            } catch (error) {
                console.error('Email uniqueness check failed:', error);
                emailFeedbackDiv.textContent = `Failed to check email uniqueness: ${error.message || 'Please try again.'}`;
                emailInput.classList.add('is-invalid');
                emailInput.classList.remove('is-valid');
                isEmailUnique = false;
            } finally {
                emailCheckInProgress = false;
                emailFeedbackDiv.style.display = isEmailUnique ? 'none' : 'block'; // Hide if valid
            }
        }

        // Add event listener to email input for real-time check
        emailInput?.addEventListener('blur', () => checkEmailUniqueness(emailInput.value));
        emailInput?.addEventListener('input', () => { // Clear validation state on input
            emailInput.classList.remove('is-invalid', 'is-valid');
            emailFeedbackDiv.textContent = '';
            isEmailUnique = false; // Assume not unique until re-checked
        });

        // Add event listeners for DOB and ID dates
        dobInput?.addEventListener('change', () => checkAge(dobInput.value));
        idIssueDateInput?.addEventListener('change', () => checkIdDates(idIssueDateInput.value, idExpiryDateInput.value));
        idExpiryDateInput?.addEventListener('change', () => checkIdDates(idIssueDateInput.value, idExpiryDateInput.value));


        const conditionalFields = {
            joint: document.getElementById('jointAccountFields'),
            business: document.getElementById('businessAccountFields'),
            teen: document.getElementById('guardianAccountFields')
        };

        let currentStep = 0;
        let selectedAccountType = '';

        function getVisibleSteps() {
            if (selectedAccountType === 'personal') {
                return formSteps.filter(step => step.id !== 'step6');
            }
            return formSteps;
        }

        function updateUI() {
            console.log(`updateUI called. currentStep: ${currentStep}, selectedAccountType: ${selectedAccountType}`);
            const visibleSteps = getVisibleSteps();
            const visibleCurrentStepIndex = visibleSteps.indexOf(formSteps[currentStep]);

            const progress = ((visibleCurrentStepIndex + 1) / visibleSteps.length) * 100;
            if (progressBar) {
                progressBar.style.width = `${progress}%`;
                progressBar.setAttribute('aria-valuenow', progress);
            }

            const currentTitle = stepTitles[formSteps.indexOf(visibleSteps[visibleCurrentStepIndex])];
            if (stepTitleContainer) {
                stepTitleContainer.innerHTML = `Step ${visibleCurrentStepIndex + 1} of ${visibleSteps.length}: ${currentTitle || ''}`;
            }

            formSteps.forEach((step, index) => {
                const isVisible = visibleSteps.includes(step) && index === currentStep;
                step.classList.toggle('active', isVisible);
                step.classList.toggle('d-none', !isVisible);
                console.log(`Step ${step.id} visibility: active=${isVisible}, d-none=${!isVisible}`);
            });

            if (formSteps[currentStep]?.id === 'step6') {
                console.log('Current step is step6, updating conditional fields.');
                Object.values(conditionalFields).forEach(field => {
                    if (field) {
                        field.classList.add('d-none');
                        // Ensure required attributes are removed when hidden
                        field.querySelectorAll('[required]').forEach(input => input.removeAttribute('required'));
                    }
                });
                if (conditionalFields[selectedAccountType]) {
                    conditionalFields[selectedAccountType].classList.remove('d-none');
                    // Add required attributes when visible
                    conditionalFields[selectedAccountType].querySelectorAll('[required]').forEach(input => input.setAttribute('required', ''));
                    console.log(`Showing conditional fields for: ${selectedAccountType}`);
                }
            } else {
                 // For steps other than step 6, ensure conditional fields are hidden and their required attributes are off
                Object.values(conditionalFields).forEach(field => {
                    if (field && !field.classList.contains('d-none')) { // If it's visible by mistake
                         field.classList.add('d-none');
                         field.querySelectorAll('[required]').forEach(input => input.removeAttribute('required'));
                    }
                });
            }

            if (passwordErrorDiv) passwordErrorDiv.classList.add('d-none');
            hideFormMessage(signupForm);
        }

        function validateStep(stepIndex) {
            console.log(`Validating Step: ${stepIndex}`);
            let isValid = true;
            const currentStepDiv = formSteps[stepIndex];
            signupForm.classList.add('was-validated');

            const inputs = currentStepDiv.querySelectorAll('input[required]:not(.d-none *), select[required]:not(.d-none *), textarea[required]:not(.d-none *)');

            inputs.forEach(input => {
                if (input.type === 'checkbox') {
                    if (!input.checked) {
                        isValid = false;
                        input.classList.add('is-invalid');
                        console.log(`Validation failed: Checkbox not checked - ${input.name}`);
                    } else {
                        input.classList.remove('is-invalid');
                        input.classList.add('is-valid'); // Add valid class if checked
                    }
                } else if (input.offsetWidth > 0 || input.offsetHeight > 0) { // Only validate visible inputs
                    if (!input.checkValidity() || !input.value.trim()) {
                        isValid = false;
                        input.classList.add('is-invalid');
                        console.log(`Validation failed: Input empty or invalid - ${input.name}`);
                    } else {
                        input.classList.remove('is-invalid');
                        input.classList.add('is-valid');
                    }
                }
            });

            // Specific validation for DOB (Age)
            if (formSteps[stepIndex]?.id === 'step2') {
                // Perform age check only if input is not empty
                if (dobInput.value.trim() && !checkAge(dobInput.value)) { // Ensure age is re-checked on submission
                    isValid = false;
                    console.log('Validation failed: Age too young or DOB invalid.');
                } else if (!dobInput.value.trim()) { // If DOB is empty but required
                     isValid = false;
                     dobInput.classList.add('is-invalid');
                     dobFeedbackDiv.textContent = 'Date of Birth is required.';
                     dobFeedbackDiv.style.display = 'block';
                }

                // Email uniqueness and format check
                if (!isEmailUnique) { 
                    isValid = false;
                    emailInput.classList.add('is-invalid');
                    emailFeedbackDiv.textContent = 'Email is already registered.';
                    emailFeedbackDiv.style.display = 'block';
                    console.log('Validation failed: Email is not unique (from checkEmailUniqueness).');
                } else if (!emailInput.value.trim() || !emailInput.checkValidity()) { // Re-check if empty/invalid format
                    isValid = false;
                    emailInput.classList.add('is-invalid');
                    emailFeedbackDiv.textContent = 'Please enter a valid email address.';
                    emailFeedbackDiv.style.display = 'block';
                }
            }

            // Specific validation for ID Dates
            if (formSteps[stepIndex]?.id === 'step3') {
                if (!checkIdDates(idIssueDateInput.value, idExpiryDateInput.value)) {
                    isValid = false;
                    console.log('Validation failed: ID dates invalid.');
                }
            }

            // Specific validation for password fields on the final step (Consent & Finalize)
            if (formSteps[stepIndex]?.id === 'step7') {
                if (!validatePasswords(signupPasswordInput, confirmPasswordInput, passwordErrorDiv)) {
                    isValid = false;
                    console.log('Validation failed: Password mismatch or invalid.');
                }
            }

            console.log(`Step ${stepIndex} is valid: ${isValid}`);
            return isValid;
        }

        // Account type selection
        accountTypeCards.forEach(card => {
            card.addEventListener('click', function() {
                accountTypeCards.forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');
                selectedAccountType = this.dataset.accountType;
                step1NextButton.disabled = false;
                hideFormMessage(signupForm);
                console.log(`Account type selected: ${selectedAccountType}`);
            });
        });

        // Navigate steps
        function goToStep(direction) {
            console.log(`goToStep called. Direction: ${direction}, currentStep: ${currentStep}`);
            if (direction === -1) {
                signupForm.classList.remove('was-validated');
            }

            // Before moving to next step, check if current step is valid (only if moving forward)
            if (direction === 1 && !validateStep(currentStep)) {
                // Error message displayed by validateStep
                return; // Stop if current step is not valid
            }

            const visibleSteps = getVisibleSteps();
            const visibleCurrentStepIndex = visibleSteps.indexOf(formSteps[currentStep]);
            let nextVisibleStepIndex = visibleCurrentStepIndex + direction;

            if (nextVisibleStepIndex >= 0 && nextVisibleStepIndex < visibleSteps.length) {
                currentStep = formSteps.indexOf(visibleSteps[nextVisibleStepIndex]);
                console.log(`Moving to step (internal index): ${currentStep}`);
                updateUI();
            } else {
                console.log('Cannot move further in this direction.');
            }
        }

        // Event listener for Step 1's Next button
        if (step1NextButton) {
            step1NextButton.addEventListener('click', () => {
                console.log('Step 1 Next button clicked.');
                if (selectedAccountType) {
                    goToStep(1);
                } else {
                    displayFormMessage(signupForm, 'Please select an account type to proceed.', 'danger');
                }
            });
        }

        // Event listeners for general Next buttons
        nextButtons.forEach(button => {
            button.addEventListener('click', () => {
                console.log('Next button clicked on step:', currentStep);
                // Validation happens inside goToStep now
                goToStep(1);
            });
        });

        // Event listeners for Back buttons
        backButtons.forEach(button => {
            button.addEventListener('click', () => {
                console.log('Back button clicked on step:', currentStep);
                goToStep(-1);
            });
        });

        // Event listeners for password input on step 7 (calls the unified validatePasswords)
        signupPasswordInput?.addEventListener('input', () => validatePasswords(signupPasswordInput, confirmPasswordInput, passwordErrorDiv));
        confirmPasswordInput?.addEventListener('input', () => validatePasswords(signupPasswordInput, confirmPasswordInput, passwordErrorDiv));


        // Switch to Register tab from Login tab link
        if (switchToRegister) {
            switchToRegister.addEventListener('click', (e) => {
                e.preventDefault();
                console.log('Switch to Register button clicked.');
                const registerTabButton = document.getElementById('pills-signup-tab');
                if (registerTabButton) {
                    const tab = new bootstrap.Tab(registerTabButton);
                    tab.show();
                    // Reset multi-step form state
                    currentStep = 0;
                    selectedAccountType = '';
                    if (step1NextButton) step1NextButton.disabled = true;
                    accountTypeCards.forEach(c => c.classList.remove('selected'));
                    updateUI();
                    console.log('Switched to signup tab and reset form.');
                }
            });
        }

        // --- File Upload Helper Function ---
        async function uploadFile(userId, fileInputId, documentType) {
            const fileInput = document.getElementById(fileInputId);
            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                console.warn(`No file selected for ${documentType} (ID: ${fileInputId}). Skipping upload.`);
                return {
                    success: true,
                    message: `No file uploaded for ${documentType}.`
                };
            }

            const file = fileInput.files[0];
            const formData = new FormData();
            formData.append('user_id', userId);
            formData.append('document_type', documentType);
            formData.append('document', file);

            console.log(`Attempting to upload file for ${documentType}...`);
            try {
                const response = await fetch('backend/upload_document.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                if (!data.success) {
                    console.error(`Error uploading ${documentType}:`, data.message);
                } else {
                    console.log(`Successfully uploaded ${documentType}.`);
                }
                return data;
            } catch (error) {
                console.error('Network error during file upload:', error);
                return {
                    success: false,
                    message: `Network error during ${documentType} upload.`
                };
            }
        }

        // --- Final Registration Form Submission ---
        signupForm.addEventListener('submit', async(event) => {
            event.preventDefault();
            console.log('Signup form submission attempted.');
            hideFormMessage(signupForm);

            // Ensure all required fields on the current step are valid
            if (!validateStep(currentStep)) {
                displayFormMessage(signupForm, 'Please correct the errors on this step before submitting.', 'danger');
                console.log('Final submission aborted due to validation errors on current step.');
                return;
            }

            // Collect all form data dynamically
            const formData = new FormData(signupForm);
            const data = {};
            formData.forEach((value, key) => {
                // Handle checkboxes: explicitly set to true/false based on checked state
                const checkbox = signupForm.querySelector(`[name="${key}"][type="checkbox"]`);
                if (checkbox) {
                    data[key] = checkbox.checked ? 1 : 0;
                } else if (!signupForm.querySelector(`[name="${key}"][type="file"]`)) { // Exclude file inputs
                    data[key] = value;
                }
            });

            // Add values from virtual keypad for passwords
            data.password = getSignupPasswordValue('signupPassword');
            data.confirm_password = getSignupPasswordValue('confirmPassword');
            data.account_type = selectedAccountType;

            console.log('Submitting registration data (JSON payload):', data);

            try {
                const response = await fetch('backend/register.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                });

                const registerResult = await response.json();
                console.log('Registration API response:', registerResult);

                if (response.ok) {
                    if (registerResult.success) {
                        const userId = registerResult.user_id;

                        // Identify relevant file inputs based on account type
                        const fileInputsConfig = [{
                            id: 'proof_of_address',
                            type: 'proof_of_address'
                        }, {
                            id: 'id_document',
                            type: 'id_document'
                        }, {
                            id: 'joint_id_document',
                            type: 'joint_id_document',
                            accountType: 'joint'
                        }, {
                            id: 'incorporation_cert',
                            type: 'incorporation_cert',
                            accountType: 'business'
                        }, {
                            id: 'guardian_id_document',
                            type: 'guardian_id_document',
                            accountType: 'teen'
                        }, ];

                        const fileUploadPromises = [];
                        for (const input of fileInputsConfig) {
                            const fileEl = document.getElementById(input.id);
                            // Only attempt upload if file element exists AND is relevant to the selected account type
                            const isRelevant = fileEl && (!input.accountType || input.accountType === selectedAccountType);

                            if (isRelevant) {
                                // Add check if a file was actually selected for the input
                                if (fileEl.files && fileEl.files.length > 0) {
                                    fileUploadPromises.push(uploadFile(userId, input.id, input.type));
                                } else {
                                    console.log(`File input ${input.id} skipped (no file selected).`);
                                }
                            } else {
                                console.log(`File input ${input.id} skipped (not relevant to selected account type).`);
                            }
                        }

                        const uploadResults = await Promise.allSettled(fileUploadPromises);

                        let allUploadsSuccessful = true;
                        uploadResults.forEach(result => {
                            if (result.status === 'rejected' || !result.value?.success) { // Safely access .value.success
                                allUploadsSuccessful = false;
                                console.error('Individual file upload failed:', result.reason || result.value?.message || 'Unknown error');
                            }
                        });

                        if (allUploadsSuccessful) {
                            modalTextContent.textContent = registerResult.message || 'Your application has been successfully submitted! We will review it shortly and get back to you.';
                            signupSuccessModal.show();
                            
                            // Listen for modal closure to switch tabs
                            signupSuccessModal._element.addEventListener('hidden.bs.modal', function onModalHidden() {
                                // Remove the event listener to prevent multiple triggers
                                signupSuccessModal._element.removeEventListener('hidden.bs.modal', onModalHidden);
                                
                                // Reset form and switch to login tab
                                signupForm.reset();
                                currentStep = 0;
                                selectedAccountType = '';
                                if (step1NextButton) step1NextButton.disabled = true;
                                accountTypeCards.forEach(c => c.classList.remove('selected'));
                                updateUI();
                                console.log('Registration and all relevant file uploads successful. Switching to Login Tab.');

                                const loginTabButton = document.getElementById('pills-login-tab');
                                if (loginTabButton) {
                                    const tab = new bootstrap.Tab(loginTabButton);
                                    tab.show();
                                }
                            });

                        } else {
                            modalTextContent.textContent = 'Account created, but some documents failed to upload. Please try uploading them later or contact support.';
                            signupSuccessModal.show();
                            signupForm.reset();
                            currentStep = 0;
                            selectedAccountType = '';
                            if (step1NextButton) step1NextButton.disabled = true;
                            accountTypeCards.forEach(c => c.classList.remove('selected'));
                            updateUI();
                            console.error('Registration successful, but some file uploads failed.');
                        }
                    } else {
                        // Backend returned success: false
                        // --- CRITICAL CHANGE: Display specific errors from backend ---
                        let errorMessage = registerResult.message || 'Registration failed. Please try again.';
                        if (registerResult.errors && Object.keys(registerResult.errors).length > 0) {
                            // Concatenate all specific field errors
                            errorMessage = Object.values(registerResult.errors).join('\n');
                        }
                        displayFormMessage(signupForm, errorMessage, 'danger');
                        console.error('Registration failed:', registerResult.message, registerResult.errors);
                    }
                } else {
                    // Non-OK HTTP response (e.g., 400, 500)
                    displayFormMessage(signupForm, registerResult.message || 'An error occurred during registration. Please try again.', 'danger');
                    console.error('HTTP Error during registration:', response.status, registerResult);
                }
            } catch (error) {
                console.error('Registration submission fetch error:', error);
                displayFormMessage(signupForm, `Network error: ${error.message || 'Please try again later.'}`, 'danger');
            }
        });

        // Initialize UI on load
        updateUI();
    }

    // --- Bootstrap Tab Event Listeners (for debugging) ---
    const loginTab = document.getElementById('pills-login-tab');
    const signupTab = document.getElementById('pills-signup-tab');

    if (loginTab) {
        loginTab.addEventListener('shown.bs.tab', function (event) {
            console.log('Bootstrap Event: Login Tab is now active!');
            console.log('Previously active tab:', event.relatedTarget?.id);
        });
    }

    if (signupTab) {
        signupTab.addEventListener('shown.bs.tab', function (event) {
            console.log('Bootstrap Event: Create Account Tab is now active!');
            console.log('Previously active tab:', event.relatedTarget?.id);
            // Ensure the multi-step form is reset and its UI updated whenever the tab is shown
            // This ensures a clean state if the user navigates between tabs.
            if (signupForm) { // Make sure signupForm is defined before trying to use it
                currentStep = 0;
                selectedAccountType = '';
                if (document.getElementById('step1NextButton')) { // Safely check for step1NextButton
                    document.getElementById('step1NextButton').disabled = true;
                }
                document.querySelectorAll('.account-type-card').forEach(c => c.classList.remove('selected'));
                updateUI();
                console.log('Multi-step form reset and UI updated on tab switch.');
            }
        });
    }

    // --- Dashboard Specific Logic (User & Admin) ---
    // Only runs if a #wrapper element exists, indicating a dashboard page
    if (document.getElementById("wrapper")) {
        console.log('Wrapper element found - dashboard logic active.');
        const sidebarToggle = document.getElementById("sidebarToggle");
        const wrapper = document.getElementById("wrapper");
        if (sidebarToggle && wrapper) {
            sidebarToggle.addEventListener("click", function() {
                wrapper.classList.toggle("toggled");
                console.log('Sidebar toggle clicked.');
            });
        }

        const userSidebarNav = document.getElementById("sidebar-nav");
        if (userSidebarNav) {
            console.log('User sidebar nav found.');
            const contentSections = document.querySelectorAll(".dashboard-content");
            const pageTitle = document.getElementById("page-title");
            const spaLinks = document.querySelectorAll('.spa-link');

            spaLinks.forEach(link => {
                if (link.href.includes('index.html')) return; // Skip external/index links for SPA behavior

                link.addEventListener("click", function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute("href").substring(1);
                    console.log(`User SPA link clicked: ${targetId}`);

                    document.querySelectorAll("#sidebar-nav .list-group-item").forEach(navLink => {
                        navLink.classList.remove("active");
                    });
                    this.classList.add("active");

                    contentSections.forEach(section => {
                        section.classList.toggle("d-none", section.id !== targetId);
                        console.log(`Section ${section.id} visibility toggled.`);
                    });

                    if (pageTitle) {
                        const iconClone = this.querySelector('i')?.cloneNode(true);
                        const linkText = this.textContent.trim();
                        pageTitle.innerHTML = '';
                        if (iconClone) pageTitle.appendChild(iconClone);
                        pageTitle.append(` ${linkText}`);
                        console.log(`Page title updated to: ${linkText}`);
                    }
                });
            });

            const freezeCardSwitch = document.getElementById('freezeCardSwitch');
            if (freezeCardSwitch) {
                freezeCardSwitch.addEventListener('change', function() {
                    alert(this.checked ? 'Your card has been temporarily frozen.' : 'Your card has been unfrozen.');
                    console.log(`Freeze card switch changed: ${this.checked ? 'Frozen' : 'Unfrozen'}`);
                });
            }

            const editProfileBtn = document.getElementById('editProfileBtn');
            const saveProfileBtn = document.getElementById('saveProfileBtn');
            const profileFieldset = document.getElementById('profileFieldset');

            if (editProfileBtn && saveProfileBtn && profileFieldset) {
                editProfileBtn.addEventListener('click', function() {
                    profileFieldset.disabled = false;
                    editProfileBtn.classList.add('d-none');
                    saveProfileBtn.classList.remove('d-none');
                    console.log('Edit profile mode enabled.');
                });
                saveProfileBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    profileFieldset.disabled = true;
                    saveProfileBtn.classList.add('d-none');
                    editProfileBtn.classList.remove('d-none');
                    alert('Profile updated successfully!');
                    console.log('Profile updated (simulation).');
                });
            }

            const locationSpans = document.querySelectorAll('.login-location');
            if (locationSpans.length > 0 && navigator.geolocation) {
                console.log('Attempting to get geolocation for login locations.');
                navigator.geolocation.getCurrentPosition(position => {
                    const lat = position.coords.latitude.toFixed(4);
                    const lon = position.coords.longitude.toFixed(4);
                    locationSpans.forEach(span => { span.textContent = `Lat: ${lat}, Lon: ${lon}`; });
                    console.log(`Geolocation found: Lat ${lat}, Lon ${lon}`);
                }, () => {
                    locationSpans.forEach(span => { span.textContent = 'Location unavailable'; });
                    console.warn('Geolocation unavailable.');
                });
            }

            const savePasswordBtn = document.getElementById('savePasswordBtn');
            const changePasswordModalEl = document.getElementById('changePasswordModal');
            if (savePasswordBtn && changePasswordModalEl) {
                const changePasswordModal = new bootstrap.Modal(changePasswordModalEl);
                savePasswordBtn.addEventListener('click', function() {
                    const newPass = document.getElementById('modalNewPassword').value;
                    const confirmPass = document.getElementById('modalConfirmPassword').value;
                    if (newPass && newPass === confirmPass) {
                        alert('Password changed successfully!');
                        changePasswordModal.hide();
                        document.getElementById('changePasswordForm')?.reset();
                        console.log('User password changed (simulation).');
                    } else {
                        alert('Passwords do not match or are empty. Please try again.');
                        console.warn('User password change failed: mismatch or empty.');
                    }
                });
            }
        }

        const adminSidebarNav = document.getElementById("admin-sidebar-nav");
        if (adminSidebarNav) {
            console.log('Admin sidebar nav found.');
            const contentSections = document.querySelectorAll(".admin-content");
            const adminPageTitle = document.getElementById("admin-page-title");
            const adminSpaLinks = document.querySelectorAll('.admin-spa-link');

            adminSpaLinks.forEach(link => {
                link.addEventListener("click", function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute("href").substring(1);
                    console.log(`Admin SPA link clicked: ${targetId}`);
                    adminSpaLinks.forEach(navLink => nav.classList.remove('active'));
                    this.classList.add('active');
                    contentSections.forEach(section => {
                        section.classList.toggle("d-none", section.id !== targetId);
                    });
                    if (adminPageTitle) {
                        const iconClone = this.querySelector('i')?.cloneNode(true);
                        const linkText = this.textContent.trim();
                        adminPageTitle.innerHTML = '';
                        if (iconClone) adminPageTitle.appendChild(iconClone);
                        adminPageTitle.append(` ${linkText}`);
                        console.log(`Page title updated to: ${linkText}`);
                    }

                    if (targetId === 'user-management-section') {
                        loadUsers();
                        console.log('Loading users for admin panel.');
                    }
                });
            });

            const createUserModalEl = document.getElementById('createUserModal');
            const addFundsModalEl = document.getElementById('addFundsModal');
            const viewUserModalEl = document.getElementById('viewUserModal');
            const viewTicketModalEl = document.getElementById('viewTicketModal');

            if (createUserModalEl) {
                const createUserModal = new bootstrap.Modal(createUserModalEl);
                const accNumInput = document.getElementById('adminNewUserAccNum');
                createUserModalEl.addEventListener('show.bs.modal', function() {
                    const randomAccNum = Math.floor(1000000000 + Math.random() * 9000000000);
                    if (accNumInput) accNumInput.value = randomAccNum;
                    console.log('Create user modal shown, random account number generated.');
                });
                document.getElementById('saveUserBtn')?.addEventListener('click', function() {
                    alert('New user account created (simulation).');
                    createUserModal.hide();
                    document.getElementById('adminCreateUserForm')?.reset();
                    loadUsers();
                    console.log('New user simulated creation.');
                });
            }

            if (addFundsModalEl) {
                const addFundsModal = new bootstrap.Modal(addFundsModalEl);
                addFundsModalEl.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const userRow = button.closest('tr');
                    const userName = userRow?.dataset.userName;
                    const userId = userRow?.dataset.userId;
                    const addFundsUserNameInput = document.getElementById('addFundsUserName');
                    if (addFundsUserNameInput) addFundsUserNameInput.value = `${userName || ''} (${userId || ''})`;
                    console.log(`Add funds modal shown for user: ${userName} (${userId})`);
                });
                document.getElementById('confirmAddFundsBtn')?.addEventListener('click', function() {
                    alert('Funds added (simulation).');
                    addFundsModal.hide();
                    document.getElementById('addFundsForm')?.reset();
                    console.log('Funds added simulated.');
                });
            }

            if (viewUserModalEl) {
                viewUserModalEl.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const userRow = button.closest('tr');
                    const userName = userRow?.dataset.userName;
                    const viewUserNameSpan = document.getElementById('viewUserName');
                    if (viewUserNameSpan) viewUserNameSpan.textContent = userName || '';
                    console.log(`View user modal shown for user: ${userName}`);
                });
            }

            if (viewTicketModalEl) {
                viewTicketModalEl.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const ticketRow = button.closest('tr');
                    if (ticketRow) {
                        document.getElementById('ticketId').textContent = ticketRow.dataset.ticketId || '';
                        document.getElementById('ticketUser').textContent = ticketRow.dataset.ticketUser || '';
                        document.getElementById('ticketSubject').textContent = ticketRow.dataset.ticketSubject || '';
                        document.getElementById('ticketMessage').textContent = ticketRow.dataset.ticketMessage || '';
                        console.log(`View ticket modal shown for ticket: ${ticketRow.dataset.ticketId}`); // Corrected console log
                    }
                });
            }

            function loadUsers() {
                fetch('backend/api/get_users.php')
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        const userTableBody = document.querySelector('#user-management-section tbody');
                        if (!userTableBody) {
                            console.error('User table body not found.');
                            return;
                        }
                        userTableBody.innerHTML = '';
                        if (data.length === 0) {
                            userTableBody.innerHTML = '<tr><td colspan="7" class="text-center">No users found.</td></tr>';
                            console.log('No users found to load.');
                            return;
                        }
                        data.forEach(user => {
                            const row = `
                                <tr class="user-row" style="cursor: pointer;" data-bs-toggle="modal" data-bs-target="#viewUserModal" data-user-id="${user.user_id}" data-user-name="${user.full_name}">
                                    <td>${user.user_id}</td>
                                    <td>${user.full_name}</td>
                                    <td>${user.email}</td>
                                    <td>${new Date(user.date_joined).toLocaleDateString()}</td>
                                    <td><span class="badge bg-${user.status === 'Active' ? 'success' : 'warning'}">${user.status}</span></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-success me-1" title="Add Funds" data-bs-toggle="modal" data-bs-target="#addFundsModal" data-user-name="Jane Doe" data-user-id="USR_XYZ"><i class="bi bi-cash-coin"></i></button>
                                    </td>
                                </tr>`;
                            userTableBody.innerHTML += row;
                        });
                        console.log(`${data.length} users loaded into admin panel.`);
                    })
                    .catch(error => console.error('Error fetching users:', error));
            }

            loadUsers();
        }
    }

});