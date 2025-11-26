<?php
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';


// Ensure user_documents table has required columns
try {
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending'");
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS verified_by VARCHAR(100)");
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS verified_at TIMESTAMP NULL");
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS rejection_reason TEXT");
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS file_name VARCHAR(255)");
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS document_type VARCHAR(50)");
    $conn->query("ALTER TABLE user_documents ADD COLUMN IF NOT EXISTS uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
} catch (Exception $e) {
    // Columns may already exist
}

// Handle document actions
if ($_POST && isset($_POST['action'])) {
    $action = $_POST['action'];
    $doc_id = $_POST['doc_id'] ?? '';
    
    try {
        if ($action === 'verify') {
            $conn->query("UPDATE user_documents SET verification_status = 'verified', verified_by = '" . getAdminName() . "', verified_at = NOW() WHERE document_id = '$doc_id'");
            $success = "Document verified successfully";
        } elseif ($action === 'reject') {
            $reason = $_POST['reason'] ?? 'No reason provided';
            $conn->query("UPDATE user_documents SET verification_status = 'rejected', rejection_reason = '$reason', verified_by = '" . getAdminName() . "', verified_at = NOW() WHERE document_id = '$doc_id'");
            $success = "Document rejected";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get document statistics
$stats = ['total_documents' => 0, 'pending_documents' => 0, 'verified_documents' => 0, 'rejected_documents' => 0];
try {
    $result = $conn->query("SELECT COUNT(*) as total FROM user_documents");
    $stats['total_documents'] = $result ? $result->fetch_assoc()['total'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as pending FROM user_documents WHERE verification_status = 'pending'");
    $stats['pending_documents'] = $result ? $result->fetch_assoc()['pending'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as verified FROM user_documents WHERE verification_status = 'verified'");
    $stats['verified_documents'] = $result ? $result->fetch_assoc()['verified'] : 0;
    
    $result = $conn->query("SELECT COUNT(*) as rejected FROM user_documents WHERE verification_status = 'rejected'");
    $stats['rejected_documents'] = $result ? $result->fetch_assoc()['rejected'] : 0;
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// Get documents with user info
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$documents = [];

try {
    $sql = "SELECT ud.*, u.full_name, u.email, u.user_id 
            FROM user_documents ud 
            LEFT JOIN users u ON ud.user_id = u.user_id";
    
    $conditions = [];
    if ($search) {
        $conditions[] = "(u.full_name LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.document_type LIKE '%$search%')";
    }
    
    if ($filter !== 'all') {
        $conditions[] = "ud.verification_status = '$filter'";
    }
    
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(' AND ', $conditions);
    }
    
    $sql .= " ORDER BY ud.uploaded_at DESC";
    
    $result = $conn->query($sql);
    $documents = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $doc_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Documents - EurosBanks Console</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="../../js/floating-language-widget.js"></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 2px 4px rgba(0,0,0,.1);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">
                <i class="fas fa-university me-2"></i>EurosBanks Console
            </span>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield me-1"></i>Welcome, <strong><?= htmlspecialchars(getAdminName(), ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" onclick="openChangePasswordModal()">
                    <i class="fas fa-key me-1"></i>Change Password
                </button>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">
            <nav id="sidebar" class="col-md-2 d-md-block sidebar" role="navigation" aria-label="Main navigation">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column" role="menubar">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="fas fa-users me-2"></i>Customers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="transactions.php">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kyc_management.php">
                                <i class="fas fa-id-card me-2"></i>KYC Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="document_management.php">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="loans.php">
                                <i class="fas fa-hand-holding-usd me-2"></i>Loans
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="funds.php">
                                <i class="fas fa-money-bill-wave me-2"></i>Fund Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="token_logs.php">
                                <i class="fas fa-key me-2"></i>Token Logs
                            </a>
                        </li>
                        <?php if (isSuperAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="database_manager.php">
                                <i class="fas fa-database me-2"></i>Database Manager
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff.php">
                                <i class="fas fa-user-tie me-2"></i>Staff Management
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
                    <div>
                        <h1 class="h2 mb-0">
                            <i class="fas fa-file-alt me-2 text-primary"></i>Document Management
                        </h1>
                        <p class="text-muted mb-0">Review and verify customer documents</p>
                    </div>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary d-md-none me-2" onclick="toggleSidebar()" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="sidebar">
                            <i class="fas fa-bars" aria-hidden="true"></i>
                        </button>
                        <button class="btn btn-success btn-sm me-2" aria-label="Export documents">
                            <i class="fas fa-download me-1" aria-hidden="true"></i>Export Documents
                        </button>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">Error: <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger">Database Error: <?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card" role="region" aria-labelledby="total-docs-label">
                            <div class="card-body text-center">
                                <h3 class="text-primary" aria-label="<?= $stats['total_documents'] ?> total documents"><?= $stats['total_documents'] ?></h3>
                                <p class="text-muted mb-0" id="total-docs-label">Total Documents</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?= $stats['pending_documents'] ?></h3>
                                <p class="text-muted mb-0">Pending Review</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['verified_documents'] ?></h3>
                                <p class="text-muted mb-0">Verified</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h3 class="text-danger"><?= $stats['rejected_documents'] ?></h3>
                                <p class="text-muted mb-0">Rejected</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <form method="GET" class="d-flex">
                            <input type="text" class="form-control me-2" name="search" 
                                   placeholder="Search documents, customers..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   aria-label="Search documents and customers">
                            <button type="submit" class="btn btn-primary" aria-label="Search">
                                <i class="fas fa-search" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <div class="btn-group w-100" role="group">
                            <a href="?filter=all<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>">All</a>
                            <a href="?filter=pending<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">Pending</a>
                            <a href="?filter=verified<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'verified' ? 'btn-success' : 'btn-outline-success' ?>">Verified</a>
                            <a href="?filter=rejected<?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn <?= $filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejected</a>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-mobile-stack table-mobile-stack table-hover mb-0" role="table" aria-label="Documents list">
                                <thead>
                                    <tr>
                                        <th scope="col">Document</th>
                                        <th scope="col">Customer</th>
                                        <th scope="col">Type</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Uploaded</th>
                                        <th scope="col">Verified By</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($documents)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            <i class="fas fa-file-alt fa-2x mb-2"></i><br>
                                            No documents found
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($documents as $doc): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-file-pdf text-danger me-2"></i>
                                            <strong><?= htmlspecialchars($doc['file_name'] ?? 'Unknown') ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($doc['document_id']) ?></small>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($doc['full_name'] ?? 'N/A') ?></strong><br>
                                            <small><?= htmlspecialchars($doc['email'] ?? 'N/A') ?></small>
                                        </td>
                                        <td>
                                            <?php 
                                            $doc_type = $doc['document_type'] ?? 'unknown';
                                            $type_icon = $doc_type === 'passport' ? 'fa-passport' : 
                                                        ($doc_type === 'drivers_license' ? 'fa-id-card' : 
                                                        ($doc_type === 'national_id' ? 'fa-address-card' : 'fa-file'));
                                            ?>
                                            <i class="fas <?= $type_icon ?> me-1"></i>
                                            <?= ucfirst(str_replace('_', ' ', $doc_type)) ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $doc['verification_status'] ?? 'pending';
                                            $status_class = $status === 'verified' ? 'bg-success' : 
                                                           ($status === 'pending' ? 'bg-warning' : 'bg-danger');
                                            ?>
                                            <span class="badge <?= $status_class ?>"><?= ucfirst($status) ?></span>
                                            <?php if ($status === 'rejected' && !empty($doc['rejection_reason'])): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($doc['rejection_reason']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('M j, Y H:i', strtotime($doc['uploaded_at'])) ?></td>
                                        <td>
                                            <?php if (!empty($doc['verified_by'])): ?>
                                                <strong><?= htmlspecialchars($doc['verified_by']) ?></strong><br>
                                                <small><?= date('M j, Y', strtotime($doc['verified_at'])) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="width: 200px;">
                                            <div class="d-flex gap-1">
                                                <button class="btn btn-sm btn-info" onclick="viewUserDocuments('<?= $doc['user_id'] ?>')" aria-label="View all documents for <?= htmlspecialchars($doc['full_name'] ?? 'Unknown') ?>">
                                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                                </button>
                                                <?php if ($status === 'pending'): ?>
                                                <button class="btn btn-sm btn-success" onclick="verifyDocument('<?= $doc['document_id'] ?>')" aria-label="Verify document <?= htmlspecialchars($doc['file_name'] ?? 'Unknown') ?>">
                                                    <i class="fas fa-check" aria-hidden="true"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="rejectDocument('<?= $doc['document_id'] ?>')" aria-label="Reject document <?= htmlspecialchars($doc['file_name'] ?? 'Unknown') ?>">
                                                    <i class="fas fa-times" aria-hidden="true"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-secondary" onclick="downloadDocument('<?= $doc['document_id'] ?>')" aria-label="Download document <?= htmlspecialchars($doc['file_name'] ?? 'Unknown') ?>">
                                                    <i class="fas fa-download" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Document Images Modal -->
    <div class="modal fade" id="documentsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-images me-2"></i>User Documents</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="documentsContainer" class="row g-3">
                        <!-- Documents will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Document Rejection Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i>Reject Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="doc_id" id="reject_doc_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Rejection Reason *</label>
                            <select name="reason" class="form-select" required>
                                <option value="">Select reason...</option>
                                <option value="Poor image quality">Poor image quality</option>
                                <option value="Document expired">Document expired</option>
                                <option value="Information not clear">Information not clear</option>
                                <option value="Document type not accepted">Document type not accepted</option>
                                <option value="Suspected fraud">Suspected fraud</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            This action will permanently reject the document.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .sidebar {
            position: fixed;
            top: 56px;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            border-right: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0 25px 25px 0;
            transform: translateX(-100%);
            transition: transform 0.3s ease;
        }
        
        .sidebar.show {
            transform: translateX(0);
        }
        
        @media (min-width: 768px) {
            .sidebar {
                transform: translateX(0);
            }
        }
        
        @media (max-width: 767px) {
            .card {
                margin-bottom: 1rem;
            }
            
            .btn-sm {
                font-size: 0.75rem;
                padding: 0.25rem 0.5rem;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .d-flex.gap-1 {
                flex-wrap: wrap;
                gap: 0.25rem !important;
            }
        }
        
        .sidebar .nav-link {
            color: #5a5c69;
            padding: 1rem 1.5rem;
            border-radius: 20px;
            margin: 0.5rem 1rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-weight: 500;
        }
        
        .sidebar .nav-link:hover {
            color: white;
            transform: translateX(8px) scale(1.02);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
            transform: translateX(5px);
        }
        
        .card {
            border: none;
            border-radius: 25px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            transition: all 0.4s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(31, 38, 135, 0.5);
        }
        
        .table {
            border-radius: 20px;
            overflow: hidden;
        }
        
        .table th {
            font-weight: 600;
            color: #2d3748;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: none;
            padding: 1rem;
        }
        
        .table td {
            border: none;
            padding: 1rem;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }
        
        .btn {
            border-radius: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        
        .badge {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 25px;
        }
        
        .document-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .document-image:hover {
            transform: scale(1.05);
        }
        
        .document-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            background: white;
        }
    </style>
    
    <script>
        function viewUserDocuments(userId) {
            fetch('../../backend/api/get_user_documents.php?user_id=' + userId)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert('Error: ' + data.error);
                        return;
                    }
                    
                    const container = document.getElementById('documentsContainer');
                    container.innerHTML = '';
                    
                    if (data.documents.length === 0) {
                        container.innerHTML = '<div class="col-12 text-center"><p class="text-muted">No documents found for this user.</p></div>';
                    } else {
                        data.documents.forEach(doc => {
                            const docCard = `
                                <div class="col-md-4">
                                    <div class="document-card">
                                        <img src="view_document.php?id=${doc.document_id}" 
                                             class="document-image" 
                                             alt="${doc.document_type}" 
                                             onclick="openImageFullscreen('view_document.php?id=${doc.document_id}')">
                                        <h6 class="mt-2">${doc.document_type.replace('_', ' ').toUpperCase()}</h6>
                                        <small class="text-muted">${doc.file_name}</small>
                                    </div>
                                </div>
                            `;
                            container.innerHTML += docCard;
                        });
                    }
                    
                    const modal = new bootstrap.Modal(document.getElementById('documentsModal'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load documents');
                });
        }
        
        function openImageFullscreen(imageSrc) {
            window.open(imageSrc, '_blank', 'width=800,height=600');
        }
        
        function verifyDocument(docId) {
            if (confirm('Are you sure you want to verify this document?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="verify">
                    <input type="hidden" name="doc_id" value="${docId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function rejectDocument(docId) {
            document.getElementById('reject_doc_id').value = docId;
            const modal = new bootstrap.Modal(document.getElementById('rejectModal'));
            modal.show();
        }
        
        function downloadDocument(docId) {
            window.location.href = 'download_document.php?id=' + docId;
        }
        
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const isExpanded = sidebar.classList.contains('show');
            sidebar.classList.toggle('show');
            
            const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', !isExpanded);
            }
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 768 && !e.target.closest('.sidebar') && !e.target.closest('[onclick="toggleSidebar()"]')) {
                const sidebar = document.querySelector('.sidebar');
                sidebar.classList.remove('show');
                const toggleBtn = document.querySelector('[aria-controls="sidebar"]');
                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/includes/change_password_modal.php';
if (function_exists('renderChangePasswordModal')) { renderChangePasswordModal(); }
?>
