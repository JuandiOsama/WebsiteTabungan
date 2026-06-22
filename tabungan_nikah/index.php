<?php
session_start();
require 'koneksi.php';

$pdo = $pdo ?? $koneksi ?? null;
if (!$pdo) {
    die('Database connection not established.');
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pesan = "";

// 1. PROSES HAPUS LIST KEBUTUHAN
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    $stmt = $pdo->prepare("DELETE FROM targets WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $id_hapus, 'user_id' => $user_id]);
    $pesan = "<div class='bg-red-50 text-red-600 p-4 rounded-2xl text-sm mb-6 border border-red-200 shadow-sm'>🗑️ List kebutuhan berhasil dihapus!</div>";
}

// 2. PROSES HAPUS RIWAYAT SETORAN
if (isset($_GET['hapus_log'])) {
    $id_log = intval($_GET['hapus_log']);
    $stmt = $pdo->prepare("DELETE l FROM tabungan_logs l 
                           JOIN targets t ON l.target_id = t.id 
                           WHERE l.id = :id_log AND t.user_id = :user_id");
    $stmt->execute(['id_log' => $id_log, 'user_id' => $user_id]);
    $pesan = "<div class='bg-amber-50 text-amber-600 p-4 rounded-2xl text-sm mb-6 border border-amber-200 shadow-sm'>🗑️ Riwayat setoran berhasil dibatalkan/dihapus!</div>";
}

// 3. PROSES TAMBAH LIST KEBUTUHAN
if (isset($_POST['tambah_target'])) {
    $nama_keperluan = trim($_POST['nama_keperluan']);
    $nominal_target = intval($_POST['nominal_target']);

    if (!empty($nama_keperluan) && $nominal_target > 0) {
        // Mencegah duplikasi nama Tabungan Umum manual agar tidak bentrok
        if (strtolower($nama_keperluan) === 'tabungan umum') {
            $pesan = "<div class='bg-amber-50 text-amber-600 p-4 rounded-2xl text-sm mb-6 border border-amber-200 shadow-sm'>⚠️ Nama 'Tabungan Umum' sudah dicadangkan secara otomatis oleh sistem pencatatan luar list.</div>";
        } else {
            $stmt = $pdo->prepare("INSERT INTO targets (user_id, nama_keperluan, nominal_target) VALUES (:user_id, :nama_keperluan, :nominal_target)");
            $stmt->execute(['user_id' => $user_id, 'nama_keperluan' => $nama_keperluan, 'nominal_target' => $nominal_target]);
            $pesan = "<div class='bg-green-50 text-green-600 p-4 rounded-2xl text-sm mb-6 border border-green-200 shadow-sm'>🎉 List kebutuhan berhasil ditambahkan!</div>";
        }
    }
}

// 4. PROSES TAMBAH SETORAN (DENGAN FITUR TABUNGAN DI LUAR LIST OTOMATIS)
if (isset($_POST['tambah_setoran'])) {
    $target_input = $_POST['target_id'];
    $jumlah_setoran = intval($_POST['jumlah_setoran']);
    $tanggal_setor = $_POST['tanggal_setor'];

    if ($jumlah_setoran > 0 && !empty($tanggal_setor)) {
        
        // JIKA USER MEMILIH TABUNGAN DI LUAR LIST (UMUM)
        if ($target_input === 'umum') {
            // Cek apakah ketegori Tabungan Umum sudah pernah dibuat otomatis sebelumnya
            $stmt_cek = $pdo->prepare("SELECT id FROM targets WHERE user_id = :user_id AND nama_keperluan = 'Tabungan Umum' LIMIT 1");
            $stmt_cek->execute(['user_id' => $user_id]);
            $target_umum = $stmt_cek->fetch(PDO::FETCH_ASSOC);

            if ($target_umum) {
                $target_id = $target_umum['id'];
            } else {
                // Jika belum ada, buat baris baru otomatis dengan target nominal 0
                $stmt_buat = $pdo->prepare("INSERT INTO targets (user_id, nama_keperluan, nominal_target) VALUES (:user_id, 'Tabungan Umum', 0)");
                $stmt_buat->execute(['user_id' => $user_id]);
                $target_id = $pdo->lastInsertId();
            }
        } else {
            $target_id = intval($target_input);
        }

        if ($target_id > 0) {
            $stmt = $pdo->prepare("INSERT INTO tabungan_logs (target_id, jumlah_setoran, tanggal_setor) VALUES (:target_id, :jumlah_setoran, :tanggal_setor)");
            $stmt->execute(['target_id' => $target_id, 'jumlah_setoran' => $jumlah_setoran, 'tanggal_setor' => $tanggal_setor]);
            $pesan = "<div class='bg-blue-50 text-blue-600 p-4 rounded-2xl text-sm mb-6 border border-blue-200 shadow-sm'>💪 Siiap! Uang berhasil dimasukkan ke pos tabungan pilihan Anda.</div>";
        }
    }
}

// DATA UTAMA: Mengambil data target & kalkulasi progress
$query = "SELECT t.id, t.nama_keperluan, t.nominal_target, COALESCE(SUM(l.jumlah_setoran), 0) AS total_terkumpul 
          FROM targets t 
          LEFT JOIN tabungan_logs l ON t.id = l.target_id 
          WHERE t.user_id = :user_id 
          GROUP BY t.id 
          ORDER BY (t.nominal_target = 0) ASC, t.id ASC"; // Menampilkan Tabungan Umum paling bawah agar rapi
$stmt = $pdo->prepare($query);
$stmt->execute(['user_id' => $user_id]);
$daftar_target = $stmt->fetchAll(PDO::FETCH_ASSOC);

// AMBIL LOG 5 RIWAYAT TERAKHIR
$query_log = "SELECT l.id, t.nama_keperluan, l.jumlah_setoran, l.tanggal_setor 
              FROM tabungan_logs l 
              JOIN targets t ON l.target_id = t.id 
              WHERE t.user_id = :user_id 
              ORDER BY l.id DESC LIMIT 5";
$stmt_log = $pdo->prepare($query_log);
$stmt_log->execute(['user_id' => $user_id]);
$riwayat_setoran = $stmt_log->fetchAll(PDO::FETCH_ASSOC);

// Menghitung akumulasi global untuk Card Ringkasan
$global_target = 0;
$global_terkumpul = 0;
foreach ($daftar_target as $row) {
    $global_target += $row['nominal_target'];
    $global_terkumpul += $row['total_terkumpul'];
}
$global_kekurangan = max(0, $global_target - $global_terkumpul);
$global_persen = ($global_target > 0) ? ($global_terkumpul / $global_target) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Tabungan Nikah</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans min-h-screen">

    <nav class="bg-white border-b border-slate-100 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-2xl">💍</span>
                <span class="font-bold text-lg bg-gradient-to-r from-rose-500 to-pink-600 bg-clip-text text-transparent">Tabungan Rencana Nikah</span>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-slate-600 bg-slate-100 px-3 py-1.5 rounded-xl">👤 <?= htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="text-sm font-medium text-red-500 hover:text-red-700 hover:underline">Keluar</a>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <?= $pesan; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-10">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Target List</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1">Rp <?= number_format($global_target, 0, ',', '.'); ?></h3>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 border-l-4 border-l-emerald-500">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Semua Tabungan</p>
                <h3 class="text-2xl font-bold text-emerald-600 mt-1">Rp <?= number_format($global_terkumpul, 0, ',', '.'); ?></h3>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 border-l-4 border-l-rose-500">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Sisa Kekurangan List</p>
                <h3 class="text-2xl font-bold text-rose-500 mt-1">Rp <?= number_format($global_kekurangan, 0, ',', '.'); ?></h3>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 bg-gradient-to-br from-rose-500 to-pink-600 text-white">
                <p class="text-xs font-semibold text-rose-100 uppercase tracking-wider">Progress List Target</p>
                <h3 class="text-2xl font-black mt-1"><?= round($global_persen, 1); ?>%</h3>
                <div class="w-full bg-white/20 rounded-full h-1.5 mt-2">
                    <div class="bg-white h-1.5 rounded-full" style="width: <?= min(100, $global_persen); ?>%"></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                <div class="flex items-center gap-2 mb-4">
                    <span class="p-2 bg-rose-50 rounded-xl text-rose-500 font-bold">1</span>
                    <h3 class="font-bold text-lg text-slate-800">Tambah Kebutuhan Baru</h3>
                </div>
                <form action="" method="POST" class="space-y-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Nama Keperluan</label>
                        <input type="text" name="nama_keperluan" placeholder="Contoh: Katering, Cincin, Gedung" required 
                               class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Target Nominal (Rp)</label>
                        <input type="number" name="nominal_target" placeholder="Contoh: 10000000" required 
                               class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition">
                    </div>
                    <button type="submit" name="tambah_target" 
                            class="w-full bg-slate-900 hover:bg-slate-800 text-white font-medium py-2.5 rounded-xl transition shadow-sm">
                        Simpan Kebutuhan
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                <div class="flex items-center gap-2 mb-4">
                    <span class="p-2 bg-blue-50 rounded-xl text-blue-500 font-bold">2</span>
                    <h3 class="font-bold text-lg text-slate-800">Catat Uang Masuk (Menabung)</h3>
                </div>
                <form action="" method="POST" class="space-y-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Pilih Keperluan / Alokasi</label>
                        <select name="target_id" required 
                                class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition bg-white font-medium">
                            <option value="">-- Pilih Alokasi Uang --</option>
                            <option value="umum" class="text-indigo-600 font-bold">✨ Tabungan Umum (Di Luar List Kebutuhan)</option>
                            <option value="" disabled>----------------------------------------</option>
                            <?php foreach ($daftar_target as $target): 
                                if ($target['nominal_target'] > 0): // Kecualikan kategori umum agar tidak double di dropdown ?>
                                    <option value="<?= $target['id']; ?>"><?= htmlspecialchars($target['nama_keperluan']); ?></option>
                                <?php endif; 
                            endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Jumlah Uang (Rp)</label>
                            <input type="number" name="jumlah_setoran" placeholder="Contoh: 500000" required 
                                   class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Tanggal Setor</label>
                            <input type="date" name="tanggal_setor" value="<?= date('Y-m-d'); ?>" required 
                                   class="w-full px-4 py-2 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                        </div>
                    </div>
                    <button type="submit" name="tambah_setoran" 
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-xl transition shadow-sm">
                        Input Tabungan
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden mb-10">
            <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="font-bold text-xl text-slate-800">📊 Progress Tabungan Kebutuhan</h3>
                    <p class="text-sm text-slate-400 mt-0.5">Rincian pencapaian target tabungan tiap pos kebutuhan</p>
                </div>
                <?php if (!empty($daftar_target)): ?>
                    <a href="download_excel.php" 
                       class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl font-medium text-sm transition shadow-sm shadow-emerald-600/10 self-start sm:self-center">
                        📥 Download Hasil Nabung (Excel)
                    </a>
                <?php endif; ?>
            </div>

            <?php if (empty($daftar_target)): ?>
                <div class="p-10 text-center text-slate-400">
                    <span class="text-4xl block mb-2">📥</span>
                    Belum ada data tabungan terdaftar.
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 text-slate-500 font-semibold text-xs uppercase tracking-wider border-b border-slate-100">
                                <th class="py-4 px-6">Nama Keperluan</th>
                                <th class="py-4 px-6">Target Nominal</th>
                                <th class="py-4 px-6">Uang Terkumpul</th>
                                <th class="py-4 px-6">Kekurangan</th>
                                <th class="py-4 px-6 w-1/4">Progress</th>
                                <th class="py-4 px-6 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php foreach ($daftar_target as $row): 
                                $is_umum = ($row['nominal_target'] == 0);
                                
                                if ($is_umum) {
                                    $kekurangan = 0;
                                    $persen = 100; // Selalu terisi penuh untuk dana bebas/fleksibel
                                } else {
                                    $kekurangan = max(0, $row['nominal_target'] - $row['total_terkumpul']);
                                    $persen = min(100, ($row['total_terkumpul'] / $row['nominal_target']) * 100);
                                }
                            ?>
                            <tr class="<?= $is_umum ? 'bg-indigo-50/40 hover:bg-indigo-50 transition font-medium' : 'hover:bg-slate-50/50 transition'; ?>">
                                <td class="py-4 px-6 text-slate-700">
                                    <?= htmlspecialchars($row['nama_keperluan']); ?>
                                    <?= $is_umum ? ' <span class="bg-indigo-100 text-indigo-700 text-[10px] px-2 py-0.5 rounded-full font-bold ml-1">Dana Bebas</span>' : ''; ?>
                                </td>
                                <td class="py-4 px-6 text-slate-600">
                                    <?= $is_umum ? '<span class="text-slate-400 italic">Tanpa Target</span>' : 'Rp ' . number_format($row['nominal_target'], 0, ',', '.'); ?>
                                </td>
                                <td class="py-4 px-6 text-emerald-600 font-bold">Rp <?= number_format($row['total_terkumpul'], 0, ',', '.'); ?></td>
                                <td class="py-4 px-6 text-rose-500">
                                    <?= $is_umum ? '<span class="text-slate-400 italic">-</span>' : 'Rp ' . number_format($kekurangan, 0, ',', '.'); ?>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-full bg-slate-100 rounded-full h-2">
                                            <div class="bg-gradient-to-r <?= $is_umum ? 'from-indigo-500 to-purple-500' : 'from-rose-500 to-pink-500'; ?> h-2 rounded-full" style="width: <?= $persen; ?>%"></div>
                                        </div>
                                        <span class="font-bold text-xs text-slate-600 w-10 text-right">
                                            <?= $is_umum ? '∞' : round($persen, 1) . '%'; ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <a href="index.php?hapus=<?= $row['id']; ?>" 
                                       onclick="return confirm('Hapus keperluan \'<?= htmlspecialchars($row['nama_keperluan']); ?>\'? Seluruh riwayat uang masuk pada pos ini akan hilang.')" 
                                       class="inline-block bg-red-50 text-red-600 hover:bg-red-100 font-medium px-3 py-1.5 rounded-xl transition text-xs border border-red-100">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h3 class="font-bold text-lg text-slate-800">⏱️ Riwayat Transaksi</h3>
                <p class="text-sm text-slate-400 mt-0.5">Memantau aliran uang masuk</p>
            </div>
            
            <?php if (empty($riwayat_setoran)): ?>
                <div class="p-8 text-center text-slate-400 text-sm">
                    Belum ada riwayat setoran uang masuk.
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50/70 text-slate-500 font-semibold text-xs uppercase border-b border-slate-100">
                                <th class="py-3 px-6">Tanggal</th>
                                <th class="py-3 px-6">Alokasi Kebutuhan</th>
                                <th class="py-3 px-6">Jumlah Setoran</th>
                                <th class="py-3 px-6 text-center">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($riwayat_setoran as $log): ?>
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-3 px-6 text-slate-500"><?= date('d-m-Y', strtotime($log['tanggal_setor'])); ?></td>
                                    <td class="py-3 px-6 font-medium text-slate-700">
                                        <?= htmlspecialchars($log['nama_keperluan']); ?>
                                        <?= ($log['nama_keperluan'] === 'Tabungan Umum') ? ' <span class="text-[10px] bg-indigo-50 text-indigo-600 px-1.5 py-0.5 rounded font-bold">Dana Bebas</span>' : ''; ?>
                                    </td>
                                    <td class="py-3 px-6 text-emerald-600 font-bold">Rp <?= number_format($log['jumlah_setoran'], 0, ',', '.'); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <a href="index.php?hapus_log=<?= $log['id']; ?>" 
                                           onclick="return confirm('Batalkan setoran Rp <?= number_format($log['jumlah_setoran'], 0, ',', '.'); ?> untuk <?= htmlspecialchars($log['nama_keperluan']); ?>? Uang terkumpul akan berkurang.')" 
                                           class="text-xs text-red-500 hover:text-red-700 font-medium hover:underline">
                                            Batalkan
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </main>

</body>
</html>