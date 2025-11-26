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
    <title>Candidatura Conta Jovem - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html">Início</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-personal">Pessoal</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-business">Empresas</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html">Sobre Nós</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html#faqs">Ajuda</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Entrar</a>
                    <a href="account_types.php" class="btn btn-primary">Candidatar Agora</a>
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
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Candidatura Conta Jovem</h3>
                    <p>Banca para adolescentes com supervisão parental</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="pt">
                            
                            <!-- 1. Informações Pessoais -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Informação Pessoal</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Primeiro Nome </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome do Meio</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Apelido </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data de Nascimento </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Local de Nascimento </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Género </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Selecionar Género</option>
                                            <option value="male">Masculino</option>
                                            <option value="female">Feminino</option>
                                            <option value="other">Outro</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Estado Civil </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Selecionar Estado</option>
                                            <option value="single">Solteiro(a)</option>
                                            <option value="married">Casado(a)</option>
                                            <option value="divorced">Divorciado(a)</option>
                                            <option value="widowed">Viúvo(a)</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nacionalidade </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">NIF/Número Fiscal </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Morada Residencial </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Código Postal </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cidade </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Região </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">País </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Indicativo</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Número de Telefone </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Endereço de Email </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Informação do Encarregado de Educação (se menor de 18)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Primeiro Nome</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome do Meio</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Apelido</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Relação com o Jovem</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Selecionar Relação</option>
                                            <option value="parent">Pai/Mãe</option>
                                            <option value="legal_guardian">Tutor Legal</option>
                                            <option value="other">Outro</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nacionalidade do Encarregado</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Número de Identificação</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Morada do Encarregado</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Código Postal</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Indicativo</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Telefone do Encarregado</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Email do Encarregado</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Carregar Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar ID Válido do Encarregado</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar Comprovativo de Morada</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Eu, o encarregado de educação, consinto na criação de uma conta bancária jovem para o menor acima mencionado sob a minha supervisão.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Verificação de Identidade & Documentos</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tipo de ID Fornecido </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Selecionar Tipo de ID</option>
                                            <option value="passport">Passaporte</option>
                                            <option value="national_id">Cartão de Cidadão</option>
                                            <option value="student_id">Cartão de Estudante</option>
                                            <option value="driving_license">Carta de Condução</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Número do Documento </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">País de Emissão </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data de Emissão </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data de Validade </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Tipo de Comprovativo </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Selecionar Tipo</option>
                                            <option value="utility_bill">Conta de Serviços</option>
                                            <option value="bank_statement">Extrato Bancário</option>
                                            <option value="school_letter">Declaração Escolar</option>
                                            <option value="guardian_proof">Comprovativo do Encarregado</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar ID </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Comprovativo de Morada (últimos 3 meses) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Detalhes Académicos</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome da Instituição de Ensino </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Número de Estudante </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Curso Atual </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Nível de Educação </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Selecionar Nível</option>
                                            <option value="secondary">Ensino Secundário</option>
                                            <option value="undergraduate">Licenciatura</option>
                                            <option value="postgraduate">Pós-Graduação</option>
                                            <option value="other">Outro</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Data de Conclusão </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar Comprovativo de Matrícula </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Carta de Aceitação / Cartão de Estudante / Certificado de Matrícula</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Perfil Financeiro, Preferências & Uso</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Finalidade da Conta </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Selecionar Finalidade</option>
                                            <option value="salary_deposit">Depósito de Salário</option>
                                            <option value="savings">Poupanças</option>
                                            <option value="daily_expenses">Despesas Diárias</option>
                                            <option value="investments">Investimentos</option>
                                            <option value="other">Outro</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Origem dos Fundos </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Selecionar Origem</option>
                                            <option value="salary">Salário</option>
                                            <option value="pension">Pensão</option>
                                            <option value="investments">Investimentos</option>
                                            <option value="business">Negócio</option>
                                            <option value="family">Família</option>
                                        <option value="residence_permit">Autorização de Residência</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Depósitos / mês</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Levantamentos / mês</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="debit_card" value="yes" id="card">
                                            <label for="card">Cartão de Débito Necessário?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Homebanking</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Ativar Notificações</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Pessoa Politicamente Exposta (PEP) & Verificação AML</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">É uma Pessoa Politicamente Exposta (PEP)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Foi condenado por crimes financeiros?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">É uma pessoa americana sob FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Declaração Anti-Branqueamento de Capitais</h6>
                                    <p>Confirmo que todos os fundos depositados nesta conta serão de fontes legítimas e cumprem as regulamentações AML.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Proteção de Dados & Privacidade</h6>
                                    <p>Consinto no processamento dos meus dados pessoais para abertura, manutenção da conta e conformidade regulamentar sob RGPD.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Termos & Condições</h6>
                                    <p>Concordo com os Termos & Condições do banco, Política de Privacidade e todas as regulamentações bancárias e taxas aplicáveis.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Precisão da Informação</h6>
                                    <p>Confirmo que toda a informação fornecida nesta candidatura é precisa, completa e verdadeira ao meu melhor conhecimento.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Assinatura Digital de Consentimento</h5>
                                    <p class="mb-3">Ao deslizar o botão abaixo, fornece a sua assinatura digital e consentimento para todas as declarações acima.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NÃO CONCORDO</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>CONCORDO & CONSINTO</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Submeter Candidatura Jovem <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Desenvolvido por EurosBnks - Banca Europeia Segura</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pt/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Termos & Condições</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pt/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Política de Privacidade</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../pt/about.html#faqs" class="text-white-50 text-decoration-none">Ajuda</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/questionnaire.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>