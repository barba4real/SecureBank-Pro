<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud Cuenta Joven - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../es/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/index.html">Inicio</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/index.html#accounts-personal">Particulares</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/index.html#accounts-business">Empresas</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/about.html">Nosotros</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../es/about.html#faqs">Ayuda</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Iniciar Sesión</a>
                    <a href="account_types.php" class="btn btn-primary">Solicitar ahora</a>
                </div>
            </div>
        </div>
    </header>
    
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Atrás
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Solicitud Cuenta Joven</h3>
                    <p>Banca para adolescentes con supervisión parental</p>
                </div>
                
                <div class="p-4">
                    <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="es">
                        
                        <!-- 1. Información Personal -->
                        <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">👤 1. Información Personal</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nombre </label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Segundo Nombre</label>
                                    <input type="text" class="form-control" name="middle_name">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Apellidos </label>
                                    <input type="text" class="form-control" name="last_name" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Fecha de Nacimiento </label>
                                    <input type="date" class="form-control" name="dob" required max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Lugar de Nacimiento </label>
                                    <input type="text" class="form-control" name="pob" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Sexo </label>
                                    <select class="form-select" name="gender" required>
                                        <option value="">Seleccionar Sexo</option>
                                        <option value="male">Masculino</option>
                                        <option value="female">Femenino</option>
                                        <option value="other">Otro</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Estado Civil </label>
                                    <select class="form-select" name="marital_status" required>
                                        <option value="">Seleccionar Estado</option>
                                        <option value="single">Soltero/a</option>
                                        <option value="married">Casado/a</option>
                                        <option value="divorced">Divorciado/a</option>
                                        <option value="widowed">Viudo/a</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nacionalidad </label>
                                    <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">NIF/NIE </label>
                                    <input type="text" class="form-control" name="tin">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Dirección de Residencia </label>
                                    <input type="text" class="form-control" name="address" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Código Postal </label>
                                    <input type="text" class="form-control" name="postal_code" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Ciudad </label>
                                    <input type="text" class="form-control" name="city" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Provincia </label>
                                    <input type="text" class="form-control" name="region" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">País </label>
                                    <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Prefijo</label>
                                    <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Número de Teléfono </label>
                                    <input type="tel" class="form-control" name="phone" required>
                                </div>
                                <div class="col-md-7 mb-3">
                                    <label class="form-label">Dirección de Email </label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 2. Información Padre/Tutor -->
                        <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">👪 2. Información Padre/Tutor (si es menor de edad)</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" class="form-control" name="guardian_first_name">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Segundo Nombre</label>
                                    <input type="text" class="form-control" name="guardian_middle_name">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Apellidos</label>
                                    <input type="text" class="form-control" name="guardian_last_name">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Relación con el Joven</label>
                                    <select class="form-select" name="guardian_relationship">
                                        <option value="">Seleccionar Relación</option>
                                        <option value="parent">Padre/Madre</option>
                                        <option value="legal_guardian">Tutor Legal</option>
                                        <option value="other">Otro</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nacionalidad del Tutor</label>
                                    <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Número de Documento del Tutor</label>
                                    <input type="text" class="form-control" name="guardian_id_number">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label class="form-label">Dirección de Residencia del Tutor</label>
                                    <input type="text" class="form-control" name="guardian_address">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Código Postal</label>
                                    <input type="text" class="form-control" name="guardian_postal_code">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-2 mb-3">
                                    <label class="form-label">Prefijo</label>
                                    <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Número de Teléfono del Tutor</label>
                                    <input type="tel" class="form-control" name="guardian_phone">
                                </div>
                                <div class="col-md-7 mb-3">
                                    <label class="form-label">Dirección de Email del Tutor</label>
                                    <input type="email" class="form-control" name="guardian_email">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Subir Documento Válido del Tutor</label>
                                    <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Subir Comprobante de Domicilio del Tutor</label>
                                    <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                </div>
                            </div>
                            <hr class="my-4">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                        <label for="consent" class="form-check-label">Yo, padre/tutor, consiento la creación de una cuenta bancaria para jóvenes para el menor mencionado bajo mi supervisión.</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Verificación de Identidad y Documentos -->
                        <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">🆔 3. Verificación de Identidad y Documentos</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tipo de Documento Proporcionado </label>
                                    <select class="form-select" name="id_type" required>
                                        <option value="">Seleccionar Tipo de Documento</option>
                                        <option value="passport">Pasaporte</option>
                                        <option value="national_id">DNI</option>
                                        <option value="student_id">Carnet de Estudiante</option>
                                        <option value="driving_license">Permiso de Conducir</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Número de Documento </label>
                                    <input type="text" class="form-control" name="id_number" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">País de Emisión </label>
                                    <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Fecha de Emisión </label>
                                    <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Fecha de Vencimiento </label>
                                    <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Tipo de Comprobante </label>
                                    <select class="form-select" name="proof_type">
                                        <option value="">Seleccionar Tipo de Comprobante</option>
                                        <option value="utility_bill">Factura de Servicios</option>
                                        <option value="bank_statement">Extracto Bancario</option>
                                        <option value="school_letter">Carta del Colegio</option>
                                        <option value="guardian_proof">Comprobante del Tutor</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Subir Documento </label>
                                    <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Comprobante de Domicilio (últimos 3 meses) </label>
                                    <input type="file" class="form-control" name="address_proof">
                                </div>
                            </div>
                        </div>

                        <!-- 4. Detalles Académicos -->
                        <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">🎓 4. Detalles Académicos</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Nombre de la Institución Educativa </label>
                                    <input type="text" class="form-control" name="institution_name" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Número de ID de Estudiante </label>
                                    <input type="text" class="form-control" name="enrollment_number" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Programa de Estudio Actual </label>
                                    <input type="text" class="form-control" name="program_study" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Nivel de Educación </label>
                                    <select class="form-select" name="education_level" required>
                                        <option value="">Seleccionar Nivel</option>
                                        <option value="secondary">Educación Secundaria</option>
                                        <option value="undergraduate">Grado</option>
                                        <option value="postgraduate">Postgrado</option>
                                        <option value="other">Otro</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Fecha de Graduación </label>
                                    <input type="date" class="form-control" name="graduation_date" required min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Subir Comprobante de Matrícula </label>
                                    <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                    <small class="text-muted">Carta de Aceptación / Carnet de Estudiante / Certificado de Matrícula</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- 5. Perfil Financiero -->
                        <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">💰 5. Perfil Financiero, Preferencias y Uso</h5>
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Propósito de la Cuenta </label>
                                    <select class="form-select" name="account_purpose" required>
                                        <option value="">Seleccionar Propósito</option>
                                        <option value="salary_deposit">Depósito de Salario</option>
                                        <option value="savings">Ahorros</option>
                                        <option value="daily_expenses">Gastos Diarios</option>
                                        <option value="investments">Inversiones</option>
                                        <option value="other">Otro</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Fuente de Fondos </label>
                                    <select class="form-select" name="primary_funds_source" required>
                                        <option value="">Seleccionar Fuente</option>
                                        <option value="salary">Salario</option>
                                        <option value="pension">Pensión</option>
                                        <option value="investments">Inversiones</option>
                                        <option value="business">Negocio</option>
                                        <option value="family">Familia</option>
                                    <option value="residence_permit">Permiso de Residencia</option></select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Depósitos / mes</label>
                                    <div class="input-group">
                                        <span class="input-group-text">€</span>
                                        <input type="number" class="form-control" name="monthly_deposits">
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Retiros / mes</label>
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
                                        <label for="card">¿Tarjeta de Débito Requerida?</label>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="online_banking" value="yes" id="online">
                                        <label for="online">Banca Online</label>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="notifications" value="yes" id="notifications">
                                        <label for="notifications">Habilitar Notificaciones</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 6. PEP & AML -->
                        <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3">🛡️ 6. Persona Políticamente Expuesta (PEP) y Control Antilavado</h5>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label">¿Eres una Persona Políticamente Expuesta (PEP)?</label>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-2">
                                        <div class="form-check">
                                            <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                            <label for="pep_yes">Sí</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                            <label for="pep_no">No</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label">¿Has sido condenado por delitos financieros?</label>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-2">
                                        <div class="form-check">
                                            <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                            <label for="crimes_yes">Sí</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                            <label for="crimes_no">No</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label class="form-label">¿Eres una persona estadounidense bajo FATCA?</label>
                                </div>
                                <div class="col-md-4">
                                    <div class="d-flex gap-2">
                                        <div class="form-check">
                                            <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                            <label for="us_yes">Sí</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="us_person" value="no" id="us_no" required>
                                            <label for="us_no">No</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Legal Agreements -->
                        <div class="consent-item">
                            <h6>☑ Declaración Antilavado de Dinero</h6>
                            <p>Confirmo que todos los fondos depositados en esta cuenta provendrán de fuentes legítimas y cumplirán con las regulaciones antilavado.</p>
                        </div>
                        <div class="consent-item">
                            <h6>☑ Protección de Datos y Privacidad</h6>
                            <p>Consiento el procesamiento de mis datos personales para la apertura, mantenimiento de cuenta y cumplimiento regulatorio bajo GDPR.</p>
                        </div>
                        <div class="consent-item">
                            <h6>☑ Términos y Condiciones</h6>
                            <p>Acepto los Términos y Condiciones del banco, la Política de Privacidad y todas las regulaciones bancarias y tarifas aplicables.</p>
                        </div>
                        <div class="consent-item">
                            <h6>☑ Exactitud de la Información</h6>
                            <p>Confirmo que toda la información proporcionada en esta solicitud es precisa, completa y veraz según mi mejor conocimiento.</p>
                        </div>

                        <!-- Digital Consent -->
                        <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                            <h5><i class="bi bi-pen"></i> Firma Digital de Consentimiento</h5>
                            <p class="mb-3">Al deslizar el interruptor a continuación, proporcionas tu firma digital y consentimiento a todas las declaraciones anteriores.</p>
                            
                            <div class="d-flex align-items-center justify-content-center gap-3">
                                <span>NO ACEPTO</span>
                                <label class="slide-toggle">
                                    <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                    <span class="slider"></span>
                                </label>
                                <span>ACEPTO Y CONSIENTO</span>
                            </div>
                            
                            <div class="mt-3">
                                
                                <small class="text-light mt-2 d-block">Fecha: <?php echo date('d/m/Y'); ?></small>
                                <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                    
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-continue">
                                Enviar Solicitud Cuenta Joven <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                        
                        <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                            <small class="text-muted">Powered by EurosBnks - Banca Europea Segura</small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../es/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Términos y Condiciones</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../es/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Política de Privacidad</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../es/about.html#faqs" class="text-white-50 text-decoration-none">Ayuda</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Todos los derechos reservados.</p>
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