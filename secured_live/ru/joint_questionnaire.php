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
    <title>Заявка на совместный счет - EurosBnks</title>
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Переключить навигацию">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html">Главная</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html#accounts-personal">Частным лицам</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../ru/index.html#accounts-business">Бизнесу</a></li>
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
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h3>Заявка на совместный счет</h3>
                    <p>Общий банковский счет для пар и семей</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_joint_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="ru">
                            
                            <!-- 1. Account Type and Purpose -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏦 1. Тип счета и назначение</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Тип совместного счета </label>
                                        <select class="form-select" name="joint_account_type" required>
                                            <option value="">Выберите тип</option>
                                            <option value="joint_tenants">Совместные владельцы</option>
                                            <option value="tenants_common">Общие владельцы</option>
                                            <option value="either_or">Любой или наследник</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Основное назначение счета </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Выберите назначение</option>
                                            <option value="household_expenses">Домашние расходы</option>
                                            <option value="savings">Совместные сбережения</option>
                                            <option value="business">Деловые операции</option>
                                            <option value="investments">Инвестиции</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Primary Applicant (Holder 1) -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. Основной заявитель (Владелец 1)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Имя </label>
                                        <input type="text" class="form-control" name="holder1_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Отчество</label>
                                        <input type="text" class="form-control" name="holder1_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Фамилия </label>
                                        <input type="text" class="form-control" name="holder1_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Дата рождения </label>
                                        <input type="date" class="form-control" name="holder1_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Место рождения </label>
                                        <input type="text" class="form-control" name="holder1_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Пол </label>
                                        <select class="form-select" name="holder1_gender" required>
                                            <option value="">Выберите пол</option>
                                            <option value="male">Мужской</option>
                                            <option value="female">Женский</option>
                                            <option value="other">Другой</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Семейное положение </label>
                                        <select class="form-select" name="holder1_marital_status" required>
                                            <option value="">Выберите статус</option>
                                            <option value="single">Холост/не замужем</option>
                                            <option value="married">Женат/замужем</option>
                                            <option value="divorced">Разведен(а)</option>
                                            <option value="widowed">Вдовец/вдова</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Гражданство </label>
                                        <select class="form-select" name="holder1_nationality" required>
                                            <option value="">Выберите гражданство</option>
                                            <option value="russian">Российское</option>
                                            <option value="german">Немецкое</option>
                                            <option value="french">Французское</option>
                                            <option value="italian">Итальянское</option>
                                            <option value="spanish">Испанское</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Налоговый номер (ИНН) </label>
                                        <input type="text" class="form-control" name="holder1_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Адрес проживания </label>
                                        <input type="text" class="form-control" name="holder1_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Почтовый индекс </label>
                                        <input type="text" class="form-control" name="holder1_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Город </label>
                                        <input type="text" class="form-control" name="holder1_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Регион </label>
                                        <input type="text" class="form-control" name="holder1_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Страна </label>
                                        <select class="form-select" name="holder1_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Код страны</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Номер телефона </label>
                                        <input type="tel" class="form-control" name="holder1_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Адрес электронной почты </label>
                                        <input type="email" class="form-control" name="holder1_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Статус занятости </label>
                                        <select class="form-select" name="holder1_employment_status" required>
                                            <option value="">Выберите статус</option>
                                            <option value="employed">Трудоустроен</option>
                                            <option value="self_employed">Самозанятый</option>
                                            <option value="unemployed">Безработный</option>
                                            <option value="retired">Пенсионер</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Профессия / Должность </label>
                                        <input type="text" class="form-control" name="holder1_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Название работодателя</label>
                                        <input type="text" class="form-control" name="holder1_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Ежемесячный доход </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder1_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Источники средств</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="salary" id="h1_salary">
                                                <label class="form-check-label" for="h1_salary">Зарплата</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="pension" id="h1_pension">
                                                <label class="form-check-label" for="h1_pension">Пенсия</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="investments" id="h1_investments">
                                                <label class="form-check-label" for="h1_investments">Инвестиции</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="business" id="h1_business">
                                                <label class="form-check-label" for="h1_business">Бизнес</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder1_funds[]" value="family" id="h1_family">
                                                <label class="form-check-label" for="h1_family">Семья</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Публичное должностное лицо (ПДЛ) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="yes" id="h1_pep_yes" required>
                                                <label class="form-check-label" for="h1_pep_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder1_pep" value="no" id="h1_pep_no" required>
                                                <label class="form-check-label" for="h1_pep_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить удостоверение личности </label>
                                        <input type="file" class="form-control" name="holder1_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Справка о месте жительства (за последние 3 месяца) </label>
                                        <input type="file" class="form-control" name="holder1_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Secondary Applicant (Holder 2) -->
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👥 3. Второй заявитель (Владелец 2)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Имя </label>
                                        <input type="text" class="form-control" name="holder2_first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Отчество</label>
                                        <input type="text" class="form-control" name="holder2_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Фамилия </label>
                                        <input type="text" class="form-control" name="holder2_last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Дата рождения </label>
                                        <input type="date" class="form-control" name="holder2_dob" required onclick="this.showPicker()">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Место рождения </label>
                                        <input type="text" class="form-control" name="holder2_pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Пол </label>
                                        <select class="form-select" name="holder2_gender" required>
                                            <option value="">Выберите пол</option>
                                            <option value="male">Мужской</option>
                                            <option value="female">Женский</option>
                                            <option value="other">Другой</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Семейное положение </label>
                                        <select class="form-select" name="holder2_marital_status" required>
                                            <option value="">Выберите статус</option>
                                            <option value="single">Холост/не замужем</option>
                                            <option value="married">Женат/замужем</option>
                                            <option value="divorced">Разведен(а)</option>
                                            <option value="widowed">Вдовец/вдова</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Гражданство </label>
                                        <select class="form-select" name="holder2_nationality" required>
                                            <option value="">Выберите гражданство</option>
                                            <option value="russian">Российское</option>
                                            <option value="german">Немецкое</option>
                                            <option value="french">Французское</option>
                                            <option value="italian">Итальянское</option>
                                            <option value="spanish">Испанское</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Налоговый номер (ИНН) </label>
                                        <input type="text" class="form-control" name="holder2_tin" required>
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Адрес проживания </label>
                                        <input type="text" class="form-control" name="holder2_address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Почтовый индекс </label>
                                        <input type="text" class="form-control" name="holder2_postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Город </label>
                                        <input type="text" class="form-control" name="holder2_city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Регион </label>
                                        <input type="text" class="form-control" name="holder2_region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Страна </label>
                                        <select class="form-select" name="holder2_country" required><option value="">Select Country</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Код страны</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Номер телефона </label>
                                        <input type="tel" class="form-control" name="holder2_phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Адрес электронной почты </label>
                                        <input type="email" class="form-control" name="holder2_email" required>
                                    </div>
                                </div>
                                <!-- Row 7: Employment Status, Occupation, Employer -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Статус занятости </label>
                                        <select class="form-select" name="holder2_employment_status" required>
                                            <option value="">Выберите статус</option>
                                            <option value="employed">Трудоустроен</option>
                                            <option value="self_employed">Самозанятый</option>
                                            <option value="unemployed">Безработный</option>
                                            <option value="retired">Пенсионер</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Профессия / Должность </label>
                                        <input type="text" class="form-control" name="holder2_occupation" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Название работодателя</label>
                                        <input type="text" class="form-control" name="holder2_employer">
                                    </div>
                                </div>
                                <!-- Row 8: Monthly Income, Sources of Funds -->
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Ежемесячный доход </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="holder2_income" required>
                                        </div>
                                    </div>
                                    <div class="col-md-9 mb-3">
                                        <label class="form-label">Источники средств</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="salary" id="h2_salary">
                                                <label class="form-check-label" for="h2_salary">Зарплата</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="pension" id="h2_pension">
                                                <label class="form-check-label" for="h2_pension">Пенсия</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="investments" id="h2_investments">
                                                <label class="form-check-label" for="h2_investments">Инвестиции</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="business" id="h2_business">
                                                <label class="form-check-label" for="h2_business">Бизнес</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="holder2_funds[]" value="family" id="h2_family">
                                                <label class="form-check-label" for="h2_family">Семья</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 9: PEP Status -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Публичное должностное лицо (ПДЛ) </label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="yes" id="h2_pep_yes" required>
                                                <label class="form-check-label" for="h2_pep_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="holder2_pep" value="no" id="h2_pep_no" required>
                                                <label class="form-check-label" for="h2_pep_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 10: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить удостоверение личности </label>
                                        <input type="file" class="form-control" name="holder2_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Справка о месте жительства (за последние 3 месяца) </label>
                                        <input type="file" class="form-control" name="holder2_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 4. Joint Account Activity -->
                            <div style="background: #d4edda; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📈 4. Активность совместного счета</h5>
                                <!-- Row 1: Deposits, Withdrawals, Third-party -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Депозиты / месяц </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Снятия / месяц </label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Операции с третьими лицами? </label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="yes" id="third_yes" required>
                                                <label class="form-check-label" for="third_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="third_party" value="no" id="third_no" required>
                                                <label class="form-check-label" for="third_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Countries for Funds -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Страны для входящих средств</label>
                                        <select class="form-select" name="incoming_countries">
                                            <option value="">Выберите страну</option>
                                            <option value="RU">Россия</option>
                                            <option value="DE">Германия</option>
                                            <option value="FR">Франция</option>
                                            <option value="IT">Италия</option>
                                            <option value="ES">Испания</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Страны для исходящих средств</label>
                                        <select class="form-select" name="outgoing_countries">
                                            <option value="">Выберите страну</option>
                                            <option value="RU">Россия</option>
                                            <option value="DE">Германия</option>
                                            <option value="FR">Франция</option>
                                            <option value="IT">Италия</option>
                                            <option value="ES">Испания</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 3: Sources of Funds -->
                                <div class="mb-3">
                                    <label class="form-label">Источники средств</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="salary" id="funds_salary">
                                            <label class="form-check-label" for="funds_salary">Зарплата</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="pension" id="funds_pension">
                                            <label class="form-check-label" for="funds_pension">Пенсия</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="investments" id="funds_investments">
                                            <label class="form-check-label" for="funds_investments">Инвестиции</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="business" id="funds_business">
                                            <label class="form-check-label" for="funds_business">Бизнес</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="funds_sources[]" value="family" id="funds_family">
                                            <label class="form-check-label" for="funds_family">Семья</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Account Access & Services -->
                            <div style="background: #f8d7da; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🔒 5. Доступ к счету и услуги</h5>
                                <!-- Row 1: Account Operation, Debit Cards, Spending Limits -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Управление счетом </label>
                                        <select class="form-select" name="operation_type" required>
                                            <option value="">Выберите тип управления</option>
                                            <option value="either">Любой владелец самостоятельно</option>
                                            <option value="both">Требуется согласие обоих</option>
                                            <option value="conditions">Указать условия</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Нужны дебетовые карты</label>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="debit_cards" value="yes" id="cards">
                                            <label class="form-check-label" for="cards">Да</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Лимиты трат</label>
                                        <div class="input-group">
                                            <span class="input-group-text">€</span>
                                            <input type="number" class="form-control" name="spending_limit" placeholder="Сумма">
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 2: Transaction Notifications -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Уведомления о транзакциях?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="yes" id="notif_yes">
                                                <label class="form-check-label" for="notif_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="notifications" value="no" id="notif_no">
                                                <label class="form-check-label" for="notif_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Online Banking -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Интернет-банкинг для обоих?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="yes" id="online_yes">
                                                <label class="form-check-label" for="online_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="online_banking" value="no" id="online_no">
                                                <label class="form-check-label" for="online_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 6. Tax and Compliance Declarations -->
                            <div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Налоговые и нормативные декларации</h5>
                                <!-- Row 1: U.S. Persons under FATCA -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Граждане США согласно FATCA?</label>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="yes" id="us_yes">
                                                <label class="form-check-label" for="us_yes">Да</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" class="form-check-input" name="us_persons" value="no" id="us_no">
                                                <label class="form-check-label" for="us_no">Нет</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Row 3: Upload Forms -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Загрузить форму W-9 (если применимо)</label>
                                        <input type="file" class="form-control" name="w9_forms" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 7. Legal Agreements & Declarations -->
                            <div style="background: #e2e3e5; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📜 7. Правовые соглашения и декларации</h5>
                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Декларация о противодействии отмыванию денег</h6>
                                    <p>Мы подтверждаем, что все средства, депонированные на этот счет, будут из законных источников и соответствуют требованиям ПОД/ФТ.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Защита данных и конфиденциальность</h6>
                                    <p>Мы даем согласие на обработку наших персональных данных для открытия счета, его ведения и соблюдения нормативных требований согласно GDPR.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Условия и положения</h6>
                                    <p>Мы соглашаемся с Условиями и положениями банка, Политикой конфиденциальности и всеми применимыми банковскими правилами и тарифами.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Точность информации</h6>
                                    <p>Мы подтверждаем, что вся информация, предоставленная в этой заявке, является точной, полной и правдивой, насколько нам известно.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Понимание совместной ответственности</h6>
                                    <p>Мы понимаем, что оба владельца счета несут равную ответственность за счет и его деятельность.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Цифровая подпись согласия</h5>
                                    <p class="mb-3">Переключив тумблер ниже, оба заявителя предоставляют цифровую подпись и согласие на все вышеуказанные декларации.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>МЫ НЕ СОГЛАСНЫ</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>МЫ СОГЛАСНЫ</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="signature1" placeholder="Заявитель 1 - Введите полное имя" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="signature2" placeholder="Заявитель 2 - Введите полное имя" required>
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Дата: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e0f2f1; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Контрольный список необходимых документов</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Действительное удостоверение личности для обоих заявителей</div>
                                        <div class="checklist-item">✓ Справка о месте жительства для обоих</div>
                                        <div class="checklist-item">✓ Справка о доходах (необязательно)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Формы FATCA/CRS (если применимо)</div>
                                        <div class="checklist-item">✓ Соглашение о совместном счете</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Подать заявку на совместный счет <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Работает на EurosBnks - Безопасный европейский банкинг</small>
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
    <script src="../js/beautiful-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
</body>
</html>