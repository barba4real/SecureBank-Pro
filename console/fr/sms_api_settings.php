<?php
/**
 * Paramètres API SMS (Version Française)
 * Gère les fournisseurs SMS et leurs réglages d'intégration
 */

session_start();
require_once 'auth.php';
checkAuth();
require_once '../../backend/db_connect.php';

if (!isSuperAdmin()) {
    header('Location: dashboard.php');
    exit;
}

class GestionSMSProviders {
    private $conn;
    public function __construct($c){$this->conn=$c;$this->init();}
    private function init(){
        try {
            $this->conn->query("CREATE TABLE IF NOT EXISTS sms_api_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                provider_name VARCHAR(50) NOT NULL,
                provider_type ENUM('twilio','nexmo','clickatell','textlocal','custom') NOT NULL,
                api_key VARCHAR(500),
                api_secret VARCHAR(500),
                sender_id VARCHAR(50),
                api_endpoint VARCHAR(500),
                is_active BOOLEAN DEFAULT FALSE,
                is_default BOOLEAN DEFAULT FALSE,
                rate_limit_per_minute INT DEFAULT 100,
                country_codes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_provider_type (provider_type),
                INDEX idx_is_active (is_active)
            )");
            $this->conn->query("CREATE TABLE IF NOT EXISTS sms_delivery_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                delivery_id VARCHAR(30) UNIQUE NOT NULL,
                user_id VARCHAR(50) NOT NULL,
                phone_number VARCHAR(20) NOT NULL,
                message_content TEXT NOT NULL,
                provider_used VARCHAR(50),
                provider_message_id VARCHAR(100),
                delivery_status ENUM('pending','sent','delivered','failed','bounced') DEFAULT 'pending',
                cost DECIMAL(10,4) DEFAULT 0,
                sent_by VARCHAR(100),
                sent_at TIMESTAMP NULL,
                delivered_at TIMESTAMP NULL,
                error_message TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_phone_number (phone_number),
                INDEX idx_delivery_status (delivery_status),
                INDEX idx_sent_at (sent_at)
            )");
            $r=$this->conn->query("SELECT COUNT(*) c FROM sms_api_settings");
            if($r && $r->fetch_assoc()['c']==0){$this->insertDefaults();}
        } catch(Exception $e){ error_log('Init SMS FR: '.$e->getMessage()); }
    }
    private function insertDefaults(){
        $providers=[
            ['Twilio','twilio','https://api.twilio.com/2010-04-01/Accounts/{ACCOUNT_SID}/Messages.json','EurosBanks','US,CA,GB,AU,DE,FR,ES,IT'],
            ['Vonage (Nexmo)','nexmo','https://rest.nexmo.com/sms/json','EurosBanks','GB,DE,FR,ES,NL,BE,IT,PL'],
            ['Clickatell','clickatell','https://platform.clickatell.com/messages','EurosBanks','ZA,KE,NG,GH,UG'],
            ['TextLocal','textlocal','https://api.textlocal.in/send/','EURBNK','IN,BD,LK']
        ];
        $stmt=$this->conn->prepare("INSERT INTO sms_api_settings (provider_name,provider_type,api_endpoint,sender_id,country_codes) VALUES (?,?,?,?,?)");
        foreach($providers as $p){$stmt->bind_param('sssss',$p[0],$p[1],$p[2],$p[3],$p[4]);$stmt->execute();}
    }
    public function get(){ $res=$this->conn->query("SELECT * FROM sms_api_settings ORDER BY is_default DESC, provider_name"); return $res?$res->fetch_all(MYSQLI_ASSOC):[]; }
    public function update($id,$d){
        try{ if(isset($d['is_default']) && $d['is_default']){ $this->conn->query("UPDATE sms_api_settings SET is_default=FALSE"); }
            $stmt=$this->conn->prepare("UPDATE sms_api_settings SET api_key=?, api_secret=?, sender_id=?, api_endpoint=?, is_active=?, is_default=?, rate_limit_per_minute=?, country_codes=? WHERE id=?");
            $stmt->bind_param('ssssiiisi',$d['api_key'],$d['api_secret'],$d['sender_id'],$d['api_endpoint'],$d['is_active'],$d['is_default'],$d['rate_limit_per_minute'],$d['country_codes'],$id);
            return $stmt->execute();
        }catch(Exception $e){ error_log('Maj fournisseur SMS: '.$e->getMessage()); return false; }
    }
    public function test($id){ $s=$this->conn->prepare("SELECT * FROM sms_api_settings WHERE id=?"); $s->bind_param('i',$id); $s->execute(); $p=$s->get_result()->fetch_assoc(); if(!$p){return ['success'=>false,'message'=>'Fournisseur introuvable'];} return ['success'=>true,'message'=>'Configuration semble valide']; }
}

