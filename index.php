<?php
// ==================== Koneksi Database ====================
$mysqli = new mysqli("localhost", "root", "", "db_kasir_sederhana");
if ($mysqli->connect_errno) {
    die("Gagal koneksi: " . $mysqli->connect_error);
}

// ==================== Buat Tabel Otomatis ====================
$mysqli->query("CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(64) UNIQUE,
  name VARCHAR(255) NOT NULL,
  price INT NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$mysqli->query("CREATE TABLE IF NOT EXISTS sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice VARCHAR(32) UNIQUE,
  total INT NOT NULL,
  paid INT NOT NULL,
  change_amount INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$mysqli->query("CREATE TABLE IF NOT EXISTS sale_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL,
  price INT NOT NULL,
  subtotal INT NOT NULL,
  FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
)");

// ==================== Routing ====================
$page = $_GET['page'] ?? 'home';

// ==================== Helper ====================
function redirect($url){
    echo "<script>location='$url';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Aplikasi Kasir Sederhana</title>
<style>
body { font-family: Arial, sans-serif; margin:0; background:#f4f6f9; color:#333; }
nav { background:#2c3e50; padding:12px; display:flex; }
nav a { color:#ecf0f1; text-decoration:none; margin-right:20px; font-weight:bold; }
nav a:hover { color:#1abc9c; }
.container { padding:20px; }
h2 { color:#2c3e50; margin-bottom:10px; }
.card {
  background:#fff; padding:20px; border-radius:8px; 
  box-shadow:0 2px 6px rgba(0,0,0,0.1); margin-bottom:20px;
}
table { border-collapse: collapse; width:100%; background:#fff; border-radius:8px; overflow:hidden; }
th,td { border:1px solid #ddd; padding:10px; }
th { background:#34495e; color:#fff; }
tr:nth-child(even){ background:#f9f9f9; }
button, .btn { padding:6px 12px; border:none; border-radius:4px; cursor:pointer; font-size:14px; }
.btn-edit { background:#f39c12; color:white; }
.btn-del { background:#e74c3c; color:white; }
.btn-add { background:#27ae60; color:white; }
.btn-print { background:#2980b9; color:white; }
.btn:hover { opacity:0.85; }
input, select { padding:6px; border:1px solid #ccc; border-radius:4px; margin:3px; }
</style>
</head>
<body>

<nav>
  <a href="?">🏠 Home</a>
  <a href="?page=products">📦 Data Barang</a>
  <a href="?page=pos">🛒 POS / Kasir</a>
  <a href="?page=history">📜 Riwayat</a>
</nav>

<div class="container">

<?php
// ==================== HOME ====================
if($page == "home"){ ?>
  <div class="card">
    <h2>Selamat Datang 👋</h2>
    <p>Aplikasi Kasir sederhana ini dibuat untuk membantu transaksi toko Anda.</p>
    <ul>
      <li>Kelola data barang 📦</li>
      <li>Transaksi penjualan 🛒</li>
      <li>Cetak struk otomatis 🖨️</li>
      <li>Lihat riwayat transaksi 📜</li>
    </ul>
    <p style="margin-top:20px;"><b>Silakan pilih menu di atas untuk mulai menggunakan aplikasi.</b></p>
  </div>

<?php
// ==================== PRODUCTS ====================
} elseif($page == "products"){
    if(isset($_POST['save'])){
        $code = $_POST['code'];
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $id = $_POST['id'] ?? '';
        if($id){
            $mysqli->query("UPDATE products SET code='$code', name='$name', price=$price, stock=$stock WHERE id=$id");
        } else {
            $mysqli->query("INSERT INTO products(code,name,price,stock) VALUES('$code','$name',$price,$stock)");
        }
        redirect("?page=products");
    }
    if(isset($_GET['delete'])){
        $mysqli->query("DELETE FROM products WHERE id=".$_GET['delete']);
        redirect("?page=products");
    }
    $edit = null;
    if(isset($_GET['edit'])){
        $edit = $mysqli->query("SELECT * FROM products WHERE id=".$_GET['edit'])->fetch_assoc();
    }
    ?>
    <div class="card">
    <h2>Data Barang</h2>
    <form method="post">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <input type="text" name="code" placeholder="Kode" value="<?= $edit['code'] ?? '' ?>" required>
      <input type="text" name="name" placeholder="Nama Barang" value="<?= $edit['name'] ?? '' ?>" required>
      <input type="number" name="price" placeholder="Harga" value="<?= $edit['price'] ?? '' ?>" required>
      <input type="number" name="stock" placeholder="Stok" value="<?= $edit['stock'] ?? '' ?>" required>
      <button type="submit" name="save" class="btn btn-add">💾 Simpan</button>
    </form>
    </div>

    <div class="card">
    <table>
      <tr><th>ID</th><th>Kode</th><th>Nama</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
      <?php
      $q=$mysqli->query("SELECT * FROM products ORDER BY id DESC");
      while($r=$q->fetch_assoc()): ?>
      <tr>
        <td><?= $r['id'] ?></td>
        <td><?= $r['code'] ?></td>
        <td><?= $r['name'] ?></td>
        <td>Rp<?= number_format($r['price'],0,',','.') ?></td>
        <td><?= $r['stock'] ?></td>
        <td>
          <a href="?page=products&edit=<?= $r['id'] ?>" class="btn btn-edit">✏️ Edit</a>
          <a href="?page=products&delete=<?= $r['id'] ?>" class="btn btn-del" onclick="return confirm('Yakin hapus barang ini?')">🗑️ Hapus</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
    </div>

<?php
// ==================== POS ====================
} elseif($page == "pos"){
    if(!isset($_SESSION)) session_start();
    if(!isset($_SESSION['cart'])) $_SESSION['cart']=[];

    if(isset($_POST['add'])){
        $pid = $_POST['product_id'];
        $qty = $_POST['qty'];
        if(isset($_SESSION['cart'][$pid])){
            $_SESSION['cart'][$pid]+=$qty;
        } else {
            $_SESSION['cart'][$pid]=$qty;
        }
    }
    if(isset($_GET['remove'])){
        unset($_SESSION['cart'][$_GET['remove']]);
    }
    if(isset($_POST['checkout'])){
        $total=0;
        foreach($_SESSION['cart'] as $pid=>$qty){
            $p=$mysqli->query("SELECT * FROM products WHERE id=$pid")->fetch_assoc();
            $total += $p['price']*$qty;
        }
        $paid = $_POST['paid'];
        $change = $paid-$total;
        if($change<0){ echo "<p style='color:red'>❌ Uang tidak cukup!</p>"; }
        else {
            $invoice = "INV".time();
            $mysqli->query("INSERT INTO sales(invoice,total,paid,change_amount) VALUES('$invoice',$total,$paid,$change)");
            $sid = $mysqli->insert_id;
            foreach($_SESSION['cart'] as $pid=>$qty){
                $p=$mysqli->query("SELECT * FROM products WHERE id=$pid")->fetch_assoc();
                $sub = $p['price']*$qty;
                $mysqli->query("INSERT INTO sale_items(sale_id,product_id,qty,price,subtotal) VALUES($sid,$pid,$qty,{$p['price']},$sub)");
                $mysqli->query("UPDATE products SET stock=stock-$qty WHERE id=$pid");
            }
            $_SESSION['cart']=[];
            redirect("?page=receipt&id=$sid");
        }
    }
    ?>
    <div class="card">
    <h2>POS / Kasir</h2>
    <form method="post">
      <select name="product_id">
        <?php
        $p=$mysqli->query("SELECT * FROM products WHERE stock>0");
        while($r=$p->fetch_assoc()): ?>
        <option value="<?= $r['id'] ?>"><?= $r['name'] ?> (Rp<?= number_format($r['price'],0,',','.') ?>)</option>
        <?php endwhile; ?>
      </select>
      <input type="number" name="qty" value="1" min="1">
      <button type="submit" name="add" class="btn btn-add">➕ Tambah</button>
    </form>
    </div>

    <div class="card">
    <table>
      <tr><th>Barang</th><th>Qty</th><th>Harga</th><th>Subtotal</th><th>Aksi</th></tr>
      <?php
      $total=0;
      foreach($_SESSION['cart'] as $pid=>$qty):
        $p=$mysqli->query("SELECT * FROM products WHERE id=$pid")->fetch_assoc();
        $sub=$p['price']*$qty; $total+=$sub;
      ?>
      <tr>
        <td><?= $p['name'] ?></td>
        <td><?= $qty ?></td>
        <td>Rp<?= number_format($p['price'],0,',','.') ?></td>
        <td>Rp<?= number_format($sub,0,',','.') ?></td>
        <td><a href="?page=pos&remove=<?= $pid ?>" class="btn btn-del">❌ Hapus</a></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <p><b>Total: Rp<?= number_format($total,0,',','.') ?></b></p>
    <?php if($total>0): ?>
    <form method="post">
      <input type="number" name="paid" placeholder="Jumlah Uang Tunai" required>
      <button type="submit" name="checkout" class="btn btn-print">💳 Checkout</button>
    </form>
    <?php endif; ?>
    </div>

<?php
// ==================== RIWAYAT ====================
} elseif($page == "history"){
    $q=$mysqli->query("SELECT * FROM sales ORDER BY id DESC");
    ?>
    <div class="card">
    <h2>Riwayat Transaksi</h2>
    <table>
      <tr><th>ID</th><th>Invoice</th><th>Total</th><th>Tunai</th><th>Kembali</th><th>Tanggal</th><th>Aksi</th></tr>
      <?php while($r=$q->fetch_assoc()): ?>
      <tr>
        <td><?= $r['id'] ?></td>
        <td><?= $r['invoice'] ?></td>
        <td>Rp<?= number_format($r['total'],0,',','.') ?></td>
        <td>Rp<?= number_format($r['paid'],0,',','.') ?></td>
        <td>Rp<?= number_format($r['change_amount'],0,',','.') ?></td>
        <td><?= $r['created_at'] ?></td>
        <td><a href="?page=receipt&id=<?= $r['id'] ?>" target="_blank" class="btn btn-print">🖨️ Cetak Struk</a></td>
      </tr>
      <?php endwhile; ?>
    </table>
    </div>

<?php
// ==================== RECEIPT ====================
} elseif($page == "receipt"){
    $id = intval($_GET['id'] ?? 0);
    $sale = $mysqli->query("SELECT * FROM sales WHERE id=$id")->fetch_assoc();
    if(!$sale){ echo "Transaksi tidak ditemukan"; exit; }
    $items = $mysqli->query("SELECT si.*, p.name 
        FROM sale_items si 
        JOIN products p ON si.product_id=p.id 
        WHERE si.sale_id=$id");
    ?>
    <html>
    <head>
    <title>Struk <?= $sale['invoice'] ?></title>
    <style>
    body { font-family: monospace; font-size:14px; }
    .wrapper { width:250px; margin:auto; }
    .center { text-align:center; }
    hr { border:1px dashed #000; }
    table { width:100%; }
    </style>
    </head>
    <body onload="window.print()">
    <div class="wrapper">
      <div class="center">
        <h3>Toko Serba 35</h3>
        <small>Jl. Contoh No.123, Medan</small><br>
        <small><?= date('d-m-Y H:i', strtotime($sale['created_at'])) ?></small>
      </div>
      <hr>
      <table>
      <?php while($it=$items->fetch_assoc()): ?>
        <tr><td colspan="2"><?= $it['name'] ?></td></tr>
        <tr>
          <td><?= $it['qty'] ?> x <?= number_format($it['price'],0,',','.') ?></td>
          <td style="text-align:right"><?= number_format($it['subtotal'],0,',','.') ?></td>
        </tr>
      <?php endwhile; ?>
      </table>
      <hr>
      <table>
        <tr><td>Total</td><td style="text-align:right">Rp<?= number_format($sale['total'],0,',','.') ?></td></tr>
        <tr><td>Tunai</td><td style="text-align:right">Rp<?= number_format($sale['paid'],0,',','.') ?></td></tr>
        <tr><td>Kembali</td><td style="text-align:right">Rp<?= number_format($sale['change_amount'],0,',','.') ?></td></tr>
      </table>
      <hr>
      <div class="center">🙏 Terima kasih telah berbelanja</div>
    </div>
    </body>
    </html>
<?php } ?>

</div>
</body>
</html>
