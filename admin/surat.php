<?php
session_start();
require_once(__DIR__ . '/../config/db.php');

// Cek login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$query_user = "SELECT * FROM users WHERE id = '$user_id'";
$result_user = mysqli_query($conn, $query_user);
$user = mysqli_fetch_assoc($result_user);

// Pastikan kolom catatan_admin ada
$check_catatan = mysqli_query($conn, "SHOW COLUMNS FROM pengajuan_surat LIKE 'catatan_admin'");
if (mysqli_num_rows($check_catatan) == 0) {
    mysqli_query($conn, "ALTER TABLE pengajuan_surat ADD catatan_admin TEXT DEFAULT NULL AFTER keterangan");
}

// Pastikan kolom file_hasil ada
$check_file_hasil = mysqli_query($conn, "SHOW COLUMNS FROM pengajuan_surat LIKE 'file_hasil'");
if (mysqli_num_rows($check_file_hasil) == 0) {
    mysqli_query($conn, "ALTER TABLE pengajuan_surat ADD file_hasil VARCHAR(255) DEFAULT NULL AFTER file_pendukung");
}

// Pastikan kolom nomor_surat ada
$check_nomor_surat = mysqli_query($conn, "SHOW COLUMNS FROM pengajuan_surat LIKE 'nomor_surat'");
if (mysqli_num_rows($check_nomor_surat) == 0) {
    mysqli_query($conn, "ALTER TABLE pengajuan_surat ADD nomor_surat VARCHAR(50) DEFAULT NULL AFTER jenis_surat");
}

// Pastikan kolom tgl_selesai ada
$check_tgl_selesai = mysqli_query($conn, "SHOW COLUMNS FROM pengajuan_surat LIKE 'tgl_selesai'");
if (mysqli_num_rows($check_tgl_selesai) == 0) {
    mysqli_query($conn, "ALTER TABLE pengajuan_surat ADD tgl_selesai DATETIME DEFAULT NULL AFTER tanggal_pengajuan");
}

