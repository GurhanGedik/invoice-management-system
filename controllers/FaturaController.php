<?php
/**
 * FaturaController - e-Fatura CRUD İşlemleri
 * 
 * Alış ve satış faturaları için tüm endpoint'leri yönetir.
 * 
 * Endpoint'ler:
 * GET    /api/v1/faturalar/alis           → Alış faturaları listesi
 * GET    /api/v1/faturalar/alis/{id}      → Tekil alış faturası
 * POST   /api/v1/faturalar/alis           → Yeni alış faturası
 * PUT    /api/v1/faturalar/alis/{id}      → Alış faturası güncelle
 * DELETE /api/v1/faturalar/alis/{id}      → Alış faturası iptal et
 * 
 * GET    /api/v1/faturalar/satis          → Satış faturaları listesi
 * GET    /api/v1/faturalar/satis/{id}     → Tekil satış faturası
 * POST   /api/v1/faturalar/satis          → Yeni satış faturası
 * PUT    /api/v1/faturalar/satis/{id}     → Satış faturası güncelle
 * DELETE /api/v1/faturalar/satis/{id}     → Satış faturası iptal et
 * 
 * GET    /api/v1/faturalar/ozet           → İstatistik özeti
 * POST   /api/v1/faturalar/satis/{id}/iptal → Fatura iptal et
 */

require_once __DIR__ . '/../services/InvoiceService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';

class FaturaController
{
    private array $user;
    private InvoiceService $invoiceService;

    public function __construct(array $user)
    {
        $this->user = $user;
        $this->invoiceService = new InvoiceService();
    }

    // ═══════════════════════════════════════════════════════════════════════
    // ALIŞ FATURALARI
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * GET /api/v1/faturalar/alis
     * Alış faturalarını listele (filtreleme ve sayfalama ile)
     * 
     * Query parametreleri:
     * ?durum=BEKLIYOR          → Duruma göre filtrele
     * ?tarih_baslangic=2024-01-01
     * ?tarih_bitis=2024-12-31
     * ?arama=firma adı
     * ?sayfa=1&limit=10        → Sayfalama
     */
    public function getAlisFaturalari(): void
    {
        // Görüntüleme için tüm roller yetkili
        // AuthMiddleware::authorize($this->user, ['admin', 'muhasebe', 'viewer']); // Gerekirse aktif et

        // Query string'den filtre parametrelerini al
        $filters = [
            'durum'           => $_GET['durum']           ?? null,
            'tarih_baslangic' => $_GET['tarih_baslangic'] ?? null,
            'tarih_bitis'     => $_GET['tarih_bitis']     ?? null,
            'arama'           => $_GET['arama']           ?? null,
        ];

        // Boş filtreleri kaldır
        $filters = array_filter($filters);

        // Sayfalama parametreleri
        $sayfa = max(1, (int)($_GET['sayfa'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 10))); // Max 100 kayıt/sayfa

        // Veriyi al
        $tumFaturalar = $this->invoiceService->getAlisFaturalari($this->user, $filters);

        // Sayfalama hesapla
        $toplam    = count($tumFaturalar);
        $offset    = ($sayfa - 1) * $limit;
        $faturalar = array_slice($tumFaturalar, $offset, $limit);

        Response::success([
            'faturalar'  => $faturalar,
            'sayfalama'  => [
                'toplam'        => $toplam,
                'mevcut_sayfa'  => $sayfa,
                'toplam_sayfa'  => ceil($toplam / $limit),
                'limit'         => $limit,
            ],
            'filtreler'  => $filters,
        ]);
    }

    /**
     * GET /api/v1/faturalar/alis/{id}
     * Belirli bir alış faturasını getir
     */
    public function getAlisFaturasiById(string $id): void
    {
        $fatura = Database::getAlisFaturasiById($id);

        if (!$fatura) {
            Response::error("'$id' ID'li alış faturası bulunamadı.", 404);
            return;
        }

        // KDV hesaplamalarını ekle (dinamik)
        $fatura['hesaplamalar'] = $this->hesaplaFaturaDetay($fatura);

        Response::success(['fatura' => $fatura]);
    }

