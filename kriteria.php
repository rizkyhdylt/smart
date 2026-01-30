<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include  "./config/koneksi.php"; // koneksi ke database
$conn = $koneksi; 

// Pastikan session dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    // Jika belum login, arahkan paksa ke halaman login
    header("Location: login.php");
    exit();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $nama = mysqli_real_escape_string($koneksi, $_POST['nama_kriteria']);
            $bobot = mysqli_real_escape_string($koneksi, $_POST['bobot']);
            $tipe = mysqli_real_escape_string($koneksi, $_POST['tipe']);
            
            $query = "INSERT INTO kriteria (nama_kriteria, bobot, tipe) VALUES ('$nama', '$bobot', '$tipe')";
            
            if (mysqli_query($koneksi, $query)) {
                echo json_encode(['success' => true, 'message' => 'Kriteria berhasil ditambahkan']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menambah kriteria: ' . mysqli_error($koneksi)]);
            }
            exit;
            
        case 'edit':
            $id = mysqli_real_escape_string($koneksi, $_POST['id']);
            $nama = mysqli_real_escape_string($koneksi, $_POST['nama_kriteria']);
            $bobot = mysqli_real_escape_string($koneksi, $_POST['bobot']);
            $tipe = mysqli_real_escape_string($koneksi, $_POST['tipe']);
            
            $query = "UPDATE kriteria SET nama_kriteria='$nama', bobot='$bobot', tipe='$tipe' WHERE id_kriteria='$id'";
            
            if (mysqli_query($koneksi, $query)) {
                echo json_encode(['success' => true, 'message' => 'Kriteria berhasil diperbarui']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal memperbarui kriteria: ' . mysqli_error($koneksi)]);
            }
            exit;
            
        case 'delete':
            $id = mysqli_real_escape_string($koneksi, $_POST['id']);
            $query = "DELETE FROM kriteria WHERE id_kriteria='$id'";
            
            if (mysqli_query($koneksi, $query)) {
                echo json_encode(['success' => true, 'message' => 'Kriteria berhasil dihapus']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menghapus kriteria: ' . mysqli_error($koneksi)]);
            }
            exit;
            
        case 'get':
            $id = mysqli_real_escape_string($koneksi, $_POST['id']);
            $query = "SELECT * FROM kriteria WHERE id_kriteria='$id'";
            $result = mysqli_query($koneksi, $query);
            
            if ($row = mysqli_fetch_assoc($result)) {
                echo json_encode(['success' => true, 'data' => $row]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
            }
            exit;
    }
}

// Ambil data kriteria dari database
$query_kriteria = "SELECT * FROM kriteria ORDER BY id_kriteria";
$result_kriteria = mysqli_query($koneksi, $query_kriteria);

if (!$result_kriteria) {
    die("Error query: " . mysqli_error($koneksi));
}
?>

<!-- CSS khusus untuk halaman kriteria -->
<style>
    .kriteria-container {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        margin: 20px;
    }

    .kriteria-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid #f0f0f0;
    }

    .kriteria-title {
        font-size: 2rem;
        color: #333;
        margin: 0;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .btn-warning {
        background: #f59e0b;
        color: white;
    }

    .btn-danger {
        background: #ef4444;
        color: white;
    }

    .btn-sm {
        padding: 5px 10px;
        font-size: 0.8rem;
    }

    .kriteria-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    .kriteria-table th,
    .kriteria-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    .kriteria-table th {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        font-weight: 600;
    }

    .kriteria-table tbody tr:hover {
        background: #f8f9fa;
    }

    .badge {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .badge-benefit {
        background: #d1fae5;
        color: #065f46;
    }

    .badge-cost {
        background: #fee2e2;
        color: #991b1b;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
    }

    .modal.show {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: white;
        padding: 30px;
        border-radius: 15px;
        width: 90%;
        max-width: 500px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #ddd;
    }

    .modal-title {
        font-size: 1.3rem;
        font-weight: 600;
        margin: 0;
    }

    .close-btn {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #666;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
        color: #333;
    }

    .form-control {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 1rem;
        box-sizing: border-box;
    }

    .form-control:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
    }

    .form-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 20px;
    }
</style>

<!-- Konten halaman kriteria -->
<div class="kriteria-container">
    <div class="kriteria-header">
        <h1 class="kriteria-title">
            <i class="fas fa-list-ul"></i>
            Data Kriteria Penilaian
        </h1>
        <button class="btn btn-primary" onclick="openModal('addModal')">
            <i class="fas fa-plus"></i>
            Tambah Kriteria
        </button>
    </div>

    <div class="table-responsive">
        <table class="kriteria-table">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Kode</th>
                    <th style="width: 30%;">Nama Kriteria</th>
                    <th style="width: 15%;">Bobot (%)</th>
                    <th style="width: 15%;">Tipe</th>
                    <th style="width: 20%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                while ($row = mysqli_fetch_assoc($result_kriteria)): 
                ?>
                <tr>
                   <td><?= $no ?></td>                     
                    <td><strong>C<?= $no ?></strong></td> 
                    
                    <td><?= htmlspecialchars($row['nama_kriteria']) ?></td>
                    <td><?= $row['bobot'] ?>%</td>
                    <td>
                        <span class="badge badge-<?= $row['tipe'] ?>">
                            <?= ucfirst($row['tipe']) ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-warning btn-sm" onclick="editKriteria(<?= $row['id_kriteria'] ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="deleteKriteria(<?= $row['id_kriteria'] ?>)">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </td>
                    <?php $no++; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Tambah Kriteria Baru</h3>
            <button class="close-btn" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form id="addForm">
            <div class="form-group">
                <label class="form-label">Nama Kriteria</label>
                <input type="text" name="nama_kriteria" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Bobot (%)</label>
                <input type="number" name="bobot" class="form-control" min="0" max="100" step="0.01" required>
            </div>
            <div class="form-group">
                <label class="form-label">Tipe Kriteria</label>
                <select name="tipe" class="form-control" required>
                    <option value="">Pilih Tipe</option>
                    <option value="benefit">Benefit (Semakin tinggi semakin baik)</option>
                    <option value="cost">Cost (Semakin rendah semakin baik)</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn" style="background: #ccc;" onclick="closeModal('addModal')">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Edit Kriteria</h3>
            <button class="close-btn" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form id="editForm">
            <input type="hidden" id="editId" name="id">
            <div class="form-group">
                <label class="form-label">Nama Kriteria</label>
                <input type="text" id="editNama" name="nama_kriteria" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Bobot (%)</label>
                <input type="number" id="editBobot" name="bobot" class="form-control" min="0" max="100" step="0.01" required>
            </div>
            <div class="form-group">
                <label class="form-label">Tipe Kriteria</label>
                <select id="editTipe" name="tipe" class="form-control" required>
                    <option value="">Pilih Tipe</option>
                    <option value="benefit">Benefit (Semakin tinggi semakin baik)</option>
                    <option value="cost">Cost (Semakin rendah semakin baik)</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn" style="background: #ccc;" onclick="closeModal('editModal')">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Modal functions
    function openModal(modalId) {
        document.getElementById(modalId).classList.add('show');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('show');
    }

    // AJAX function
    function sendAjax(data, callback) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'kriteria.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        callback(response);
                    } catch (e) {
                        console.error('Error parsing JSON:', e);
                        console.log('Raw response:', xhr.responseText);
                        callback({success: false, message: 'Server error'});
                    }
                } else {
                    callback({success: false, message: 'HTTP Error: ' + xhr.status});
                }
            }
        };
        
        // Convert object to URL encoded string
        const params = Object.keys(data)
            .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(data[key]))
            .join('&');
            
        xhr.send(params);
    }

    // Add form handler
    document.getElementById('addForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            action: 'add',
            nama_kriteria: this.nama_kriteria.value,
            bobot: this.bobot.value,
            tipe: this.tipe.value
        };
        
        sendAjax(formData, function(response) {
            if (response.success) {
                alert(response.message);
                closeModal('addModal');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        });
    });

    // Edit kriteria function
    function editKriteria(id) {     
        sendAjax({action: 'get', id: id}, function(response) {
            if (response.success) {
                const data = response.data;
                document.getElementById('editId').value = data.id_kriteria;
                document.getElementById('editNama').value = data.nama_kriteria;
                document.getElementById('editBobot').value = data.bobot;
                document.getElementById('editTipe').value = data.tipe;
                openModal('editModal');
            } else {
                alert('Error: ' + response.message);
            }
        });
    }

    // Edit form handler
    document.getElementById('editForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            action: 'edit',
            id: this.id.value,
            nama_kriteria: this.nama_kriteria.value,
            bobot: this.bobot.value,
            tipe: this.tipe.value
        };
        
        sendAjax(formData, function(response) {
            if (response.success) {
                alert(response.message);
                closeModal('editModal');
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        });
    });

    // Delete function
    function deleteKriteria(id) {
        if (confirm('Apakah Anda yakin ingin menghapus kriteria ini?')) {
            sendAjax({action: 'delete', id: id}, function(response) {
                if (response.success) {
                    alert(response.message);
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            });
        }
    }

    // Close modal when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target.id);
        }
    });
</script>