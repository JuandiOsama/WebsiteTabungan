<?php
session_start();
require 'koneksi.php';

// 1. Proteksi Akses: Pastikan hanya user yang login yang bisa unduh
if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// 2. Mengirimkan Header HTTP agar browser langsung mengunduh sebagai file Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Tabungan_Nikah_" . $username . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// 3. Mengambil data tabungan milik user dari database
if (!isset($pdo) || !($pdo instanceof PDO)) {
    die("Koneksi database gagal. Pastikan koneksi PDO sudah tersambung.");
}

$query = "SELECT t.id, t.nama_keperluan, t.nominal_target, COALESCE(SUM(l.jumlah_setoran), 0) AS total_terkumpul 
          FROM targets t 
          LEFT JOIN tabungan_logs l ON t.id = l.target_id 
          WHERE t.user_id = :user_id 
          GROUP BY t.id";
$stmt = $pdo->prepare($query);
$stmt->execute(['user_id' => $user_id]);
$daftar_target = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h3>LAPORAN PROGRESS TABUNGAN NIKAH</h3>
<p><strong>Nama Akun:</strong> <?= htmlspecialchars($username); ?></p>
<p><strong>Tanggal Cetak:</strong> <?= date('d-m-Y H:i'); ?></p>

<table border="1">
    <thead>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <th>Nama Keperluan</th>
            <th>Target Nominal (Rp)</th>
            <th>Uang Terkumpul (Rp)</th>
            <th>Kekurangan (Rp)</th>
            <th>Progress (%)</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $total_semua_target = 0;
        $total_semua_terkumpul = 0;

        foreach ($daftar_target as $row): 
            $kekurangan = $row['nominal_target'] - $row['total_terkumpul'];
            if ($kekurangan < 0) $kekurangan = 0;

            $persen = ($row['total_terkumpul'] / $row['nominal_target']) * 100;
            if ($persen > 100) $persen = 100;

            $total_semua_target += $row['nominal_target'];
            $total_semua_terkumpul += $row['total_terkumpul'];
        ?>
        <tr>
            <td><?= htmlspecialchars($row['nama_keperluan']); ?></td>
            <td><?= $row['nominal_target']; ?></td>
            <td><?= $row['total_terkumpul']; ?></td>
            <td><?= $kekurangan; ?></td>
            <td><?= round($persen, 1); ?>%</td>
        </tr>
        <?php endforeach; ?>
        
        <tr style="font-weight: bold; background-color: #f9f9f9;">
            <td>TOTAL KESELURUHAN</td>
            <td><?= $total_semua_target; ?></td>
            <td><?= $total_semua_terkumpul; ?></td>
            <td><?= max(0, $total_semua_target - $total_semua_terkumpul); ?></td>
            <td>
                <?php 
                $total_persen = ($total_semua_target > 0) ? ($total_semua_terkumpul / $total_semua_target) * 100 : 0;
                echo round(min(100, $total_persen), 1) . '%';
                ?>
            </td>
        </tr>
    </tbody>
</table>