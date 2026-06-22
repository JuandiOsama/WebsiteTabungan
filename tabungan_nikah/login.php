<?php
session_start();
require 'koneksi.php';
$pdo = $pdo ?? $conn ?? $koneksi ?? null;
if (!$pdo) {
    die("Database connection tidak tersedia.");
}
$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: index.php");
        exit;
    } else {
        $pesan = "<div class='bg-red-50 text-red-600 p-3 rounded-xl text-sm mb-4 border border-red-200'>Username atau Password salah!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tabungan Nikah</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-tr from-rose-100 to-indigo-100 flex items-center justify-center min-h-screen font-sans px-4">

    <div class="bg-white p-8 rounded-3xl shadow-xl w-full max-w-md border border-white/40">
        <div class="text-center mb-8">
            <span class="text-4xl">💍</span>
            <h2 class="text-2xl font-bold text-slate-800 mt-3">Selamat Datang</h2>
            <p class="text-sm text-slate-500 mt-1">Masuk untuk memantau tabungan nikah Anda</p>
        </div>

        <?= $pesan; ?>

        <form action="" method="POST" class="space-y-5">
            <div>
                <label class="text-sm font-medium text-slate-700 block mb-1">Username</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition" 
                       placeholder="Masukkan username">
            </div>
            
            <div>
                <label class="text-sm font-medium text-slate-700 block mb-1">Password</label>
                <input type="password" name="password" required 
                       class="w-full px-4 py-2.5 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent transition" 
                       placeholder="••••••••">
            </div>
            
            <button type="submit" 
                    class="w-full bg-gradient-to-r from-rose-500 to-pink-600 text-white font-medium py-3 rounded-xl hover:opacity-90 shadow-lg shadow-rose-500/20 transition transform active:scale-95">
                Masuk ke Aplikasi
            </button>
        </form>
        
        <p class="text-center text-sm text-slate-600 mt-6">
            Belum punya akun? <a href='daftar.php' class="text-rose-500 font-semibold hover:underline">Daftar di sini</a>
        </p>
    </div>

</body>
</html>