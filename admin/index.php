<?php
require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "ADMIN") {
  header("Location: ../login.php");
  exit;
}

$productsCount = 0; $ordersCount = 0; $usersCount = 0; $totalRevenue = 0;

$r = $conn->query("SELECT COUNT(*) AS c FROM products");
if ($r) $productsCount = (int)$r->fetch_assoc()["c"];

$r = $conn->query("SELECT COUNT(*) AS c FROM orders");
if ($r) $ordersCount = (int)$r->fetch_assoc()["c"];

$r = $conn->query("SELECT COUNT(*) AS c FROM users");
if ($r) $usersCount = (int)$r->fetch_assoc()["c"];

$r = $conn->query("SELECT IFNULL(SUM(total),0) AS s FROM orders");
if ($r) $totalRevenue = (float)$r->fetch_assoc()["s"];

$recentProducts = $conn->query("SELECT id, name, category, price, discount, stock
                                FROM products ORDER BY id DESC LIMIT 6");

$recentOrders = $conn->query("SELECT o.id, o.total, o.status, u.name AS customer_name
                              FROM orders o
                              LEFT JOIN users u ON u.id = o.user_id
                              ORDER BY o.id DESC
                              LIMIT 6");

include __DIR__ . "/header.php";
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
  :root{
    --bg:#0b1220;
    --card:#0f172a;
    --card2:#0b1326;
    --text:#e5e7eb;
    --muted:#94a3b8;
    --line:rgba(255,255,255,.08);

    --a:#22c55e;
    --b:#60a5fa;
    --c:#f59e0b;
    --d:#f43f5e;
  }

  body{background:linear-gradient(180deg, #081022, #0b1220) !important;}
  .wrap{max-width:1150px;margin:auto;padding:18px;}
  .top{
    display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:flex-end;
    margin-top:14px;
  }
  .top h1{margin:0;color:var(--text);font-size:28px;letter-spacing:-.4px}
  .sub{color:var(--muted);font-size:13px;margin-top:6px}
  .actions{display:flex;gap:10px;flex-wrap:wrap}
  .btn{
    display:inline-flex;align-items:center;gap:8px;
    padding:10px 14px;border-radius:14px;
    background:rgba(255,255,255,.06);
    border:1px solid var(--line);
    color:var(--text);text-decoration:none;font-weight:900;
    transition:.2s;
  }
  .btn:hover{transform:translateY(-2px);background:rgba(255,255,255,.10)}
  .btn.green{background:rgba(34,197,94,.14);border-color:rgba(34,197,94,.25)}
  .btn.red{background:rgba(244,63,94,.14);border-color:rgba(244,63,94,.25)}

  .stats{
    margin-top:16px;
    display:grid;gap:12px;
    grid-template-columns:repeat(4,minmax(0,1fr));
  }
  .tile{
    border:1px solid var(--line);
    background: linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
    border-radius:18px;
    padding:14px;
    transition:.2s;
    position:relative;
    overflow:hidden;
  }
  .tile:hover{transform:translateY(-3px)}
  .label{color:var(--muted);font-size:12px;font-weight:900;text-transform:uppercase;letter-spacing:.08em}
  .value{margin-top:8px;font-size:26px;font-weight:1000;color:var(--text)}
  .ic{
    position:absolute;right:14px;top:14px;
    width:42px;height:42px;border-radius:14px;
    display:flex;align-items:center;justify-content:center;
    background:rgba(255,255,255,.08);
    color:var(--muted);
  }
  .ic.a{color:var(--a)} .ic.b{color:var(--b)} .ic.c{color:var(--c)} .ic.d{color:var(--d)}

  .grid2{
    margin-top:12px;
    display:grid;gap:12px;
    grid-template-columns:1.2fr .8fr;
  }
  .panel{
    border:1px solid var(--line);
    background:rgba(255,255,255,.04);
    border-radius:18px;
    overflow:hidden;
  }
  .panelHead{
    padding:12px 14px;
    display:flex;justify-content:space-between;align-items:center;gap:10px;
    border-bottom:1px solid var(--line);
  }
  .panelHead h3{margin:0;color:var(--text);font-size:15px}
  .open{color:#93c5fd;text-decoration:none;font-weight:900}
  .open:hover{text-decoration:underline}

  table{width:100%;border-collapse:collapse}
  th,td{padding:11px 14px;border-bottom:1px solid var(--line);text-align:left;font-size:13px;color:var(--text)}
  th{color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:.08em}
  tbody tr{transition:.2s}
  tbody tr:hover{background:rgba(255,255,255,.05)}
  .badge{
    display:inline-block;padding:6px 10px;border-radius:999px;
    border:1px solid var(--line);
    background:rgba(255,255,255,.04);
    font-weight:900;font-size:12px;color:var(--text);
  }

  @media(max-width:980px){
    .stats{grid-template-columns:repeat(2,1fr)}
    .grid2{grid-template-columns:1fr}
  }
  @media(max-width:520px){.stats{grid-template-columns:1fr}}
</style>

<div class="wrap">

  <div class="top">
    <div>
      <h1>Admin Overview</h1>
      <div class="sub">Hello <b><?= htmlspecialchars($_SESSION["name"] ?? "Admin") ?></b> — manage products, orders & categories.</div>
    </div>

    <div class="actions">
      <a class="btn green" href="products.php"><i class="fa-solid fa-box"></i> Products</a>
      <a class="btn" href="orders.php"><i class="fa-solid fa-receipt"></i> Orders</a>
      <a class="btn" href="categories.php"><i class="fa-solid fa-tags"></i> Categories</a>
      <a class="btn red" href="../logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
  </div>

  <div class="stats">
    <div class="tile">
      <div class="ic a"><i class="fa-solid fa-cubes"></i></div>
      <div class="label">Products</div>
      <div class="value"><?= $productsCount ?></div>
    </div>

    <div class="tile">
      <div class="ic b"><i class="fa-solid fa-cart-shopping"></i></div>
      <div class="label">Orders</div>
      <div class="value"><?= $ordersCount ?></div>
    </div>

    <div class="tile">
      <div class="ic c"><i class="fa-solid fa-users"></i></div>
      <div class="label">Users</div>
      <div class="value"><?= $usersCount ?></div>
    </div>

    <div class="tile">
      <div class="ic d"><i class="fa-solid fa-sack-dollar"></i></div>
      <div class="label">Revenue</div>
      <div class="value">Rs <?= number_format($totalRevenue,0) ?></div>
    </div>
  </div>

  <div class="grid2">

    <div class="panel">
      <div class="panelHead">
        <h3><i class="fa-solid fa-bag-shopping"></i> Latest Products</h3>
        <a class="open" href="products.php">Open →</a>
      </div>

      <?php if(!$recentProducts || $recentProducts->num_rows === 0): ?>
        <div style="padding:14px;color:var(--muted);">No products yet.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Name</th><th>Category</th><th>Price</th><th>Stock</th>
            </tr>
          </thead>
          <tbody>
            <?php while($p = $recentProducts->fetch_assoc()):
              $final = (float)$p["price"] - (float)$p["discount"]; if($final < 0) $final = 0;
            ?>
              <tr>
                <td><b><?= htmlspecialchars($p["name"]) ?></b></td>
                <td><?= htmlspecialchars($p["category"]) ?></td>
                <td>Rs <?= number_format($final,0) ?></td>
                <td><?= (int)$p["stock"] ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panelHead">
        <h3><i class="fa-solid fa-receipt"></i> Latest Orders</h3>
        <a class="open" href="orders.php">Open →</a>
      </div>

      <?php if(!$recentOrders || $recentOrders->num_rows === 0): ?>
        <div style="padding:14px;color:var(--muted);">No orders yet.</div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Order</th><th>Customer</th><th>Total</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while($o = $recentOrders->fetch_assoc()): ?>
              <tr>
                <td><b>#<?= (int)$o["id"] ?></b></td>
                <td><?= htmlspecialchars($o["customer_name"] ?? "Unknown") ?></td>
                <td>Rs <?= number_format((float)$o["total"],0) ?></td>
                <td><span class="badge"><?= htmlspecialchars($o["status"]) ?></span></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

  </div>

</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>