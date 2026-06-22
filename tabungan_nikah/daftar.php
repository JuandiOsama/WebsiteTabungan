<?php
$pdo = null;
require 'koneksi.php';
if (!isset($pdo)) {
    if (isset($koneksi)) {
        $pdo = $koneksi;
    } elseif (isset($conn)) {
        $pdo = $conn;
    }
}
if (!$pdo) {
    die('Database connection not established.');
}
$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        $password_hashed = password_hash($password, PASSWORD_BCRYPT);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
            $stmt->execute(['username' => $username, 'password' => $password_hashed]);
            
            $pesan = "<div class='bg-green-50 text-green-600 p-3 rounded-xl text-sm mb-4 border border-green-200'>Pendaftaran berhasil! Silakan <a href='login.php' class='font-bold underline'>Login</a></div>";
        } catch (PDOException $e) {
            $pesan = "<div class='bg-red-50 text-red-600 p-3 rounded-xl text-sm mb-4 border border-red-200'>Username sudah digunakan!</div>";
        }
    } else {
        $pesan = "<div class='bg-red-50 text-red-600 p-3 rounded-xl text-sm mb-4 border border-red-200'>Semua data wajib diisi!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Tabungan Nikah</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-tr from-rose-100 to-indigo-100 flex items-center justify-center min-h-screen font-sans px-4">

    <div class="bg-white p-8 rounded-3xl shadow-xl w-full max-w-md border border-white/40">
        <div class="text-center mb-8">
            <span class="text-4xl">✨</span>
            <h2 class="text-2xl font-bold text-slate-800 mt-3">Daftar Akun Baru</h2>
            <p class="text-sm text-slate-500 mt-1">Buat akun untuk mulai menyusun target pernikahan</p>
        </div>

        <?= $pesan; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label class="text-sm font-medium text-slate-700 block mb-1">Username</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition" 
                       placeholder="Pilih username unik">
            </div>
            
            <div>
                <label class="text-sm font-medium text-slate-700 block mb-1">Password</label>
                <input type="password" name="password" required 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition" 
                       placeholder="Buat password aman">
            </div>
            
            <button type="submit" 
                    class="w-full bg-gradient-to-r from-indigo-500 to-purple-600 text-white font-medium py-3 rounded-xl hover:opacity-90 shadow-lg shadow-indigo-500/20 transition transform active:scale-95">
                Daftar Akun
            </button>
        </form>
        
        <p class="text-center text-sm text-slate-600 mt-6">
            Sudah punya akun? <a href='login.php' class="text-indigo-600 font-semibold hover:underline">Login di sini</a>
        </p>
    </div>

</body>
</html>