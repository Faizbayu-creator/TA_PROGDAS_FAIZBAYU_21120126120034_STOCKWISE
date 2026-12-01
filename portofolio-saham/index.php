<?php
// =====================================================
// SISTEM MANAJEMEN PORTOFOLIO SAHAM (PHP Sederhana)
// Modul: Variabel, Array, Kondisi, Perulangan, Function,
//        OOP 1 & 2, Stack, Queue, GUI (HTML Form)
// =====================================================
session_start();

// ---------- OOP 1: Class & Object ----------
class Saham {
    public $kode;
    public $lot;
    public $hargaBeli;     // average price
    public $hargaSekarang;

    public function __construct($kode, $lot, $hargaBeli, $hargaSekarang) {
        $this->kode = $kode;
        $this->lot = $lot;
        $this->hargaBeli = $hargaBeli;
        $this->hargaSekarang = $hargaSekarang;
    }

    // Method: 1 lot = 100 lembar
    public function modal() {
        return $this->lot * 100 * $this->hargaBeli;
    }
    public function nilaiSekarang() {
        return $this->lot * 100 * $this->hargaSekarang;
    }
    public function profitLoss() {
        return $this->nilaiSekarang() - $this->modal();
    }
    public function persenReturn() {
        if ($this->modal() == 0) return 0;
        return ($this->profitLoss() / $this->modal()) * 100;
    }
    // Hitung average price jika beli lagi
    public function tambahLot($lotBaru, $hargaBaru) {
        $totalLama = $this->lot * $this->hargaBeli;
        $totalBaru = $lotBaru * $hargaBaru;
        $this->lot += $lotBaru;
        $this->hargaBeli = ($totalLama + $totalBaru) / $this->lot;
    }
}

// ---------- OOP 2: Inheritance ----------
class SahamSyariah extends Saham {
    public function label() {
        return "Syariah";
    }
}

// ---------- Stack (riwayat transaksi, LIFO) ----------
class Stack {
    private $data = [];
    public function push($item) { array_push($this->data, $item); }
    public function pop() { return array_pop($this->data); }
    public function isEmpty() { return count($this->data) == 0; }
    public function semua() { return array_reverse($this->data); } // terbaru di atas
}

// ---------- Queue (antrian order beli, FIFO) ----------
class Queue {
    private $data = [];
    public function enqueue($item) { array_push($this->data, $item); }
    public function dequeue() { return array_shift($this->data); }
    public function isEmpty() { return count($this->data) == 0; }
    public function semua() { return $this->data; }
}

// ---------- Function biasa ----------
function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
function statusWarna($nilai) {
    if ($nilai > 0) return "naik";
    elseif ($nilai < 0) return "turun";
    else return "netral";
}

// ---------- Ambil data dari session ----------
$portofolio = isset($_SESSION['porto']) ? unserialize($_SESSION['porto']) : [];
$riwayat    = isset($_SESSION['riwayat']) ? unserialize($_SESSION['riwayat']) : new Stack();
$antrian    = isset($_SESSION['antrian']) ? unserialize($_SESSION['antrian']) : new Queue();
$pesan = "";

// ---------- Unduh Riwayat (Word / PDF) ----------
// Function untuk membuat tabel riwayat dalam bentuk HTML
function tabelRiwayat($riwayat) {
    $html = "<h2>Riwayat Transaksi Portofolio Saham</h2>";
    $html .= "<p>Dicetak: " . date('d-m-Y H:i') . "</p>";
    $html .= "<table border='1' cellpadding='6' cellspacing='0' width='100%'>";
    $html .= "<tr style='background:#1e5aa8;color:#fff'><th>No</th><th>Transaksi</th></tr>";
    $no = 1;
    foreach ($riwayat->semua() as $r) {
        $html .= "<tr><td align='center'>$no</td><td>" . htmlspecialchars($r) . "</td></tr>";
        $no++;
    }
    if ($riwayat->isEmpty()) $html .= "<tr><td colspan='2' align='center'>Belum ada transaksi</td></tr>";
    return $html . "</table>";
}

