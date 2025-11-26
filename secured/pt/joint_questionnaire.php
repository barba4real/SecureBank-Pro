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
    <title>Pedido de Conta Conjunta - EurosBnks</title>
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Alternar navegação">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html">Início</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-personal">Pessoal</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/index.html#accounts-business">Empresas</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html">Sobre</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../pt/about.html#faqs">Ajuda</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Entrar</a>
                    <a href="account_types.php" class="btn btn-primary">Candidatar agora</a>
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
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3>Pedido de Conta Conjunta</h3>
                    <p>Serviços bancários partilhados para casais e famílias</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_joint_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="pt">
                            
                            <!-- 1. Account Type and Purpose -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏦 1. Tipo de conta e finalidade</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tipo de conta conjunta </label>
                                        <select class="form-select" name="joint_account_type" required>
                                            <option value="">Selecionar tipo</option>
                                            <option value="joint_tenants">Titulares conjuntos</option>
                                            <option value="tenants_common">Comproprietários</option>
                                            <option value="either_or">Qualquer um ou sobrevivente</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Finalidade principal da conta </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Selecionar finalidade</option>
                                            <option value="household_expenses">Despesas domésticas</option>
                                            <option value="savings">Poupanças conjuntas</option>
                                            <option value="business">Operações comerciais</option>
                                            <option value="investments">Investimentos</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Primary Applicant (Holder 1) -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Requerente principal (Titular 1)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Primeiro nome </label>
                                        <input type="text" class="form-control" name="holder1_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome do meio</label>
                                        <input type="text" class="form-control" name="holder1_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Apelido </label>
                                        <input type="text" class="form-control" name="holder1_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data de nascimento </label>
                                        <input type="date" class="form-control" name="holder1_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Local de nascimento </label>
                                        <input type="text" class="form-control" name="holder1_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Género </label>
                                        <select class="form-select" name="holder1_gender" required>
                                            <option value="">Selecionar género</option>
                                            <option value="male">Masculino</option>
                                            <option value="female">Feminino</option>
                                            <option value="other">Outro</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Estado civil </label>
                                        <select class="form-select" name="holder1_marital_status" required>
                                            <option value="">Selecionar estado</option>
                                            <option value="single">Solteiro(a)</option>
                                            <option value="married">Casado(a)</option>
                                            <option value="divorced">Divorciado(a)</option>
                                            <option value="widowed">Viúvo(a)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nacionalidade </label>
                                        <select class="form-select" name="holder1_nationality" required>
                                            <option value="">Selecionar nacionalidade</option>
                                            <option value="portuguese">Portuguesa</option>
                                            <option value="german">Alemã</option>
                                            <option value="french">Francesa</option>
                                            <option value="italian">Italiana</option>
                                            <option value="spanish">Espanhola</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">NIF </label>
                                        <input type="text" class="form-control" name="holder1_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Morada de residência </label>
                                        <input type="text" class="form-control" name="holder1_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Código postal </label>
                                        <input type="text" class="form-control" name="holder1_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cidade </label>
                                        <input type="text" class="form-control" name="holder1_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Distrito </label>
                                        <input type="text" class="form-control" name="holder1_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">País </label>
                                        <select class="form-select" name="holder1_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Indicativo</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Número de telefone </label>
                                        <input type="tel" class="form-control" name="holder1_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Endereço de e-mail </label>
                                        <input type="email" class="form-control" name="holder1_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Situação profissional </label>
                                        <select class="form-select" name="holder1_employment_status" required>
                                            <option value="">Selecionar situação</option>
                                            <option value="employed">Empregado</option>
                                            <option value="self_employed">Trabalhador independente</option>
                                            <option value="unemployed">Desempregado</option>
                                            <option value="retired">Reformado</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Profissão / Cargo </label>
                                        <input type="text" class="form-control" name="holder1_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome da entidade empregadora</label>
                                        <input type="text" class="form-control" name="holder1_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Rendimento mensal </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder1_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Fonte(s) de fundos</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="salary" id="h1_salary">
                                                <label class="form-check-label" for="h1_salary">Salário</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="pension" id="h1_pension">
                                                <label class="form-check-label" for="h1_pension">Pensão</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="investments" id="h1_investments">
                                                <label class="form-check-label" for="h1_investments">Investimentos</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="business" id="h1_business">
                                                <label class="form-check-label" for="h1_business">Negócios</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="family" id="h1_family">
                                                <label class="form-check-label" for="h1_family">Família</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Pessoa Politicamente Exposta (PPE) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="yes" id="h1_pep_yes" required>
                                                <label class="form-check-label" for="h1_pep_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="no" id="h1_pep_no" required>
                                                <label class="form-check-label" for="h1_pep_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Carregar Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar documento de identificação </label>
                                        <input type="file" class="form-control" name="holder1_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Comprovativo de morada (últimos 3 meses) </label>
                                        <input type="file" class="form-control" name="holder1_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Secondary Applicant (Holder 2) -->
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👥 3. Segundo requerente (Titular 2)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Primeiro nome </label>
                                        <input type="text" class="form-control" name="holder2_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome do meio</label>
                                        <input type="text" class="form-control" name="holder2_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Apelido </label>
                                        <input type="text" class="form-control" name="holder2_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Data de nascimento </label>
                                        <input type="date" class="form-control" name="holder2_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Local de nascimento </label>
                                        <input type="text" class="form-control" name="holder2_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Género </label>
                                        <select class="form-select" name="holder2_gender" required>
                                            <option value="">Selecionar género</option>
                                            <option value="male">Masculino</option>
                                            <option value="female">Feminino</option>
                                            <option value="other">Outro</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Estado civil </label>
                                        <select class="form-select" name="holder2_marital_status" required>
                                            <option value="">Selecionar estado</option>
                                            <option value="single">Solteiro(a)</option>
                                            <option value="married">Casado(a)</option>
                                            <option value="divorced">Divorciado(a)</option>
                                            <option value="widowed">Viúvo(a)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nacionalidade </label>
                                        <select class="form-select" name="holder2_nationality" required>
                                            <option value="">Selecionar nacionalidade</option>
                                            <option value="portuguese">Portuguesa</option>
                                            <option value="german">Alemã</option>
                                            <option value="french">Francesa</option>
                                            <option value="italian">Italiana</option>
                                            <option value="spanish">Espanhola</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">NIF </label>
                                        <input type="text" class="form-control" name="holder2_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Morada de residência </label>
                                        <input type="text" class="form-control" name="holder2_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Código postal </label>
                                        <input type="text" class="form-control" name="holder2_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cidade </label>
                                        <input type="text" class="form-control" name="holder2_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Distrito </label>
                                        <input type="text" class="form-control" name="holder2_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">País </label>
                                        <select class="form-select" name="holder2_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Indicativo</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Número de telefone </label>
                                        <input type="tel" class="form-control" name="holder2_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Endereço de e-mail </label>
                                        <input type="email" class="form-control" name="holder2_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Situação profissional </label>
                                        <select class="form-select" name="holder2_employment_status" required>
                                            <option value="">Selecionar situação</option>
                                            <option value="employed">Empregado</option>
                                            <option value="self_employed">Trabalhador independente</option>
                                            <option value="unemployed">Desempregado</option>
                                            <option value="retired">Reformado</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Profissão / Cargo </label>
                                        <input type="text" class="form-control" name="holder2_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nome da entidade empregadora</label>
                                        <input type="text" class="form-control" name="holder2_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Rendimento mensal </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder2_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Fonte(s) de fundos</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="salary" id="h2_salary">
                                                <label class="form-check-label" for="h2_salary">Salário</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="pension" id="h2_pension">
                                                <label class="form-check-label" for="h2_pension">Pensão</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="investments" id="h2_investments">
                                                <label class="form-check-label" for="h2_investments">Investimentos</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="business" id="h2_business">
                                                <label class="form-check-label" for="h2_business">Negócios</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="family" id="h2_family">
                                                <label class="form-check-label" for="h2_family">Família</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Pessoa Politicamente Exposta (PPE) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="yes" id="h2_pep_yes" required>
                                                <label class="form-check-label" for="h2_pep_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="no" id="h2_pep_no" required>
                                                <label class="form-check-label" for="h2_pep_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Carregar Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar documento de identificação </label>
                                        <input type="file" class="form-control" name="holder2_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Comprovativo de morada (últimos 3 meses) </label>
                                        <input type="file" class="form-control" name="holder2_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 4. Joint Account Activity -->
                            <div style="background: #d4edda; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📈 4. Atividade da conta conjunta</h5>
                                <!-- Row 1: Deposits, Withdrawals, Third-party -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Depósitos / mês </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Levantamentos / mês </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Transações com terceiros? </label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="yes" id="third_yes" required>
                                                <label class="form-check-label" for="third_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="no" id="third_no" required>
                                                <label class="form-check-label" for="third_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Countries for Funds -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Países para fundos recebidos</label>
                                        <select class="form-select" name="incoming_countries">
                                            <option value="">Selecionar país</option>
                                            <option value="PT">Portugal</option>
                                            <option value="DE">Alemanha</option>
                                            <option value="FR">França</option>
                                            <option value="IT">Itália</option>
                                            <option value="ES">Espanha</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Países para fundos enviados</label>
                                        <select class="form-select" name="outgoing_countries">
                                            <option value="">Selecionar país</option>
                                            <option value="PT">Portugal</option>
                                            <option value="DE">Alemanha</option>
                                            <option value="FR">França</option>
                                            <option value="IT">Itália</option>
                                            <option value="ES">Espanha</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Sources of Funds -->
                                <div class="mb-3">
                                    <label class="form-label">Fonte(s) de fundos</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="salary" id="funds_salary">
                                            <label class="form-check-label" for="funds_salary">Salário</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="pension" id="funds_pension">
                                            <label class="form-check-label" for="funds_pension">Pensão</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="investments" id="funds_investments">
                                            <label class="form-check-label" for="funds_investments">Investimentos</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="business" id="funds_business">
                                            <label class="form-check-label" for="funds_business">Negócios</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="family" id="funds_family">
                                            <label class="form-check-label" for="funds_family">Família</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Account Access & Services -->
                            <div style="background: #f8d7da; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🔒 5. Acesso à conta e serviços</h5>
                                <!-- Row 1: Account Operation, Debit Cards, Spending Limits -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Operação da conta </label>
                                        <select class="form-select" name="operation_type" required>
                                            <option value="">Selecionar tipo de operação</option>
                                            <option value="either">Qualquer titular independentemente</option>
                                            <option value="both">Ambos devem aprovar</option>
                                            <option value="conditions">Especificar condições</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Cartões de débito necessários</label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="debit_cards" value="yes" id="cards">
                                            <label class="form-check-label" for="cards">Sim</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Limites de gastos</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="spending_limit" placeholder="Valor">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Transaction Notifications -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Notificações de transações?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="yes" id="notif_yes">
                                                <label class="form-check-label" for="notif_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="no" id="notif_no">
                                                <label class="form-check-label" for="notif_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Online Banking -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Iníciobanking para ambos?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="yes" id="online_yes">
                                                <label class="form-check-label" for="online_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="no" id="online_no">
                                                <label class="form-check-label" for="online_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
                            <div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Declarações fiscais e de conformidade</h5>
                                <!-- Row 1: U.S. Persons under FATCA -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Pessoas americanas sob FATCA?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="yes" id="us_yes">
                                                <label class="form-check-label" for="us_yes">Sim</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="no" id="us_no">
                                                <label class="form-check-label" for="us_no">Não</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Carregar Forms -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Carregar formulário W-9 (se aplicável)</label>
                                        <input type="file" class="form-control" name="w9_forms" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 7. Legal Agreements & Declarations -->
                            <div style="background: #e2e3e5; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📜 7. Acordos legais e declarações</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Declaração de combate ao branqueamento de capitais</h6>
                                    <p>Confirmamos que todos os fundos depositados nesta conta serão de fontes legítimas e cumprem os regulamentos de combate ao branqueamento de capitais.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Proteção de dados e privacidade</h6>
                                    <p>Consentimos o processamento dos nossos dados pessoais para abertura de conta, manutenção e conformidade regulamentar sob o RGPD.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Termos e condições</h6>
                                    <p>Concordamos com os Termos e Condições do banco, Política de Privacidade e todos os regulamentos bancários e taxas aplicáveis.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Precisão da informação</h6>
                                    <p>Confirmamos que toda a informação fornecida neste pedido é precisa, completa e verdadeira ao nosso melhor conhecimento.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Compreensão da responsabilidade conjunta</h6>
                                    <p>Compreendemos que ambos os titulares da conta são igualmente responsáveis pela conta e suas atividades.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Assinatura digital de consentimento</h5>
                                    <p class="mb-3">Ao deslizar o botão abaixo, ambos os requerentes fornecem assinatura digital e consentimento a todas as declarações acima.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>NÃO CONCORDAMOS</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>CONCORDAMOS E CONSENTIMOS</span>
                                    </div>
                                    

                                    <small class="text-light mt-2 d-block">Data: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Obrigatório Documents Checklist -->
                            <div style="background: #e0f2f1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Lista de verificação de documentos obrigatórios</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Documento de identificação válido para ambos os requerentes</div>
                                        <div class="checklist-item">✓ Comprovativo de morada para ambos</div>
                                        <div class="checklist-item">✓ Comprovativo de rendimentos (opcional)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Formulários FATCA/CRS (se aplicável)</div>
                                        <div class="checklist-item">✓ Acordo de conta conjunta</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Submeter pedido de conta conjunta <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Desenvolvido por EurosBnks - Banca europeia segura</small>
                            </div>
                        </form>
                    </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../pt/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Termos e Condições</a></li>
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
</body>
</html>