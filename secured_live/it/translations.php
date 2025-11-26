<?php
// English translations - EU Banking Compliant
$translations = [
    // Navigation & General
    'site_title' => 'SecureBank - Secure Online Banking',
    'home' => 'Home',
    'personal' => 'Personal',
    'business' => 'Business',
    'about' => 'About',
    'help' => 'Help',
    'login' => 'Log In',
    'logout' => 'Log Out',
    'register' => 'Apply Now',
    'dashboard' => 'Dashboard',
    
    // Authentication
    'login_title' => 'Secure Login',
    'login_id' => 'Login ID',
    'login_id_placeholder' => 'User ID, Email or IBAN',
    'login_id_help' => 'Enter your User ID, Email address, or IBAN account number',
    'password' => 'Password',
    'security_code' => 'Security Code',
    'remember_me' => 'Remember me for 30 days',
    'forgot_password' => 'Forgot Password?',
    'secure_login_btn' => 'Secure Login',
    'open_account' => 'Open New Account',
    
    // Account Types
    'personal_account' => 'Personal Account',
    'business_account' => 'Business Account',
    'student_account' => 'Student Account',
    'joint_account' => 'Joint Account',
    'corporate_account' => 'Corporate Account',
    'teen_account' => 'Teen Account',
    
    // Dashboard
    'welcome_back' => 'Welcome back',
    'account_balance' => 'Account Balance',
    'available_balance' => 'Available Balance',
    'recent_transactions' => 'Recent Transactions',
    'quick_actions' => 'Quick Actions',
    'transfer_money' => 'Transfer Money',
    'pay_bills' => 'Pay Bills',
    'view_statements' => 'View Statements',
    'account_settings' => 'Account Settings',
    
    // Security & Compliance
    'ssl_security' => 'Your connection is secured with 256-bit SSL encryption',
    'session_timeout' => 'Your session has expired. Please log in again.',
    
    // Error Messages
    'login_failed' => 'Invalid account number or password',
    'invalid_captcha' => 'Invalid security code',
    'all_fields_required' => 'All fields are required',
    
    // Footer & Legal
    'terms_conditions' => 'Terms & Conditions',
    'privacy_policy' => 'Privacy Policy',
    'copyright' => '© 2025 SecureBank. All rights reserved.',
    'contact_phone' => 'Need help? Contact us at +33 1 23 45 67 89',
    
    // Forms
    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'email' => 'Email Address',
    'phone' => 'Phone Number',
    'address' => 'Address',
    'submit' => 'Submit',
    'cancel' => 'Cancel',
    
    // Account Types Page
    'choose_account_type' => 'Choose Your Account Type',
    'select_account_message' => 'Select the account that best fits your banking needs',
    'account_features' => 'Account Features',
    'requirements' => 'Requirements',
    'proceed_application' => 'Proceed to Application',
    'back_to_login' => 'Back to Login',
    
    // Account Features
    'online_mobile_banking' => 'Online & Mobile Banking',
    'debit_card_included' => 'Debit Card Included',
    'unlimited_transactions' => 'Unlimited Transactions',
    'atm_access_worldwide' => 'ATM Access Worldwide',
    'overdraft_protection' => 'Overdraft Protection',
    'direct_deposit' => 'Direct Deposit',
    'dual_account_access' => 'Dual Account Access',
    'two_debit_cards' => 'Two Debit Cards',
    'shared_online_banking' => 'Shared Online Banking',
    'joint_statements' => 'Joint Statements',
    'family_savings_goals' => 'Family Savings Goals',
    'emergency_access' => 'Emergency Access',
    
    // Requirements
    'valid_government_id' => 'Valid Government ID',
    'proof_of_address' => 'Proof of Address',
    'minimum_age_18' => 'Minimum Age: 18',
    'initial_deposit_100' => 'Initial Deposit: €100',
    'both_parties_valid_id' => 'Both Parties Valid ID',
    'joint_proof_address' => 'Joint Proof of Address',
    'relationship_documentation' => 'Relationship Documentation',
    'initial_deposit_200' => 'Initial Deposit: €200',
    
    // Business Features
    'business_banking_portal' => 'Business Banking Portal',
    'multiple_user_access' => 'Multiple User Access',
    'expense_management' => 'Expense Management',
    'business_debit_cards' => 'Business Debit Cards',
    'merchant_services' => 'Merchant Services',
    'business_loans_access' => 'Business Loans Access',
    
    // Corporate Features
    'corporate_banking_suite' => 'Corporate Banking Suite',
    'treasury_management' => 'Treasury Management',
    'multi_currency_support' => 'Multi-Currency Support',
    'corporate_cards' => 'Corporate Cards',
    'credit_facilities' => 'Credit Facilities',
    'dedicated_relationship_manager' => 'Dedicated Relationship Manager',
    
    // Teen Features
    'parental_controls' => 'Parental Controls',
    'spending_limits' => 'Spending Limits',
    'educational_resources' => 'Educational Resources',
    'mobile_app_access' => 'Mobile App Access',
    'savings_goals' => 'Savings Goals',
    'realtime_notifications' => 'Real-time Notifications',
    
    // Student Features
    'student_discounts' => 'Student Discounts',
    'no_monthly_fees' => 'No Monthly Fees',
    'study_abroad_support' => 'Study Abroad Support',
    'student_loan_integration' => 'Student Loan Integration',
    'campus_atm_access' => 'Campus ATM Access',
    'graduation_benefits' => 'Graduation Benefits',
    
    // More Requirements
    'business_registration' => 'Business Registration',
    'tax_identification_number' => 'Tax Identification Number',
    'business_license' => 'Business License',
    'initial_deposit_500' => 'Initial Deposit: €500',
    'articles_of_incorporation' => 'Articles of Incorporation',
    'board_resolution' => 'Board Resolution',
    'financial_statements' => 'Financial Statements',
    'initial_deposit_5000' => 'Initial Deposit: €5,000',
    'teen_valid_id_13_17' => 'Teen Valid ID (13-17)',
    'parent_guardian_consent' => 'Parent/Guardian Consent',
    'parent_valid_id' => 'Parent Valid ID',
    'initial_deposit_25' => 'Initial Deposit: €25',
    'valid_student_id' => 'Valid Student ID',
    'school_enrollment_proof' => 'School Enrollment Proof',
    'government_id' => 'Government ID',
    'initial_deposit_50' => 'Initial Deposit: €50'
];

function t($key, $params = []) {
    global $translations;
    $text = $translations[$key] ?? $key;
    return empty($params) ? $text : strtr($text, $params);
}
?>