    /**
     * POST /api/v1/faturalar/alis
     * Yeni alış faturası oluştur
     * 
     * Sadece admin ve muhasebe rolleri fatura oluşturabilir
     */
    public function createAlisFaturasi(): void
    {
        // Yetki kontrolü: Sadece admin ve muhasebe
        AuthMiddleware::authorize($this->user, ['admin', 'muhasebe']);

        $body = $this->getRequestBody();

        // Zorunlu alanları doğrula
        $errors = Validator::validate($body, [
            'satici_vkn'    => ['required', 'min:10', 'max:11'],
            'satici_unvan'  => ['required', 'min:2'],
            'fatura_tarihi' => ['required', 'date'],
            'kalemler'      => ['required', 'array'],
        ]);

        if (!empty($errors)) {
            Response::error('Doğrulama hatası', 422, $errors);
            return;
        }

        // Kalem toplamlarını hesapla
        $toplamlar = $this->hesaplaToplamlar($body['kalemler'] ?? []);

        // Yeni fatura ID'si oluştur (gerçekte DB auto-increment kullanılır)
        $yeniFatura = [
            'id'              => 'AF-' . date('Y') . '-' . rand(100, 999),
            'ettn'            => $this->generateETTN(),
            'fatura_no'       => 'GIB' . date('Y') . str_pad(rand(1, 999999), 9, '0', STR_PAD_LEFT),
            'fatura_tarihi'   => $body['fatura_tarihi'],
            'vade_tarihi'     => $body['vade_tarihi'] ?? null,
            'satici_vkn'      => $body['satici_vkn'],
            'satici_unvan'    => $body['satici_unvan'],
            'satici_adres'    => $body['satici_adres'] ?? '',
            'kalemler'        => $body['kalemler'],
            'kdv_haric_tutar' => $toplamlar['kdv_haric'],
            'kdv_tutari'      => $toplamlar['kdv'],
            'toplam_tutar'    => $toplamlar['toplam'],
            'para_birimi'     => $body['para_birimi'] ?? 'TRY',
            'fatura_tipi'     => 'ALIS',
            'belge_turu'      => $body['belge_turu'] ?? 'EFATURA',
            'durum'           => 'BEKLIYOR',
            'notlar'          => $body['notlar'] ?? '',
            'olusturan_id'    => $this->user['id'],
            'olusturma_tarihi'=> date('Y-m-d H:i:s'),
        ];

        // Gerçek projede: DB'ye kaydet
        // $db->insert('alis_faturalari', $yeniFatura);

        Response::success(['fatura' => $yeniFatura], 'Alış faturası başarıyla oluşturuldu.', 201);
    }

    /**
     * PUT /api/v1/faturalar/alis/{id}
     * Alış faturası güncelle
     * 
     * Sadece BEKLIYOR durumundaki faturalar güncellenebilir
     */
    public function updateAlisFaturasi(string $id): void
    {
        AuthMiddleware::authorize($this->user, ['admin', 'muhasebe']);

        $fatura = Database::getAlisFaturasiById($id);

        if (!$fatura) {
            Response::error("'$id' ID'li alış faturası bulunamadı.", 404);
            return;
        }

        // İptal edilmiş faturalar güncellenemez
        if ($fatura['durum'] === 'IPTAL') {
            Response::error('İptal edilmiş faturalar güncellenemez.', 422);
            return;
        }

        $body = $this->getRequestBody();

        // Sadece izin verilen alanları güncelle
        $guncellenebilirAlanlar = ['vade_tarihi', 'notlar', 'durum'];
        $guncellenenAlanlar = array_intersect_key($body, array_flip($guncellenebilirAlanlar));

        // Durum değişikliği validasyonu
        if (isset($guncellenenAlanlar['durum'])) {
            $gecerliDurumlar = ['BEKLIYOR', 'ODENDI', 'IPTAL'];
            if (!in_array($guncellenenAlanlar['durum'], $gecerliDurumlar)) {
                Response::error('Geçersiz durum değeri. Kabul edilen: ' . implode(', ', $gecerliDurumlar), 422);
                return;
            }
        }

        $guncellenenAlanlar['guncelleme_tarihi'] = date('Y-m-d H:i:s');
        $guncellenenAlanlar['guncelleyen_id']    = $this->user['id'];

        // Gerçek projede: DB'de güncelle
        $guncelFatura = array_merge($fatura, $guncellenenAlanlar);

        Response::success(['fatura' => $guncelFatura], 'Alış faturası güncellendi.');
    }

