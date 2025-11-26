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
    <title>Заявка на Подростковый Счёт - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html#accounts-personal">Частные лица</a></li>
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
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Заявка на Подростковый Счёт</h3>
                    <p>Банковские услуги для подростков под родительским контролем</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="ru">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Личная Информация</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Имя </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Отчество</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Фамилия </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Дата рождения </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Место рождения </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Пол </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Выберите пол</option>
                                            <option value="male">Мужской</option>
                                            <option value="female">Женский</option>
                                            <option value="other">Другой</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Семейное положение </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Выберите статус</option>
                                            <option value="single">Холост/Не замужем</option>
                                            <option value="married">Женат/Замужем</option>
                                            <option value="divorced">Разведён/Разведена</option>
                                            <option value="widowed">Вдовец/Вдова</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Гражданство </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Налоговый номер (ИНН) </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Адрес проживания </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Почтовый индекс </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Город </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Регион </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Страна </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Код страны</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Номер телефона </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Адрес электронной почты </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Информация о Родителе/Опекуне </h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Имя</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Отчество</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Фамилия</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Отношение к студенту</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">Выберите отношение</option>
                                            <option value="parent">Родитель</option>
                                            <option value="legal_guardian">Законный опекун</option>
                                            <option value="other">Другое</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Гражданство опекуна</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Номер документа опекуна</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Адрес проживания опекуна</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Почтовый индекс</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Код страны</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Номер телефона опекуна</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Электронная почта опекуна</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить действующий документ опекуна</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить справку о месте жительства опекуна</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Я, родитель/опекун, даю согласие на создание подросткового банковского счёта для вышеуказанного несовершеннолетнего под моим контролем.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Проверка Личности и Документов</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Тип предоставленного документа </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Выберите тип документа</option>
                                            <option value="passport">Паспорт</option>
                                            <option value="national_id">Удостоверение личности</option>
                                            <option value="student_id">Студенческий билет</option>
                                            <option value="driving_license">Водительские права</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Номер документа </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Страна выдачи </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Дата выдачи </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Дата истечения </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Тип справки </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Выберите тип справки</option>
                                            <option value="utility_bill">Счёт за коммунальные услуги</option>
                                            <option value="bank_statement">Банковская выписка</option>
                                            <option value="school_letter">Справка из школы</option>
                                            <option value="guardian_proof">Справка опекуна</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить документ </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Справка о месте жительства (за последние 3 месяца) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Академические Данные</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Название образовательного учреждения </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Номер студента </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Текущая программа обучения </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Уровень образования </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Выберите уровень</option>
                                            <option value="secondary">Средняя школа</option>
                                            <option value="undergraduate">Бакалавриат</option>
                                            <option value="postgraduate">Магистратура</option>
                                            <option value="other">Другое</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Дата окончания </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить справку о зачислении </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Письмо о зачислении / Студенческий билет / Справка о зачислении</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Финансовый Профиль, Предпочтения и Использование</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Цель счёта </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Выберите цель</option>
                                            <option value="salary_deposit">Депозит зарплаты</option>
                                            <option value="savings">Сбережения</option>
                                            <option value="daily_expenses">Ежедневные расходы</option>
                                            <option value="investments">Инвестиции</option>
                                            <option value="other">Другое</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Источник средств </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Выберите источник</option>
                                            <option value="salary">Зарплата</option>
                                            <option value="pension">Пенсия</option>
                                            <option value="investments">Инвестиции</option>
                                            <option value="business">Бизнес</option>
                                            <option value="family">Семья</option>
                                        <option value="residence_permit">Вид на жительство</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Депозиты / месяц</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₽</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Снятия / месяц</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₽</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="debit_card" value="yes" id="card">
                                            <label for="card">Нужна дебетовая карта?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">Интернет-банкинг</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Включить уведомления</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Политически Значимое Лицо (ПЗЛ) и Проверка ПОД</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Являетесь ли вы Политически Значимым Лицом (ПЗЛ)?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Были ли вы осуждены за финансовые преступления?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Являетесь ли вы американским лицом согласно FATCA?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Декларация о Противодействии Отмыванию Денег</h6>
                                    <p>Я подтверждаю, что все средства, депонированные на этот счёт, будут из законных источников и соответствуют требованиям ПОД.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Защита Данных и Конфиденциальность</h6>
                                    <p>Я даю согласие на обработку моих персональных данных для открытия счёта, обслуживания и соблюдения нормативных требований согласно GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Условия и Положения</h6>
                                    <p>Я соглашаюсь с Условиями и Положениями банка, Политикой Конфиденциальности и всеми применимыми банковскими правилами и комиссиями.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Точность Информации</h6>
                                    <p>Я подтверждаю, что вся информация, предоставленная в этой заявке, является точной, полной и правдивой по моим знаниям.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Цифровая Подпись Согласия</h5>
                                    <p class="mb-3">Переключив тумблер ниже, вы предоставляете свою цифровую подпись и соглашаетесь со всеми вышеуказанными заявлениями.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>НЕ СОГЛАСЕН</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>СОГЛАСЕН И ДАЁТ СОГЛАСИЕ</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Дата: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Подать Подростковую Заявку <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Работает на EurosBnks - Безопасный Европейский Банкинг</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../ru/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Условия и Положения</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../ru/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Политика Конфиденциальности</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../ru/about.html#faqs" class="text-white-50 text-decoration-none">Помощь</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Все права защищены.</p>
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