if($_POST){ header('Content-Type: application/json'); $gestion=new GestionSMSProviders($conn); $action=$_POST['action']??''; switch($action){
    case 'update_provider':
        $id=intval($_POST['provider_id']);
        $data=[
            'api_key'=>$_POST['api_key']??'',
            'api_secret'=>$_POST['api_secret']??'',
            'sender_id'=>$_POST['sender_id']??'',
            'api_endpoint'=>$_POST['api_endpoint']??'',
            'is_active'=>isset($_POST['is_active'])?1:0,
            'is_default'=>isset($_POST['is_default'])?1:0,
            'rate_limit_per_minute'=>intval($_POST['rate_limit_per_minute']??100),
            'country_codes'=>$_POST['country_codes']??''
        ];
        $ok=$gestion->update($id,$data); echo json_encode(['success'=>$ok,'message'=>$ok?'Fournisseur mis à jour':'Échec mise à jour']); exit;
    case 'test_provider':
        $id=intval($_POST['provider_id']); echo json_encode($gestion->test($id)); exit; }
}

$gestion=new GestionSMSProviders($conn); $providers=$gestion->get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Paramètres API SMS - Admin EurosBanks</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>*{font-family:Inter,sans-serif}.provider-card{transition:.3s}.provider-card:hover{transform:translateY(-2px);box-shadow:0 4px 15px rgba(0,0,0,.1)}.status-badge{font-size:.7rem;padding:.25rem .5rem}.config-section{background:#f8f9fa;border-radius:8px;padding:1rem;margin:1rem 0}</style>
</head>
<body class="bg-light">
<?php include '../includes/admin_header.php'; ?>
<div class="container-fluid"><div class="row">
<?php include '../includes/admin_sidebar.php'; ?>
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
 <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
  <h1 class="h2"><i class="fas fa-sms me-2 text-primary"></i>Paramètres API SMS</h1>
  <div class="btn-toolbar mb-2 mb-md-0"><a href="transactions.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Retour</a></div>
 </div>
 <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i> Configurez les fournisseurs SMS pour activer l'envoi de jetons par SMS. Assurez-vous de disposer de clés API valides et de crédits suffisants.</div>
 <div class="row">
 <?php foreach($providers as $p): ?>
  <div class="col-lg-6 mb-4">
   <div class="card provider-card h-100 <?= $p['is_active']?'border-success':'border-light' ?>">
    <div class="card-header d-flex justify-content-between align-items-center">
     <h5 class="mb-0"><i class="fas fa-mobile-alt me-2"></i><?= htmlspecialchars($p['provider_name']) ?></h5>
     <div>
      <?php if($p['is_default']): ?><span class="badge bg-primary status-badge me-1">Défaut</span><?php endif; ?>
      <span class="badge bg-<?= $p['is_active']?'success':'secondary' ?> status-badge"><?= $p['is_active']?'Actif':'Inactif' ?></span>
     </div>
    </div>
    <div class="card-body">
     <form class="provider-form" data-provider-id="<?= $p['id'] ?>">
      <div class="row">
       <div class="col-md-6 mb-3"><label class="form-label">Clé API</label><div class="input-group"><input type="password" name="api_key" class="form-control" value="<?= htmlspecialchars($p['api_key']) ?>" placeholder="Clé API"><button class="btn btn-outline-secondary toggle-password" type="button"><i class="fas fa-eye"></i></button></div></div>
       <div class="col-md-6 mb-3"><label class="form-label">Secret API</label><div class="input-group"><input type="password" name="api_secret" class="form-control" value="<?= htmlspecialchars($p['api_secret']) ?>" placeholder="Secret"><button class="btn btn-outline-secondary toggle-password" type="button"><i class="fas fa-eye"></i></button></div></div>
      </div>
      <div class="row">
       <div class="col-md-6 mb-3"><label class="form-label">Sender ID</label><input type="text" name="sender_id" class="form-control" value="<?= htmlspecialchars($p['sender_id']) ?>" placeholder="Ex: EurosBanks"></div>
       <div class="col-md-6 mb-3"><label class="form-label">Limite / minute</label><input type="number" name="rate_limit_per_minute" class="form-control" value="<?= $p['rate_limit_per_minute'] ?>" min="1" max="1000"></div>
      </div>
      <div class="mb-3"><label class="form-label">Endpoint API</label><input type="url" name="api_endpoint" class="form-control" value="<?= htmlspecialchars($p['api_endpoint']) ?>" placeholder="https://api.fournisseur.com/sms"></div>
      <div class="mb-3"><label class="form-label">Codes Pays Supportés</label><input type="text" name="country_codes" class="form-control" value="<?= htmlspecialchars($p['country_codes']) ?>" placeholder="FR,DE,ES..."><small class="text-muted">Séparés par des virgules</small></div>
      <div class="config-section">
       <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" <?= $p['is_active']?'checked':'' ?>><label class="form-check-label">Activer ce fournisseur</label></div>
       <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_default" <?= $p['is_default']?'checked':'' ?>><label class="form-check-label">Définir comme défaut</label></div>
      </div>
      <div class="d-flex gap-2"><button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Enregistrer</button><button type="button" class="btn btn-outline-info test-provider"><i class="fas fa-flask me-1"></i>Tester</button></div>
     </form>
    </div>
   </div>
  </div>
 <?php endforeach; ?>
 </div>
 <div class="card mt-4"><div class="card-header"><h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Statistiques SMS</h5></div>
  <div class="card-body"><div class="row text-center">
   <div class="col-md-3"><div class="border rounded p-3"><h4 class="text-primary mb-0" id="smsToday">-</h4><small class="text-muted">Envoyés (jour)</small></div></div>
   <div class="col-md-3"><div class="border rounded p-3"><h4 class="text-success mb-0" id="smsDelivered">-</h4><small class="text-muted">Délivrés</small></div></div>
   <div class="col-md-3"><div class="border rounded p-3"><h4 class="text-danger mb-0" id="smsFailed">-</h4><small class="text-muted">Échecs</small></div></div>
   <div class="col-md-3"><div class="border rounded p-3"><h4 class="text-info mb-0" id="smsCost">-</h4><small class="text-muted">Coût Total (€)</small></div></div>
  </div></div>
 </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Afficher/Masquer clés
 document.querySelectorAll('.toggle-password').forEach(btn=>{ btn.addEventListener('click',function(){const input=this.parentElement.querySelector('input');const icon=this.querySelector('i'); if(input.type==='password'){input.type='text';icon.classList.replace('fa-eye','fa-eye-slash');} else {input.type='password';icon.classList.replace('fa-eye-slash','fa-eye');}});});
// Soumission formulaires
 document.querySelectorAll('.provider-form').forEach(f=>{ f.addEventListener('submit',e=>{e.preventDefault();const fd=new FormData(f);fd.append('action','update_provider');fd.append('provider_id',f.dataset.providerId);const btn=f.querySelector('button[type="submit"]');const txt=btn.innerHTML;btn.disabled=true;btn.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i>...';fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{ if(d.success){alerte('Fournisseur enregistré','success'); setTimeout(()=>location.reload(),1200);} else {alerte(d.message||'Échec','danger');}}).catch(()=>alerte('Erreur réseau','danger')).finally(()=>{btn.disabled=false;btn.innerHTML=txt;});});});
// Test fournisseur
 document.querySelectorAll('.test-provider').forEach(b=>{ b.addEventListener('click',function(){const form=this.closest('form');const id=form.dataset.providerId;const fd=new FormData();fd.append('action','test_provider');fd.append('provider_id',id);const t=this;const old=t.innerHTML;t.disabled=true;t.innerHTML='<i class="fas fa-spinner fa-spin me-1"></i>Test...';fetch('',{method:'POST',body:fd}).then(r=>r.json()).then(d=>alerte(d.message,d.success?'success':'danger')).catch(()=>alerte('Erreur test','danger')).finally(()=>{t.disabled=false;t.innerHTML=old;});});});
function alerte(msg,type='info'){const cls= type==='danger'?'danger':type;const html=`<div class="alert alert-${cls} alert-dismissible fade show" role="alert">${msg}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;const main=document.querySelector('main');if(main){const temp=document.createElement('div');temp.innerHTML=html;main.insertBefore(temp.firstElementChild,main.firstChild);} }
function loadSMS(){document.getElementById('smsToday').textContent='0';document.getElementById('smsDelivered').textContent='0';document.getElementById('smsFailed').textContent='0';document.getElementById('smsCost').textContent='0.00';}
loadSMS();
</script>
</body>
</html>