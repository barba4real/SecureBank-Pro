<?php
session_start();
// Allow access to questionnaire without login for account opening
// Session will be created during the application process
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Genç Hesap Başvurusu - EurosBnks</title>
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
            <a class="navbar-brand d-flex align-items-center" href="../../tr/index.html">
                <img src="../../assets/images/logo.png" alt="SecureBank Logo" class="img-fluid me-2 navbar-logo">
                <span class="fw-bold fs-4 text-primary">SecureBank</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/index.html">Ana Sayfa</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/index.html#accounts-personal">Bireysel</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/index.html#accounts-business">Kurumsal</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/about.html">Hakkımızda</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/about.html#faqs">Yardım</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Giriş Yap</a>
                    <a href="account_types.php" class="btn btn-primary">Başvur</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Floating Back Button -->
    <a href="account_types.php" class="floating-back-btn">
        <i class="bi bi-arrow-left"></i> Geri
    </a>
    
    <div class="questionnaire-container">
        <div class="container" style="max-width: 900px;">
            <div class="questionnaire-card">
                <div class="questionnaire-header">
                    <i class="fas fa-user-graduate fa-3x mb-3"></i>
                    <h3>Genç Hesap Başvurusu</h3>
                    <p>Ebeveyn gözetiminde gençler için bankacılık</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" novalidate action="../process_teen_application.php" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="lang" value="tr">
                            
                            <!-- 1. Personal Information -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 1. Kişisel Bilgiler</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ad </label>
                                        <input type="text" class="form-control" name="first_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">İkinci Ad</label>
                                        <input type="text" class="form-control" name="middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Soyad </label>
                                        <input type="text" class="form-control" name="last_name" required>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Place of Birth, Gender -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Doğum Tarihi </label>
                                        <input type="date" class="form-control" name="dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>" min="<?php echo date('Y-m-d', strtotime('-17 years')); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Doğum Yeri </label>
                                        <input type="text" class="form-control" name="pob" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Cinsiyet </label>
                                        <select class="form-select" name="gender" required>
                                            <option value="">Cinsiyet Seçin</option>
                                            <option value="male">Erkek</option>
                                            <option value="female">Kadın</option>
                                            <option value="other">Diğer</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                </div>
                                <!-- Row 3: Marital Status, Nationality, Tax ID -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Medeni Durum </label>
                                        <select class="form-select" name="marital_status" required>
                                            <option value="">Durum Seçin</option>
                                            <option value="single">Bekar</option>
                                            <option value="married">Evli</option>
                                            <option value="divorced">Boşanmış</option>
                                            <option value="widowed">Dul</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Uyruk </label>
                                        <select class="form-select" name="nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">TC Kimlik No </label>
                                        <input type="text" class="form-control" name="tin">
                                    </div>
                                </div>
                                <!-- Row 4: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">İkamet Adresi </label>
                                        <input type="text" class="form-control" name="address" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Posta Kodu </label>
                                        <input type="text" class="form-control" name="postal_code" required>
                                    </div>
                                </div>
                                <!-- Row 5: City, Region, Country -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Şehir </label>
                                        <input type="text" class="form-control" name="city" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">İl </label>
                                        <input type="text" class="form-control" name="region" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ülke </label>
                                        <select class="form-select" name="country" required><option value="">Select Country</option><option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                </div>
                                <!-- Row 6: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Ülke Kodu</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Telefon Numarası </label>
                                        <input type="tel" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">E-posta Adresi </label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Parent/Guardian Information -->
                            <div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👪 2. Ebeveyn/Vasi Bilgileri (18 yaş altı ise)</h5>
                                <!-- Row 1: Full Name split -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Ad</label>
                                        <input type="text" class="form-control" name="guardian_first_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">İkinci Ad</label>
                                        <input type="text" class="form-control" name="guardian_middle_name">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Soyad</label>
                                        <input type="text" class="form-control" name="guardian_last_name">
                                    </div>
                                </div>
                                <!-- Row 2: Relationship, Nationality, ID Number -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Öğrenci ile İlişkisi</label>
                                        <select class="form-select" name="guardian_relationship">
                                            <option value="">İlişki Seçin</option>
                                            <option value="parent">Ebeveyn</option>
                                            <option value="legal_guardian">Yasal Vasi</option>
                                            <option value="other">Diğer</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vasi Uyruğu</label>
                                        <select class="form-select" name="guardian_nationality"><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vasi Kimlik Numarası</label>
                                        <input type="text" class="form-control" name="guardian_id_number">
                                    </div>
                                </div>
                                <!-- Row 3: Address, Postal Code -->
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Vasi İkamet Adresi</label>
                                        <input type="text" class="form-control" name="guardian_address">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Posta Kodu</label>
                                        <input type="text" class="form-control" name="guardian_postal_code">
                                    </div>
                                </div>
                                <!-- Row 4: Phone, Email -->
                                <div class="row">
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Ülke Kodu</label>
                                        <select class="form-select" name="" id="_select"><option value="+49">+49</option><option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Vasi Telefon Numarası</label>
                                        <input type="tel" class="form-control" name="guardian_phone">
                                    </div>
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Vasi E-posta Adresi</label>
                                        <input type="email" class="form-control" name="guardian_email">
                                    </div>
                                </div>
                                <!-- Row 5: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Vasi Geçerli Kimlik Yükle</label>
                                        <input type="file" class="form-control" name="guardian_id" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Vasi Adres Belgesi Yükle</label>
                                        <input type="file" class="form-control" name="guardian_address_proof" accept=".pdf,.jpg,.png">
                                    </div>
                                </div>
                                <hr class="my-4">
                                <!-- Row 6: Consent Confirmation -->
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="guardian_consent" value="yes" id="consent" class="form-check-input">
                                            <label for="consent" class="form-check-label">Ben, ebeveyn/vasi olarak, yukarıda adı geçen reşit olmayan kişi için gözetimim altında genç bankacılık hesabı açılmasına onay veriyorum.</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Identity & Document Verification -->
                            <div style="background: #fef9e7; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🆔 3. Kimlik ve Belge Doğrulama</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Sunulan Kimlik Türü </label>
                                        <select class="form-select" name="id_type" required>
                                            <option value="">Kimlik Türü Seçin</option>
                                            <option value="passport">Pasaport</option>
                                            <option value="national_id">Kimlik Kartı</option>
                                            <option value="student_id">Öğrenci Kartı</option>
                                            <option value="driving_license">Ehliyet</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kimlik/Belge Numarası </label>
                                        <input type="text" class="form-control" name="id_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Düzenleyen Ülke </label>
                                        <select class="form-select" name="id_country" required><option value="">Select Country</option><option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Düzenlenme Tarihi </label>
                                        <input type="date" class="form-control" name="id_issue_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_issue_date"]').max = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Son Geçerlilik Tarihi </label>
                                        <input type="date" class="form-control" name="id_expiry_date" onclick="this.showPicker()">
                    <script>document.querySelector('input[name="id_expiry_date"]').min = new Date().toISOString().split('T')[0];</script>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Belge Türü </label>
                                        <select class="form-select" name="proof_type">
                                            <option value="">Belge Türü Seçin</option>
                                            <option value="utility_bill">Fatura</option>
                                            <option value="bank_statement">Banka Ekstresi</option>
                                            <option value="school_letter">Okul Belgesi</option>
                                            <option value="guardian_proof">Vasi Belgesi</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kimlik Yükle </label>
                                        <input type="file" class="form-control" name="id_upload" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Adres Belgesi (son 3 ay) </label>
                                        <input type="file" class="form-control" name="address_proof">
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Academic Details -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🎓 4. Akademik Detaylar</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Eğitim Kurumu Adı </label>
                                        <input type="text" class="form-control" name="institution_name" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Öğrenci Numarası </label>
                                        <input type="text" class="form-control" name="enrollment_number" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Mevcut Eğitim Programı </label>
                                        <input type="text" class="form-control" name="program_study" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Eğitim Seviyesi </label>
                                        <select class="form-select" name="education_level" required>
                                            <option value="">Seviye Seçin</option>
                                            <option value="secondary">Lise</option>
                                            <option value="undergraduate">Lisans</option>
                                            <option value="postgraduate">Yüksek Lisans</option>
                                            <option value="other">Diğer</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Mezuniyet Tarihi </label>
                                        <input type="date" class="form-control" name="graduation_date" required onclick="this.showPicker()" min="<?php echo date('Y-m-d', strtotime('+12 weeks')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kayıt Belgesi Yükle </label>
                                        <input type="file" class="form-control" name="enrollment_proof" accept=".pdf,.jpg,.png" required>
                                        <small class="text-muted">Kabul Mektubu / Öğrenci Kartı / Kayıt Belgesi</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 5. Financial Profile, Preferences & Usage -->
                            <div style="background: #f0fdfa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">💰 5. Mali Profil, Tercihler ve Kullanım</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Hesap Amacı </label>
                                        <select class="form-select" name="account_purpose" required>
                                            <option value="">Amaç Seçin</option>
                                            <option value="salary_deposit">Maaş Yatırma</option>
                                            <option value="savings">Tasarruf</option>
                                            <option value="daily_expenses">Günlük Harcamalar</option>
                                            <option value="investments">Yatırım</option>
                                            <option value="other">Diğer</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Para Kaynağı </label>
                                        <select class="form-select" name="primary_funds_source" required>
                                            <option value="">Kaynak Seçin</option>
                                            <option value="salary">Maaş</option>
                                            <option value="pension">Emekli Maaşı</option>
                                            <option value="investments">Yatırım</option>
                                            <option value="business">İş</option>
                                            <option value="family">Aile</option>
                                        <option value="residence_permit">İkamet İzni</option></select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Aylık Yatırım</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₺</span>
                                            <input type="number" class="form-control" name="monthly_deposits">
                                        </div>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Aylık Çekim</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₺</span>
                                            <input type="number" class="form-control" name="monthly_withdrawals">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="debit_card" value="yes" id="card">
                                            <label for="card">Banka Kartı Gerekli mi?</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="online_banking" value="yes" id="online">
                                            <label for="online">İnternet Bankacılığı</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" name="notifications" value="yes" id="notifications">
                                            <label for="notifications">Bildirimleri Etkinleştir</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Politically Exposed Person (PEP) & AML Check -->
                            <div style="background: #fdf2f2; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🛡️ 6. Politik Açıdan Riskli Kişi (PEP) ve AML Kontrolü</h5>
                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Politik açıdan riskli kişi (PEP) misiniz?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="yes" id="pep_yes" required>
                                                <label for="pep_yes">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="pep_status" value="no" id="pep_no" required>
                                                <label for="pep_no">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Mali suçlardan mahkum oldunuz mu?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="yes" id="crimes_yes" required>
                                                <label for="crimes_yes">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="financial_crimes" value="no" id="crimes_no" required>
                                                <label for="crimes_no">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label class="form-label">FATCA kapsamında ABD kişisi misiniz?</label>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex gap-2">
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="yes" id="us_yes" required>
                                                <label for="us_yes">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="us_person" value="no" id="us_no" required>
                                                <label for="us_no">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Kara Para Aklama Karşıtı Beyan</h6>
                                    <p>Bu hesaba yatırılacak tüm fonların yasal kaynaklardan geldiğini ve AML düzenlemelerine uygun olduğunu teyit ederim.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Veri Koruma ve Gizlilik</h6>
                                    <p>Hesap kurulumu, bakımı ve KVKK kapsamında mevzuat uyumluluğu için kişisel verilerimin işlenmesine onay veriyorum.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Şartlar ve Koşullar</h6>
                                    <p>Bankanın Şartlar ve Koşulları, Gizlilik Politikası ve tüm geçerli bankacılık düzenlemeleri ve ücretlerini kabul ediyorum.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Bilgi Doğruluğu</h6>
                                    <p>Bu başvuruda verilen tüm bilgilerin bildiğim kadarıyla doğru, eksiksiz ve gerçek olduğunu teyit ederim.</p>
                                </div>

                                <!-- Slide Toggle Consent -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Dijital Onay İmzası</h5>
                                    <p class="mb-3">Aşağıdaki düğmeyi kaydırarak, dijital imzanızı ve yukarıdaki tüm beyanları onayladığınızı belirtirsiniz.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>ONAYLAMIYORUM</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>ONAYLIYORUM</span>
                                    </div>
                                    
                                    <div class="mt-3">
                                        
                                        <small class="text-light mt-2 d-block">Tarih: <?php echo date('d/m/Y'); ?></small>
                                        <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Genç Başvurusu Gönder <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">Powered by EurosBnks - Güvenli Avrupa Bankacılığı</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../tr/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Şartlar ve Koşullar</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../tr/legal.html#privacy-policy" class="text-white-50 text-decoration-none">Gizlilik Politikası</a></li>
                <li class="list-inline-item mx-2">|</li>
                <li class="list-inline-item"><a href="../../tr/about.html#faqs" class="text-white-50 text-decoration-none">Yardım</a></li>
            </ul>
            <p class="small mb-0">&copy; 2025 SecureBank. Tüm hakları saklıdır.</p>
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