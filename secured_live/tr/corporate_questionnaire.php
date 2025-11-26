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
    <title>Kurumsal Hesap Başvurusu - EurosBnks</title>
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
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/index.html#accounts-business">İşletme</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/about.html">Hakkımızda</a></li>
                    <li class="nav-item me-3"><a class="nav-link" href="../../tr/about.html#faqs">Yardım</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <a href="login.php" class="btn btn-outline-primary me-2">Giriş Yap</a>
                    <a href="account_types.php" class="btn btn-primary">Şimdi Başvur</a>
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
                    <i class="fas fa-building fa-3x mb-3"></i>
                    <h3>Kurumsal Hesap Başvurusu</h3>
                    <p>Kurumlar için kurumsal bankacılık</p>
                </div>
                
                <div class="p-4">
                        <form method="POST" action="../process_corporate_application.php" enctype="multipart/form-data" novalidate novalidate>
                            <input type="hidden" name="lang" value="tr">
                            
                            <!-- 1. Company Information -->
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">🏢 1. Kurum Bilgileri</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kurumun Tam Yasal Adı </label>
                                        <input type="text" class="form-control" name="legal_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Ticari/Marka Adı (farklıysa)</label>
                                        <input type="text" class="form-control" name="trading_name">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Yasal Kuruluş Türü </label>
                                        <select class="form-select" name="entity_type" required>
                                            <option value="">Kuruluş Türünü Seçin</option>
                                            <option value="private_limited">Limited Şirket (Ltd.Şti.)</option>
                                            <option value="public_limited">Anonim Şirket (A.Ş.)</option>
                                            <option value="nonprofit">Kar Amacı Gütmeyen/STK</option>
                                            <option value="cooperative">Kooperatif</option>
                                            <option value="other">Diğer</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kuruluş Ülkesi </label>
                                        <select class="form-select" name="incorporation_country" required><option value="">Select Country</option></select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Kuruluş Tarihi </label>
                                        <input type="date" class="form-control" name="incorporation_date" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Vergi Numarası</label>
                                        <input type="text" class="form-control" name="registration_number" required>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" name="business_area_code" placeholder="+90">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Kurumsal Telefon </label>
                                        <input type="tel" class="form-control" name="business_phone" required>
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Yardım Hattı (isteğe bağlı)</label>
                                        <input type="tel" class="form-control" name="hotline">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Kayıtlı Kurum Adresi </label>
                                        <input type="text" class="form-control" name="registered_address" required>
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Kurumsal E-posta </label>
                                        <input type="email" class="form-control" name="business_email" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 60%;" class="mb-3">
                                        <label class="form-label">Faaliyet Adresi (farklıysa)</label>
                                        <input type="text" class="form-control" name="operating_address">
                                    </div>
                                    <div style="width: 40%;" class="mb-3">
                                        <label class="form-label">Web Sitesi URL</label>
                                        <input type="url" class="form-control" name="website_url">
                                    </div>
                                </div>

                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Sektör (NACE Kodu) </label>
                                        <input type="text" class="form-control" name="nace_code" required>
                                    </div>
                                    <div style="width: 50%;" class="mb-3">
                                        <label class="form-label">İş Lisansı (varsa)</label>
                                        <input type="file" class="form-control" name="business_license" accept=".pdf,.jpg,.png">
                                    </div>
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">İş Lisansı Gerekli mi?</label>
                                        <select class="form-select" name="license_required">
                                            <option value="">Seçin</option>
                                            <option value="yes">Evet</option>
                                            <option value="no">Hayır</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">İş Doğası </label>
                                    <textarea class="form-control" name="business_nature" rows="4" required placeholder="Kurumsal yatırım yönetimi, holding şirketi operasyonları, bağlı ortaklık yönetimi..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>
                            </div>
                            
                            <!-- 2. Contact Person & Account Operator -->
                            <div style="background: #fffbf0; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">👤 2. İletişim Kişisi & Hesap Operatörü</h5>
                                <!-- Row 1: Full Name, Position in Business -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">Tam Adı </label>
                                        <input type="text" class="form-control" name="contact_name" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">Kurumsal Pozisyon </label>
                                        <select class="form-select" name="contact_position" required>
                                            <option value="">Pozisyon Seçin</option>
                                            <option value="director">Direktör</option>
                                            <option value="owner">Sahip</option>
                                            <option value="legal_rep">Yasal Temsilci</option>
                                            <option value="cfo">Mali İşler Müdürü</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- Row 2: DOB, Nationality, Phone -->
                                <div class="row">
                                    <div style="width: 25%;" class="mb-3">
                                        <label class="form-label">Doğum Tarihi </label>
                                        <input type="date" class="form-control" name="contact_dob" required onclick="this.showPicker()" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Uyruk </label>
                                        <select class="form-select" name="contact_nationality" required><option value="">Select Country</option></select>
                                    </div>
                                    <div style="width: 15%;" class="mb-3">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" name="contact_area_code" placeholder="+90">
                                    </div>
                                    <div style="width: 30%;" class="mb-3">
                                        <label class="form-label">Telefon Numarası (Mobil) </label>
                                        <input type="tel" class="form-control" name="contact_phone" required>
                                    </div>
                                </div>
                                <!-- Row 3: Residential Address, Email -->
                                <div class="row">
                                    <div class="col-md-7 mb-3">
                                        <label class="form-label">İkamet Adresi </label>
                                        <input type="text" class="form-control" name="contact_address" required>
                                    </div>
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label">E-posta Adresi </label>
                                        <input type="email" class="form-control" name="contact_email" required>
                                    </div>
                                </div>
                                <!-- Row 4: Upload Documents -->
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Geçerli Kimlik Yükle </label>
                                        <input type="file" class="form-control" name="contact_id" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Adres Belgesi </label>
                                        <input type="file" class="form-control" name="contact_address_proof" accept=".pdf,.jpg,.png" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Yönetim Kurulu Kararı </label>
                                        <input type="file" class="form-control" name="board_resolution" accept=".pdf" required>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Directors, Shareholders & UBOs -->
							<div style="background: #f0f8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">👥 3. Yöneticiler, Hissedarlar & UBO'lar</h5>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Tüm Yöneticileri Listeleyin (Ad, Doğum Tarihi, Uyruk, % Sahiplik) *</label>
                                    <textarea class="form-control" name="directors_list" rows="4" required placeholder="Yönetici 1: Ahmet Yılmaz, 01/01/1980, Türk, 50%&#10;Yönetici 2: Fatma Demir, 15/03/1975, Türk, 30%&#10;Yönetici 3: Mehmet Kaya, 22/07/1985, Türk, 20%" style="resize: none; overflow: hidden; height: 96px;"></textarea>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tüm Hissedarları Listeleyin (>%25 sahiplik) </label>
                                    <textarea class="form-control" name="shareholders_list" rows="4" required placeholder="Hissedar 1: ABC Holding Ltd, %40, İngiltere Kuruluşu&#10;Hissedar 2: Ayşe Özkan, %35, Türk&#10;Hissedar 3: Teknoloji Girişimleri A.Ş., %25, Türk Kuruluşu" style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">UBO Beyan Formu </label>
                                        <div class="upload-area">
                                            <input type="file" class="form-control" name="ubo_declaration" accept=".pdf" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">PEP Kontrolü </label>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="yes" id="pep_yes" required class="form-check-input">
                                            <label for="pep_yes" class="form-check-label" style="margin-left: 8px;">Evet - Herhangi bir yönetici veya hissedar siyasi olarak maruz kalan kişidir</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="pep_check" value="no" id="pep_no" required class="form-check-input">
                                            <label for="pep_no" class="form-check-label" style="margin-left: 8px;">Hayır - Hiçbiri siyasi olarak maruz kalan kişi değil</label>
                                        </div>
                                    </div>
                                </div>

                                <hr>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="sanctions_consent" id="sanctions" required class="form-check-input">
                                    <label for="sanctions" class="form-check-label" style="margin-left: 8px;">Tüm kurum yetkililerinin yaptırım listesi doğrulamasına rıza gösteriyorum </label>
                                </div>
                                </div>
                            
                            <!-- 4. Corporate Financial Profile & Activity -->
							<div style="background: #f0fff4; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">📈 4. Kurumsal Mali Profil & Faaliyet</h5>
                                <div class="mb-3">
                                    <label class="form-label">Kurumsal Faaliyeti Açıklayın </label>
                                    <textarea class="form-control" name="corporate_description" rows="4" required placeholder="Kurumsal yatırım yönetimi, holding şirketi operasyonları, bağlı ortaklık yönetimi..." style="resize: none; overflow: hidden; height: 96px;"></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Beklenen Yıllık Gelir (₺) </label>
                                        <input type="number" class="form-control" name="annual_revenue" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Beklenen Yıllık Giderler (₺) </label>
                                        <input type="number" class="form-control" name="annual_expenses" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Beklenen Aylık İşlemler </label>
                                        <input type="number" class="form-control" name="monthly_transactions" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Gelen Ödemeler İçin Ülkeler </label>
                                        <textarea class="form-control" name="incoming_countries" rows="2" required></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Giden Ödemeler İçin Ülkeler </label>
                                        <textarea class="form-control" name="outgoing_countries" rows="2" required></textarea>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kurumsal Fonların Kaynağı </label>
                                        <select class="form-select" name="funds_source" required style="width: 60%;">
                                            <option value="">Kaynak Seçin</option>
                                            <option value="corporate_revenue">Kurumsal Gelir</option>
                                            <option value="investment_capital">Yatırım Sermayesi</option>
                                            <option value="corporate_loan">Kurumsal Kredi</option>
                                            <option value="subsidiary_income">Bağlı Ortaklık Geliri</option>
                                            <option value="other">Diğer</option>
                                        </select>
                                        <div class="mt-3">
                                            <label class="form-label">Kurumsal Mali Tablolar</label>
                                            <div class="upload-area">
                                                <input type="file" class="form-control" name="financial_statements" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Yüksek Riskli Kurumsal Sektörler</label>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="yes" id="risk_yes" class="form-check-input">
                                            <label for="risk_yes" class="form-check-label" style="margin-left: 8px;">Evet - Kurum yüksek riskli sektörlerle ilgilenir</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="high_risk" value="no" id="risk_no" class="form-check-input">
                                            <label for="risk_no" class="form-check-label" style="margin-left: 8px;">Hayır - Kurum yüksek riskli sektörlerle ilgilenmez</label>
                                        </div>
                                        <textarea class="form-control mt-2" name="high_risk_explanation" placeholder="Evetse, açıklayın..."></textarea>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 5. Corporate Account Features & Preferences -->
							<div style="background: #fce4ec; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">⚙️ 5. Kurumsal Hesap Özellikleri & Tercihler</h5>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Kurumsal Kartlar Gerekli mi?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="yes" id="cards_yes" class="form-check-input">
                                                <label for="cards_yes" class="form-check-label" style="margin-left: 8px;">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="corporate_cards" value="no" id="cards_no" class="form-check-input">
                                                <label for="cards_no" class="form-check-label" style="margin-left: 8px;">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">SEPA/SWIFT Uluslararası Transferler?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="yes" id="transfers_yes" class="form-check-input">
                                                <label for="transfers_yes" class="form-check-label" style="margin-left: 8px;">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="sepa_swift" value="no" id="transfers_no" class="form-check-input">
                                                <label for="transfers_no" class="form-check-label" style="margin-left: 8px;">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Çok Para Birimli Alt Hesaplar?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="yes" id="currency_yes" class="form-check-input">
                                                <label for="currency_yes" class="form-check-label" style="margin-left: 8px;">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="multi_currency" value="no" id="currency_no" class="form-check-input">
                                                <label for="currency_no" class="form-check-label" style="margin-left: 8px;">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 60%;">
                                        <label class="form-label">Kurumsal API/Hazine Entegrasyonu?</label>
                                    </div>
                                    <div style="width: 40%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="yes" id="api_yes" class="form-check-input">
                                                <label for="api_yes" class="form-check-label" style="margin-left: 8px;">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="api_integration" value="no" id="api_no" class="form-check-input">
                                                <label for="api_no" class="form-check-label" style="margin-left: 8px;">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 6. Corporate Tax and Compliance Declarations -->
							<div style="background: #ffebee; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                            <h5 class="text-primary mb-3 mt-4">🛡️ 6. Kurumsal Vergi ve Uyum Beyanları</h5>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Kurumsal Vergi Mukimiyeti Ülkesi </label>
                                        <select class="form-select" name="tax_residency" required>
                                            <option value="">Seç Country</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Kurumsal Vergi Kimliği / TIN </label>
                                        <input type="text" class="form-control" name="tax_id" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Kurumsal İşlem Bildirimleri?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="yes" id="notif_yes" class="form-check-input">
                                                <label for="notif_yes" class="form-check-label" style="margin-left: 8px;">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="transaction_notifications" value="no" id="notif_no" class="form-check-input">
                                                <label for="notif_no" class="form-check-label" style="margin-left: 8px;">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div style="width: 80%;">
                                        <label class="form-label">Kurumsal İnternet Bankacılığı?</label>
                                    </div>
                                    <div style="width: 20%;">
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="yes" id="banking_yes" class="form-check-input">
                                                <label for="banking_yes" class="form-check-label" style="margin-left: 8px;">Evet</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="radio" name="online_banking_corp" value="no" id="banking_no" class="form-check-input">
                                                <label for="banking_no" class="form-check-label" style="margin-left: 8px;">Hayır</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Kurumsal W-9 Formunu Yükleyin (varsa)</label>
                                        <input type="file" class="form-control" name="w9_form" accept=".pdf">
                                    </div>
                                </div>
                                </div>
                            
                            <!-- 7. Declarations & Agreements -->
                            <div style="background: #f8f4fd; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">📝 7. Beyanlar & Anlaşmalar</h5>

                                <!-- Legal Agreements & Declarations -->
                                <div class="consent-item">
                                    <h6>☑ Kara Para Aklamaya Karşı Beyan</h6>
                                    <p>Bu hesaba yatırılan tüm fonların meşru kaynaklardan olacağını ve AML düzenlemelerine uyacağını teyit ediyoruz.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Veri Koruma & Gizlilik</h6>
                                    <p>Kurumsal verilerimizin hesap kurulumu, bakımı ve GDPR kapsamında düzenleyici uyum için işlenmesine rıza gösteriyoruz.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Şartlar & Koşullar</h6>
                                    <p>Bankanın Şartlar & Koşullarını, Gizlilik Politikasını ve tüm geçerli bankacılık düzenlemeleri ve ücretlerini kabul ediyoruz.</p>
                                </div>

                                <div class="consent-item">
                                    <h6>☑ Bilgi Doğruluğu</h6>
                                    <p>Sağlanan tüm bilgilerin bilgimiz dahilinde doğru, eksiksiz ve gerçek olduğunu beyan ediyoruz.</p>
                                </div>

                                <!-- Digital Consent Signature -->
                                <div class="text-center mt-4 p-4" style="background: rgba(255,255,255,0.2); border-radius: 10px;">
                                    <h5><i class="bi bi-pen"></i> Dijital Rıza İmzası</h5>
                                    <p class="mb-3">Aşağıdaki düğmeyi kaydırarak, dijital imzanızı ve yukarıdaki tüm beyanlarınıza rızanızı sağlıyorsunuz.</p>
                                    
                                    <div class="d-flex align-items-center justify-content-center gap-3">
                                        <span>KABUL ETMİYORUM</span>
                                        <label class="slide-toggle">
                                            <input type="checkbox" name="consent_agreement" id="consent_toggle" required>
                                            <span class="slider"></span>
                                        </label>
                                        <span>KABUL EDİYOR & RİZA GÖSTERİYORUM</span>
                                    </div>
                                    
                                    <div class="mt-3 row">
                                        <div class="col-md-6">
                                            
                                        </div>
                                        <div class="col-md-6">
                                            
                                        </div>
                                    </div>
                                    <small class="text-light mt-2 d-block">Date: <?php echo date('d/m/Y'); ?></small>
                                    <input type="hidden" name="signature_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                            
                            <!-- 8. Required Documents Checklist -->
                            <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                                <h5 class="text-primary mb-3">✅ 8. Gerekli Belgeler Kontrol Listesi</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Kuruluş Sertifikası</div>
                                        <div class="checklist-item">✓ Ana Sözleşme & Esas Sözleşme</div>
                                        <div class="checklist-item">✓ İş Lisansı (varsa)</div>
                                        <div class="checklist-item">✓ KDV Sertifikası (varsa)</div>
                                        <div class="checklist-item">✓ Kayıtlı Adres Belgesi</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="checklist-item">✓ Yönetici Kimliği & Adres Belgesi</div>
                                        <div class="checklist-item">✓ Hissedar/UBO Kimliği & Adres Belgesi</div>
                                        <div class="checklist-item">✓ Yönetim Kurulu Kararı</div>
                                        <div class="checklist-item">✓ UBO Beyan Formu</div>
                                        <div class="checklist-item">✓ En Son Denetlenmiş Hesaplar (isteğe bağlı)</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-continue">
                                    Kurumsal Başvuruyu Gönder <i class="fas fa-arrow-right ms-2"></i>
                                </button>
                            </div>
                            
                            <!-- Branding Section -->
                            <div class="text-center mt-4 p-3" style="background: rgba(255,255,255,0.1); border-radius: 10px;">
                                <div class="brand-logo mb-2">
                                    <!-- Logo placeholder - replace with actual logo -->
                                    <img src="../../assets/logo.png" alt="EurosBnks Logo" style="max-height: 40px; display: none;" class="brand-logo-img">
                                </div>
                                <small class="text-muted">EurosBnks tarafından desteklenmektedir - Güvenli Avrupa Bankacılığı</small>
                            </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="bg-dark text-white-50 py-4" style="position: absolute; bottom: 0; left: 0; right: 0; width: 100%;">
        <div class="container text-center">
            <ul class="list-inline mb-3">
                <li class="list-inline-item"><a href="../../tr/legal.html#terms-conditions" class="text-white-50 text-decoration-none">Şartlar & Koşullar</a></li>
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
    <script src="../js/multilingual-validation.js"></script>
    <script src="../js/beautiful-validation.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        populateCountryDropdowns();
    });
    </script>
</body>
</html>