    /**
     * DELETE /api/v1/faturalar/alis/{id}
     * Alış faturası iptal et (fiziksel silme değil, durum güncelleme)
     * 
     * e-Fatura sisteminde faturalar silinemez, sadece iptal edilebilir!
     */
    public function deleteAlisFaturasi(string $id): void
    {
        // Sadece admin silebilir (iptal edebilir)
        AuthMiddleware::authorize($this->user, ['admin']);

        $fatura = Database::getAlisFaturasiById($id);

        if (!$fatura) {
            Response::error("'$id' ID'li alış faturası bulunamadı.", 404);
            return;
        }

        if ($fatura['durum'] === 'IPTAL') {
            Response::error('Bu fatura zaten iptal edilmiş.', 422);
            return;
        }

        // e-Fatura sisteminde gerçek silme yapılmaz, IPTAL durumuna alınır
        // Gerçek projede: GİB sistemine iptal bildirimi gönderilir
        Response::success([
            'id'            => $id,
            'onceki_durum'  => $fatura['durum'],
            'yeni_durum'    => 'IPTAL',
            'iptal_tarihi'  => date('Y-m-d H:i:s'),
            'iptal_eden'    => $this->user['name'],
        ], 'Fatura başarıyla iptal edildi.');
    }

    // ═══════════════════════════════════════════════════════════════════════
    // SATIŞ FATURALARI
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * GET /api/v1/faturalar/satis
     * Satış faturalarını listele
     */
    public function getSatisFaturalari(): void
    {
        $filters = [
            'durum'           => $_GET['durum']           ?? null,
            'tarih_baslangic' => $_GET['tarih_baslangic'] ?? null,
            'tarih_bitis'     => $_GET['tarih_bitis']     ?? null,
            'arama'           => $_GET['arama']           ?? null,
        ];
        $filters = array_filter($filters);

        $sayfa = max(1, (int)($_GET['sayfa'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 10)));

        $tumFaturalar = Database::getSatisFaturalari($filters);
        $toplam       = count($tumFaturalar);
        $offset       = ($sayfa - 1) * $limit;
        $faturalar    = array_slice($tumFaturalar, $offset, $limit);

        Response::success([
            'faturalar' => $faturalar,
            'sayfalama' => [
                'toplam'       => $toplam,
                'mevcut_sayfa' => $sayfa,
                'toplam_sayfa' => ceil($toplam / $limit),
                'limit'        => $limit,
            ],
        ]);
    }

    /**
     * GET /api/v1/faturalar/satis/{id}
     * Tekil satış faturası getir
     */
    public function getSatisFaturasiById(string $id): void
    {
        $fatura = Database::getSatisFaturasiById($id);

        if (!$fatura) {
            Response::error("'$id' ID'li satış faturası bulunamadı.", 404);
            return;
        }

        $fatura['hesaplamalar'] = $this->hesaplaFaturaDetay($fatura);

        Response::success(['fatura' => $fatura]);
    }