// ========== PROSES BUAT SURAT LANGSUNG ==========
if (isset($_POST['buat_surat_langsung'])) {
    $id = (int)$_POST['id'];
    $nomor_surat = mysqli_real_escape_string($conn, $_POST['nomor_surat']);
    $isi_surat = $_POST['isi_surat'];
    $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($conn, $_POST['catatan']) : '';
    
    // Ambil data warga dan pengajuan - PERBAIKI NAMA KOLOM
    $query = "SELECT s.*, u.nama, u.alamat, u.no_hp, u.email 
              FROM pengajuan_surat s 
              JOIN users u ON s.user_id = u.id 
              WHERE s.id = $id";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    
    if ($data) {
        $tanggal_sekarang = date('d F Y');
        $isi_surat = str_replace(
            ['{nama_warga}', '{tanggal}', '{keperluan}', '{alamat}', '{nik}', '{no_kk}', '{no_hp}'],
            [
                $data['nama'],
                $tanggal_sekarang,
                $data['keperluan'],
                $data['alamat'] ?? '-',
                '-', // nik jika tidak ada
                '-', // no_kk jika tidak ada
                $data['no_hp'] ?? '-'
            ],
            $isi_surat
        );
        
        // Buat HTML lengkap untuk surat
        $html_template = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Surat - ' . $data['nama'] . '</title>
            <style>
                body { font-family: "Times New Roman", serif; margin: 0; padding: 20px; line-height: 1.5; }
                .container { max-width: 800px; margin: 0 auto; padding: 30px; border: 1px solid #ddd; }
                .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
                .header h1 { margin: 0; font-size: 20px; }
                .header h2 { margin: 5px 0; font-size: 16px; }
                .header p { margin: 5px 0; font-size: 12px; }
                .title { text-align: center; margin: 20px 0; }
                .title h3 { text-decoration: underline; margin: 0; font-size: 18px; }
                .content { margin: 20px 0; font-size: 12pt; text-align: justify; }
                .signature { margin-top: 40px; text-align: right; }
                .footer { margin-top: 30px; text-align: center; font-size: 10px; border-top: 1px solid #ddd; padding-top: 10px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>PEMERINTAH KOTA</h1>
                    <h2>KECAMATAN SUKAMAJU</h2>
                    <h3>KELURAHAN SUKAMAJU</h3>
                    <p>Jl. Raya Sukamaju No. 123, Telp. (021) 1234567</p>
                </div>
                <div class="title">
                    <h3>SURAT KETERANGAN</h3>
                    <p>Nomor: ' . $nomor_surat . '</p>
                </div>
                <div class="content">' . nl2br($isi_surat) . '</div>
                <div class="signature">
                    <p>Sukamaju, ' . $tanggal_sekarang . '</p>
                    <p>Ketua RT 05,</p>
                    <br><br><br>
                    <p><u>' . htmlspecialchars($user['nama']) . '</u></p>
                </div>
                <div class="footer"><p>Catatan: ' . htmlspecialchars($catatan) . '</p></div>
            </div>
        </body>
        </html>';
        
        // Simpan file HTML
        $upload_dir = '../uploads/surat_hasil/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $filename = 'surat_' . $id . '_' . time() . '.html';
        $file_path = $upload_dir . $filename;
        $file_path_db = '../uploads/surat_hasil/' . $filename;
        
        file_put_contents($file_path, $html_template);
        
        $update = "UPDATE pengajuan_surat SET 
                   file_hasil = '$file_path_db',
                   nomor_surat = '$nomor_surat',
                   catatan_admin = '$catatan',
                   status = 'selesai',
                   tgl_selesai = NOW()
                   WHERE id = $id";
        
        if (mysqli_query($conn, $update)) {
            $success_upload = "Surat berhasil dibuat! Warga dapat melihat dan mengunduh surat.";
        } else {
            $error_upload = "Gagal menyimpan: " . mysqli_error($conn);
        }
    }
}

// ========== PROSES UPLOAD FILE HASIL SURAT ==========
if (isset($_POST['upload_hasil'])) {
    $id = (int)$_POST['id'];
    $nomor_surat = mysqli_real_escape_string($conn, $_POST['nomor_surat']);
    $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($conn, $_POST['catatan']) : '';
    
    if (isset($_FILES['file_hasil']) && $_FILES['file_hasil']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file_hasil'];
        $allowed_extensions = ['pdf', 'doc', 'docx', 'html'];
        $max_size = 10 * 1024 * 1024;
        
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $file_size = $file['size'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            $error_upload = "Format file tidak didukung. Gunakan: PDF, DOC, DOCX, HTML";
        } elseif ($file_size > $max_size) {
            $error_upload = "Ukuran file terlalu besar. Maksimal 10MB";
        } else {
            $file_name = 'hasil_surat_' . time() . '_' . $id . '.' . $file_extension;
            $upload_dir = '../uploads/surat_hasil/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $query = "UPDATE pengajuan_surat SET 
                          file_hasil = '$file_path',
                          nomor_surat = '$nomor_surat',
                          catatan_admin = '$catatan',
                          status = 'selesai',
                          tgl_selesai = NOW()
                          WHERE id = $id";
                if (mysqli_query($conn, $query)) {
                    $success_upload = "File hasil surat berhasil diupload dan surat telah selesai diproses!";
                } else {
                    $error_upload = "Gagal menyimpan ke database: " . mysqli_error($conn);
                    unlink($file_path);
                }
            } else {
                $error_upload = "Gagal mengupload file.";
            }
        }
    } else {
        $error_upload = "Silakan pilih file hasil surat.";
    }
}

// ========== PROSES UPDATE STATUS ==========
if (isset($_POST['update_status'])) {
    $id = (int)$_POST['id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $catatan = isset($_POST['catatan']) ? mysqli_real_escape_string($conn, $_POST['catatan']) : '';
    
    $query = "UPDATE pengajuan_surat SET status='$status'";
    if (!empty($catatan)) {
        $query .= ", catatan_admin='$catatan'";
    }
    if ($status == 'selesai') {
        $query .= ", tgl_selesai=NOW()";
    }
    $query .= " WHERE id=$id";
    mysqli_query($conn, $query);
    
    header("Location: surat.php?" . $_SERVER['QUERY_STRING']);
    exit();
}

// ========== PROSES HAPUS ==========
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $q = mysqli_query($conn, "SELECT file_pendukung, file_hasil FROM pengajuan_surat WHERE id=$id");
    $data = mysqli_fetch_assoc($q);
    if ($data) {
        if (!empty($data['file_pendukung'])) {
            $file = '../uploads/surat/' . $data['file_pendukung'];
            if (file_exists($file)) unlink($file);
        }
        if (!empty($data['file_hasil'])) {
            $file = $data['file_hasil'];
            if (file_exists($file)) unlink($file);
        }
    }
    mysqli_query($conn, "DELETE FROM pengajuan_surat WHERE id=$id");
    header("Location: surat.php?" . $_SERVER['QUERY_STRING']);
    exit();
}

// ========== PROSES EXPORT EXCEL ==========
if (isset($_GET['export_excel'])) {
    $filter_status_export = isset($_GET['status']) ? $_GET['status'] : '';
    $search_export = isset($_GET['search']) ? $_GET['search'] : '';
    $start_date_export = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date_export = isset($_GET['end_date']) ? $_GET['end_date'] : '';
    
    $where_export = "1=1";
    if (!empty($filter_status_export)) {
        $where_export .= " AND status = '$filter_status_export'";
    }
    if (!empty($search_export)) {
        $search_export = mysqli_real_escape_string($conn, $search_export);
        $where_export .= " AND (jenis_surat LIKE '%$search_export%' OR keperluan LIKE '%$search_export%')";
    }
    if (!empty($start_date_export)) {
        $where_export .= " AND DATE(tanggal_pengajuan) >= '$start_date_export'";
    }
    if (!empty($end_date_export)) {
        $where_export .= " AND DATE(tanggal_pengajuan) <= '$end_date_export'";
    }
    
    $query_export = "SELECT s.id, u.nama, s.jenis_surat, s.keperluan, s.tanggal_pengajuan, s.status, s.catatan_admin, s.nomor_surat, s.tgl_selesai
                     FROM pengajuan_surat s 
                     JOIN users u ON s.user_id = u.id 
                     WHERE $where_export 
                     ORDER BY s.tanggal_pengajuan DESC";
    $result_export = mysqli_query($conn, $query_export);
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="laporan_surat_' . date('Y-m-d') . '.xls"');
    
    echo '<html>';
    echo '<head><meta charset="UTF-8"><title>Laporan Surat</title></head>';
    echo '<body>';
    echo '<h2>Laporan Pengajuan Surat</h2>';
    echo '<p>Periode: ' . (!empty($start_date_export) ? $start_date_export : 'Semua') . ' - ' . (!empty($end_date_export) ? $end_date_export : 'Semua') . '</p>';
    echo '<p>Tanggal Cetak: ' . date('d/m/Y H:i:s') . '</p>';
    echo '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse:collapse;">';
    echo '<thead>';
    echo '<tr bgcolor="#CCCCCC">';
    echo '<th>No</th>';
    echo '<th>ID</th>';
    echo '<th>Warga</th>';
    echo '<th>Jenis Surat</th>';
    echo '<th>Keperluan</th>';
    echo '<th>Tanggal Pengajuan</th>';
    echo '<th>Status</th>';
    echo '<th>No. Surat</th>';
    echo '<th>Tanggal Selesai</th>';
    echo '<th>Catatan</th>';
    echo '</tr>';
    echo '</thead><tbody>';
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($result_export)) {
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . $row['id'] . '</td>';
        echo '<td>' . htmlspecialchars($row['nama']) . '</td>';
        echo '<td>' . htmlspecialchars($row['jenis_surat']) . '</td>';
        echo '<td>' . htmlspecialchars($row['keperluan']) . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($row['tanggal_pengajuan'])) . '</td>';
        echo '<td>' . ucfirst($row['status']) . '</td>';
        echo '<td>' . htmlspecialchars($row['nomor_surat'] ?? '-') . '</td>';
        echo '<td>' . ($row['tgl_selesai'] ? date('d/m/Y', strtotime($row['tgl_selesai'])) : '-') . '</td>';
        echo '<td>' . htmlspecialchars(substr($row['catatan_admin'] ?? '', 0, 50)) . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody></table>';
    echo '<p style="margin-top:20px;"><strong>Total Data: ' . ($no-1) . ' pengajuan</strong></p>';
    echo '</body></html>';
    exit();
}

