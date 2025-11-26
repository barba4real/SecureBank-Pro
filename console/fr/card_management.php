<?php
session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

$page_title = 'Gestion des cartes';
if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

$cards = [];
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;

$stats = ['total'=>0,'active'=>0,'blocked'=>0,'disabled'=>0,'pending'=>0,'expired'=>0];
try {
    $r=$conn->query("SELECT COUNT(*) total FROM card_info"); $stats['total']=$r?$r->fetch_assoc()['total']:0;
    $r=$conn->query("SELECT COUNT(*) active FROM card_info WHERE card_status='active'"); $stats['active']=$r?$r->fetch_assoc()['active']:0;
    $r=$conn->query("SELECT COUNT(*) blocked FROM card_info WHERE card_status='blocked'"); $stats['blocked']=$r?$r->fetch_assoc()['blocked']:0;
    $r=$conn->query("SELECT COUNT(*) disabled FROM card_info WHERE card_status='disabled'"); $stats['disabled']=$r?$r->fetch_assoc()['disabled']:0;
    $r=$conn->query("SELECT COUNT(*) pending FROM card_info WHERE card_status='pending_activation'"); $stats['pending']=$r?$r->fetch_assoc()['pending']:0;
    $r=$conn->query("SELECT COUNT(*) expired FROM card_info WHERE card_status='expired' OR expiry_date < CURDATE()"); $stats['expired']=$r?$r->fetch_assoc()['expired']:0;
} catch(Exception $e){ $error='Statistiques indisponibles'; }

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'CSRF invalide']); exit; }
    $action=$_POST['action'];
    try {
        switch($action){
            case 'block_card':
                $card_id=intval($_POST['card_id']??0); $reason=$_POST['reason']??''; if($card_id<=0){echo json_encode(['success'=>false,'message'=>'ID carte invalide']);exit;}
                $stmt=$conn->prepare("SELECT card_status,user_id FROM card_info WHERE id=?"); $stmt->bind_param('i',$card_id); $stmt->execute(); $card=$stmt->get_result()->fetch_assoc(); if(!$card){echo json_encode(['success'=>false,'message'=>'Carte introuvable']);exit;} if($card['card_status']==='blocked'){echo json_encode(['success'=>false,'message'=>'Déjà bloquée']);exit;}
                $stmt=$conn->prepare("UPDATE card_info SET card_status='blocked',updated_at=NOW(),updated_by=? WHERE id=?"); $adm=$_SESSION['admin_username']; $stmt->bind_param('si',$adm,$card_id); if($stmt->execute()){echo json_encode(['success'=>true,'message'=>'Carte bloquée']);} else {echo json_encode(['success'=>false,'message'=>'Échec blocage']);} exit;
            case 'unblock_card':
                $card_id=intval($_POST['card_id']??0); if($card_id<=0){echo json_encode(['success'=>false,'message'=>'ID carte invalide']);exit;}
                $stmt=$conn->prepare("SELECT card_status,user_id FROM card_info WHERE id=?"); $stmt->bind_param('i',$card_id); $stmt->execute(); $card=$stmt->get_result()->fetch_assoc(); if(!$card){echo json_encode(['success'=>false,'message'=>'Carte introuvable']);exit;} if($card['card_status']!=='blocked'){echo json_encode(['success'=>false,'message'=>'Carte non bloquée']);exit;}
                $stmt=$conn->prepare("UPDATE card_info SET card_status='active',updated_at=NOW(),updated_by=? WHERE id=?"); $adm=$_SESSION['admin_username']; $stmt->bind_param('si',$adm,$card_id); if($stmt->execute()){echo json_encode(['success'=>true,'message'=>'Carte débloquée']);} else {echo json_encode(['success'=>false,'message'=>'Échec déblocage']);} exit;
            case 'disable_card':
                $card_id=intval($_POST['card_id']??0); if($card_id<=0){echo json_encode(['success'=>false,'message'=>'ID carte invalide']);exit;}
                $stmt=$conn->prepare("SELECT card_status,user_id FROM card_info WHERE id=?"); $stmt->bind_param('i',$card_id); $stmt->execute(); $card=$stmt->get_result()->fetch_assoc(); if(!$card){echo json_encode(['success'=>false,'message'=>'Carte introuvable']);exit;}
                $stmt=$conn->prepare("UPDATE card_info SET card_status='disabled',updated_at=NOW(),updated_by=? WHERE id=?"); $adm=$_SESSION['admin_username']; $stmt->bind_param('si',$adm,$card_id); if($stmt->execute()){echo json_encode(['success'=>true,'message'=>'Carte désactivée']);} else {echo json_encode(['success'=>false,'message'=>'Échec désactivation']);} exit;
            case 'enable_card':
                $card_id=intval($_POST['card_id']??0); if($card_id<=0){echo json_encode(['success'=>false,'message'=>'ID carte invalide']);exit;}
                $stmt=$conn->prepare("SELECT card_status,user_id FROM card_info WHERE id=?"); $stmt->bind_param('i',$card_id); $stmt->execute(); $card=$stmt->get_result()->fetch_assoc(); if(!$card){echo json_encode(['success'=>false,'message'=>'Carte introuvable']);exit;}
                $stmt=$conn->prepare("UPDATE card_info SET card_status='active',updated_at=NOW(),updated_by=? WHERE id=?"); $adm=$_SESSION['admin_username']; $stmt->bind_param('si',$adm,$card_id); if($stmt->execute()){echo json_encode(['success'=>true,'message'=>'Carte activée']);} else {echo json_encode(['success'=>false,'message'=>'Échec activation']);} exit;
            case 'update_limits':
                $card_id=intval($_POST['card_id']??0);
                $daily=floatval($_POST['daily_limit']??0);
                $monthly=floatval($_POST['monthly_limit']??0);
                $atm=floatval($_POST['atm_limit']??0);
                $pos=floatval($_POST['pos_limit']??0);
                $online=floatval($_POST['online_limit']??0);
                $contactless=floatval($_POST['contactless_limit']??0);
                if($card_id<=0){echo json_encode(['success'=>false,'message'=>'ID carte invalide']);exit;}
                $stmt=$conn->prepare("SELECT user_id FROM card_info WHERE id=?"); $stmt->bind_param('i',$card_id); $stmt->execute(); $card=$stmt->get_result()->fetch_assoc(); if(!$card){echo json_encode(['success'=>false,'message'=>'Carte introuvable']);exit;}
                $stmt=$conn->prepare("UPDATE card_info SET daily_limit=?,monthly_limit=?,atm_limit=?,pos_limit=?,online_limit=?,contactless_limit=?,updated_at=NOW(),updated_by=? WHERE id=?");
                $adm=$_SESSION['admin_username'];
                $stmt->bind_param('ddddddsi',$daily,$monthly,$atm,$pos,$online,$contactless,$adm,$card_id);
                if($stmt->execute()){
                    echo json_encode(['success'=>true,'message'=>'Limites mises à jour']);
                } else {
                    echo json_encode(['success'=>false,'message'=>'Échec mise à jour limites']);
                }
                exit;
            default: echo json_encode(['success'=>false,'message'=>'Action inconnue']); exit;
        }
    } catch(Exception $e){ echo json_encode(['success'=>false,'message'=>'Erreur: '.$e->getMessage()]); exit; }
}