if (isset($_GET['unduh'])) {
    if ($_GET['unduh'] == 'word') {
        // Header agar browser mengunduh sebagai file Word (.doc)
        header("Content-Type: application/msword");
        header("Content-Disposition: attachment; filename=riwayat-transaksi.doc");
        echo "<html><body style='font-family:Arial'>" . tabelRiwayat($riwayat) . "</body></html>";
        exit;
    }
    if ($_GET['unduh'] == 'pdf') {
        // Halaman cetak: pilih "Save as PDF" / "Simpan sebagai PDF" di jendela print
        echo "<html><head><title>riwayat-transaksi</title></head>";
        echo "<body style='font-family:Arial' onload='window.print()'>" . tabelRiwayat($riwayat) . "</body></html>";
        exit;
    }
}

// ---------- Proses Form ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aksi = $_POST['aksi'];

    if ($aksi == 'antri') {
        $kode  = strtoupper(trim($_POST['kode']));
        $lot   = (int) $_POST['lot'];
        $harga = (float) $_POST['harga'];
        $syariah = isset($_POST['syariah']);
        if ($kode == "" || $lot <= 0 || $harga <= 0) {
            $pesan = "Data tidak valid!";
        } else {
            $antrian->enqueue(['kode'=>$kode,'lot'=>$lot,'harga'=>$harga,'syariah'=>$syariah]);
            $pesan = "Order $kode masuk antrian.";
        }
    }

    if ($aksi == 'proses') {
        if ($antrian->isEmpty()) {
            $pesan = "Antrian kosong.";
        } else {
            $o = $antrian->dequeue();
            if (isset($portofolio[$o['kode']])) {
                $portofolio[$o['kode']]->tambahLot($o['lot'], $o['harga']);
            } else {
                $portofolio[$o['kode']] = $o['syariah']
                    ? new SahamSyariah($o['kode'], $o['lot'], $o['harga'], $o['harga'])
                    : new Saham($o['kode'], $o['lot'], $o['harga'], $o['harga']);
            }
            $riwayat->push(date('d-m-Y H:i') . " | BELI {$o['kode']} {$o['lot']} lot @ " . rupiah($o['harga']));
            $pesan = "Order {$o['kode']} berhasil diproses.";
        }
    }

    if ($aksi == 'update') {
        $kode = $_POST['kode'];
        if (isset($portofolio[$kode])) {
            $portofolio[$kode]->hargaSekarang = (float) $_POST['harga'];
            $riwayat->push(date('d-m-Y H:i') . " | UPDATE HARGA $kode -> " . rupiah($_POST['harga']));
        }
    }

    if ($aksi == 'jual') {
        $kode = $_POST['kode'];
        if (isset($portofolio[$kode])) {
            $s = $portofolio[$kode];
            $riwayat->push(date('d-m-Y H:i') . " | JUAL $kode {$s->lot} lot @ " . rupiah($s->hargaSekarang) . " (P/L " . rupiah($s->profitLoss()) . ")");
            unset($portofolio[$kode]);
        }
    }

    if ($aksi == 'undo') {
        if (!$riwayat->isEmpty()) {
            $riwayat->pop();
            $pesan = "Riwayat terakhir dihapus (pop stack).";
        }
    }

    if ($aksi == 'reset') {
        session_destroy();
        header("Location: index.php");
        exit;
    }

    $_SESSION['porto'] = serialize($portofolio);
    $_SESSION['riwayat'] = serialize($riwayat);
    $_SESSION['antrian'] = serialize($antrian);
}

