<?php
// pengumuman.php - Halaman Pengumuman User dengan Modal Detail
require_once(__DIR__ . '/../config/db.php');
session_start();

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user = null;

// Ambil data user
$query_user = "SELECT * FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($conn, $query_user);
if ($stmt_user) {
    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
    mysqli_stmt_execute($stmt_user);
    $result_user = mysqli_stmt_get_result($stmt_user);
    if ($result_user && mysqli_num_rows($result_user) > 0) {
        $user = mysqli_fetch_assoc($result_user);
    }
    mysqli_stmt_close($stmt_user);
}

// Cek apakah tabel pengumuman ada
$table_check = "SHOW TABLES LIKE 'pengumuman'";
$table_result = mysqli_query($conn, $table_check);
$table_exists = mysqli_num_rows($table_result) > 0;

// Cek apakah kolom 'tampil' ada, jika tidak tambahkan
if ($table_exists) {
    $column_check = mysqli_query($conn, "SHOW COLUMNS FROM pengumuman LIKE 'tampil'");
    if (mysqli_num_rows($column_check) == 0) {
        mysqli_query($conn, "ALTER TABLE pengumuman ADD tampil TINYINT DEFAULT 1 AFTER penting");
    }
}

$result_important = null;
$result = null;
$total_data = 0;
$total_pages = 0;
$pengumuman_data = [];

