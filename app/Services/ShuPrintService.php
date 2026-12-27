<?php

namespace App\Services;

use App\Models\ShuDistribution;

class ShuPrintService
{
    /*
    |--------------------------------------------------------------------------
    | SLIP PER ANGGOTA — HTML untuk print/PDF
    |--------------------------------------------------------------------------
    */
    public static function generateSlip(ShuDistribution $dist): string
    {
        $dist->loadMissing(['period', 'user']);

        $period = $dist->period;
        $user   = $dist->user;

        // Pre-compute semua nilai sebelum heredoc
        $userName       = htmlspecialchars($user->name  ?? '-');
        $userEmail      = htmlspecialchars($user->email ?? '-');
        $periodYear     = $period->year;
        $periodStart    = $period->period_start->format('d M Y');
        $periodEnd      = $period->period_end->format('d M Y');
        $bobotModalPct  = round((float)$dist->bobot_modal * 100, 4);
        $bobotUsahaPct  = round((float)$dist->bobot_usaha * 100, 4);
        $simpananFmt    = self::fmt($dist->simpanan_total);
        $pinjamanFmt    = self::fmt($dist->pinjaman_total);
        $shuModalFmt    = self::fmt($dist->shu_modal);
        $shuUsahaFmt    = self::fmt($dist->shu_usaha);
        $shuTotalFmt    = self::fmt($dist->shu_total);       // SHU kotor
        $pphRate        = (float)$dist->pph_rate;
        $pphAmountFmt   = self::fmt($dist->pph_amount);
        $shuNetFmt      = self::fmt($dist->shu_net_effective); // SHU bersih
        $methodLabel    = self::methodLabel($dist->paid_method);
        $statusLabel    = self::statusLabel($dist->status);
        $statusClass    = $dist->status === 'paid' ? 'badge-paid' : 'badge-pending';
        $printedAt      = now()->format('d F Y');

        // Row PPh hanya ditampilkan kalau ada potongan
        $pphRowHtml = $pphRate > 0
            ? "<tr style=\"color:#dc2626\">
                <td>PPh SHU ({$pphRate}%)</td>
                <td style=\"color:#dc2626\">- Rp {$pphAmountFmt}</td>
               </tr>"
            : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip SHU {$periodYear} — {$userName}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1a1a1a; padding: 24px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #1a1a1a; padding-bottom: 12px; }
        .header h1 { font-size: 16px; font-weight: 800; text-transform: uppercase; }
        .header h2 { font-size: 13px; font-weight: 600; margin-top: 2px; }
        .header p  { font-size: 11px; color: #555; margin-top: 4px; }
        .section   { margin-bottom: 16px; }
        .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #555; border-bottom: 1px solid #ddd; padding-bottom: 4px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        td { padding: 5px 8px; }
        td:first-child { color: #555; width: 55%; }
        td:last-child  { text-align: right; font-weight: 600; }
        .subtotal-row td { border-top: 1px solid #e5e7eb; font-style: italic; }
        .pph-row td  { color: #dc2626 !important; }
        .total-row td  { border-top: 2px solid #1a1a1a; font-weight: 800; font-size: 13px; padding-top: 8px; }
        .total-row td:last-child { color: #059669; }
        .highlight { background: #f0fdf4; border-radius: 4px; padding: 10px 12px; margin: 10px 0; border: 1px solid #bbf7d0; }
        .highlight .amount { font-size: 20px; font-weight: 800; color: #059669; }
        .highlight .gross  { font-size: 11px; color: #6b7280; margin-top: 4px; }
        .footer { margin-top: 24px; border-top: 1px solid #ddd; padding-top: 12px; display: flex; justify-content: space-between; }
        .sign-box { text-align: center; width: 140px; }
        .sign-box .label { font-size: 10px; color: #555; }
        .sign-box .space { height: 48px; }
        .sign-box .name  { font-size: 11px; font-weight: 700; border-top: 1px solid #333; padding-top: 4px; margin-top: 4px; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 99px; font-size: 10px; font-weight: 700; }
        .badge-paid    { background: #d1fae5; color: #065f46; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .notice { background: #fef9c3; border: 1px solid #fde047; border-radius: 4px; padding: 6px 10px; font-size: 10px; color: #713f12; margin-top: 8px; }
        @media print { body { padding: 0; } }
    </style>
</head>
<body>

<div class="header">
    <h1>Koperasi Digital</h1>
    <h2>Slip Sisa Hasil Usaha (SHU) Tahun {$periodYear}</h2>
    <p>Dicetak pada: {$printedAt}</p>
</div>

<div class="section">
    <div class="section-title">Data Anggota</div>
    <table>
        <tr><td>Nama Anggota</td><td>{$userName}</td></tr>
        <tr><td>Email</td><td>{$userEmail}</td></tr>
        <tr><td>Periode SHU</td><td>{$periodStart} &ndash; {$periodEnd}</td></tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Partisipasi Anggota</div>
    <table>
        <tr><td>Total Simpanan</td><td>Rp {$simpananFmt}</td></tr>
        <tr><td>Bobot Jasa Modal</td><td>{$bobotModalPct}%</td></tr>
        <tr><td>Total Pinjaman Terbayar</td><td>Rp {$pinjamanFmt}</td></tr>
        <tr><td>Bobot Jasa Usaha</td><td>{$bobotUsahaPct}%</td></tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Rincian SHU</div>
    <table>
        <tr><td>Jasa Modal (Simpanan)</td><td>Rp {$shuModalFmt}</td></tr>
        <tr><td>Jasa Usaha (Pinjaman)</td><td>Rp {$shuUsahaFmt}</td></tr>
        <tr class="subtotal-row"><td>SHU Kotor</td><td>Rp {$shuTotalFmt}</td></tr>
        {$pphRowHtml}
        <tr class="total-row"><td>SHU Bersih Diterima</td><td>Rp {$shuNetFmt}</td></tr>
    </table>
</div>

<div class="highlight">
    <div style="font-size:11px;color:#555;margin-bottom:4px;">SHU Bersih yang Anda terima:</div>
    <div class="amount">Rp {$shuNetFmt}</div>
    <div class="gross">SHU Kotor: Rp {$shuTotalFmt} &nbsp;|&nbsp; PPh ({$pphRate}%): Rp {$pphAmountFmt}</div>
    <div style="margin-top:6px;font-size:11px;color:#555;">
        Metode: <strong>{$methodLabel}</strong> &nbsp;|&nbsp;
        Status: <span class="badge {$statusClass}">{$statusLabel}</span>
    </div>
</div>

<div class="notice">
    PPh SHU sebesar {$pphRate}% telah dipotong sesuai UU PPh Pasal 4 ayat 2 tentang penghasilan dari koperasi.
</div>

<div class="footer">
    <div class="sign-box">
        <div class="label">Diterima oleh,</div>
        <div class="space"></div>
        <div class="name">{$userName}</div>
    </div>
    <div class="sign-box">
        <div class="label">Mengetahui,</div>
        <div class="space"></div>
        <div class="name">Pengurus Koperasi</div>
    </div>
</div>

<script>window.onload = () => window.print();</script>
</body>
</html>
HTML;
    }

    private static function fmt(mixed $val): string
    {
        return number_format((float)$val, 0, ',', '.');
    }

    private static function methodLabel(?string $method): string
    {
        return match($method) {
            'simpanan' => 'Masuk Simpanan Sukarela',
            'tunai'    => 'Tunai',
            'transfer' => 'Transfer Bank',
            default    => '-',
        };
    }

    private static function statusLabel(string $status): string
    {
        return match($status) {
            'paid'    => 'Sudah Dibayar',
            'pending' => 'Menunggu',
            default   => $status,
        };
    }
}