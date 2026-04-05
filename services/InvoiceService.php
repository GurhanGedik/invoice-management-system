<?php
/**
 * InvoiceService - Fatura iş mantığı
 */

require_once __DIR__ . '/../repositories/InvoiceRepository.php';

class InvoiceService
{
    public function getAlisFaturalari(array $user, array $filters = []): array
    {
        // Business logic: Kullanıcının kendi VKN'sine göre filtrele
        $filters['vkn'] = $user['vkn'];

        return InvoiceRepository::getAlisFaturalari($filters);
    }

    public function getAlisFaturasiById(array $user, string $id): ?array
    {
        $fatura = InvoiceRepository::getAlisFaturasiById($id);
        if (!$fatura || $fatura['alici_vkn'] !== $user['vkn']) {
            return null; // Yetkisiz
        }
        return $fatura;
    }

    public function getSatisFaturalari(array $user, array $filters = []): array
    {
        $filters['vkn'] = $user['vkn'];
        return InvoiceRepository::getSatisFaturalari($filters);
    }

    public function getSatisFaturasiById(array $user, string $id): ?array
    {
        $fatura = InvoiceRepository::getSatisFaturasiById($id);
        if (!$fatura || $fatura['satici_vkn'] !== $user['vkn']) {
            return null;
        }
        return $fatura;
    }

    // Diğer business metodları
}