// ---------- Hitung total (perulangan) ----------
$totalModal = 0;
$totalNilai = 0;
foreach ($portofolio as $s) {
    $totalModal += $s->modal();
    $totalNilai += $s->nilaiSekarang();
}
$totalPL = $totalNilai - $totalModal;
$totalReturn = $totalModal > 0 ? ($totalPL / $totalModal) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portofolio Saham</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: "Segoe UI", Arial, sans-serif; margin: 0; background: #eef2f7; color: #1f2937; }
    header { background: linear-gradient(135deg, #0f2a4a, #1e5aa8); color: #fff; padding: 28px 20px; }
    header h1 { margin: 0; font-size: 26px; }
    header p { margin: 6px 0 0; opacity: .8; font-size: 14px; }
    .wrap { max-width: 1050px; margin: -20px auto 30px; padding: 0 15px; }
    .kartu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 16px; }
    .kartu { background: #fff; border-radius: 10px; padding: 14px 16px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .kartu small { color: #6b7280; font-size: 12px; text-transform: uppercase; letter-spacing: .5px; }
    .kartu div { font-size: 20px; font-weight: bold; margin-top: 4px; }
    .box { background: #fff; padding: 18px 20px; margin-bottom: 16px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .box h3 { margin: 0 0 14px; color: #0f2a4a; font-size: 17px; border-left: 4px solid #1e5aa8; padding-left: 10px; }
    .form-baris { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; }
    .form-baris label { display: flex; flex-direction: column; font-size: 12px; color: #6b7280; gap: 4px; }
    .form-baris label.cek { flex-direction: row; align-items: center; color: #1f2937; font-size: 14px; padding-bottom: 8px; }
    input[type=text], input[type=number], input:not([type]) { padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
    input:focus { outline: none; border-color: #1e5aa8; }
    button { padding: 8px 14px; background: #1e5aa8; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; }
    button:hover { opacity: .9; }
    .btn-merah { background: #dc2626; }
    .btn-abu { background: #6b7280; }
    .btn-kecil { padding: 6px 10px; font-size: 13px; }
    .antrian { margin: 14px 0 10px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 14px; }
    .chip { background: #e0ecff; color: #1e5aa8; padding: 4px 10px; border-radius: 20px; font-size: 13px; }
    .tabel-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { padding: 10px 8px; text-align: right; border-bottom: 1px solid #eef0f3; white-space: nowrap; }
    th { background: #f8fafc; color: #6b7280; font-size: 12px; text-transform: uppercase; }
    td:first-child, th:first-child, td:nth-child(2), th:nth-child(2) { text-align: left; }
    tr:hover td { background: #f9fbff; }
    .badge { padding: 2px 8px; border-radius: 4px; font-size: 12px; background: #f3f4f6; }
    .badge.syariah { background: #dcfce7; color: #166534; }
    .naik { color: #16a34a; } .turun { color: #dc2626; } .netral { color: #6b7280; }
    .pesan { background: #fff7d6; border: 1px solid #f5d76e; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
    .kosong { text-align: center !important; color: #9ca3af; padding: 20px; }
    .riwayat { list-style: none; padding: 0; margin: 0 0 14px; }
    .riwayat li { padding: 8px 12px; border-left: 3px solid #1e5aa8; background: #f8fafc; margin-bottom: 6px; border-radius: 4px; font-size: 14px; font-family: Consolas, monospace; }
    .riwayat li:first-child { border-left-color: #f59e0b; background: #fffbeb; }
    footer { text-align: center; color: #9ca3af; font-size: 12px; padding-bottom: 20px; }
</style>
</head>
<body>
<header>
    <h1>📈 Sistem Manajemen Portofolio Saham</h1>
    <p>Catat pembelian saham, pantau keuntungan, dan lihat riwayat transaksi</p>
</header>

<div class="wrap">
<?php if ($pesan != ""): ?><div class="pesan"><?= $pesan ?></div><?php endif; ?>

<!-- Ringkasan portofolio -->
<div class="kartu-grid">
    <div class="kartu"><small>Total Modal</small><div><?= rupiah($totalModal) ?></div></div>
    <div class="kartu"><small>Nilai Sekarang</small><div><?= rupiah($totalNilai) ?></div></div>
    <div class="kartu"><small>Unrealized P/L</small><div class="<?= statusWarna($totalPL) ?>"><?= rupiah($totalPL) ?></div></div>
    <div class="kartu"><small>Return</small><div class="<?= statusWarna($totalReturn) ?>"><?= number_format($totalReturn, 2) ?>%</div></div>
</div>

<div class="box">
    <h3>1. Tambah Order Beli (Queue)</h3>
    <form method="post" class="form-baris">
        <input type="hidden" name="aksi" value="antri">
        <label>Kode Saham <input name="kode" placeholder="BBCA" required size="8"></label>
        <label>Jumlah Lot <input type="number" name="lot" min="1" required style="width:100px"></label>
        <label>Harga Beli <input type="number" name="harga" min="1" required style="width:130px"></label>
        <label class="cek"><input type="checkbox" name="syariah">&nbsp;Syariah</label>
        <button>+ Masukkan Antrian</button>
    </form>
    <div class="antrian"><b>Antrian:</b>
    <?php
    if ($antrian->isEmpty()) echo "<span class='netral'>kosong</span>";
    else {
        $no = 1;
        foreach ($antrian->semua() as $o) {
            echo "<span class='chip'>$no. {$o['kode']} · {$o['lot']} lot @ " . rupiah($o['harga']) . "</span>";
            $no++;
        }
    }
    ?>
    </div>
    <form method="post"><input type="hidden" name="aksi" value="proses"><button>▶ Proses Order Terdepan (Dequeue)</button></form>
</div>

<div class="box">
    <h3>2. Portofolio & Performa Saham</h3>
    <div class="tabel-wrap">
    <table>
        <tr><th>Kode</th><th>Jenis</th><th>Lot</th><th>Avg Price</th><th>Harga Sekarang</th><th>Modal</th><th>Nilai</th><th>P/L</th><th>Return</th><th>Aksi</th></tr>
        <?php if (count($portofolio) == 0): ?>
            <tr><td colspan="10" class="kosong">Belum ada saham. Tambahkan order lalu proses antrian.</td></tr>
        <?php endif; ?>
        <?php foreach ($portofolio as $s): ?>
        <tr>
            <td><b><?= $s->kode ?></b></td>
            <td><?= ($s instanceof SahamSyariah) ? "<span class='badge syariah'>" . $s->label() . "</span>" : "<span class='badge'>Reguler</span>" ?></td>
            <td><?= $s->lot ?></td>
            <td><?= rupiah($s->hargaBeli) ?></td>
            <td>
                <form method="post" style="display:inline-flex; gap:4px">
                    <input type="hidden" name="aksi" value="update">
                    <input type="hidden" name="kode" value="<?= $s->kode ?>">
                    <input type="number" name="harga" value="<?= $s->hargaSekarang ?>" style="width:90px">
                    <button class="btn-kecil" title="Update harga">✓</button>
                </form>
            </td>
            <td><?= rupiah($s->modal()) ?></td>
            <td><?= rupiah($s->nilaiSekarang()) ?></td>
            <td class="<?= statusWarna($s->profitLoss()) ?>"><b><?= rupiah($s->profitLoss()) ?></b></td>
            <td class="<?= statusWarna($s->persenReturn()) ?>"><b><?= number_format($s->persenReturn(), 2) ?>%</b></td>
            <td>
                <form method="post" style="display:inline">
                    <input type="hidden" name="aksi" value="jual">
                    <input type="hidden" name="kode" value="<?= $s->kode ?>">
                    <button class="btn-merah btn-kecil">Jual</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<div class="box">
    <h3>3. Riwayat Transaksi (Stack – terbaru di atas)</h3>
    <ul class="riwayat">
    <?php
    if ($riwayat->isEmpty()) echo "<li class='netral'>Belum ada transaksi</li>";
    foreach ($riwayat->semua() as $r) echo "<li>$r</li>";
    ?>
    </ul>
    <a href="?unduh=pdf" target="_blank"><button type="button">⬇ Unduh PDF</button></a>
    <a href="?unduh=word"><button type="button">⬇ Unduh Word</button></a>
    <form method="post" style="display:inline"><input type="hidden" name="aksi" value="undo"><button>↶ Hapus Riwayat Terakhir (Pop)</button></form>
    <form method="post" style="display:inline" onsubmit="return confirm('Hapus semua data?')"><input type="hidden" name="aksi" value="reset"><button class="btn-abu">Reset Semua</button></form>
</div>
</div>
<footer>Tugas Akhir Praktikum Pemrograman Dasar – PHP</footer>
</body>
</html>
