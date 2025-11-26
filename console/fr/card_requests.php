<?php
session_start();
require_once '../../backend/db_connect.php';
require_once '../../backend/security.php';
require_once '../auth.php';

checkAdminAuth();

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if ($status_filter) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if ($type_filter) {
    $where_conditions[] = "request_type = ?";
    $params[] = $type_filter;
    $param_types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM card_requests $where_clause";
$stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$total_requests = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_requests / $per_page);

// Get requests with user info
$query = "SELECT cr.*, u.full_name, u.email 
          FROM card_requests cr 
          JOIN users u ON cr.user_id = u.user_id 
          $where_clause 
          ORDER BY cr.created_at DESC 
          LIMIT ? OFFSET ?";

$extended_params = array_merge($params, [$per_page, $offset]);
$extended_param_types = $param_types . 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($extended_param_types, ...$extended_params);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demandes de Cartes - Console Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.0/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 bg-dark text-white p-3">
                <h5>Console Admin</h5>
                <nav class="nav flex-column">
                    <a class="nav-link text-white" href="dashboard.php">Tableau de Bord</a>
                    <a class="nav-link text-white" href="customers.php">Clients</a>
                    <a class="nav-link text-white active" href="card_requests.php">Demandes de Cartes</a>
                    <a class="nav-link text-white" href="../en/card_requests.php">English</a>
                </nav>
            </div>
            
            <div class="col-md-10 p-4">
                <h1>Demandes de Services de Cartes</h1>
                
                <!-- Filtres -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Statut</label>
                                <select name="status" class="form-select">
                                    <option value="">Tous les Statuts</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>En Attente</option>
                                    <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approuvé</option>
                                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejeté</option>
                                    <option value="processed" <?= $status_filter === 'processed' ? 'selected' : '' ?>>Traité</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-select">
                                    <option value="">Tous les Types</option>
                                    <option value="additional_card" <?= $type_filter === 'additional_card' ? 'selected' : '' ?>>Carte Supplémentaire</option>
                                    <option value="upgrade_card" <?= $type_filter === 'upgrade_card' ? 'selected' : '' ?>>Mise à Niveau</option>
                                    <option value="virtual_card" <?= $type_filter === 'virtual_card' ? 'selected' : '' ?>>Carte Virtuelle</option>
                                    <option value="travel_notification" <?= $type_filter === 'travel_notification' ? 'selected' : '' ?>>Notification Voyage</option>
                                    <option value="change_pin" <?= $type_filter === 'change_pin' ? 'selected' : '' ?>>Changement PIN</option>
                                    <option value="order_replacement" <?= $type_filter === 'order_replacement' ? 'selected' : '' ?>>Remplacement Carte</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">Filtrer</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Tableau des Demandes -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5>Demandes (<?= number_format($total_requests) ?> total)</h5>
                        <div>
                            <span class="badge bg-warning"><?= count(array_filter($requests, fn($r) => $r['status'] === 'pending')) ?> En Attente</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Type de Demande</th>
                                        <th>Détails</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $request): ?>
                                    <tr>
                                        <td>
                                            <div><?= date('d/m/Y', strtotime($request['created_at'])) ?></div>
                                            <small class="text-muted"><?= date('H:i', strtotime($request['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <div><?= Security::sanitizeOutput($request['full_name']) ?></div>
                                            <small class="text-muted"><?= Security::sanitizeOutput($request['user_id']) ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            $type_labels = [
                                                'additional_card' => 'Carte Supplémentaire',
                                                'upgrade_card' => 'Mise à Niveau',
                                                'virtual_card' => 'Carte Virtuelle',
                                                'travel_notification' => 'Notification Voyage',
                                                'change_pin' => 'Changement PIN',
                                                'order_replacement' => 'Remplacement Carte'
                                            ];
                                            ?>
                                            <span class="badge bg-info"><?= $type_labels[$request['request_type']] ?? $request['request_type'] ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $data = json_decode($request['request_data'], true);
                                            switch ($request['request_type']) {
                                                case 'additional_card':
                                                    echo "Nom: " . ($data['cardholder_name'] ?? 'N/A') . "<br>";
                                                    echo "Relation: " . ($data['relationship'] ?? 'N/A') . "<br>";
                                                    echo "Limite: €" . ($data['monthly_limit'] ?? '500');
                                                    break;
                                                case 'upgrade_card':
                                                    echo "Mise à niveau vers: " . ucfirst($data['card_type'] ?? 'N/A');
                                                    break;
                                                case 'travel_notification':
                                                    echo "Destination: " . ($data['destination'] ?? 'N/A') . "<br>";
                                                    echo "Dates: " . ($data['start_date'] ?? 'N/A') . " à " . ($data['end_date'] ?? 'N/A');
                                                    break;
                                                case 'order_replacement':
                                                    echo "Raison: " . ($data['reason'] ?? 'N/A');
                                                    break;
                                                default:
                                                    echo "Demande soumise";
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php
                                            $status_badges = [
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger',
                                                'processed' => 'primary'
                                            ];
                                            $status_labels = [
                                                'pending' => 'En Attente',
                                                'approved' => 'Approuvé',
                                                'rejected' => 'Rejeté',
                                                'processed' => 'Traité'
                                            ];
                                            $badge_class = $status_badges[$request['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?= $badge_class ?>"><?= $status_labels[$request['status']] ?? ucfirst($request['status']) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($request['status'] === 'pending'): ?>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-success" onclick="updateStatus(<?= $request['id'] ?>, 'approved')">
                                                    <i class="bi bi-check"></i> Approuver
                                                </button>
                                                <button class="btn btn-danger" onclick="updateStatus(<?= $request['id'] ?>, 'rejected')">
                                                    <i class="bi bi-x"></i> Rejeter
                                                </button>
                                            </div>
                                            <?php else: ?>
                                            <small class="text-muted">
                                                <?= $request['updated_at'] ? date('d/m/Y H:i', strtotime($request['updated_at'])) : '-' ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="card-footer">
                            <nav>
                                <ul class="pagination justify-content-center mb-0">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Précédent</a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                                    </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Suivant</a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateStatus(requestId, status) {
            const notes = status === 'rejected' ? prompt('Raison du rejet:') : '';
            if (status === 'rejected' && !notes) return;
            
            fetch('../process_card_request.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `request_id=${requestId}&status=${status}&notes=${encodeURIComponent(notes)}&csrf_token=<?= Security::generateCSRFToken() ?>`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>