    /**
     * POST /api/v1/faturalar/satis
     * Yeni satış faturası oluştur ve GİB'e gönder
     */
    public function createSatisFaturasi(): void
    {
        AuthMiddleware::authorize($this->user, ['admin', 'muhasebe']);

        $body = $this->getRequestBody();

        $errors = Validator::validate($body, [
            'alici_vkn'     => ['required'],
            'alici_unvan'   => ['required', 'min:2'],
            'fatura_tarihi' => ['required', 'date'],
            'kalemler'      => ['required', 'array'],
        ]);

        if (!empty($errors)) {
            Response::error('Doğrulama hatası', 422, $errors);
            return;
        }

        $toplamlar = $this->hesaplaToplamlar($body['kalemler'] ?? []);

        // Alıcının e-fatura mükellefiyeti kontrolü
        // Gerçek projede GİB servisi sorgulanır: GİB Mükellef Sorgulama API
        $aliciBelgeTuru = strlen($body['alici_vkn']) === 10 ? 'EFATURA' : 'EARSIV';
        // 10 hane VKN = kurumsal (e-fatura olabilir), 11 hane TCKN = bireysel (e-arşiv)

        $yeniFatura = [
            'id'              => 'SF-' . date('Y') . '-' . rand(100, 999),
            'ettn'            => $this->generateETTN(),
            'fatura_no'       => 'MSF' . date('Y') . str_pad(rand(1, 999999), 9, '0', STR_PAD_LEFT),
            'fatura_tarihi'   => $body['fatura_tarihi'],
            'vade_tarihi'     => $body['vade_tarihi'] ?? null,
            'alici_vkn'       => $body['alici_vkn'],
            'alici_unvan'     => $body['alici_unvan'],
            'alici_adres'     => $body['alici_adres'] ?? '',
            'alici_eposta'    => $body['alici_eposta'] ?? '',
            'kalemler'        => $body['kalemler'],
            'kdv_haric_tutar' => $toplamlar['kdv_haric'],
            'kdv_tutari'      => $toplamlar['kdv'],
            'toplam_tutar'    => $toplamlar['toplam'],
            'para_birimi'     => $body['para_birimi'] ?? 'TRY',
            'fatura_tipi'     => 'SATIS',
            'belge_turu'      => $body['belge_turu'] ?? $aliciBelgeTuru,
            'gonderim_durumu' => 'KUYRUKTA', // Asenkron gönderim kuyruğuna alındı
            'durum'           => 'BEKLIYOR',
            'notlar'          => $body['notlar'] ?? '',
            'olusturan_id'    => $this->user['id'],
            'olusturma_tarihi'=> date('Y-m-d H:i:s'),
        ];

        // Gerçek projede:
        // 1. DB'ye kaydet
        // 2. GİB web servisi veya özel entegratör API'sine gönder (async queue)
        // 3. Gönderim durumunu GONDERILDI/HATA olarak güncelle

        Response::success(['fatura' => $yeniFatura], 'Satış faturası oluşturuldu ve gönderim kuyruğuna alındı.', 201);
    }

    /**
     * PUT /api/v1/faturalar/satis/{id}
     * Satış faturası güncelle
     */
    public function updateSatisFaturasi(string $id): void
    {
        AuthMiddleware::authorize($this->user, ['admin', 'muhasebe']);

        $fatura = Database::getSatisFaturasiById($id);

        if (!$fatura) {
            Response::error("'$id' ID'li satış faturası bulunamadı.", 404);
            return;
        }

        // GİB'e gönderilmiş faturalar güncellenemez, iptal + yeni fatura gerekir
        if ($fatura['gonderim_durumu'] === 'GONDERILDI') {
            Response::error(
                'GİB\'e iletilmiş faturalar güncellenemez. İptal işlemi yaparak yeni fatura oluşturun.',
                422
            );
            return;
        }

        $body = $this->getRequestBody();
        $guncellenebilirAlanlar = ['vade_tarihi', 'notlar', 'durum', 'alici_eposta'];
        $guncellenenAlanlar = array_intersect_key($body, array_flip($guncellenebilirAlanlar));
        $guncellenenAlanlar['guncelleme_tarihi'] = date('Y-m-d H:i:s');

        $guncelFatura = array_merge($fatura, $guncellenenAlanlar);

        Response::success(['fatura' => $guncelFatura], 'Satış faturası güncellendi.');
    }

    /**
     * DELETE /api/v1/faturalar/satis/{id}
     * Satış faturası iptal et
     */
    public function deleteSatisFaturasi(string $id): void
    {
        AuthMiddleware::authorize($this->user, ['admin']);

        $fatura = Database::getSatisFaturasiById($id);

        if (!$fatura) {
            Response::error("'$id' ID'li satış faturası bulunamadı.", 404);
            return;
        }

        if ($fatura['durum'] === 'IPTAL') {
            Response::error('Bu fatura zaten iptal edilmiş.', 422);
            return;
        }

        Response::success([
            'id'           => $id,
            'onceki_durum' => $fatura['durum'],
            'yeni_durum'   => 'IPTAL',
            'iptal_tarihi' => date('Y-m-d H:i:s'),
            'iptal_eden'   => $this->user['name'],
            'uyari'        => 'GİB\'e gönderilmiş fatura iptali için resmi iptal faturası (iade faturası) da kesilmelidir.',
        ], 'Fatura iptal edildi.');
    }

