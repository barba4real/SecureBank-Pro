<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';
// require_once '../../backend/admin_customer_integration.php'; // Commented out - file missing on server

// Applications now use centralized approve_application.php for approval logic

// Handle rejection actions (approval now handled by centralized approve_application.php)
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'reject') {
    try {
        $app_id = intval($_POST['app_id']);
        $notes = $_POST['notes'] ?? '';
        $stmt = $conn->prepare("UPDATE applications SET status = 'rejected', notes = ?, processed_by = ? WHERE id = ?");
        $admin_id = $_SESSION['admin_id'] ?? 1;
        $stmt->bind_param('sii', $notes, $admin_id, $app_id);
        if ($stmt->execute()) {
            $success = "Demande rejetée";
        } else {
            $error = "Erreur lors du rejet de la demande";
        }
    } catch (Exception $e) {
        $error = "Erreur lors du traitement de la demande: " . $e->getMessage();
    }
}

// Get applications with proper structure
$filter = $_GET['filter'] ?? 'pending';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$sql = "SELECT * FROM applications WHERE status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('sii', $filter, $limit, $offset);
$stmt->execute();
$applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get counts
$counts = [];
foreach (['pending', 'approved', 'rejected'] as $status) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE status = ?");
    $stmt->bind_param('s', $status);
    $stmt->execute();
    $counts[$status] = $stmt->get_result()->fetch_assoc()['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes - EurosBanks Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/console.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header_navigation.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar_navigation.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
                    <h1 class="h2"><i class="fas fa-file-contract me-2"></i>Demandes</h1>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-warning"><?= $counts['pending'] ?></h3>
                                <p>En Attente</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-success"><?= $counts['approved'] ?></h3>
                                <p>Approuvées</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3 class="text-danger"><?= $counts['rejected'] ?></h3>
                                <p>Rejetées</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">En Attente</a>
                    <a href="?filter=approved" class="btn <?= $filter === 'approved' ? 'btn-success' : 'btn-outline-success' ?>">Approuvées</a>
                    <a href="?filter=rejected" class="btn <?= $filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger' ?>">Rejetées</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Type</th>
                                <th>Demandeur</th>
                                <th>Email</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                            <?php 
                            $data = json_decode($app['form_data'], true);
                            $name = '';
                            $email = '';
                            switch ($app['application_type']) {
                                case 'personal':
                                case 'student':
                                case 'teen':
                                    $name = ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '');
                                    $email = $data['email_address'] ?? $data['email'] ?? '';
                                    break;
                                case 'business':
                                case 'corporate':
                                    $name = $data['contact_name'] ?? '';
                                    $email = $data['contact_email'] ?? '';
                                    break;
                                case 'joint':
                                    $name = ($data['holder1_first_name'] ?? '') . ' ' . ($data['holder1_last_name'] ?? '');
                                    $email = $data['holder1_email'] ?? '';
                                    break;
                            }
                            ?>
                            <tr>
                                <td><?= $app['id'] ?></td>
                                <td><span class="badge bg-info"><?= ucfirst($app['application_type']) ?></span></td>
                                <td><?= htmlspecialchars($name) ?></td>
                                <td><?= htmlspecialchars($email) ?></td>
                                <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
                                <td>
                                    <?php
                                    $badge_class = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'];
                                    echo '<span class="badge bg-' . $badge_class[$app['status']] . '">' . ucfirst($app['status']) . '</span>';
                                    ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="viewApplication(<?= $app['id'] ?>)">Voir</button>
                                    <?php if ($app['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="approveApplication(<?= $app['id'] ?>)">Approuver</button>
                                    <button class="btn btn-sm btn-danger" onclick="rejectApplication(<?= $app['id'] ?>)">Rejeter</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    
    <!-- View Application Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails de la Demande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="applicationDetails"></div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewApplication(id) {
            const applications = <?= json_encode($applications, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
            const app = applications.find(a => a.id == id);
            if (app) {
                const data = JSON.parse(app.form_data);
                let html = `<h6>Application Type: ${app.application_type}</h6><hr>`;
                for (const [key, value] of Object.entries(data)) {
                    if (key !== 'uploaded_files' && key !== 'csrf_token') {
                        html += `<p><strong>${key.replace(/_/g, ' ')}:</strong> ${value}</p>`;
                    }
                }
                document.getElementById('applicationDetails').innerHTML = html;
                new bootstrap.Modal(document.getElementById('viewModal')).show();
            }
        }
        
        function approveApplication(id) {
            if (confirm('Approuver cette demande?')) {
                fetch('approve_application.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({app_id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Demande approuvée avec succès!');
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Erreur réseau: ' + error.message);
                });
            }
        }
        
        function rejectApplication(id) {
            const notes = prompt('Raison du rejet:');
            if (notes) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input name="action" value="reject"><input name="app_id" value="${id}"><input name="notes" value="${notes}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
<?php
// Include shared password modal (French version lives in fr/includes)
require_once __DIR__ . '/includes/change_password_modal.php';
?>
</body>
</html>