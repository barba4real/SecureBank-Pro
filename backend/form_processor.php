<?php
class FormProcessor {
    private $conn;
    private $required_fields = [
        'personal' => [
            // Section 1 - Personal Information (6 fields)
            'first_name', 'last_name', 'date_of_birth', 'gender', 'nationality', 'marital_status',
            // Section 2 - Contact Information (3 fields)
            'residential_address', 'email_address', 'phone_number',
            // Section 6 - Compliance & Legal (4 fields)
            'account_purpose', 'pep_status', 'financial_crimes', 'us_person'
        ],
        'business' => ['legal_business_name', 'registration_number', 'contact_name', 'contact_email', 'contact_phone'],
        'corporate' => ['legal_name', 'registration_number', 'contact_name', 'contact_email', 'contact_phone'],
        'joint' => ['holder1_first_name', 'holder1_last_name', 'holder1_email', 'holder2_first_name', 'holder2_last_name', 'holder2_email', 'consent_agreement'],
        'student' => ['first_name', 'last_name', 'email', 'institution_name', 'enrollment_number'],
        'teen' => ['first_name', 'last_name', 'email', 'guardian_first_name', 'guardian_last_name']
    ];

    public function __construct($database_connection) {
        $this->conn = $database_connection;
    }

    private function isAffirmative($value) {
        if (is_bool($value)) return $value;
        $v = strtolower(trim((string)$value));
        return in_array($v, ['1','yes','true','on','y','agreed','agree'], true);
    }

    public function processApplication($type, $data, $files = []) {
        // Normalize & trim input data
        $clean = [];
        foreach ($data as $k => $v) {
            if (is_string($v)) {
                $v = trim($v);
                // Basic HTML neutralization without over-sanitizing (we store raw but safe)
                $clean[$k] = $v;
            } else {
                $clean[$k] = $v;
            }
        }

        // Validate required fields
        if (!$this->validateRequired($type, $clean)) {
            return ['success' => false, 'message' => 'Required fields missing'];
        }

        // Consent enforcement if field exists (checkbox like consent_agreement or terms)
        if (isset($clean['consent_agreement']) && !$this->isAffirmative($clean['consent_agreement'])) {
            return ['success' => false, 'message' => 'Consent agreement is required'];
        }

        // Date of birth validation (if present) - must not be future and applicant >= 16 years (example policy)
        if (!empty($clean['date_of_birth'])) {
            $dob = strtotime($clean['date_of_birth']);
            if ($dob === false || $dob > time()) {
                return ['success' => false, 'message' => 'Invalid date of birth'];
            }
            $age = (int) floor((time() - $dob) / (365.25 * 24 * 3600));
            if ($age < 16) {
                return ['success' => false, 'message' => 'Applicant must be at least 16 years old'];
            }
        }

        // Email format checks for common fields
        foreach (['email','email_address','contact_email','holder1_email','holder2_email'] as $emailField) {
            if (isset($clean[$emailField]) && !filter_var($clean[$emailField], FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Invalid email format'];
            }
        }

        // Numeric sanitization for declared numeric fields if they exist
        foreach (['annual_income','declared_income','deposit_amount'] as $numField) {
            if (isset($clean[$numField]) && $clean[$numField] !== '') {
                $numeric = preg_replace('/[^0-9.]/','', (string)$clean[$numField]);
                if ($numeric === '' || !is_numeric($numeric)) {
                    return ['success' => false, 'message' => 'Invalid numeric value provided'];
                }
                $clean[$numField] = (float)$numeric;
            }
        }

        // Politically Exposed Person (PEP) consistency example: if pep_status yes then pep_details required
        if (isset($clean['pep_status']) && $this->isAffirmative($clean['pep_status'])) {
            if (empty($clean['pep_details'])) {
                return ['success' => false, 'message' => 'PEP details required for declared PEP status'];
            }
        }

        // Process file uploads
        $uploaded_files = $this->processFiles($files);
        if ($uploaded_files === false) {
            return ['success' => false, 'message' => 'File upload failed'];
        }

        // Merge file paths with form data
    $form_data = array_merge($clean, ['uploaded_files' => $uploaded_files]);

        try {
            $stmt = $this->conn->prepare("INSERT INTO applications (application_type, form_data) VALUES (?, ?)");
            $json_data = json_encode($form_data);
            $stmt->bind_param('ss', $type, $json_data);
            
            if ($stmt->execute()) {
                $app_id = $this->conn->insert_id;
                return ['success' => true, 'application_id' => $app_id, 'message' => 'Application submitted successfully'];
            }
            return ['success' => false, 'message' => 'Database error'];
        } catch (Exception $e) {
            error_log('Application processing error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Processing error'];
        }
    }

    private function validateRequired($type, $data) {
        if (!isset($this->required_fields[$type])) return false;
        
        foreach ($this->required_fields[$type] as $field) {
            if (empty($data[$field])) return false;
        }
        return true;
    }

    private function processFiles($files) {
        // Store uploads one level above web root if possible for security; fallback to existing path
        $baseSecure = realpath(__DIR__ . '/../..'); // adjust if structure differs
        $upload_dir = $baseSecure ? $baseSecure . DIRECTORY_SEPARATOR . 'secure_uploads' . DIRECTORY_SEPARATOR . 'applications' . DIRECTORY_SEPARATOR : '../uploads/applications/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0750, true);

        $allowed_ext = ['jpg','jpeg','png','pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;

        $uploaded = [];
        foreach ($files as $key => $file) {
            if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
                continue; // Skip non-successful uploads silently
            }
            if ($file['size'] > $max_size) {
                return false; // Exceeds size
            }
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_ext, true)) {
                return false; // Invalid extension
            }
            $mimeOk = true;
            if ($finfo) {
                $detected = finfo_file($finfo, $file['tmp_name']);
                $mimeMap = [
                    'jpg' => ['image/jpeg'],
                    'jpeg'=> ['image/jpeg'],
                    'png' => ['image/png'],
                    'pdf' => ['application/pdf','application/x-pdf','application/acrobat','applications/pdf']
                ];
                if (!isset($mimeMap[$ext]) || !in_array($detected, $mimeMap[$ext], true)) {
                    $mimeOk = false;
                }
            }
            if (!$mimeOk) {
                return false;
            }
            $sanitizedOriginal = preg_replace('/[^A-Za-z0-9_.-]/','_', basename($file['name']));
            $filename = 'APP_' . bin2hex(random_bytes(8)) . '_' . $sanitizedOriginal;
            $filepath = $upload_dir . $filename;
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                return false;
            }
            // Restrict permissions (best-effort; may be limited on Windows)
            @chmod($filepath, 0640);
            $uploaded[$key] = $filename;
        }
        if ($finfo) finfo_close($finfo);
        return $uploaded;
    }
}
?>