<?php
// Module partagé : Modale de changement de mot de passe (FR)
if (!function_exists('renderChangePasswordModal')) {
    function renderChangePasswordModal() { ?>
        <!-- Modale Changer le mot de passe -->
        <div id="passwordModal" class="password-modal" style="display: none;">
            <div class="password-modal-overlay" onclick="closePasswordModal()"></div>
            <div class="password-modal-content">
                <div class="password-modal-header">
                    <div class="password-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Changement de mot de passe sécurisé</h3>
                    <button class="password-close" onclick="closePasswordModal()" aria-label="Fermer">&times;</button>
                </div>
                <div class="password-modal-body">
                    <div id="passwordAlert"></div>
                    <form id="changePasswordForm" onsubmit="event.preventDefault(); submitPasswordChange();">
                        <div class="password-field">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="current_password" placeholder="Mot de passe actuel" required autocomplete="current-password">
                        </div>
                        <div class="password-field">
                            <i class="fas fa-key"></i>
                            <input type="password" name="new_password" placeholder="Nouveau mot de passe" required autocomplete="new-password" minlength="8">
                        </div>
                        <div class="password-field">
                            <i class="fas fa-check-circle"></i>
                            <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required autocomplete="new-password" minlength="8">
                        </div>
                    </form>
                </div>
                <div class="password-modal-footer">
                    <button type="button" class="btn-cancel" onclick="closePasswordModal()">Annuler</button>
                    <button type="button" class="btn-change" onclick="submitPasswordChange()">Changer le mot de passe</button>
                </div>
            </div>
        </div>
        <style>
        .password-modal { position: fixed; top:0; left:0; width:100%; height:100%; z-index:9999; display:flex; align-items:center; justify-content:center; }
        .password-modal-overlay { position:absolute; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); backdrop-filter:blur(8px); }
        .password-modal-content { position:relative; width:400px; max-width:95%; background:linear-gradient(145deg,#ffffff,#f0f0f0); border-radius:20px; box-shadow:0 25px 50px rgba(0,0,0,0.25); overflow:hidden; animation:modalSlideIn .3s ease; }
        @keyframes modalSlideIn { from { transform:translateY(-50px); opacity:0; } to { transform:translateY(0); opacity:1; } }
        .password-modal-header { background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:#fff; padding:25px; text-align:center; position:relative; }
        .password-icon { font-size:2.5rem; margin-bottom:10px; }
        .password-close { position:absolute; top:15px; right:20px; background:none; border:none; color:white; font-size:24px; cursor:pointer; opacity:.8; }
        .password-close:hover { opacity:1; }
        .password-modal-body { padding:30px; }
        .password-field { position:relative; margin-bottom:20px; }
        .password-field i { position:absolute; left:15px; top:50%; transform:translateY(-50%); color:#667eea; }
        .password-field input { width:100%; padding:15px 15px 15px 45px; border:2px solid #e1e5e9; border-radius:12px; font-size:14px; transition:all .3s ease; background:#f8f9fa; }
        .password-field input:focus { outline:none; border-color:#667eea; background:#fff; box-shadow:0 0 0 3px rgba(102,126,234,0.1); }
        .password-modal-footer { padding:20px 30px 30px; display:flex; gap:15px; justify-content:flex-end; }
        .btn-cancel, .btn-change { padding:12px 25px; border:none; border-radius:10px; font-weight:600; cursor:pointer; transition:all .3s ease; }
        .btn-cancel { background:#6c757d; color:#fff; }
        .btn-cancel:hover { background:#5a6268; transform:translateY(-2px); }
        .btn-change { background:linear-gradient(135deg,#667eea 0%, #764ba2 100%); color:#fff; }
        .btn-change:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(102,126,234,0.4); }
        #passwordAlert .alert { border-radius:10px; margin-bottom:20px; }
        </style>
        <script>
        if (typeof openChangePasswordModal === 'undefined') {
            function openChangePasswordModal() {
                const form = document.getElementById('changePasswordForm');
                if (form) form.reset();
                const alertBox = document.getElementById('passwordAlert');
                if (alertBox) alertBox.innerHTML = '';
                document.getElementById('passwordModal').style.display = 'flex';
            }
            function closePasswordModal() { document.getElementById('passwordModal').style.display = 'none'; }
            function submitPasswordChange() {
                const form = document.getElementById('changePasswordForm');
                if (!form) return;
                const fd = new FormData(form);
                const alertBox = document.getElementById('passwordAlert');
                fetch('change_password.php', { method: 'POST', body: fd })
                    .then(r=>r.text())
                    .then(txt => {
                        if (txt.includes('success')) {
                            alertBox.innerHTML = '<div class="alert alert-success">Mot de passe changé avec succès !</div>';
                            setTimeout(()=>closePasswordModal(),1500);
                        } else {
                            alertBox.innerHTML = '<div class="alert alert-danger">Échec du changement de mot de passe. Veuillez réessayer.</div>';
                        }
                    })
                    .catch(()=>{ alertBox.innerHTML = '<div class="alert alert-danger">Une erreur est survenue. Veuillez réessayer.</div>'; });
            }
        }
        </script>
<?php }
}
?>