// ========== PROSES PRINT LAPORAN ==========
if (isset($_GET['print_report'])) {
    $filter_status_print = isset($_GET['status']) ? $_GET['status'] : '';
    $search_print = isset($_GET['search']) ? $_GET['search'] : '';
    $start_date_print = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $end_date_print = isset($_GET['end_date']) ? $_GET['end_date'] : '';
    
    $where_print = "1=1";
    if (!empty($filter_status_print)) {
        $where_print .= " AND status = '$filter_status_print'";
    }
    if (!empty($search_print)) {
        $search_print = mysqli_real_escape_string($conn, $search_print);
        $where_print .= " AND (jenis_surat LIKE '%$search_print%' OR keperluan LIKE '%$search_print%')";
    }
    if (!empty($start_date_print)) {
        $where_print .= " AND DATE(tanggal_pengajuan) >= '$start_date_print'";
    }
    if (!empty($end_date_print)) {
        $where_print .= " AND DATE(tanggal_pengajuan) <= '$end_date_print'";
    }
    
    $query_print = "SELECT s.id, u.nama, s.jenis_surat, s.keperluan, s.tanggal_pengajuan, s.status, s.catatan_admin, s.nomor_surat, s.tgl_selesai
                    FROM pengajuan_surat s 
                    JOIN users u ON s.user_id = u.id 
                    WHERE $where_print 
                    ORDER BY s.tanggal_pengajuan DESC";
    $result_print = mysqli_query($conn, $query_print);
    
    $data_print = [];
    $total_data = 0;
    if ($result_print) {
        while ($row = mysqli_fetch_assoc($result_print)) {
            $data_print[] = $row;
        }
        $total_data = count($data_print);
    }
    
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Laporan Surat</title>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { text-align: center; color: #213C51; margin-bottom: 5px; }
            .subtitle { text-align: center; color: #666; margin-bottom: 20px; }
            .info { margin-bottom: 20px; padding: 10px; background: #f5f5f5; border-radius: 5px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
            th { background-color: #213C51; color: white; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .footer { margin-top: 30px; text-align: right; font-size: 12px; color: #666; }
            @media print {
                .no-print { display: none; }
                button { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="no-print" style="margin-bottom: 20px; text-align: center;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #213C51; color: white; border: none; border-radius: 5px; cursor: pointer;">
                <i class="fas fa-print"></i> Cetak Laporan
            </button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #666; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                Tutup
            </button>
        </div>
        
        <h1>LAPORAN PENGAJUAN SURAT</h1>
        <div class="subtitle">Sistem Informasi RT 05 Sukamaju</div>
        
        <div class="info">
            <strong>Periode:</strong> <?php echo !empty($start_date_print) ? date('d/m/Y', strtotime($start_date_print)) : 'Semua'; ?> - <?php echo !empty($end_date_print) ? date('d/m/Y', strtotime($end_date_print)) : 'Semua'; ?><br>
            <strong>Status:</strong> <?php echo !empty($filter_status_print) ? ucfirst($filter_status_print) : 'Semua'; ?><br>
            <strong>Tanggal Cetak:</strong> <?php echo date('d/m/Y H:i:s'); ?>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID</th>
                    <th>Warga</th>
                    <th>Jenis Surat</th>
                    <th>Keperluan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>No. Surat</th>
                    <th>Tanggal Selesai</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total_data > 0): ?>
                    <?php $no = 1; foreach ($data_print as $row): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td><?php echo htmlspecialchars($row['jenis_surat']); ?></td>
                        <td><?php echo htmlspecialchars($row['keperluan']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_pengajuan'])); ?></td>
                        <td>
                            <?php 
                            $status_class = '';
                            if ($row['status'] == 'menunggu') $status_class = 'Menunggu';
                            elseif ($row['status'] == 'diproses') $status_class = 'Diproses';
                            elseif ($row['status'] == 'selesai') $status_class = 'Selesai';
                            else $status_class = 'Ditolak';
                            echo $status_class;
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['nomor_surat'] ?? '-'); ?></td>
                        <td><?php echo $row['tgl_selesai'] ? date('d/m/Y', strtotime($row['tgl_selesai'])) : '-'; ?></td>
                        <td><?php echo htmlspecialchars(substr($row['catatan_admin'] ?? '', 0, 50)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" style="text-align: center;">Tidak ada data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Data: <?php echo $total_data; ?> pengajuan surat</p>
            <p>Dicetak oleh: <?php echo htmlspecialchars($user['nama']); ?></p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// ========== FILTER DAN PAGINATION ==========
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// ========== TABEL ATAS: SURAT AKTIF ==========
$where_aktif = "s.status IN ('menunggu', 'diproses')";
if (!empty($filter_status) && $filter_status != '') {
    $where_aktif .= " AND s.status = '$filter_status'";
}
if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $where_aktif .= " AND (s.jenis_surat LIKE '%$search%' OR s.keperluan LIKE '%$search%' OR s.keterangan LIKE '%$search%' OR u.nama LIKE '%$search%')";
}
if (!empty($start_date)) {
    $where_aktif .= " AND DATE(s.tanggal_pengajuan) >= '$start_date'";
}
if (!empty($end_date)) {
    $where_aktif .= " AND DATE(s.tanggal_pengajuan) <= '$end_date'";
}

$page_aktif = isset($_GET['page_aktif']) ? max(1, (int)$_GET['page_aktif']) : 1;
$limit_aktif = 10;
$offset_aktif = ($page_aktif - 1) * $limit_aktif;

$total_aktif_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan_surat s JOIN users u ON s.user_id = u.id WHERE $where_aktif");
$total_aktif_row = mysqli_fetch_assoc($total_aktif_result);
$total_aktif = $total_aktif_row['total'];
$total_pages_aktif = ceil($total_aktif / $limit_aktif);

$query_aktif = "SELECT s.*, u.nama, u.username 
                FROM pengajuan_surat s 
                JOIN users u ON s.user_id = u.id 
                WHERE $where_aktif 
                ORDER BY FIELD(s.status, 'menunggu', 'diproses'), s.tanggal_pengajuan ASC 
                LIMIT $offset_aktif, $limit_aktif";
$result_aktif = mysqli_query($conn, $query_aktif);

// ========== TABEL BAWAH: RIWAYAT SURAT ==========
$where_riwayat = "s.status IN ('selesai', 'ditolak')";
if (!empty($filter_status) && $filter_status != '') {
    $where_riwayat .= " AND s.status = '$filter_status'";
}
if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $where_riwayat .= " AND (s.jenis_surat LIKE '%$search%' OR s.keperluan LIKE '%$search%' OR s.keterangan LIKE '%$search%' OR u.nama LIKE '%$search%')";
}
if (!empty($start_date)) {
    $where_riwayat .= " AND DATE(s.tanggal_pengajuan) >= '$start_date'";
}
if (!empty($end_date)) {
    $where_riwayat .= " AND DATE(s.tanggal_pengajuan) <= '$end_date'";
}

$page_riwayat = isset($_GET['page_riwayat']) ? max(1, (int)$_GET['page_riwayat']) : 1;
$limit_riwayat = 10;
$offset_riwayat = ($page_riwayat - 1) * $limit_riwayat;

$total_riwayat_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM pengajuan_surat s JOIN users u ON s.user_id = u.id WHERE $where_riwayat");
$total_riwayat_row = mysqli_fetch_assoc($total_riwayat_result);
$total_riwayat = $total_riwayat_row['total'];
$total_pages_riwayat = ceil($total_riwayat / $limit_riwayat);

$query_riwayat = "SELECT s.*, u.nama, u.username 
                  FROM pengajuan_surat s 
                  JOIN users u ON s.user_id = u.id 
                  WHERE $where_riwayat 
                  ORDER BY s.tanggal_pengajuan DESC 
                  LIMIT $offset_riwayat, $limit_riwayat";
$result_riwayat = mysqli_query($conn, $query_riwayat);

$current_year = date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes, viewport-fit=cover">
    <meta name="theme-color" content="#213C51">
    <title>Kelola Surat - Admin e-RT Digital</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #213C51; --primary-light: #2A4D67; --secondary: #6594B1;
            --success: #10B981; --danger: #EF4444;
            --gray-50: #F9FAFB; --gray-100: #F3F4F6; --gray-200: #E5E7EB;
            --gray-300: #D1D5DB; --gray-400: #9CA3AF; --gray-500: #6B7280;
            --gray-600: #4B5563; --gray-700: #374151; --gray-800: #1F2937;
            --shadow-sm: 0 1px 2px 0 rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0,0,0,0.1);
        }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, var(--gray-100) 0%, #e8edf2 100%); display: flex; min-height: 100vh; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        
        .sidebar { width: 280px; background: linear-gradient(180deg, var(--primary) 0%, var(--primary-light) 100%); position: fixed; top: 0; left: 0; height: 100vh; z-index: 100; display: flex; flex-direction: column; overflow-y: auto; box-shadow: var(--shadow-xl); }
        .sidebar .logo { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; gap: 12px; }
        .sidebar .logo-icon { width: 40px; height: 40px; background: var(--secondary); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; }
        .sidebar .logo-text h2 { font-size: 18px; font-weight: 700; color: white; }
        .sidebar .logo-text p { font-size: 12px; color: rgba(255,255,255,0.6); }
        .sidebar .nav-menu { flex: 1; padding: 0 12px; }
        .sidebar .nav-menu a { display: flex; align-items: center; gap: 12px; padding: 12px; margin-bottom: 4px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 10px; font-size: 14px; font-weight: 500; transition: all 0.3s; }
        .sidebar .nav-menu a:hover { background: rgba(255,255,255,0.1); color: white; transform: translateX(5px); }
        .sidebar .nav-menu a.active { background: var(--secondary); color: white; }
        .sidebar .user-profile { padding: 16px 20px; border-top: 1px solid rgba(255,255,255,0.1); margin-top: auto; }
        .sidebar .user-profile a { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .sidebar .user-profile .avatar { width: 40px; height: 40px; background: var(--secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; }
        .sidebar .user-profile .info h4 { font-size: 14px; font-weight: 600; color: white; }
        .sidebar .user-profile .info p { font-size: 12px; color: rgba(255,255,255,0.6); }
        .sidebar .logout-btn { display: flex; align-items: center; justify-content: center; gap: 8px; background: rgba(239,68,68,0.2); color: #FCA5A5; padding: 10px; border-radius: 8px; text-decoration: none; margin: 12px; }
        .sidebar .logout-btn:hover { background: var(--danger); color: white; }
        
        .main-content { flex: 1; margin-left: 280px; padding: 24px 32px; width: calc(100% - 280px); }
        .container { max-width: 1600px; width: 100%; margin: 0 auto; }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; animation: fadeInLeft 0.5s ease-out; }
        .page-header-left { display: flex; align-items: center; gap: 15px; }
        .page-header-left i { font-size: 32px; color: var(--secondary); animation: pulse 2s infinite; }
        .page-header-left h1 { font-size: 32px; font-weight: 800; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .back-btn { background: var(--secondary); color: white; padding: 10px 24px; border-radius: 40px; text-decoration: none; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all 0.3s; }
        .back-btn:hover { background: var(--primary); transform: translateY(-3px); }
        
        .card-section { background: white; border-radius: 24px; padding: 28px; margin-bottom: 32px; border: 1px solid var(--gray-200); box-shadow: var(--shadow-md); transition: all 0.3s; animation: fadeInUp 0.6s ease-out; animation-fill-mode: both; }
        .card-section:nth-child(1) { animation-delay: 0.1s; }
        .card-section:nth-child(2) { animation-delay: 0.2s; }
        .card-section:hover { transform: translateY(-5px); box-shadow: var(--shadow-xl); }
        
        .section-title { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid var(--gray-200); }
        .section-title h2 { font-size: 22px; font-weight: 700; color: var(--gray-800); display: flex; align-items: center; gap: 10px; }
        .badge-count { background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%); color: white; font-size: 13px; font-weight: 600; padding: 4px 12px; border-radius: 30px; }
        
        .filter-section { background: linear-gradient(135deg, var(--gray-50) 0%, white 100%); border-radius: 20px; padding: 24px; margin-bottom: 24px; border: 1px solid var(--gray-200); }
        .filter-form { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
        .filter-group { flex: 1 1 180px; min-width: 150px; }
        .filter-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 12px; color: var(--gray-600); text-transform: uppercase; }
        .filter-group input, .filter-group select { width: 100%; padding: 10px 14px; border: 1px solid var(--gray-300); border-radius: 12px; font-size: 14px; }
        .btn-filter { background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%); color: white; padding: 10px 14px; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; }
        .btn-reset { background: var(--gray-100); color: var(--gray-600); border: 1px solid var(--gray-300); padding: 10px 14px; border-radius: 12px; text-decoration: none; display: inline-block; text-align: center; }
        .export-section { margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--gray-200); display: flex; gap: 15px; justify-content: flex-end; }
        .btn-excel { background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; border: none; padding: 10px 24px; border-radius: 40px; font-weight: 600; cursor: pointer; }
        .btn-print { background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); color: white; border: none; padding: 10px 24px; border-radius: 40px; font-weight: 600; cursor: pointer; }
        
        .table-container { background: white; border-radius: 20px; overflow-x: auto; border: 1px solid var(--gray-200); }
        table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 1100px; }
        th { background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%); padding: 18px 16px; text-align: left; font-weight: 700; font-size: 14px; border-bottom: 2px solid var(--gray-200); }
        td { padding: 16px; border-bottom: 1px solid var(--gray-100); font-size: 14px; vertical-align: middle; }
        tr:hover td { background: linear-gradient(90deg, rgba(101,148,177,0.05) 0%, rgba(101,148,177,0.1) 100%); }
        
        .status-badge { display: inline-block; padding: 6px 14px; border-radius: 30px; font-size: 12px; font-weight: 700; }
        .status-menunggu { background: #FEF3C7; color: #D97706; }
        .status-diproses { background: #DBEAFE; color: #2563EB; }
        .status-selesai { background: #D1FAE5; color: #059669; }
        .status-ditolak { background: #FEE2E2; color: #DC2626; }
        
        .action-form { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .status-select { padding: 6px 10px; border: 1px solid var(--gray-300); border-radius: 8px; font-size: 12px; cursor: pointer; }
        .btn-delete, .btn-download, .btn-note, .btn-success, .btn-create { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 500; text-decoration: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.3s; }
        .btn-delete { background: #FEE2E2; color: #DC2626; }
        .btn-download { background: #D1FAE5; color: #059669; }
        .btn-note { background: #E5E7EB; color: #4B5563; }
        .btn-success { background: #D1FAE5; color: #059669; }
        .btn-create { background: linear-gradient(135deg, #8B5CF6, #6D28D9); color: white; }
        .btn-delete:hover, .btn-download:hover, .btn-note:hover, .btn-success:hover, .btn-create:hover { transform: translateY(-2px); }
        
        .keperluan-cell { max-width: 320px; white-space: normal; word-wrap: break-word; }
        .catatan-preview { max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer; }
        
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; flex-wrap: wrap; }
        .page-link { background: white; color: var(--gray-600); text-decoration: none; padding: 8px 14px; border-radius: 10px; border: 1px solid var(--gray-200); }
        .page-link:hover { background: var(--secondary); color: white; }
        .page-link.active { background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%); color: white; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: var(--gray-500); }
        .empty-state i { font-size: 64px; margin-bottom: 16px; opacity: 0.5; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(8px); justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background: white; border-radius: 28px; padding: 32px; max-width: 700px; width: 90%; max-height: 90vh; overflow-y: auto; }
        .modal-content h3 { font-size: 22px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
        .modal-content .form-group { margin-bottom: 24px; }
        .modal-content label { display: block; margin-bottom: 10px; font-weight: 600; font-size: 14px; }
        .modal-content input, .modal-content textarea, .modal-content select { width: 100%; padding: 12px 14px; border: 1px solid var(--gray-300); border-radius: 12px; font-size: 14px; }
        .modal-content textarea { resize: vertical; font-family: monospace; }
        .modal-buttons { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
        .form-row { display: flex; gap: 20px; flex-wrap: wrap; }
        .form-row .form-group { flex: 1; }
        
        .footer { background: white; border-top: 1px solid var(--gray-200); padding: 24px; margin-top: 40px; text-align: center; border-radius: 20px; }
        
        .menu-toggle { display: none; position: fixed; top: 16px; left: 16px; z-index: 1001; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); border: none; color: white; width: 48px; height: 48px; border-radius: 12px; font-size: 22px; cursor: pointer; }
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); z-index: 99; }
        
        @media (max-width: 768px) {
            .menu-toggle { display: flex; align-items: center; justify-content: center; }
            .sidebar { transform: translateX(-100%); z-index: 200; }
            .sidebar.active { transform: translateX(0); }
            .sidebar-overlay.active { display: block; }
            .main-content { margin-left: 0; width: 100%; padding: 80px 16px 20px 16px; }
            .filter-form { flex-direction: column; }
            .filter-group { width: 100%; }
            .page-header { flex-direction: column; text-align: center; }
            .export-section { justify-content: flex-start; flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <button class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>

    <div class="sidebar" id="sidebar">
        <div class="logo">
            <div class="logo-icon"><i class="fas fa-hands-helping"></i></div>
            <div class="logo-text"><h2>e-RT Digital</h2><p>Panel Admin</p></div>
        </div>
        <div class="nav-menu">
            <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
            <a href="pengaduan.php"><i class="fas fa-comment-medical"></i> Pengaduan</a>
            <a href="surat.php" class="active"><i class="fas fa-envelope-open-text"></i> Layanan Surat</a>
            <a href="iuran.php"><i class="fas fa-money-bill-wave"></i> Iuran</a>
            <a href="pengumuman.php"><i class="fas fa-bullhorn"></i> Pengumuman</a>
            <a href="kk.php"><i class="fas fa-address-card"></i> Data KK</a>            
            <a href="pengaturan.php"><i class="fas fa-cog"></i> Pengaturan</a>
        </div>
        <div class="user-profile">
            <a href="profil.php">
                <div class="avatar"><?php echo strtoupper(substr($user['nama'], 0, 1)); ?></div>
                <div class="info"><h4><?php echo htmlspecialchars($user['nama']); ?></h4><p><?php echo htmlspecialchars($user['email']); ?></p></div>
            </a>
        </div>
        <a href="../auth/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar</a>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="page-header">
                <div class="page-header-left"><i class="fas fa-envelope-open-text"></i><h1>Kelola Pengajuan Surat</h1></div>
                <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
            </div>

            <?php if (isset($success_upload)): ?>
                <div style="background:#D1FAE5; color:#059669; padding:12px 20px; border-radius:10px; margin-bottom:20px;"><i class="fas fa-check-circle"></i> <?php echo $success_upload; ?></div>
            <?php endif; ?>
            <?php if (isset($error_upload)): ?>
                <div style="background:#FEE2E2; color:#DC2626; padding:12px 20px; border-radius:10px; margin-bottom:20px;"><i class="fas fa-exclamation-circle"></i> <?php echo $error_upload; ?></div>
            <?php endif; ?>

            <!-- SURAT AKTIF -->
            <div class="card-section">
                <div class="section-title">
                    <h2><i class="fas fa-spinner fa-pulse"></i> Surat Dalam Proses</h2>
                    <span class="badge-count"><?php echo $total_aktif; ?> Antrean</span>
                </div>

                <div class="filter-section">
                    <form method="GET" class="filter-form" id="filterForm">
                        <input type="hidden" name="page_aktif" value="1">
                        <div class="filter-group"><label>Cari</label><input type="text" name="search" placeholder="Warga / Jenis / Keperluan" value="<?php echo htmlspecialchars($search); ?>"></div>
                        <div class="filter-group"><label>Dari Tanggal</label><input type="date" name="start_date" value="<?php echo $start_date; ?>"></div>
                        <div class="filter-group"><label>Sampai Tanggal</label><input type="date" name="end_date" value="<?php echo $end_date; ?>"></div>
                        <div class="filter-group"><label>Status</label>
                            <select name="status">
                                <option value="">Semua Status</option>
                                <option value="menunggu" <?php if ($filter_status == 'menunggu') echo 'selected'; ?>>Menunggu</option>
                                <option value="diproses" <?php if ($filter_status == 'diproses') echo 'selected'; ?>>Diproses</option>
                                <option value="selesai" <?php if ($filter_status == 'selesai') echo 'selected'; ?>>Selesai</option>
                                <option value="ditolak" <?php if ($filter_status == 'ditolak') echo 'selected'; ?>>Ditolak</option>
                            </select>
                        </div>
                        <div class="filter-group"><button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Terapkan</button></div>
                        <div class="filter-group"><a href="surat.php" class="btn-reset"><i class="fas fa-redo"></i> Reset</a></div>
                    </form>
                    <div class="export-section">
                        <button type="button" class="btn-excel" onclick="exportToExcel()"><i class="fas fa-file-excel"></i> Ekspor ke Excel</button>
                        <button type="button" class="btn-print" onclick="printReport()"><i class="fas fa-print"></i> Cetak Laporan</button>
                    </div>
                </div>

                <div class="table-container">
                    <?php if (mysqli_num_rows($result_aktif) > 0): ?>
                        <table>
                            <thead>
                                <tr><th>No</th><th>Warga</th><th>Jenis Surat</th><th>Keperluan</th><th>Tanggal</th><th>Status</th><th>File</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php $no_aktif = $offset_aktif + 1; while ($row = mysqli_fetch_assoc($result_aktif)): ?>
                                <tr>
                                    <td><?php echo $no_aktif++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nama']); ?></strong><br><small>ID: <?php echo $row['id']; ?></small></td>
                                    <td><?php echo htmlspecialchars($row['jenis_surat']); ?></td>
                                    <td class="keperluan-cell"><?php echo htmlspecialchars(substr($row['keperluan'], 0, 80)); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal_pengajuan'])); ?></td>
                                    <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    <td><?php if (!empty($row['file_pendukung'])): ?><a href="../uploads/surat/<?php echo $row['file_pendukung']; ?>" target="_blank" class="btn-download"><i class="fas fa-download"></i> Unduh</a><?php else: ?>-<?php endif; ?></td>
                                    <td>
                                        <div class="action-form">
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <select name="status" class="status-select" onchange="this.form.submit()">
                                                    <option value="menunggu" <?php if ($row['status'] == 'menunggu') echo 'selected'; ?>>Menunggu</option>
                                                    <option value="diproses" <?php if ($row['status'] == 'diproses') echo 'selected'; ?>>Diproses</option>
                                                    <option value="selesai" <?php if ($row['status'] == 'selesai') echo 'selected'; ?>>Selesai</option>
                                                    <option value="ditolak" <?php if ($row['status'] == 'ditolak') echo 'selected'; ?>>Ditolak</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                            <button class="btn-success" onclick="openUploadModal(<?php echo $row['id']; ?>)"><i class="fas fa-upload"></i> Upload</button>
                                            <button class="btn-create" onclick="openBuatSuratModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama']); ?>')"><i class="fas fa-file-alt"></i> Buat Surat</button>
                                            <button class="btn-note" onclick="openCatatanModal(<?php echo $row['id']; ?>)"><i class="fas fa-sticky-note"></i> Catatan</button>
                                            <a href="?hapus=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')"><i class="fas fa-trash"></i> Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-check-circle"></i><p>Tidak ada surat dalam proses.</p></div>
                    <?php endif; ?>
                </div>

                <?php if ($total_pages_aktif > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages_aktif; $i++): ?>
                        <a href="?page_aktif=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>&status=<?php echo urlencode($filter_status); ?>" class="page-link <?php if ($i == $page_aktif) echo 'active'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- RIWAYAT SURAT -->
            <div class="card-section">
                <div class="section-title">
                    <h2><i class="fas fa-history"></i> Riwayat Surat</h2>
                    <span class="badge-count"><?php echo $total_riwayat; ?> Arsip</span>
                </div>

                <div class="table-container">
                    <?php if (mysqli_num_rows($result_riwayat) > 0): ?>
                        <table>
                            <thead>
                                <tr><th>No</th><th>Warga</th><th>Jenis Surat</th><th>Keperluan</th><th>Tanggal</th><th>Status</th><th>No. Surat</th><th>File</th><th>Catatan</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php $no_riwayat = $offset_riwayat + 1; while ($row = mysqli_fetch_assoc($result_riwayat)): ?>
                                <tr>
                                    <td><?php echo $no_riwayat++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['nama']); ?></strong><br><small>ID: <?php echo $row['id']; ?></small></td>
                                    <td><?php echo htmlspecialchars($row['jenis_surat']); ?></td>
                                    <td class="keperluan-cell"><?php echo htmlspecialchars(substr($row['keperluan'], 0, 80)); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal_pengajuan'])); ?></td>
                                    <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    <td><?php echo htmlspecialchars($row['nomor_surat'] ?? '-'); ?></td>
                                    <td><?php if (!empty($row['file_hasil'])): ?><a href="<?php echo $row['file_hasil']; ?>" target="_blank" class="btn-download"><i class="fas fa-download"></i> Lihat</a><?php else: ?>-<?php endif; ?></td>
                                    <td class="catatan-preview" title="<?php echo htmlspecialchars($row['catatan_admin'] ?? ''); ?>"><?php echo htmlspecialchars(substr($row['catatan_admin'] ?? '', 0, 40)); ?></td>
                                    <td><a href="?hapus=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Yakin hapus?')"><i class="fas fa-trash"></i> Hapus</a></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-archive"></i><p>Belum ada riwayat surat.</p></div>
                    <?php endif; ?>
                </div>

                <?php if ($total_pages_riwayat > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages_riwayat; $i++): ?>
                        <a href="?page_riwayat=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>&status=<?php echo urlencode($filter_status); ?>" class="page-link <?php if ($i == $page_riwayat) echo 'active'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <footer class="footer">
            <div>&copy; <?php echo $current_year; ?> e-RT Digital - Sistem Informasi RT 05 Sukamaju</div>
            <div style="font-size:12px;">Surat yang sudah selesai akan diantar ke rumah warga</div>
        </footer>
    </div>

    <!-- Modal Upload Hasil -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-file-pdf"></i> Upload Hasil Surat</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" id="upload_id">
                <div class="form-group"><label>Nomor Surat</label><input type="text" name="nomor_surat" id="nomor_surat" placeholder="Contoh: 470/RT05/III/2025" required></div>
                <div class="form-group"><label>File Hasil (PDF/DOC/DOCX/HTML)</label><input type="file" name="file_hasil" accept=".pdf,.doc,.docx,.html" required></div>
                <div class="form-group"><label>Catatan Admin</label><textarea name="catatan" id="upload_catatan" rows="3"></textarea></div>
                <div class="modal-buttons"><button type="button" class="btn-reset" onclick="closeUploadModal()">Batal</button><button type="submit" name="upload_hasil" class="btn-filter">Upload & Selesai</button></div>
            </form>
        </div>
    </div>

    <!-- Modal Catatan -->
    <div id="catatanModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-sticky-note"></i> Tambah Catatan</h3>
            <form method="POST">
                <input type="hidden" name="id" id="catatan_id">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="status" id="catatan_status" value="diproses">
                <div class="form-group"><label>Catatan</label><textarea name="catatan" id="catatan_text" rows="4"></textarea></div>
                <div class="modal-buttons"><button type="button" class="btn-reset" onclick="closeCatatanModal()">Batal</button><button type="submit" class="btn-filter">Simpan</button></div>
            </form>
        </div>
    </div>

    <!-- Modal Buat Surat Langsung -->
    <div id="buatSuratModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-file-alt"></i> Buat Surat Langsung</h3>
            <form method="POST" id="buatSuratForm">
                <input type="hidden" name="id" id="buat_id">
                <input type="hidden" name="buat_surat_langsung" value="1">
                
                <div class="form-row">
                    <div class="form-group"><label>Nama Warga</label><input type="text" id="buat_nama_warga" class="form-control" readonly style="background:#f5f5f5;"></div>
                    <div class="form-group"><label>Nomor Surat</label><input type="text" name="nomor_surat" id="buat_nomor_surat" placeholder="470/RT05/IV/2025" required></div>
                </div>

                <div class="form-group">
                    <label>Isi Surat</label>
                    <div style="border:1px solid var(--gray-300); border-radius:12px; overflow:hidden;">
                        <div style="background:var(--gray-100); padding:8px 12px; border-bottom:1px solid var(--gray-300); display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="button" onclick="insertPlaceholder('nama_warga')" style="padding:4px 8px; background:#E5E7EB; border:none; border-radius:4px;">{nama_warga}</button>
                            <button type="button" onclick="insertPlaceholder('tanggal')" style="padding:4px 8px; background:#E5E7EB; border:none; border-radius:4px;">{tanggal}</button>
                            <button type="button" onclick="insertPlaceholder('keperluan')" style="padding:4px 8px; background:#E5E7EB; border:none; border-radius:4px;">{keperluan}</button>
                            <button type="button" onclick="insertPlaceholder('alamat')" style="padding:4px 8px; background:#E5E7EB; border:none; border-radius:4px;">{alamat}</button>
                        </div>
                        <textarea name="isi_surat" id="isi_surat" class="form-control" rows="12" style="font-family:monospace; resize:vertical;" required></textarea>
                    </div>
                    <small>Klik tombol placeholder untuk memasukkan data otomatis.</small>
                </div>

                <div class="form-group"><label>Catatan Admin</label><textarea name="catatan" id="buat_catatan" rows="2"></textarea></div>

                <div class="modal-buttons">
                    <button type="button" class="btn-reset" onclick="closeBuatSuratModal()">Batal</button>
                    <button type="submit" class="btn-filter" style="background:linear-gradient(135deg, #8B5CF6, #6D28D9);"><i class="fas fa-save"></i> Buat & Kirim Surat</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function openSidebar() { sidebar.classList.add('active'); sidebarOverlay.classList.add('active'); document.body.style.overflow = 'hidden'; }
        function closeSidebar() { sidebar.classList.remove('active'); sidebarOverlay.classList.remove('active'); document.body.style.overflow = ''; }
        if (menuToggle) menuToggle.addEventListener('click', openSidebar);
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
        window.addEventListener('resize', function() { if (window.innerWidth > 768) closeSidebar(); });

        function openUploadModal(id) {
            document.getElementById('upload_id').value = id;
            document.getElementById('uploadModal').style.display = 'flex';
        }
        function closeUploadModal() { document.getElementById('uploadModal').style.display = 'none'; }

        function openCatatanModal(id) {
            document.getElementById('catatan_id').value = id;
            document.getElementById('catatanModal').style.display = 'flex';
        }
        function closeCatatanModal() { document.getElementById('catatanModal').style.display = 'none'; }

        function openBuatSuratModal(id, nama) {
            document.getElementById('buat_id').value = id;
            document.getElementById('buat_nama_warga').value = nama;
            
            const now = new Date();
            const monthNames = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
            document.getElementById('buat_nomor_surat').value = `470/RT05/${monthNames[now.getMonth()]}/${now.getFullYear()}`;
            
            const defaultTemplate = `Yang bertanda tangan di bawah ini, Ketua RT 05 RW 03 Kelurahan Sukamaju, Kecamatan Sukamaju, menerangkan bahwa:

Nama: {nama_warga}
Alamat: {alamat}

Bahwa yang bersangkutan adalah benar warga RT 05 yang mengurus {keperluan}.

Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.`;
            
            document.getElementById('isi_surat').value = defaultTemplate;
            document.getElementById('buat_catatan').value = '';
            document.getElementById('buatSuratModal').style.display = 'flex';
        }

        function closeBuatSuratModal() { document.getElementById('buatSuratModal').style.display = 'none'; }

        function insertPlaceholder(placeholder) {
            const textarea = document.getElementById('isi_surat');
            const start = textarea.selectionStart;
            textarea.value = textarea.value.substring(0, start) + '{' + placeholder + '}' + textarea.value.substring(start);
            textarea.focus();
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('uploadModal')) closeUploadModal();
            if (event.target == document.getElementById('catatanModal')) closeCatatanModal();
            if (event.target == document.getElementById('buatSuratModal')) closeBuatSuratModal();
        }

        function exportToExcel() {
            const form = document.getElementById('filterForm');
            const params = new URLSearchParams();
            params.append('export_excel', '1');
            for (let [key, value] of new FormData(form).entries()) if (value) params.append(key, value);
            window.location.href = '?' + params.toString();
        }

        function printReport() {
            const form = document.getElementById('filterForm');
            const params = new URLSearchParams();
            params.append('print_report', '1');
            for (let [key, value] of new FormData(form).entries()) if (value) params.append(key, value);
            window.open('?' + params.toString(), '_blank', 'width=1000,height=800');
        }
    </script>
</body>
</html>
<?php
if (isset($result_aktif) && is_object($result_aktif)) mysqli_free_result($result_aktif);
if (isset($result_riwayat) && is_object($result_riwayat)) mysqli_free_result($result_riwayat);
mysqli_close($conn);
?>