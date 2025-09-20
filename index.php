<?php

function loadData() {
    $file = "data.json";
    if (!file_exists($file)) {
        file_put_contents($file, json_encode(["jadwal"=>[], "tugas"=>[]]));
    }
    return json_decode(file_get_contents($file), true);
}

function saveData($data) {
    file_put_contents("data.json", json_encode($data, JSON_PRETTY_PRINT));
}

function hitungTotalSKS($jadwal) {
    $total = 0;
    foreach ($jadwal as $j) {
        $total += isset($j['sks']) ? (int)$j['sks'] : 0;
    }
    return $total;
}

function tugasMendekatiDeadline($tugas) {
    $alerts = [];
    $today = new DateTime();
    foreach ($tugas as $t) {
        if ($t['status'] == "Belum") {
            $deadline = new DateTime($t['deadline']);
            $diff = $today->diff($deadline)->days;
            if ($deadline >= $today && $diff <= 2) {
                $alerts[] = $t;
            }
        }
    }
    return $alerts;
}

// =======================
// Proses input form
// =======================
$data = loadData();

if (isset($_POST['add_jadwal'])) {
    $data['jadwal'][] = [
        "matkul" => $_POST['matkul'],
        "hari" => $_POST['hari'],
        "jam" => $_POST['jam'],
        "ruangan" => $_POST['ruangan'],
        "dosen" => $_POST['dosen'],
        "sks" => (int)$_POST['sks']
    ];
    saveData($data);
    header("Location: index.php");
    exit;
}

if (isset($_POST['add_tugas'])) {
    $data['tugas'][] = [
        "matkul" => $_POST['matkul'],
        "deskripsi" => $_POST['deskripsi'],
        "deadline" => $_POST['deadline'],
        "status" => "Belum"
    ];
    saveData($data);
    header("Location: index.php");
    exit;
}

if (isset($_GET['selesai'])) {
    $id = $_GET['selesai'];
    if (isset($data['tugas'][$id])) {
        $data['tugas'][$id]['status'] = "Selesai";
        saveData($data);
    }
    header("Location: index.php");
    exit;
}

// =======================
// Tampilan Dashboard
// =======================
$hari_ini = date("l"); 
$hariMap = [
    "Monday" => "Senin", "Tuesday" => "Selasa", "Wednesday" => "Rabu",
    "Thursday" => "Kamis", "Friday" => "Jumat", "Saturday" => "Sabtu", "Sunday" => "Minggu"
];
$hari_id = $hariMap[$hari_ini];

$jadwal_hari_ini = array_filter($data['jadwal'], function($j) use ($hari_id) {
    return $j['hari'] == $hari_id;
});
$tugas_belum = array_filter($data['tugas'], fn($t) => $t['status'] == "Belum");
$alerts = tugasMendekatiDeadline($data['tugas']);
$total_sks = hitungTotalSKS($data['jadwal']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Agenda Kuliah</title>
    <style>
        body {
            font-family: Arial, sans-serif; 
            margin:20px;
            background: #f0f3f0;
            color: #2d3e2d;
        }
        h1, h2, h3 {
            color: #3e5641;
        }
        .card {
            background: #ffffff;
            border: 1px solid #cdd5cd;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 2px 2px 6px rgba(0,0,0,0.05);
        }
        table { 
            border-collapse: collapse; 
            width:100%; 
            margin-top:10px;
        }
        table, th, td { 
            border:1px solid #a8b8a8; 
            padding:8px; 
        }
        th {
            background: #d8e0d8;
            color: #2d3e2d;
        }
        tr:nth-child(even) { background: #f6f9f6; }
        button, input[type=submit] {
            background: #88a788;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover, input[type=submit]:hover {
            background: #6f8c6f;
        }
        input, select {
            margin: 5px 0;
            padding: 6px;
            border: 1px solid #a8b8a8;
            border-radius: 5px;
            width: 100%;
        }
        .alert {
            background: #dbe6db;
            border-left: 6px solid #88a788;
            padding:10px;
            margin-bottom:15px;
        }
        a {
            color: #3e5641;
            text-decoration: none;
            font-weight: bold;
        }
        a:hover {
            text-decoration: underline;
            color: #6f8c6f;
        }
    </style>
</head>
<body>
    <h1>📘 Agenda Kuliah Mahasiswa</h1>

    <div class="card">
        <h2>Dashboard</h2>
        <p>Hari ini: <b><?= $hari_id ?></b></p>
        <p>Total SKS: <b><?= $total_sks ?></b></p>

        <?php if (!empty($alerts)): ?>
            <div class="alert">
                <b>⚠ Tugas mendekati deadline:</b>
                <ul>
                <?php foreach ($alerts as $a): ?>
                    <li><?= $a['matkul']." - ".$a['deskripsi']." (Deadline: ".$a['deadline'].")" ?></li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>📅 Jadwal Hari Ini</h3>
        <table>
            <tr><th>Mata Kuliah</th><th>Jam</th><th>Ruangan</th><th>Dosen</th><th>SKS</th></tr>
            <?php foreach ($jadwal_hari_ini as $j): ?>
            <tr>
                <td><?= $j['matkul'] ?></td>
                <td><?= $j['jam'] ?></td>
                <td><?= $j['ruangan'] ?></td>
                <td><?= $j['dosen'] ?></td>
                <td><?= $j['sks'] ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card">
        <h3>📝 Tugas Belum Selesai</h3>
        <table>
            <tr><th>Mata Kuliah</th><th>Deskripsi</th><th>Deadline</th><th>Status</th><th>Aksi</th></tr>
            <?php foreach ($tugas_belum as $id => $t): ?>
            <tr>
                <td><?= $t['matkul'] ?></td>
                <td><?= $t['deskripsi'] ?></td>
                <td><?= $t['deadline'] ?></td>
                <td><?= $t['status'] ?></td>
                <td><a href="?selesai=<?= $id ?>">✔ Selesai</a></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="card">
        <h2>➕ Tambah Jadwal Kuliah</h2>
        <form method="post">
            Mata Kuliah: <input type="text" name="matkul" required><br>
            Hari: 
            <select name="hari">
                <option>Senin</option><option>Selasa</option><option>Rabu</option>
                <option>Kamis</option><option>Jumat</option><option>Sabtu</option><option>Minggu</option>
            </select><br>
            Jam: <input type="text" name="jam" required><br>
            Ruangan: <input type="text" name="ruangan" required><br>
            Dosen: <input type="text" name="dosen" required><br>
            SKS: <input type="number" name="sks" min="1" max="6" required><br>
            <input type="submit" name="add_jadwal" value="Simpan">
        </form>
    </div>

    <div class="card">
        <h2>➕ Tambah Tugas</h2>
        <form method="post">
            Mata Kuliah: <input type="text" name="matkul" required><br>
            Deskripsi: <input type="text" name="deskripsi" required><br>
            Deadline: <input type="date" name="deadline" required><br>
            <input type="submit" name="add_tugas" value="Simpan">
        </form>
    </div>
</body>
</html>
