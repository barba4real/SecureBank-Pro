<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заявка на корпоративный счет - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../ru/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html">Главная</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html#accounts-personal">Частным лицам</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html#accounts-business">Бизнес</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/about.html">О нас</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/about.html#faqs">Помощь</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Войти</a>
                    <a href="account_types.php" class="btn btn-primary">Подать заявку</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Назад
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Заявка на корпоративный счет</h3>
                    <p>Корпоративный банкинг для предприятий</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="ru">
                            
                            <!-- 1. Company Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Информация о компании</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Полное юридическое наименование компании </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Торговое/Фирменное наименование (если отличается)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Тип юридического лица </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Выберите тип организации</option>
                                            <option value="private_limited">Общество с ограниченной ответственностью (ООО)</option>
                                            <option value="public_limited">Акционерное общество (АО)</option>
                                            <option value="nonprofit">Некоммерческая организация/НКО</option>
                                            <option value="cooperative">Кооператив</option>
                                            <option value="other">Другое</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Страна регистрации </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Дата регистрации </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Налоговый номер</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Код</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+7">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Корпоративный телефон </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Горячая линия (необязательно)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Зарегистрированный адрес компании </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Корпоративная электронная почта </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Фактический адрес (если отличается)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">URL веб-сайта</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Отрасль (код ОКВЭД) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">Бизнес-лицензия (если применимо)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Требуется лицензия?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Выберите</option>
                                            <option value="yes">Да</option>
                                            <option value="no">Нет</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Характер деятельности </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Корпоративное управление инвестициями, деятельность холдинговой компании, управление дочерними предприятиями..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person & Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Контактное лицо и оператор счета</h5>
                                <!-- Row 1: Full Name, Position in Business -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Полное имя </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Должность в компании </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Выберите должность</option>
                                            <option value="director">Директор</option>
                                            <option value="owner">Владелец</option>
                                            <option value="legal_rep">Законный представитель</option>
                                            <option value="cfo">Финансовый директор</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Дата рождения </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Гражданство </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Код</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+7">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Номер телефона (мобильный) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Адрес проживания </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Адрес электронной почты </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Загрузить действительное удостоверение личности </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Подтверждение адреса </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Решение совета директоров </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Директора, акционеры и бенефициары</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Перечислите всех директоров (Имя, дата рождения, гражданство, % владения) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Директор 1: Иван Иванов, 01/01/1980, Российский, 50%&#10;Директор 2: Мария Петрова, 15/03/1975, Российский, 30%&#10;Директор 3: Алексей Сидоров, 22/07/1985, Российский, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Перечислите всех акционеров (>25% владения) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Акционер 1: ООО 'Инвест Холдинг', 40%, Российское юридическое лицо&#10;Акционер 2: Елена Козлова, 35%, Российский&#10;Акционер 3: АО 'Технологические предприятия', 25%, Российское юридическое лицо" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Декларация о бенефициарах </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Проверка ПДЛ </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Да - Любые директора или акционеры являются политически значимыми лицами</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Нет - Никто не является политически значимым лицом</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Я согласен на проверку всех должностных лиц компании по санкционным спискам </label>
                                </div>
                                </div>
                            
                            <!-- 4. Corporate Financial Profile & Activity -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Корпоративный финансовый профиль и деятельность</h5>
                                <div class="mb-3">
                                    <label class="form-label">Опишите корпоративную деятельность </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Корпоративное управление инвестициями, деятельность холдинговой компании, управление дочерними предприятиями..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ожидаемый годовой доход (₽) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ожидаемые годовые расходы (₽) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ожидаемые ежемесячные транзакции </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Страны для входящих платежей </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Страны для исходящих платежей </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Источник корпоративных средств </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Выберите источник</option>
                                            <option value="corporate_revenue">Корпоративный доход</option>
                                            <option value="investment_capital">Инвестиционный капитал</option>
                                            <option value="corporate_loan">Корпоративный кредит</option>
                                            <option value="subsidiary_income">Доход от дочерних компаний</option>
                                            <option value="other">Другое</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Корпоративная финансовая отчетность</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Высокорисковые корпоративные сектора</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Да - Корпорация работает с высокорисковыми секторами</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Нет - Корпорация не работает с высокорисковыми секторами</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Если да, объясните..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Corporate Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Функции и предпочтения корпоративного счета</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Нужны корпоративные карты?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">SEPA/SWIFT международные переводы?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Мультивалютные субсчета?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Корпоративная API/Казначейская интеграция?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Corporate Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Корпоративные налоговые и соответствующие декларации</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Страна корпоративного налогового резидентства </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Выберите страну</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Корпоративный налоговый ID / ИНН </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Корпоративные уведомления о транзакциях?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Корпоративный интернет-банкинг?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Загрузить корпоративную форму W-9 (если применимо)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Declarations & Agreements -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Декларации и соглашения</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Декларация о противодействии отмыванию денег</h6>
                                    <p>Мы подтверждаем, что все средства, депонированные на этот счет, будут из законных источников и соответствуют требованиям ПОД/ФТ.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Защита данных и конфиденциальность</h6>
                                    <p>Мы соглашаемся на обработку наших корпоративных данных для открытия счета, обслуживания и соблюдения нормативных требований в соответствии с GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Условия и положения</h6>
                                    <p>Мы соглашаемся с Условиями и положениями банка, Политикой конфиденциальности и всеми применимыми банковскими правилами и комиссиями.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Точность информации</h6>
                                    <p>Мы заявляем, что вся предоставленная информация является точной, полной и правдивой в меру наших знаний.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Цифровая подпись согласия</h5>
                                    <p class="mb-3">Переключив переключатель ниже, вы предоставляете свою цифровую подпись и согласие на все вышеуказанные декларации.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>Я НЕ СОГЛАСЕН</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>Я СОГЛАСЕН И ДАЮЮ СОГЛАСИЕ</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            
                                        </div>
                                        <div class="col-md-6">
                                            
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Дата: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Контрольный список необходимых документов</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Свидетельство о регистрации</div>
                                        <div class="checklist-item">✓ Устав и учредительный договор</div>
                                        <div class="checklist-item">✓ Бизнес-лицензия (если применимо)</div>
                                        <div class="checklist-item">✓ Справка о постановке на учет в налоговом органе</div>
                                        <div class="checklist-item">✓ Подтверждение зарегистрированного адреса</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Удостоверение личности директора и подтверждение адреса</div>
                                        <div class="checklist-item">✓ Удостоверение личности акционера/бенефициара и подтверждение адреса</div>
                                        <div class="checklist-item">✓ Решение совета директоров</div>
                                        <div class="checklist-item">✓ Декларация о бенефициарах</div>
                                        <div class="checklist-item">✓ Последняя аудированная отчетность (необязательно)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Подать корпоративную заявку <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">При поддержке EurosBnks - Безопасный европейский банкинг</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../ru/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Условия и положения</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../ru/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Политика конфиденциальности</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../ru/about.html#faqs" class="text-white-50 text-decoration-none">Помощь</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Все права защищены.</p>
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