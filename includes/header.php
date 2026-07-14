<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Aktif sayfayı bulmak için (Menüde hangisi aktifse onu boyamak için)
$activePage = basename($_SERVER['PHP_SELF'], ".php");
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>GameVerse - Oyun Dünyasının Merkezi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-color: #6f42c1; /* Oyun moru */
            --secondary-color: #0dcaf0;
            --dark-bg: #121212;
            --card-bg: #1e1e1e;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            transition: background-color 0.3s, color 0.3s;
        }
        /* Navbar Özelleştirme */
        .navbar {
            background: linear-gradient(to right, #141e30, #243b55) !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 1.5rem;
        }
        .navbar-brand i { color: var(--secondary-color); }
        
        /* Dark Mode Ayarları */
        body.dark-mode {
            background-color: var(--dark-bg);
            color: #e0e0e0;
        }
        body.dark-mode .card {
            background-color: var(--card-bg);
            color: white;
            border-color: #333;
        }
        body.dark-mode .list-group-item {
            background-color: var(--card-bg);
            color: white;
            border-color: #333;
        }
        
        /* Dropdown Menü */
        .dropdown-menu {
            border: none;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
    </style>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo (isset($_COOKIE['darkMode']) && $_COOKIE['darkMode'] === 'on') ? 'dark-mode' : ''; ?>">

<nav class="navbar navbar-expand-lg navbar-dark sticky-top py-3">
  <div class="container">
    <a class="navbar-brand" href="index.php">
        <i class="fas fa-gamepad"></i> GAME<span class="text-info">VERSE</span>
    </a>
    
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
            <a class="nav-link <?php echo $activePage == 'index' ? 'active' : ''; ?>" href="index.php">Ana Sayfa</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $activePage == 'oyunlar' ? 'active' : ''; ?>" href="oyunlar.php">
            <i class="fas fa-gamepad me-1"></i> Oyunlar
            </a>
        </li>
      </ul>

      <form class="d-flex mx-auto w-50 d-none d-lg-flex" action="oyunlar.php" method="GET">
        <div class="input-group">
            <input class="form-control border-0 bg-light" type="search" name="q" placeholder="Oyun ara..." aria-label="Search">
            <button class="btn btn-light text-primary" type="submit"><i class="fas fa-search"></i></button>
        </div>
      </form>

      <div class="d-flex align-items-center ms-3 gap-3">
        
        <button id="darkToggle" class="btn btn-link text-white text-decoration-none" title="Temayı Değiştir">
            <i class="fas fa-moon"></i>
        </button>

        <?php if (isset($_SESSION['kullanici_id'])): ?>
            <div class="dropdown">
                <a class="btn btn-outline-light dropdown-toggle border-0" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown">
                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['kullanici_ad']); ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user me-2"></i> Profilim</a></li>
                    
                    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?>
                        <li><a class="dropdown-item text-danger" href="admin.php"><i class="fas fa-cog me-2"></i> Admin Paneli</a></li>
                    <?php endif; ?>
                    
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Çıkış Yap</a></li>
                </ul>
            </div>

        <?php else: ?>
            <a class="btn btn-outline-light btn-sm px-3" href="login.php">Giriş</a>
            <a class="btn btn-primary btn-sm px-3" href="register.php">Kayıt Ol</a>
        <?php endif; ?>

      </div>
    </div>
  </div>
</nav>

<main class="container my-5" style="min-height: 60vh;">