    /**
     * POST /api/v1/faturalar/{tip}/{id}/iptal
     * Fatura iptal et (tip: alis|satis)
     */
    public function iptalEt(string $tip, string $id): void
    {
        AuthMiddleware::authorize($this->user, ['admin', 'muhasebe']);

        $fatura = $tip === 'alis'
            ? Database::getAlisFaturasiById($id)
            : Database::getSatisFaturasiById($id);

        if (!$fatura) {
            Response::error("Fatura bulunamadı.", 404);
            return;
        }

        $body = $this->getRequestBody();

        Response::success([
            'id'            => $id,
            'tip'           => strtoupper($tip),
            'yeni_durum'    => 'IPTAL',
            'iptal_nedeni'  => $body['neden'] ?? 'Belirtilmedi',
            'iptal_tarihi'  => date('Y-m-d H:i:s'),
        ], 'Fatura iptal edildi.');
    }

    /**
     * GET /api/v1/faturalar/ozet
     * Alış/satış istatistik özeti
     */
    public function getOzet(): void
    {
        $ozet = Database::getOzetIstatistikler();

        // Net pozisyon hesapla
        $ozet['net'] = [
            'toplam_satis'      => $ozet['satis']['toplam_tutar'],
            'toplam_alis'       => $ozet['alis']['toplam_tutar'],
            'net_pozisyon'      => $ozet['satis']['toplam_tutar'] - $ozet['alis']['toplam_tutar'],
            'hesaplama_tarihi'  => date('Y-m-d H:i:s'),
        ];

        Response::success($ozet);
    }

    // ═══════════════════════════════════════════════════════════════════════
    // YARDIMCI METODLAR
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Fatura kalemlerinden toplam tutarları hesapla
     */
    private function hesaplaToplamlar(array $kalemler): array
    {
        $kdvHaric = 0;
        $kdv      = 0;

        foreach ($kalemler as $kalem) {
            $kalemToplam  = ($kalem['miktar'] ?? 1) * ($kalem['birim_fiyat'] ?? 0);
            $kalemKdv     = $kalemToplam * (($kalem['kdv_orani'] ?? 20) / 100);
            $kdvHaric    += $kalemToplam;
            $kdv         += $kalemKdv;
        }

        return [
            'kdv_haric' => round($kdvHaric, 2),
            'kdv'       => round($kdv, 2),
            'toplam'    => round($kdvHaric + $kdv, 2),
        ];
    }

    /**
     * Fatura detay hesaplamalarını döndür
     */
    private function hesaplaFaturaDetay(array $fatura): array
    {
        return [
            'kdv_haric_tutar_formatted' => number_format($fatura['kdv_haric_tutar'], 2, ',', '.') . ' ' . $fatura['para_birimi'],
            'kdv_tutari_formatted'      => number_format($fatura['kdv_tutari'], 2, ',', '.') . ' ' . $fatura['para_birimi'],
            'toplam_tutar_formatted'    => number_format($fatura['toplam_tutar'], 2, ',', '.') . ' ' . $fatura['para_birimi'],
        ];
    }

    /**
     * ETTN (Evrensel Tekil Tanım Numarası) üret
     * GİB standartlarına göre UUID v4 formatında
     */
    private function generateETTN(): string
    {
        return sprintf(
            '%08x-%04x-%04x-%04x-%012x',
            mt_rand(0, 0xffffffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffffffffffff)
        );
    }

    /**
     * İstek gövdesini JSON olarak parse et
     */
    private function getRequestBody(): array
    {
        $raw = file_get_contents('php://input');
        return json_decode($raw, true) ?? [];
    }
}