if ($table_exists) {
    // Pagination
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 9;
    $offset = ($page - 1) * $limit;

    // Hitung total - HANYA yang tampil = 1
    $count_query = "SELECT COUNT(*) as total FROM pengumuman WHERE tampil = 1";
    $count_result = mysqli_query($conn, $count_query);
    if ($count_result) {
        $count_row = mysqli_fetch_assoc($count_result);
        $total_data = $count_row['total'] ?? 0;
        $total_pages = ceil($total_data / $limit);
    }

    // Ambil data pengumuman - HANYA yang tampil = 1
    $query = "SELECT * FROM pengumuman WHERE tampil = 1 ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $pengumuman_data[] = $row;
        }
    }

    // Ambil pengumuman penting - HANYA yang tampil = 1
    $query_important = "SELECT * FROM pengumuman WHERE penting = 1 AND tampil = 1 ORDER BY created_at DESC LIMIT 3";
    $result_important = mysqli_query($conn, $query_important);
    $pengumuman_penting = [];
    if ($result_important) {
        while ($row = mysqli_fetch_assoc($result_important)) {
            $pengumuman_penting[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <meta name="theme-color" content="#5A7863">
    <title>Pengumuman - e-RT Digital</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        /* Premium Color Palette: #EBF4DD, #90AB8B, #5A7863, #3B4953 */
        :root {
            --primary: #5A7863;
            --primary-dark: #3B4953;
            --primary-light: #90AB8B;
            --secondary: #90AB8B;
            --accent: #A8BF9A;
            --bg-soft: #EBF4DD;
            --light: #F8F9FA;
            --dark: #3B4953;
            --gray: #7A8E7A;
            --danger: #D98A6C;
            --warning: #E0B87A;
            --success: #7DA06E;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.04);
            --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 12px 28px rgba(0, 0, 0, 0.12);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(145deg, #EBF4DD 0%, #90AB8B 50%, #5A7863 100%);
            min-height: 100vh;
            color: #fff;
            overflow-x: hidden;
            position: relative;
        }

        /* Overlay ringan untuk efek */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at 30% 40%, rgba(235, 244, 221, 0.15) 0%, rgba(90, 120, 99, 0.1) 100%);
            pointer-events: none;
            z-index: -1;
        }

        /* ========== NAVBAR - RESPONSIVE ========== */
        .navbar {
            background: linear-gradient(95deg, rgba(90, 120, 99, 0.92), rgba(59, 73, 83, 0.88));
            backdrop-filter: blur(16px);
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--shadow-md);
            border-bottom: 1px solid rgba(235, 244, 221, 0.3);
            flex-wrap: wrap;
            gap: 12px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .logo-icon {
            background: linear-gradient(135deg, #EBF4DD, #90AB8B);
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #3B4953;
            font-size: 22px;
            box-shadow: var(--shadow-sm);
        }

        .logo-text h1 {
            font-size: 1.3rem;
            color: #FFFFFF;
            font-weight: 700;
            letter-spacing: -0.3px;
            line-height: 1.2;
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }

        .logo-text p {
            font-size: 0.7rem;
            color: rgba(235, 244, 221, 0.85);
            margin-top: 2px;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .nav-menu a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 40px;
            transition: all 0.25s ease;
            background: rgba(235, 244, 221, 0.15);
            border: 1px solid rgba(235, 244, 221, 0.25);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-menu a i {
            font-size: 0.9rem;
        }

        .nav-menu a:hover {
            background: #90AB8B;
            color: white;
            border-color: transparent;
            transform: translateY(-2px);
        }

        .nav-menu a.active {
            background: #90AB8B;
            color: white;
            border-color: transparent;
            font-weight: 600;
        }

        .user-section {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(235, 244, 221, 0.15);
            padding: 6px 14px 6px 10px;
            border-radius: 60px;
            border: 1px solid rgba(235, 244, 221, 0.3);
            transition: all 0.2s;
            cursor: pointer;
            text-decoration: none;
        }

        .user-profile:hover {
            background: rgba(235, 244, 221, 0.25);
            transform: translateY(-2px);
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #90AB8B, #5A7863);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #EBF4DD;
            font-weight: 700;
            font-size: 1rem;
            border: 2px solid #EBF4DD;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-info h4 {
            font-size: 0.85rem;
            color: white;
            font-weight: 600;
            line-height: 1.2;
        }

        .user-info small {
            font-size: 0.65rem;
            color: rgba(235, 244, 221, 0.85);
        }

        .logout-btn {
            background: rgba(217, 138, 108, 0.35);
            border: 1px solid rgba(235, 244, 221, 0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 40px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            background: #D98A6C;
            border-color: transparent;
            transform: translateY(-2px);
        }

        .mobile-menu-btn {
            display: none;
            background: rgba(235, 244, 221, 0.15);
            border: 1px solid rgba(235, 244, 221, 0.3);
            border-radius: 40px;
            padding: 8px 14px;
            color: white;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.2s;
            align-items: center;
            gap: 8px;
        }

        .mobile-menu-btn span {
            font-size: 0.85rem;
            font-weight: 500;
        }

        .mobile-dropdown {
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, rgba(90, 120, 99, 0.98), rgba(59, 73, 83, 0.98));
            backdrop-filter: blur(20px);
            flex-direction: column;
            padding: 16px 20px;
            gap: 8px;
            transition: 0.3s ease;
            z-index: 999;
            box-shadow: var(--shadow-lg);
            border-radius: 0 0 24px 24px;
            display: none;
        }

        .mobile-dropdown.active {
            display: flex;
        }

        .mobile-dropdown a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 12px 16px;
            border-radius: 20px;
            transition: 0.2s;
            background: rgba(235, 244, 221, 0.12);
            border: 1px solid rgba(235, 244, 221, 0.2);
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
        }

        .mobile-dropdown a i {
            width: 24px;
        }

        .mobile-dropdown a:hover,
        .mobile-dropdown a.active {
            background: #90AB8B;
            color: white;
        }

        .mobile-user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            margin-bottom: 10px;
            background: rgba(235, 244, 221, 0.1);
            border-radius: 20px;
            text-decoration: none;
        }

        .mobile-user-info .avatar {
            width: 45px;
            height: 45px;
            font-size: 1.1rem;
        }

        .mobile-user-info .user-info h4 {
            color: white;
            font-size: 0.9rem;
        }

        .mobile-user-info .user-info small {
            color: rgba(235, 244, 221, 0.8);
        }

        .dropdown-overlay {
            position: fixed;
            top: 70px;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(3px);
            z-index: 998;
            display: none;
        }

        .dropdown-overlay.active {
            display: block;
        }

        @media (max-width: 1024px) {
            .nav-menu a {
                padding: 8px 12px;
                font-size: 0.8rem;
            }
            .nav-menu a i {
                display: none;
            }
        }

        @media (max-width: 900px) {
            .navbar {
                padding: 12px 16px;
            }
            .nav-menu {
                display: none;
            }
            .mobile-menu-btn {
                display: flex;
            }
            .user-info {
                display: none;
            }
            .user-profile {
                padding: 6px 10px;
            }
            .logout-btn span {
                display: none;
            }
            .logout-btn {
                padding: 8px 12px;
            }
        }

        @media (min-width: 901px) {
            .mobile-dropdown, .dropdown-overlay {
                display: none !important;
            }
        }

        /* ===== KONTAINER UTAMA - RESPONSIVE ===== */
        .container {
            max-width: 1400px;
            margin: 24px auto;
            padding: 0 20px;
        }

        /* ===== HEADER HALAMAN - RESPONSIVE ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding: 14px 24px;
            background: rgba(59, 73, 83, 0.7);
            backdrop-filter: blur(8px);
            border-radius: 50px;
            border: 1px solid rgba(235, 244, 221, 0.2);
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header-left i {
            font-size: 26px;
            color: #EBF4DD;
        }

        .page-header-left h1 {
            font-size: 24px;
            font-weight: 700;
            color: white;
        }

        .back-btn {
            background: rgba(235, 244, 221, 0.15);
            border: 1px solid rgba(235, 244, 221, 0.3);
            color: white;
            padding: 8px 18px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .back-btn:hover {
            background: #90AB8B;
            border-color: #90AB8B;
            transform: translateY(-2px);
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            font-size: 22px;
            color: white;
            font-weight: 700;
            flex-wrap: wrap;
        }
        .section-title i { color: #90AB8B; font-size: 24px; }

        /* ===== IMPORTANT CARDS - RESPONSIVE ===== */
        .important-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .important-card {
            background: rgba(235, 244, 221, 0.15);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 24px;
            border: 1px solid rgba(235, 244, 221, 0.3);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .important-card:hover {
            transform: translateY(-4px);
            background: rgba(235, 244, 221, 0.25);
            border-color: #E0B87A;
        }
        .important-card::before {
            content: 'PENTING';
            position: absolute;
            top: 10px;
            right: -30px;
            background: #E0B87A;
            color: #3B4953;
            padding: 5px 35px;
            font-size: 12px;
            font-weight: 800;
            transform: rotate(45deg);
        }
        .important-card h3 {
            color: white;
            margin-bottom: 16px;
            font-size: 18px;
            font-weight: 700;
            padding-right: 50px;
        }
        .important-card p {
            color: rgba(235, 244, 221, 0.9);
            margin-bottom: 16px;
            line-height: 1.5;
            font-size: 14px;
        }
        .important-date {
            color: #A8BF9A;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }

        /* ===== ANNOUNCEMENT GRID - RESPONSIVE ===== */
        .announcement-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }

        .announcement-card {
            background: rgba(235, 244, 221, 0.15);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 20px;
            border: 1px solid rgba(235, 244, 221, 0.3);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            height: 100%;
            cursor: pointer;
        }
        .announcement-card:hover {
            transform: translateY(-4px);
            background: rgba(235, 244, 221, 0.25);
            border-color: #90AB8B;
        }
        .announcement-card h3 {
            font-size: 16px;
            font-weight: 700;
            color: white;
            margin-bottom: 12px;
            line-height: 1.4;
        }
        .announcement-card .content {
            color: rgba(235, 244, 221, 0.9);
            margin-bottom: 16px;
            line-height: 1.5;
            flex: 1;
            font-size: 13px;
        }
        .announcement-card .content p {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .announcement-card .date {
            color: #A8BF9A;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            border-top: 1px solid rgba(235, 244, 221, 0.2);
            padding-top: 12px;
            margin-top: auto;
        }

        .read-more-btn {
            background: none;
            border: none;
            color: #A8BF9A;
            font-weight: 600;
            cursor: pointer;
            padding: 6px 0 0 0;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            transition: 0.3s;
            margin-top: 8px;
            align-self: flex-start;
        }
        .read-more-btn:hover { color: white; gap: 8px; }

        /* ===== MODAL - RESPONSIVE ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal.active { display: flex; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }

        .modal-content {
            background: rgba(59, 73, 83, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 28px;
            width: 90%;
            max-width: 700px;
            max-height: 85vh;
            overflow-y: auto;
            border: 1px solid rgba(235, 244, 221, 0.3);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .modal-header {
            background: rgba(0,0,0,0.3);
            padding: 20px 24px;
            border-radius: 28px 28px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(235, 244, 221, 0.2);
            flex-wrap: wrap;
            gap: 10px;
        }
        .modal-header h3 { font-size: 18px; font-weight: 700; color: white; }
        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: 0.3s;
        }
        .close-modal:hover { background: rgba(255,255,255,0.2); color: #D98A6C; }
        .modal-body { padding: 24px; color: white; }
        .modal-body .detail-date { color: #A8BF9A; margin-bottom: 16px; display: flex; align-items: center; gap: 8px; font-size: 13px; }
        .modal-body .detail-content { line-height: 1.7; font-size: 14px; white-space: pre-wrap; }

        /* ===== PAGINATION - RESPONSIVE ===== */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        .page-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 30px;
            background: rgba(235, 244, 221, 0.15);
            color: white;
            text-decoration: none;
            font-weight: 600;
            border: 1px solid rgba(235, 244, 221, 0.3);
            transition: 0.3s;
            font-size: 14px;
        }
        .page-link:hover, .page-link.active { background: #90AB8B; border-color: #90AB8B; }
        .page-link.disabled { opacity: 0.5; pointer-events: none; }

        /* ===== EMPTY STATE - RESPONSIVE ===== */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(235, 244, 221, 0.15);
            backdrop-filter: blur(12px);
            border-radius: 28px;
            border: 1px solid rgba(235, 244, 221, 0.3);
        }
        .empty-icon { font-size: 60px; color: rgba(235, 244, 221, 0.3); margin-bottom: 20px; }
        .empty-state h3 { font-size: 22px; margin-bottom: 12px; }
        .empty-state p { color: rgba(235, 244, 221, 0.8); margin-bottom: 12px; font-size: 16px; }

        /* ===== INFO BOX - RESPONSIVE ===== */
        .info-box {
            background: rgba(59, 73, 83, 0.85);
            backdrop-filter: blur(8px);
            border-radius: 24px;
            padding: 20px;
            border-left: 5px solid #90AB8B;
            margin-top: 32px;
        }
        .info-title { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; font-size: 16px; font-weight: 600; color: white; flex-wrap: wrap; }
        .info-content ul { list-style: none; }
        .info-content li {
            margin-bottom: 10px;
            padding-left: 24px;
            position: relative;
            color: rgba(235, 244, 221, 0.9);
            font-size: 13px;
        }
        .info-content li::before { content: '✓'; position: absolute; left: 0; color: #90AB8B; font-weight: bold; font-size: 14px; }

        /* ===== FOOTER - RESPONSIVE ===== */
        .footer {
            background: #3B4953;
            border-radius: 40px 40px 0 0;
            padding: 24px 20px;
            margin-top: 40px;
            text-align: center;
            border-top: 1px solid rgba(235, 244, 221, 0.2);
        }
        .footer-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; }
        .footer p { opacity: 0.9; font-size: 13px; }
        .footer-links { display: flex; gap: 16px; flex-wrap: wrap; }
        .footer-links a { color: white; text-decoration: none; opacity: 0.8; transition: 0.2s; font-size: 13px; }

        /* ========== RESPONSIVE BREAKPOINTS ========== */
        @media (max-width: 1024px) {
            .announcement-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 18px;
            }
        }

        @media (max-width: 900px) {
            .page-header {
                flex-direction: column;
                text-align: center;
                border-radius: 30px;
            }
            .page-header-left {
                justify-content: center;
            }
            .container {
                padding: 0 16px;
                margin: 20px auto;
            }
        }

        @media (max-width: 768px) {
            .announcement-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .important-cards {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .section-title {
                font-size: 18px;
            }
            .section-title i {
                font-size: 20px;
            }
            .important-card h3 {
                font-size: 16px;
            }
            .important-card p {
                font-size: 13px;
            }
            .modal-header h3 {
                font-size: 16px;
            }
            .modal-body .detail-content {
                font-size: 13px;
            }
        }

        @media (max-width: 550px) {
            .announcement-grid {
                gap: 14px;
            }
            .important-card {
                padding: 18px;
            }
            .announcement-card {
                padding: 16px;
            }
            .important-card h3 {
                font-size: 15px;
                padding-right: 40px;
            }
            .announcement-card h3 {
                font-size: 15px;
            }
            .modal-content {
                width: 95%;
            }
            .modal-header {
                padding: 16px 20px;
            }
            .modal-body {
                padding: 20px;
            }
            .pagination {
                gap: 8px;
            }
            .page-link {
                width: 34px;
                height: 34px;
                font-size: 12px;
            }
        }

        @media (max-width: 380px) {
            .navbar {
                padding: 10px 12px;
            }
            .logo-icon {
                width: 38px;
                height: 38px;
                font-size: 18px;
            }
            .logo-text h1 {
                font-size: 1.1rem;
            }
            .avatar {
                width: 34px;
                height: 34px;
                font-size: 0.9rem;
            }
            .page-header-left h1 {
                font-size: 20px;
            }
            .back-btn {
                padding: 6px 14px;
                font-size: 0.8rem;
            }
            .section-title {
                font-size: 16px;
            }
            .empty-state h3 {
                font-size: 18px;
            }
            .empty-state p {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<!-- ========== NAVBAR ========== -->
<nav class="navbar">
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-leaf"></i></div>
        <div class="logo-text">
            <h1>e-RT Digital</h1>
            <p>RT 05 Sukamaju</p>
        </div>
    </div>
    
    <div class="nav-menu">
        <a href="dashboard.php"><i class="fas fa-home"></i> Beranda</a>
        <a href="pengaduan.php"><i class="fas fa-comment-medical"></i> Pengaduan</a>
        <a href="riwayat.php"><i class="fas fa-history"></i> Riwayat</a>
        <a href="iuran.php"><i class="fas fa-money-bill-wave"></i> Iuran</a>
        <a href="pengumuman.php" class="active"><i class="fas fa-bullhorn"></i> Pengumuman</a>
        <a href="surat.php"><i class="fas fa-envelope-open-text"></i> Surat</a>
        <a href="bantuan.php"><i class="fas fa-question-circle"></i> Bantuan</a>
    </div>
    
    <div class="user-section">
        <a href="profil.php" class="user-profile">
            <div class="avatar"><?php echo isset($user['nama']) ? strtoupper(substr($user['nama'], 0, 1)) : 'U'; ?></div>
            <div class="user-info">
                <h4><?php echo isset($user['nama']) ? htmlspecialchars($user['nama']) : 'User'; ?></h4>
                <small><?php echo ucfirst($user['role'] ?? 'warga'); ?></small>
            </div>
        </a>
        <a href="../auth/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Keluar</span>
        </a>
    </div>
    
    <!-- Mobile Menu Button -->
    <div class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
        <span>Menu</span>
    </div>
</nav>

<!-- ========== MOBILE DROPDOWN ========== -->
<div class="mobile-dropdown" id="mobileDropdown">
    <a href="profil.php" class="mobile-user-info">
        <div class="avatar"><?php echo isset($user['nama']) ? strtoupper(substr($user['nama'], 0, 1)) : 'U'; ?></div>
        <div class="user-info">
            <h4><?php echo isset($user['nama']) ? htmlspecialchars($user['nama']) : 'User'; ?></h4>
            <small><?php echo ucfirst($user['role'] ?? 'warga'); ?></small>
        </div>
    </a>
    <a href="dashboard.php"><i class="fas fa-home"></i> Beranda</a>
    <a href="pengaduan.php"><i class="fas fa-comment-medical"></i> Pengaduan</a>
    <a href="riwayat.php"><i class="fas fa-history"></i> Riwayat</a>
    <a href="iuran.php"><i class="fas fa-money-bill-wave"></i> Iuran</a>
    <a href="pengumuman.php" class="active"><i class="fas fa-bullhorn"></i> Pengumuman</a>
    <a href="surat.php"><i class="fas fa-envelope-open-text"></i> Surat</a>
    <a href="galeri.php"><i class="fas fa-images"></i> Galeri</a>
    <a href="kk.php"><i class="fas fa-address-card"></i> Data KK</a>
    <a href="bantuan.php"><i class="fas fa-question-circle"></i> Bantuan</a>
    <a href="../auth/logout.php" style="margin-top: 10px; background: rgba(217, 138, 108, 0.3);">
        <i class="fas fa-sign-out-alt"></i> Keluar
    </a>
</div>

<div class="dropdown-overlay" id="dropdownOverlay"></div>

<!-- ========== MAIN CONTENT ========== -->
<div class="container">
    <div class="page-header">
        <div class="page-header-left">
            <i class="fas fa-bullhorn"></i>
            <h1>Pengumuman RT</h1>
        </div>
        <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    </div>

    <?php if (!$table_exists): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-database"></i></div>
            <h3>Tabel Pengumuman Tidak Ditemukan</h3>
            <p>Database tidak berisi tabel 'pengumuman'. Hubungi administrator.</p>
        </div>
    <?php else: ?>

        <!-- Pengumuman Penting -->
        <?php if (!empty($pengumuman_penting)): ?>
        <div class="section-title">
            <i class="fas fa-exclamation-triangle"></i> Pengumuman Penting
        </div>
        <div class="important-cards" id="importantCards">
            <?php foreach ($pengumuman_penting as $important): ?>
            <div class="important-card" data-id="<?php echo $important['id']; ?>">
                <h3><?php echo htmlspecialchars($important['judul']); ?></h3>
                <p><?php echo strlen($important['isi']) > 120 ? substr(htmlspecialchars($important['isi']), 0, 120) . '...' : htmlspecialchars($important['isi']); ?></p>
                <div class="important-date">
                    <i class="far fa-clock"></i> <?php echo date('d M Y H:i', strtotime($important['created_at'])); ?>
                </div>
                <button class="read-more-btn" data-id="<?php echo $important['id']; ?>">
                    <span>Baca Selengkapnya</span> <i class="fas fa-chevron-right"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Semua Pengumuman -->
        <div class="section-title">
            <i class="fas fa-newspaper"></i> Semua Pengumuman
        </div>

        <?php if (!empty($pengumuman_data)): ?>
            <div class="announcement-grid" id="announcementGrid">
                <?php foreach ($pengumuman_data as $announcement): ?>
                <div class="announcement-card" data-id="<?php echo $announcement['id']; ?>">
                    <h3><?php echo htmlspecialchars($announcement['judul']); ?></h3>
                    <div class="content">
                        <p><?php echo strlen($announcement['isi']) > 150 ? substr(htmlspecialchars($announcement['isi']), 0, 150) . '...' : htmlspecialchars($announcement['isi']); ?></p>
                    </div>
                    <div class="date">
                        <i class="far fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($announcement['created_at'])); ?>
                    </div>
                    <button class="read-more-btn" data-id="<?php echo $announcement['id']; ?>">
                        <span>Baca Selengkapnya</span> <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>" class="page-link"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == 1 || $i == $total_pages || ($i >= $page-2 && $i <= $page+2)): ?>
                        <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php elseif ($i == $page-3 || $i == $page+3): ?>
                        <span class="page-link disabled">...</span>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>" class="page-link"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-newspaper"></i></div>
                <h3>Belum Ada Pengumuman</h3>
                <p>Belum ada pengumuman yang diterbitkan oleh pengurus RT.</p>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <div class="info-box">
        <div class="info-title"><i class="fas fa-info-circle"></i> Informasi Penting</div>
        <div class="info-content">
            <ul>
                <li>Pengumuman dengan tanda "PENTING" berisi informasi yang harus dibaca oleh semua warga</li>
                <li>Pastikan membaca semua pengumuman untuk mendapatkan informasi terkini</li>
                <li>Pengumuman biasanya diterbitkan setiap Senin sore</li>
                <li>Informasi perubahan mendadak akan diumumkan melalui grup WhatsApp RT</li>
                <li>Untuk pengumuman yang memerlukan konfirmasi, silakan hubungi ketua RT</li>
            </ul>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="footer-content">
        <p>&copy; <?php echo date('Y'); ?> e-RT Digital - Sistem Informasi RT 05 Sukamaju</p>
        <div class="footer-links">
            <a href="bantuan.php"><i class="fas fa-question-circle"></i> Bantuan</a>
            <a href="privacy.php"><i class="fas fa-shield-alt"></i> Kebijakan Privasi</a>
            <a href="terms.php"><i class="fas fa-file-alt"></i> Syarat & Ketentuan</a>
        </div>
    </div>
</footer>

<!-- Modal Detail -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle"></h3>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="detail-date" id="modalDate"></div>
            <div class="detail-content" id="modalContent"></div>
        </div>
    </div>
</div>

<script>
    // Mobile Menu Toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileDropdown = document.getElementById('mobileDropdown');
    const dropdownOverlay = document.getElementById('dropdownOverlay');
    
    function openDropdown() {
        mobileDropdown.classList.add('active');
        dropdownOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeDropdown() {
        mobileDropdown.classList.remove('active');
        dropdownOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', openDropdown);
    }
    
    if (dropdownOverlay) {
        dropdownOverlay.addEventListener('click', closeDropdown);
    }
    
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 901) {
            closeDropdown();
        }
    });
    
    const mobileLinks = document.querySelectorAll('.mobile-dropdown a');
    mobileLinks.forEach(link => {
        link.addEventListener('click', closeDropdown);
    });

    // Data pengumuman dalam bentuk JSON untuk JavaScript
    var announcements = <?php 
        $allData = array_merge($pengumuman_penting, $pengumuman_data);
        $jsonData = [];
        foreach ($allData as $item) {
            $jsonData[] = [
                'id' => $item['id'],
                'judul' => $item['judul'],
                'isi' => nl2br(htmlspecialchars($item['isi'])),
                'tanggal' => date('d M Y H:i', strtotime($item['created_at'])),
                'tanggal_only' => date('d M Y', strtotime($item['created_at']))
            ];
        }
        echo json_encode($jsonData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    ?>;
    
    // Buat map untuk akses cepat
    var announcementMap = {};
    for (var i = 0; i < announcements.length; i++) {
        announcementMap[announcements[i].id] = announcements[i];
    }
    
    function showDetail(id) {
        var data = announcementMap[id];
        if (data) {
            document.getElementById('modalTitle').innerHTML = data.judul;
            document.getElementById('modalDate').innerHTML = '<i class="far fa-calendar-alt"></i> ' + data.tanggal;
            document.getElementById('modalContent').innerHTML = data.isi;
            document.getElementById('detailModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        } else {
            // Fallback: ambil via AJAX jika perlu
            fetch('get_pengumuman.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('modalTitle').innerHTML = data.judul;
                        document.getElementById('modalDate').innerHTML = '<i class="far fa-calendar-alt"></i> ' + data.tanggal;
                        document.getElementById('modalContent').innerHTML = data.isi;
                        document.getElementById('detailModal').classList.add('active');
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('Gagal memuat pengumuman');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memuat pengumuman');
                });
        }
    }
    
    function closeModal() {
        document.getElementById('detailModal').classList.remove('active');
        document.body.style.overflow = '';
    }
    
    // Event listener untuk semua kartu dan tombol
    document.addEventListener('DOMContentLoaded', function() {
        // Kartu penting
        var importantCards = document.querySelectorAll('.important-card');
        importantCards.forEach(function(card) {
            card.addEventListener('click', function(e) {
                if (e.target.classList.contains('read-more-btn') || e.target.closest('.read-more-btn')) {
                    return;
                }
                var id = this.getAttribute('data-id');
                if (id) showDetail(id);
            });
        });
        
        // Kartu biasa
        var announcementCards = document.querySelectorAll('.announcement-card');
        announcementCards.forEach(function(card) {
            card.addEventListener('click', function(e) {
                if (e.target.classList.contains('read-more-btn') || e.target.closest('.read-more-btn')) {
                    return;
                }
                var id = this.getAttribute('data-id');
                if (id) showDetail(id);
            });
        });
        
        // Tombol "Baca Selengkapnya"
        var readMoreBtns = document.querySelectorAll('.read-more-btn');
        readMoreBtns.forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                var id = this.getAttribute('data-id');
                if (id) showDetail(id);
            });
        });
    });
    
    window.onclick = function(event) {
        var modal = document.getElementById('detailModal');
        if (event.target == modal) {
            closeModal();
        }
    }
    
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
</script>
</body>
</html>
<?php
if (isset($stmt)) mysqli_stmt_close($stmt);
if (isset($result)) mysqli_free_result($result);
if (isset($result_important) && $result_important) mysqli_free_result($result_important);
mysqli_close($conn);
?>