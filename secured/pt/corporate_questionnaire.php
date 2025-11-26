<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido de conta corporativa - EurosBnks</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="../js/floating-language-widget.js"></script>
    <script src="../js/country-phone-codes.js"></script>
    <link rel="stylesheet" href="../css/questionnaire.css">
    <link rel="stylesheet" href="../css/validation-styles.css">
    <link rel="stylesheet" href="../css/mobile-responsive.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll("form").forEach(f=>{f.setAttribute("novalidate","novalidate");f.noValidate=true;});});</script>
</head>
<body>
    <header class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../../pt/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html">Página inicial</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-personal">Particulares</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-business">Empresas</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html">Sobre nós</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html#faqs">Ajuda</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Entrar</a>
                    <a href="account_types.php" class="btn btn-primary">Candidatar-se</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Voltar
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Pedido de conta corporativa</h3>
                    <p>Banca corporativa para empresas</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="pt">
                            
                            <!-- 1. Company Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Informações da empresa</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nome legal completo da empresa </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nome comercial/marca (se diferente)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tipo de entidade legal </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Selecione o tipo de entidade</option>
                                            <option value="private_limited">Sociedade por Quotas (Lda.)</option>
                                            <option value="public_limited">Sociedade Anónima (S.A.)</option>
                                            <option value="nonprofit">Organização sem fins lucrativos/ONG</option>
                                            <option value="cooperative">Cooperativa</option>
                                            <option value="other">Outro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">País de constituição </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data de constituição </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Número de contribuinte</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Código</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+351">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefone corporativo </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Linha de apoio (opcional)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Morada registada da empresa </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">E-mail corporativo </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Morada de funcionamento (se diferente)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">URL do website</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Setor (código CAE) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Licença comercial (se aplicável)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Licença necessária?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Selecione</option>
                                            <option value="yes">Sim</option>
                                            <option value="no">Não</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Natureza da atividade </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Gestão de investimentos corporativos, atividade de holding, gestão de subsidiárias..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person & Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Pessoa de contacto e operador da conta</h5>
                                <!-- Row 1: Full Name, Position in Negócios -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Nome completo </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Cargo na empresa </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Selecione o cargo</option>
                                            <option value="director">Diretor</option>
                                            <option value="owner">Proprietário</option>
                                            <option value="legal_rep">Representante legal</option>
                                            <option value="cfo">Diretor financeiro</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Data de nascimento </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Nacionalidade </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Código</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+351">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Número de telefone (móvel) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Morada residencial </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Endereço de e-mail </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Carregar Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Carregar documento de identificação válido </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Comprovativo de morada </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Resolução do conselho de administração </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Diretores, acionistas e beneficiários efetivos</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Liste todos os diretores (Nome, data de nascimento, nacionalidade, % de participação) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Diretor 1: João Silva, 01/01/1980, Portuguesa, 50%&#10;Diretor 2: Maria Santos, 15/03/1975, Portuguesa, 30%&#10;Diretor 3: Pedro Costa, 22/07/1985, Portuguesa, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Liste todos os acionistas (>25% de participação) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Acionista 1: ABC Holding Lda., 40%, Entidade portuguesa&#10;Acionista 2: Ana Ferreira, 35%, Portuguesa&#10;Acionista 3: Tecnologias Lda., 25%, Entidade portuguesa" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Declaração de beneficiário efetivo </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Verificação PEP </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Sim - Qualquer diretor ou acionista é uma pessoa politicamente exposta</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Não - Nenhum é uma pessoa politicamente exposta</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Consinto na verificação de listas de sanções para todos os representantes da empresa </label>
                                </div>
                                </div>
                            
                            <!-- 4. Corporate Financial Profile & Activity -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Perfil financeiro corporativo e atividade</h5>
                                <div class="mb-3">
                                    <label class="form-label">Descreva a atividade corporativa </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Gestão de investimentos corporativos, atividade de holding, gestão de subsidiárias..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Receita anual esperada (€) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Despesas anuais esperadas (€) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transações mensais esperadas </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Países para pagamentos recebidos </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Países para pagamentos enviados </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fonte dos fundos corporativos </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Selecione a fonte</option>
                                            <option value="corporate_revenue">Receita corporativa</option>
                                            <option value="investment_capital">Capital de investimento</option>
                                            <option value="corporate_loan">Empréstimo corporativo</option>
                                            <option value="subsidiary_income">Rendimentos de subsidiárias</option>
                                            <option value="other">Outro</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Demonstrações financeiras corporativas</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Setores corporativos de alto risco</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Sim - A corporação lida com setores de alto risco</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Não - A corporação não lida com setores de alto risco</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Se sim, explique..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Corporate Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Funcionalidades e preferências da conta corporativa</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Cartões corporativos necessários?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Transferências internacionais SEPA/SWIFT?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Subcontas multi-moeda?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Integração corporativa API/Tesouraria?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Corporate Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Declarações fiscais e de conformidade corporativa</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">País de residência fiscal corporativa </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Selecione o país</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">ID fiscal corporativo / NIF </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Notificações de transações corporativas?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Banca online corporativa?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Carregar formulário corporativo W-9 (se aplicável)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Declarations & Agreements -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Declarações e acordos</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Declaração anti-branqueamento de capitais</h6>
                                    <p>Confirmamos que todos os fundos depositados nesta conta serão de fontes legítimas e cumprirão os regulamentos AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Proteção de dados e privacidade</h6>
                                    <p>Consentimos no processamento dos nossos dados corporativos para abertura de conta, manutenção e conformidade regulatória sob o RGPD.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Termos e condições</h6>
                                    <p>Concordamos com os Termos e Condições do banco, Política de Privacidade e todos os regulamentos bancários e taxas aplicáveis.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Precisão da informação</h6>
                                    <p>Declaramos que todas as informações fornecidas são precisas, completas e verdadeiras ao melhor do nosso conhecimento.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Assinatura digital de consentimento</h5>
                                    <p class="mb-3">Ao deslizar o botão abaixo, fornece a sua assinatura digital e consentimento para todas as declarações acima.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NÃO CONCORDO</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>CONCORDO E CONSINTO</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            
                                        </div>
                                        <div class="col-md-6">
                                            
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Obrigatório Documents Checklist -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Lista de verificação de documentos necessários</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Certidão de constituição</div>
                                        <div class="checklist-item">✓ Estatutos e contrato de sociedade</div>
                                        <div class="checklist-item">✓ Licença comercial (se aplicável)</div>
                                        <div class="checklist-item">✓ Certificado de IVA (se aplicável)</div>
                                        <div class="checklist-item">✓ Comprovativo de morada registada</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Identificação do diretor e comprovativo de morada</div>
                                        <div class="checklist-item">✓ Identificação do acionista/beneficiário efetivo e comprovativo de morada</div>
                                        <div class="checklist-item">✓ Resolução do conselho de administração</div>
                                        <div class="checklist-item">✓ Declaração de beneficiário efetivo</div>
                                        <div class="checklist-item">✓ Contas auditadas mais recentes (opcional)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Submeter pedido corporativo <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Apoiado por EurosBnks - Banca europeia segura</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pt/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Termos e condições</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pt/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Política de privacidade</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pt/about.html#faqs" class="text-white-50 text-decoration-none">Ajuda</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/multilingual-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>