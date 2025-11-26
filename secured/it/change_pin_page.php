<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once 'auth.php';

checkCustomerAuth();
$customer_id = getCustomerId();
$customer_name = getCustomerName();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change PIN - SecureBank</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4><i class="bi bi-key me-2"></i>Change PIN</h4>
                    </div>
                    <div class="card-body">
                        <div id="message" class="alert d-none"></div>
                        
                        <div class="mb-4">
                            <h6>Current PIN</h6>
                            <div class="pin-display d-flex justify-content-center gap-2 mb-3">
                                <div class="pin-dot" id="current1"></div>
                                <div class="pin-dot" id="current2"></div>
                                <div class="pin-dot" id="current3"></div>
                                <div class="pin-dot" id="current4"></div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6>New PIN</h6>
                            <div class="pin-display d-flex justify-content-center gap-2 mb-3">
                                <div class="pin-dot" id="new1"></div>
                                <div class="pin-dot" id="new2"></div>
                                <div class="pin-dot" id="new3"></div>
                                <div class="pin-dot" id="new4"></div>
                            </div>
                        </div>
                        
                        <div class="keypad mb-4">
                            <div class="row g-2">
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="1">1</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="2">2</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="3">3</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="4">4</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="5">5</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="6">6</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="7">7</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="8">8</button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="9">9</button></div>
                                <div class="col-4"><button class="btn btn-outline-secondary w-100" id="clear"><i class="bi bi-arrow-counterclockwise"></i></button></div>
                                <div class="col-4"><button class="btn btn-outline-primary w-100 keypad-btn" data-num="0">0</button></div>
                                <div class="col-4"><button class="btn btn-outline-danger w-100" id="delete"><i class="bi bi-backspace"></i></button></div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button class="btn btn-success flex-fill" id="change-pin" disabled>Change PIN</button>
                            <a href="dashboard.php" class="btn btn-secondary">Back</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentPin = '';
        let newPin = '';
        let step = 'current'; // 'current' or 'new'
        
        function scrambleKeypad() {
            const digits = [0,1,2,3,4,5,6,7,8,9];
            const shuffled = digits.sort(() => Math.random() - 0.5);
            const keypadBtns = document.querySelectorAll('.keypad-btn');
            
            keypadBtns.forEach((btn, index) => {
                const digit = index === 9 ? shuffled[0] : shuffled[index + 1];
                btn.dataset.num = digit;
                btn.textContent = digit;
            });
        }
        
        document.querySelectorAll('.keypad-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const pin = step === 'current' ? currentPin : newPin;
                if (pin.length < 4) {
                    if (step === 'current') {
                        currentPin += this.dataset.num;
                    } else {
                        newPin += this.dataset.num;
                    }
                    updateDisplay();
                }
            });
        });
        
        document.getElementById('delete').addEventListener('click', function() {
            if (step === 'current' && currentPin.length > 0) {
                currentPin = currentPin.slice(0, -1);
            } else if (step === 'new' && newPin.length > 0) {
                newPin = newPin.slice(0, -1);
            }
            updateDisplay();
        });
        
        document.getElementById('clear').addEventListener('click', function() {
            if (step === 'current') {
                currentPin = '';
            } else {
                newPin = '';
            }
            updateDisplay();
        });
        
        document.getElementById('change-pin').addEventListener('click', function() {
            if (currentPin.length === 4 && newPin.length === 4) {
                changePin();
            }
        });
        
        function updateDisplay() {
            // Update current PIN display
            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('current' + i);
                dot.classList.toggle('filled', i <= currentPin.length);
            }
            
            // Update new PIN display
            for (let i = 1; i <= 4; i++) {
                const dot = document.getElementById('new' + i);
                dot.classList.toggle('filled', i <= newPin.length);
            }
            
            // Switch to new PIN entry after current PIN is complete
            if (currentPin.length === 4 && step === 'current') {
                step = 'new';
                showMessage('Now enter your new PIN', 'info');
                scrambleKeypad();
            }
            
            // Enable change button when both PINs are complete
            document.getElementById('change-pin').disabled = !(currentPin.length === 4 && newPin.length === 4);
        }
        
        function changePin() {
            if (newPin === '1234') {
                showMessage('PIN cannot be 1234', 'danger');
                return;
            }
            
            fetch('change_pin.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'current_pin=' + currentPin + '&new_pin=' + newPin
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('PIN changed successfully! Redirecting...', 'success');
                    setTimeout(() => window.location.href = 'dashboard.php', 2000);
                } else {
                    showMessage(data.error, 'danger');
                    currentPin = '';
                    newPin = '';
                    step = 'current';
                    updateDisplay();
                    scrambleKeypad();
                }
            })
            .catch(() => {
                showMessage('PIN change failed. Please try again.', 'danger');
            });
        }
        
        function showMessage(message, type) {
            const messageDiv = document.getElementById('message');
            messageDiv.className = `alert alert-${type}`;
            messageDiv.textContent = message;
            messageDiv.classList.remove('d-none');
            setTimeout(() => messageDiv.classList.add('d-none'), 5000);
        }
        
        // Initialize
        scrambleKeypad();
        showMessage('Enter your current PIN first', 'info');
    </script>
    
    <style>
    .pin-dot {
        width: 20px;
        height: 20px;
        border: 2px solid #dee2e6;
        border-radius: 50%;
        background: transparent;
        transition: all 0.2s;
    }
    .pin-dot.filled {
        background: #0d6efd;
        border-color: #0d6efd;
    }
    .keypad-btn {
        height: 50px;
        font-size: 1.2rem;
        font-weight: bold;
    }
    </style>
</body>
</html>