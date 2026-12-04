<?php
declare(strict_types=1);
namespace TrackCar\Services;

/**
 * Monta o link "Quero Comprar!". O destino é SEMPRE https://wa.me/ + telefone do vendedor
 * associado ao veículo (vindo do banco e revalidado aqui); nada vem do navegador.
 */
final class WhatsApp
{
    public static function message(array $v): string
    {
        return sprintf('Olá, %s! Tenho interesse no %s %s %d (anúncio #%d no TrackCar). Ele ainda está disponível?',
            (string)$v['seller_name'], (string)$v['brand'], (string)$v['model'], (int)$v['year'], (int)$v['id']);
    }

    /** null = botão desativado (veículo não disponível, vendedor sem telefone válido ou inativo). */
    public static function link(array $v): ?string
    {
        $phone = (string)($v['seller_phone'] ?? '');
        if ($v['status'] !== 'disponivel' || empty($v['seller_active']) || !preg_match('/^[1-9][0-9]{7,14}$/', $phone)) {
            return null;
        }
        return 'https://wa.me/' . $phone . '?text=' . rawurlencode(self::message($v));
    }
}