$where=['1=1']; $params=[]; $types='';
if(!empty($search)){ $where[]="(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.user_id LIKE ? OR ci.card_number LIKE ?)"; $st='%'.$search.'%'; $params=array_merge($params,[$st,$st,$st,$st,$st]); $types.='sssss'; }
if($filter!=='all'){ $where[]="ci.card_status = ?"; $params[]=$filter; $types.='s'; }
try {
    $count_sql="SELECT COUNT(DISTINCT ci.id) total FROM card_info ci LEFT JOIN users u ON ci.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci WHERE ".implode(' AND ',$where);
    if ($params){ $stmt=$conn->prepare($count_sql); $stmt->bind_param($types,...$params); $stmt->execute(); $total_cards=$stmt->get_result()->fetch_assoc()['total']; } else { $r=$conn->query($count_sql); $total_cards=$r->fetch_assoc()['total']; }
    $total_pages=ceil($total_cards/$per_page);
    $sql="SELECT ci.*,u.first_name,u.last_name,u.email,u.mobile_number phone,u.status user_status,
                 a.account_number,a.balance,a.account_type,
                 cs.atm_enabled,cs.pos_enabled,cs.online_enabled,cs.contactless_enabled,
                 CASE WHEN ci.expiry_date < CURDATE() THEN 'expired' ELSE ci.card_status END display_status
          FROM card_info ci
          LEFT JOIN users u ON ci.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci
          LEFT JOIN accounts a ON ci.account_id COLLATE utf8mb4_general_ci = a.account_id COLLATE utf8mb4_general_ci
          LEFT JOIN card_settings cs ON ci.id = cs.card_id
          WHERE ".implode(' AND ',$where)." ORDER BY ci.created_at DESC LIMIT ? OFFSET ?";
    $params[]=$per_page; $params[]=$offset; $types.='ii';
    $stmt=$conn->prepare($sql); $stmt->bind_param($types,...$params); $stmt->execute(); $cards=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch(Exception $e){ $error='Erreur chargement cartes'; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Gestion des cartes - Console EurosBanks</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
body{font-family:Inter,Arial,sans-serif;background:#f8f9fa;}
/* Sidebar amélioré */
.sidebar{min-height:100vh;background:linear-gradient(160deg,#5a67d8 0%,#6b5fb8 40%,#6d4fa2 100%);color:#fff;padding-top:.75rem;position:sticky;top:0;box-shadow:2px 0 8px rgba(0,0,0,.12)}
.sidebar .nav-link{color:rgba(255,255,255,.82);padding:.65rem .95rem;margin:.15rem .35rem;border-radius:.55rem;font-weight:500;font-size:.875rem;letter-spacing:.3px;display:flex;align-items:center;gap:.55rem;position:relative;transition:background .25s,color .25s,transform .25s}
.sidebar .nav-link i{opacity:.9;width:1.1rem;text-align:center}
.sidebar .nav-link.active{background:rgba(255,255,255,.18);color:#fff;backdrop-filter:blur(3px)}
.sidebar .nav-link:hover{background:rgba(255,255,255,.12);color:#fff;text-decoration:none}
.sidebar .nav-link:active{transform:translateY(1px)}
.sidebar .nav-link.active:before{content:'';position:absolute;left:-6px;top:50%;transform:translateY(-50%);width:4px;height:60%;background:#ffd369;border-radius:2px;box-shadow:0 0 0 1px rgba(255,211,105,.4)}
.sidebar::-webkit-scrollbar{width:8px}
.sidebar::-webkit-scrollbar-track{background:rgba(255,255,255,.05)}
.sidebar::-webkit-scrollbar-thumb{background:rgba(255,255,255,.25);border-radius:4px}
.sidebar::-webkit-scrollbar-thumb:hover{background:rgba(255,255,255,.35)}
@media (max-width:991px){.sidebar{position:fixed;left:0;top:0;width:230px;transform:translateX(-101%);transition:transform .35s ease;z-index:1045;overflow-y:auto}.sidebar.show{transform:translateX(0)}body.offcanvas-open{overflow:hidden}}
.sidebar .nav-link:not(.active)::after{content:'';position:absolute;inset:0;border-radius:inherit;background:linear-gradient(120deg,rgba(255,255,255,.05),rgba(255,255,255,0));opacity:0;transition:opacity .3s}
.sidebar .nav-link:hover:not(.active)::after{opacity:1}
.card-status-badge{font-size:.75rem;padding:.25rem .5rem}
.status-active{background:#28a745}.status-blocked{background:#dc3545}.status-disabled{background:#6c757d}.status-pending{background:#ffc107;color:#212529}.status-expired{background:#fd7e14}
.card-actions .btn{margin:.125rem;padding:.25rem .5rem;font-size:.7rem}
.stats-card{border-left:4px solid #007bff}
.masked-card{font-family:monospace;font-size:.85rem;letter-spacing:1px}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark" style="background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);">
 <div class="container-fluid">
  <span class="navbar-brand fw-bold"><i class="fas fa-university me-2"></i>Console EurosBanks</span>
  <div class="navbar-nav ms-auto">
   <span class="navbar-text me-3"><i class="fas fa-user-shield me-1"></i>Bienvenue, <strong><?= htmlspecialchars(getAdminName(),ENT_QUOTES,'UTF-8') ?></strong></span>
   <button type="button" class="btn btn-outline-light btn-sm rounded-pill me-2" onclick="openChangePasswordModal()"><i class="fas fa-key me-1"></i>Changer mot de passe</button>
   <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill"><i class="fas fa-sign-out-alt me-1"></i>Déconnexion</a>
  </div>
 </div>
</nav>
<div class="container-fluid">
 <div class="row">
  <nav id="sidebar" class="col-md-2 d-md-block sidebar">
   <div class="position-sticky pt-3">
    <ul class="nav flex-column">
     <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Tableau</a></li>
     <li class="nav-item"><a class="nav-link" href="customers.php"><i class="fas fa-users me-2"></i>Clients</a></li>
     <li class="nav-item"><a class="nav-link" href="transactions.php"><i class="fas fa-exchange-alt me-2"></i>Virements</a></li>
     <li class="nav-item"><a class="nav-link" href="applications.php"><i class="fas fa-file-contract me-2"></i>Demandes</a></li>
     <li class="nav-item"><a class="nav-link" href="kyc_management.php"><i class="fas fa-id-card me-2"></i>KYC</a></li>
     <li class="nav-item"><a class="nav-link active" href="card_management.php"><i class="fas fa-credit-card me-2"></i>Cartes</a></li>
     <li class="nav-item"><a class="nav-link" href="loans.php"><i class="fas fa-hand-holding-usd me-2"></i>Prêts</a></li>
     <li class="nav-item"><a class="nav-link" href="funds.php"><i class="fas fa-money-bill-wave me-2"></i>Fonds</a></li>
     <?php if (isSuperAdmin()): ?>
     <li class="nav-item"><a class="nav-link" href="database_manager.php"><i class="fas fa-database me-2"></i>Base</a></li>
     <li class="nav-item"><a class="nav-link" href="staff.php"><i class="fas fa-user-tie me-2"></i>Personnel</a></li>
     <?php endif; ?>
    </ul>
   </div>
  </nav>
  <main class="col-md-10 ms-sm-auto px-md-4">
   <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
    <div>
     <h1 class="h2 mb-0"><i class="fas fa-credit-card me-2 text-primary"></i>Gestion des cartes</h1>
     <p class="text-muted mb-0">Gérer les cartes clients & paramètres</p>
    </div>
    <div class="btn-toolbar mb-2 mb-md-0">
     <button class="btn btn-success btn-sm me-2"><i class="fas fa-plus me-1"></i>Émettre carte</button>
     <button class="btn btn-outline-secondary btn-sm"><i class="fas fa-download me-1"></i>Exporter</button>
    </div>
   </div>
   <?php if(isset($error)): ?><div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
   <div class="row mb-4">
    <div class="col-md-2"><div class="card stats-card"><div class="card-body text-center"><h3 class="text-primary"><?= $stats['total'] ?></h3><p class="text-muted mb-0">Total</p></div></div></div>
    <div class="col-md-2"><div class="card stats-card"><div class="card-body text-center"><h3 class="text-success"><?= $stats['active'] ?></h3><p class="text-muted mb-0">Actives</p></div></div></div>
    <div class="col-md-2"><div class="card stats-card"><div class="card-body text-center"><h3 class="text-danger"><?= $stats['blocked'] ?></h3><p class="text-muted mb-0">Bloquées</p></div></div></div>
    <div class="col-md-2"><div class="card stats-card"><div class="card-body text-center"><h3 class="text-secondary"><?= $stats['disabled'] ?></h3><p class="text-muted mb-0">Désactivées</p></div></div></div>
    <div class="col-md-2"><div class="card stats-card"><div class="card-body text-center"><h3 class="text-warning"><?= $stats['pending'] ?></h3><p class="text-muted mb-0">En attente</p></div></div></div>
    <div class="col-md-2"><div class="card stats-card"><div class="card-body text-center"><h3 class="text-orange"><?= $stats['expired'] ?></h3><p class="text-muted mb-0">Expirées</p></div></div></div>
   </div>
   <div class="card mb-4"><div class="card-body"><form method="GET" class="row g-3">
    <div class="col-md-4"><label class="form-label">Recherche</label><input type="text" class="form-control" name="search" placeholder="Nom, email, carte..." value="<?= htmlspecialchars($search) ?>"></div>
    <div class="col-md-3"><label class="form-label">Statut</label><select class="form-select" name="filter">
      <option value="all" <?= $filter==='all'?'selected':'' ?>>Tous</option>
      <option value="active" <?= $filter==='active'?'selected':'' ?>>Actives</option>
      <option value="blocked" <?= $filter==='blocked'?'selected':'' ?>>Bloquées</option>
      <option value="disabled" <?= $filter==='disabled'?'selected':'' ?>>Désactivées</option>
      <option value="pending_activation" <?= $filter==='pending_activation'?'selected':'' ?>>En attente</option>
      <option value="expired" <?= $filter==='expired'?'selected':'' ?>>Expirées</option>
    </select></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary me-2" type="submit">Filtrer</button><a href="card_management.php" class="btn btn-outline-secondary">Réinit.</a></div>
   </form></div></div>
   <div class="card"><div class="card-body p-0">
    <div class="table-responsive">
     <table class="table table-hover mb-0">
      <thead class="table-light"><tr><th>Carte</th><th>Client</th><th>Statut</th><th>Limites</th><th>Compte</th><th>Actions</th></tr></thead>
      <tbody>
       <?php foreach($cards as $c): $status=$c['display_status']; $cls='status-'.($status==='pending_activation'?'pending':$status); ?>
       <tr>
        <td><span class="masked-card">**** **** **** <?= htmlspecialchars(substr($c['card_number'],-4)) ?></span><br><small class="text-muted">Exp: <?= htmlspecialchars($c['expiry_date']) ?></small></td>
        <td><?= htmlspecialchars(trim(($c['first_name']??'').' '.($c['last_name']??''))) ?><br><small class="text-muted"><?= htmlspecialchars($c['email']??'') ?></small></td>
        <td><span class="badge <?= $cls ?> text-white text-uppercase" style="font-size:.65rem;"><?= htmlspecialchars($status) ?></span></td>
    <td><small>Jour: <?= (float)$c['daily_limit'] ?> / ATM: <?= (float)$c['atm_limit'] ?></small></td>
        <td><small><?= htmlspecialchars($c['account_number']??'—') ?><br>Solde: €<?= number_format((float)($c['balance']??0),2,',',' ') ?></small></td>
        <td class="card-actions">
         <?php if($status!=='blocked'): ?><button class="btn btn-outline-danger btn-sm" onclick="cardAction('block_card',<?= (int)$c['id'] ?>)" title="Bloquer"><i class="fas fa-ban"></i></button><?php endif; ?>
         <?php if($status==='blocked'): ?><button class="btn btn-outline-success btn-sm" onclick="cardAction('unblock_card',<?= (int)$c['id'] ?>)" title="Débloquer"><i class="fas fa-unlock"></i></button><?php endif; ?>
         <?php if($status!=='disabled'): ?><button class="btn btn-outline-secondary btn-sm" onclick="cardAction('disable_card',<?= (int)$c['id'] ?>)" title="Désactiver"><i class="fas fa-power-off"></i></button><?php endif; ?>
         <?php if(in_array($status,['disabled','blocked'])): ?><button class="btn btn-outline-primary btn-sm" onclick="cardAction('enable_card',<?= (int)$c['id'] ?>)" title="Activer"><i class="fas fa-play"></i></button><?php endif; ?>
         <button class="btn btn-outline-warning btn-sm" title="Limites" onclick="openLimitsModal(<?= (int)$c['id'] ?>,<?= (float)$c['daily_limit'] ?>,<?= (float)$c['monthly_limit'] ?>,<?= (float)$c['atm_limit'] ?>,<?= (float)$c['pos_limit'] ?>,<?= (float)$c['online_limit'] ?>,<?= (float)$c['contactless_limit'] ?>)"><i class="fas fa-edit"></i></button>
        </td>
       </tr>
       <?php endforeach; ?>
      </tbody>
     </table>
    </div>
    <?php if(($total_pages??1) > 1): ?>
    <div class="card-footer"><nav><ul class="pagination justify-content-center mb-0">
     <?php if($page>1): ?><li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>">Préc.</a></li><?php endif; ?>
     <?php for($i=max(1,$page-2);$i<=min($total_pages,$page+2);$i++): ?>
       <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
     <?php endfor; ?>
     <?php if($page<$total_pages): ?><li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>">Suiv.</a></li><?php endif; ?>
    </ul></nav></div>
    <?php endif; ?>
   </div></div>
    <!-- Modal Limites -->
    <div class="modal fade" id="limitsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier Limites Carte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="limitsForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3"><label class="form-label">Limite Journalière (€)</label><input type="number" class="form-control" id="limitDaily" min="0" step="1"></div>
                            <div class="mb-3"><label class="form-label">Limite ATM (€)</label><input type="number" class="form-control" id="limitAtm" min="0" step="1"></div>
                            <div class="mb-3"><label class="form-label">Limite POS (€)</label><input type="number" class="form-control" id="limitPos" min="0" step="1"></div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3"><label class="form-label">Limite Mensuelle (€)</label><input type="number" class="form-control" id="limitMonthly" min="0" step="1"></div>
                            <div class="mb-3"><label class="form-label">Limite Online (€)</label><input type="number" class="form-control" id="limitOnline" min="0" step="1"></div>
                            <div class="mb-3"><label class="form-label">Sans Contact (€)</label><input type="number" class="form-control" id="limitContactless" min="0" step="1"></div>
                        </div>
                    </div>
                    <div class="alert alert-info py-2"><small>Respecter les politiques de conformité pour les plafonds.</small></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    </main>
 </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentCardId=null;
function cardAction(action,id){ if(!confirm('Confirmer cette action ?')) return; const fd=new FormData(); fd.append('action',action); fd.append('card_id',id); fd.append('csrf_token','<?= $_SESSION['csrf_token'] ?>'); fetch('card_management.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{ if(d.success){ location.reload(); } else { alert(d.message||'Erreur'); } }); }
function openLimitsModal(id,daily,monthly,atm,pos,online,contactless){ currentCardId=id; document.getElementById('limitDaily').value=daily||0; document.getElementById('limitMonthly').value=monthly||0; document.getElementById('limitAtm').value=atm||0; document.getElementById('limitPos').value=pos||0; document.getElementById('limitOnline').value=online||0; document.getElementById('limitContactless').value=contactless||0; new bootstrap.Modal(document.getElementById('limitsModal')).show(); }
document.getElementById('limitsForm')?.addEventListener('submit',e=>{ e.preventDefault(); const fd=new FormData(); fd.append('action','update_limits'); fd.append('card_id',currentCardId); fd.append('daily_limit',document.getElementById('limitDaily').value); fd.append('monthly_limit',document.getElementById('limitMonthly').value); fd.append('atm_limit',document.getElementById('limitAtm').value); fd.append('pos_limit',document.getElementById('limitPos').value); fd.append('online_limit',document.getElementById('limitOnline').value); fd.append('contactless_limit',document.getElementById('limitContactless').value); fd.append('csrf_token','<?= $_SESSION['csrf_token'] ?>'); fetch('card_management.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{ if(d.success){ alert('Limites enregistrées'); location.reload(); } else { alert(d.message||'Erreur'); } }); });
</script>
</body>
</html>
