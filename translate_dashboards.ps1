# Mass translation script for all dashboard languages

# Define translation mappings
$translations = @{
    'es' = @{
        'lang' = 'es'
        'title' = 'Panel de Cliente - SecureBank'
        'greeting' = 'Hola'
        'welcome' = 'Bienvenido'
        'accounts' = 'Mis Cuentas'
        'transactions' = 'Historial de Transacciones'
        'transfer' = 'Transferencia de Fondos'
        'cards' = 'Gestión de Tarjetas'
        'profile' = 'Mi Perfil'
        'logout' = 'Cerrar Sesión'
        'balance' = 'Saldo Total Disponible'
        'account' = 'Cuenta'
        'ledger' = 'Saldo Contable'
        'actions' = 'Acciones Rápidas'
        'activity' = 'Actividad Reciente'
        'viewall' = 'Ver Todo'
        'noactivity' = 'No hay actividad reciente'
        'primary' = 'Principal'
        'active' = 'Activo'
        'enabled' = 'Habilitado'
        'disabled' = 'Deshabilitado'
        'expires' = 'VENCE'
        'cardholder' = 'PORTADOR'
    }
    'fr' = @{
        'lang' = 'fr'
        'title' = 'Tableau de Bord Client - SecureBank'
        'greeting' = 'Bonjour'
        'welcome' = 'Bienvenue'
        'accounts' = 'Mes Comptes'
        'transactions' = 'Historique des Transactions'
        'transfer' = 'Transfert de Fonds'
        'cards' = 'Gestion des Cartes'
        'profile' = 'Mon Profil'
        'logout' = 'Déconnexion'
        'balance' = 'Solde Total Disponible'
        'account' = 'Compte'
        'ledger' = 'Solde Comptable'
        'actions' = 'Actions Rapides'
        'activity' = 'Activité Récente'
        'viewall' = 'Voir Tout'
        'noactivity' = 'Aucune activité récente'
        'primary' = 'Principal'
        'active' = 'Actif'
        'enabled' = 'Activé'
        'disabled' = 'Désactivé'
        'expires' = 'EXPIRE'
        'cardholder' = 'PORTEUR'
    }
    'it' = @{
        'lang' = 'it'
        'title' = 'Dashboard Cliente - SecureBank'
        'greeting' = 'Ciao'
        'welcome' = 'Benvenuto'
        'accounts' = 'I Miei Conti'
        'transactions' = 'Storico Transazioni'
        'transfer' = 'Trasferimento Fondi'
        'cards' = 'Gestione Carte'
        'profile' = 'Il Mio Profilo'
        'logout' = 'Disconnetti'
        'balance' = 'Saldo Totale Disponibile'
        'account' = 'Conto'
        'ledger' = 'Saldo Contabile'
        'actions' = 'Azioni Rapide'
        'activity' = 'Attività Recente'
        'viewall' = 'Visualizza Tutto'
        'noactivity' = 'Nessuna attività recente'
        'primary' = 'Principale'
        'active' = 'Attivo'
        'enabled' = 'Abilitato'
        'disabled' = 'Disabilitato'
        'expires' = 'SCADE'
        'cardholder' = 'INTESTATARIO'
    }
}

# Apply translations to each language
foreach ($lang in $translations.Keys) {
    $file = "c:\xampp\htdocs\eurosbnks\secured\$lang\dashboard.php"
    $t = $translations[$lang]
    
    Write-Host "Translating $lang..."
    
    # Read file content
    $content = Get-Content $file -Raw -Encoding UTF8
    
    # Apply basic translations
    $content = $content -replace '<html lang="de">', "<html lang=`"$($t.lang)`">"
    $content = $content -replace 'Kunden-Dashboard - SecureBank', $t.title
    $content = $content -replace 'Hallo,', "$($t.greeting),"
    $content = $content -replace 'Willkommen,', "$($t.welcome),"
    
    # Write back to file
    Set-Content $file $content -Encoding UTF8
}

Write-Host "Translation completed for all languages!"