<?php
require_once __DIR__ . "/auth.php";          // admin guard
require_once __DIR__ . "/../config/db.php";  // db + session
include __DIR__ . "/header.php";

// Handle status update
if(isset($_POST['update_status']) && isset($_POST['order_id']) && isset($_POST['status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $conn->real_escape_string($_POST['status']);

    $update_stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
    $update_stmt->bind_param("si", $status, $order_id);

    if($update_stmt->execute()) {
        $success_msg = "Order #$order_id status updated to $status successfully!";
    } else {
        $error_msg = "Error updating order status.";
    }
}

// Get all orders
$orders = $conn->query("
    SELECT o.*, u.name as user_name, u.email as user_email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.id DESC
");
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* ---------- THEME ---------- */
:root{
  --bg1:#f6f8ff;
  --bg2:#eef2ff;
  --card:#ffffff;
  --text:#0f172a;
  --muted:#64748b;
  --line:#e5e7eb;
  --shadow: 0 18px 45px rgba(2,6,23,.08);
  --shadow2: 0 10px 25px rgba(2,6,23,.08);

  --brand:#2563eb;
  --brand2:#6d28d9;

  --pending-bg:#fff7ed;   --pending-tx:#9a3412;
  --processing-bg:#eff6ff;--processing-tx:#1d4ed8;
  --shipped-bg:#ecfeff;   --shipped-tx:#0e7490;
  --delivered-bg:#ecfdf5; --delivered-tx:#047857;
  --cancelled-bg:#fef2f2; --cancelled-tx:#b91c1c;
}

*{box-sizing:border-box;}
body{
  margin:0;
  font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
  background: radial-gradient(1200px 600px at 10% 0%, var(--bg2), transparent 60%),
              radial-gradient(900px 500px at 90% 10%, #fce7f3, transparent 55%),
              linear-gradient(180deg, var(--bg1), #f8fafc 65%);
  color:var(--text);
}

/* ---------- LAYOUT ---------- */
.orders-container{max-width:1250px;margin:auto;padding:22px;}
.admin-top{
  display:flex;justify-content:space-between;align-items:center;gap:12px;
  margin-bottom:16px;
}
.admin-title{
  font-size:26px;font-weight:900;display:flex;align-items:center;gap:10px;
  letter-spacing:.2px;
}
.admin-title i{
  width:42px;height:42px;border-radius:14px;
  display:inline-flex;align-items:center;justify-content:center;
  background: linear-gradient(135deg, rgba(37,99,235,.15), rgba(109,40,217,.15));
  color: var(--brand);
  border:1px solid rgba(37,99,235,.18);
}

/* ---------- BUTTONS ---------- */
.btn{
  padding:10px 14px;border-radius:12px;border:1px solid rgba(15,23,42,.08);
  cursor:pointer;font-size:14px;font-weight:800;
  display:inline-flex;align-items:center;gap:8px;
  text-decoration:none;background:rgba(255,255,255,.9);
  box-shadow: 0 6px 18px rgba(2,6,23,.06);
  transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
}
.btn:hover{transform: translateY(-1px);box-shadow: var(--shadow2);background:#fff;}
.btn:active{transform: translateY(0px);}

.btn-back{background: rgba(255,255,255,.92);}
.btn-refresh{
  background: #0b1220;color:#fff;border-color: rgba(255,255,255,.08);
}
.btn-refresh:hover{background:#111827;}

/* ---------- ALERTS ---------- */
.flash{
  margin:10px 0 14px;
  padding:12px 14px;border-radius:14px;
  background:#fff;border:1px solid rgba(15,23,42,.08);
  box-shadow: 0 10px 25px rgba(2,6,23,.06);
  font-weight:800;
}
.flash.success{border-left:5px solid #22c55e;}
.flash.error{border-left:5px solid #ef4444;}

/* ---------- STATS ---------- */
.stats{
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:14px;
  margin:14px 0 16px;
}
.stat{
  background: rgba(255,255,255,.92);
  border:1px solid rgba(15,23,42,.08);
  padding:16px 16px;
  border-radius:16px;
  box-shadow: 0 12px 30px rgba(2,6,23,.06);
  position:relative;
  overflow:hidden;
}
.stat::after{
  content:"";
  position:absolute;right:-50px;top:-50px;width:140px;height:140px;border-radius:999px;
  background: radial-gradient(circle at 30% 30%, rgba(37,99,235,.18), transparent 65%);
}
.stat h4{margin:0;color:var(--muted);font-size:12px;letter-spacing:.4px;text-transform:uppercase;}
.stat h2{margin:6px 0 0;font-size:24px;font-weight:950;}

/* ---------- FILTER ---------- */
.filter{
  background: rgba(255,255,255,.92);
  border:1px solid rgba(15,23,42,.08);
  padding:14px;
  border-radius:16px;
  margin-bottom:16px;
  display:flex;
  gap:10px;
  flex-wrap:wrap;
  align-items:center;
  box-shadow: 0 12px 30px rgba(2,6,23,.06);
}
.filter select,.filter input{
  padding:10px 12px;border-radius:12px;border:1px solid rgba(15,23,42,.12);
  outline:none;background:#fff;font-weight:800;
}
.filter input{min-width:260px;}
.filter select:focus,.filter input:focus{border-color: rgba(37,99,235,.55); box-shadow: 0 0 0 4px rgba(37,99,235,.12);}

/* ---------- TABLE ---------- */
.table{
  background: rgba(255,255,255,.92);
  border:1px solid rgba(15,23,42,.08);
  border-radius:18px;
  overflow:hidden;
  box-shadow: var(--shadow);
}

/* ✅ horizontal scroll so you can see LEFT part on smaller screens */
.table{ overflow-x:auto; }
table{
  width:100%;
  min-width:1100px;
  border-collapse:separate;border-spacing:0;
}

th,td{
  padding:14px 14px;
  border-bottom:1px solid rgba(15,23,42,.06);
  font-size:14px;
  vertical-align:top;
}
th{
  background: linear-gradient(180deg, #ffffff, #f8fafc);
  position:sticky;top:0;z-index:5;
  text-align:left;
  font-size:12px;
  text-transform:uppercase;
  letter-spacing:.45px;
  color:#334155;
}
tr:hover td{background:#fbfdff;}
td small{color:var(--muted);font-weight:700;}

/* cancelled row feel */
.order-row[data-status="cancelled"] td{
  background: linear-gradient(180deg, rgba(254,242,242,.9), rgba(255,255,255,.85));
}
.order-row[data-status="cancelled"] td:nth-child(1),
.order-row[data-status="cancelled"] td:nth-child(4){
  color:#7f1d1d;
}

/* ---------- STATUS BADGES ---------- */
.status{
  padding:7px 12px;border-radius:999px;
  font-size:12px;font-weight:950;
  text-transform:capitalize;
  display:inline-flex;align-items:center;gap:7px;
  border:1px solid rgba(15,23,42,.08);
}
.status::before{
  content:"";
  width:8px;height:8px;border-radius:999px;
  background: currentColor;
  opacity:.75;
}
.pending{background:var(--pending-bg);color:var(--pending-tx);}
.processing{background:var(--processing-bg);color:var(--processing-tx);}
.shipped{background:var(--shipped-bg);color:var(--shipped-tx);}
.delivered{background:var(--delivered-bg);color:var(--delivered-tx);}
.cancelled{background:var(--cancelled-bg);color:var(--cancelled-tx);}

/* ✅ payment proof view button under status */
.proof-btn{
  margin-top:8px;
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:8px 10px;
  border-radius:12px;
  border:1px solid rgba(15,23,42,.10);
  background:#fff;
  cursor:pointer;
  font-weight:900;
  font-size:12px;
  box-shadow: 0 10px 22px rgba(2,6,23,.06);
}
.proof-btn i{
  color: var(--brand);
}
.proof-btn:hover{transform: translateY(-1px);}
.proof-btn:active{transform: translateY(0px);}
.proof-btn.disabled{
  opacity:.55;
  cursor:not-allowed;
  filter:grayscale(1);
}

/* ---------- ACTION ---------- */
.update-btn{
  padding:8px 10px;border:none;
  background:#0b1220;color:white;border-radius:10px;
  cursor:pointer;font-weight:900;
  box-shadow: 0 10px 20px rgba(2,6,23,.14);
}
.update-btn:hover{background:#111827;}
td form select{
  padding:8px 10px;border-radius:10px;border:1px solid rgba(15,23,42,.14);
  font-weight:900;background:#fff;
}

/* ---------- ITEMS ---------- */
.items-cell{min-width:260px;}
.items-compact{
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  padding:10px 12px;border-radius:16px;background:#fff;
  border:1px solid rgba(15,23,42,.08);
  box-shadow: 0 10px 22px rgba(2,6,23,.06);
}
.items-count{
  display:flex;flex-direction:column;gap:2px;
}
.items-count b{font-size:13px;}
.items-count small{font-weight:800;color:var(--muted);}
.view-btn{
  border:none;cursor:pointer;
  padding:9px 12px;border-radius:12px;
  background: linear-gradient(135deg, rgba(37,99,235,.12), rgba(109,40,217,.12));
  color:#1e40af;font-weight:950;
  display:inline-flex;align-items:center;gap:8px;
}
.view-btn:hover{filter:brightness(.98);}

/* ---------- RIGHT SIDE SLIDE PANEL (ITEMS) ---------- */
.drawer-overlay{
  position:fixed;inset:0;
  background: rgba(2,6,23,.45);
  backdrop-filter: blur(6px);
  opacity:0;pointer-events:none;
  transition: opacity .18s ease;
  z-index:9998;
}
.drawer{
  position:fixed;top:0;right:0;height:100%;
  width:min(420px, 92vw);
  background: rgba(255,255,255,.96);
  border-left:1px solid rgba(15,23,42,.10);
  box-shadow: -20px 0 50px rgba(2,6,23,.20);
  transform: translateX(100%);
  transition: transform .2s ease;
  z-index:9999;
  display:flex;flex-direction:column;
}
.drawer.open{transform: translateX(0);}
.drawer-overlay.open{opacity:1;pointer-events:auto;}

.drawer-head{
  padding:14px 14px 12px;
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  border-bottom:1px solid rgba(15,23,42,.08);
}
.drawer-title{
  display:flex;flex-direction:column;gap:2px;
}
.drawer-title b{font-size:14px;}
.drawer-title small{color:var(--muted);font-weight:800;}
.drawer-close{
  width:38px;height:38px;border-radius:12px;
  border:1px solid rgba(15,23,42,.10);
  background:#fff;cursor:pointer;
  display:inline-flex;align-items:center;justify-content:center;
}
.drawer-close:hover{background:#f8fafc;}
.drawer-body{padding:14px;overflow:auto;}

/* item viewer */
.viewer{
  background:#fff;
  border:1px solid rgba(15,23,42,.08);
  border-radius:18px;
  box-shadow: 0 12px 28px rgba(2,6,23,.07);
  overflow:hidden;
}
.viewer-top{
  padding:12px 12px;
  border-bottom:1px solid rgba(15,23,42,.06);
  display:flex;align-items:center;justify-content:space-between;gap:10px;
}
.viewer-nav{
  display:flex;align-items:center;gap:8px;
}
.nav-btn{
  width:36px;height:36px;border-radius:12px;
  border:1px solid rgba(15,23,42,.12);
  background:#fff;cursor:pointer;
  display:inline-flex;align-items:center;justify-content:center;
}
.nav-btn:hover{background:#f8fafc;}
.nav-btn:disabled{opacity:.45;cursor:not-allowed;}
.viewer-index{
  font-weight:950;color:#0f172a;font-size:13px;
}
.viewer-main{
  padding:12px;
  display:grid;gap:10px;
}
.big-thumb{
  width:100%;
  aspect-ratio: 16/10;
  border-radius:16px;
  border:1px solid rgba(15,23,42,.10);
  overflow:hidden;
  background:#f8fafc;
}
.big-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
.viewer-meta{
  display:flex;flex-direction:column;gap:6px;
}
.viewer-name{
  font-weight:950;font-size:15px;line-height:1.2;
}
.viewer-sub{
  color:var(--muted);font-weight:900;font-size:13px;
}
.viewer-sub span{
  display:inline-flex;align-items:center;gap:6px;
  padding:6px 10px;border-radius:999px;
  border:1px solid rgba(15,23,42,.08);
  background:#fff;
  margin-right:8px;
}
.viewer-list{
  margin-top:12px;
  display:flex;gap:8px;flex-wrap:wrap;
}
.dot{
  width:10px;height:10px;border-radius:999px;
  background: rgba(15,23,42,.20);
  border:1px solid rgba(15,23,42,.10);
  cursor:pointer;
}
.dot.active{background: rgba(37,99,235,.75);}

/* ✅ Payment proof modal (separate from items drawer) */
.proof-overlay{
  position:fixed;inset:0;
  background: rgba(2,6,23,.55);
  backdrop-filter: blur(8px);
  opacity:0;pointer-events:none;
  transition: opacity .18s ease;
  z-index:10050;
}
.proof-modal{
  position:fixed;left:50%;top:50%;
  transform: translate(-50%,-50%) scale(.98);
  width:min(760px, 94vw);
  max-height: 86vh;
  background: rgba(255,255,255,.96);
  border:1px solid rgba(15,23,42,.10);
  border-radius:20px;
  box-shadow: 0 30px 80px rgba(2,6,23,.35);
  opacity:0;pointer-events:none;
  transition: opacity .18s ease, transform .18s ease;
  z-index:10060;
  display:flex;flex-direction:column;
}
.proof-overlay.open{opacity:1;pointer-events:auto;}
.proof-modal.open{opacity:1;pointer-events:auto;transform: translate(-50%,-50%) scale(1);}

.proof-head{
  padding:14px 14px 12px;
  display:flex;align-items:center;justify-content:space-between;gap:10px;
  border-bottom:1px solid rgba(15,23,42,.08);
}
.proof-head b{font-size:14px;}
.proof-head small{color:var(--muted);font-weight:800;}
.proof-close{
  width:40px;height:40px;border-radius:14px;
  border:1px solid rgba(15,23,42,.10);
  background:#fff;cursor:pointer;
  display:inline-flex;align-items:center;justify-content:center;
}
.proof-close:hover{background:#f8fafc;}
.proof-body{
  padding:14px;
  overflow:auto;
  display:grid;
  gap:12px;
}
.proof-frame{
  border:1px solid rgba(15,23,42,.10);
  border-radius:18px;
  overflow:hidden;
  background:#f8fafc;
}
.proof-frame img{
  width:100%;
  height:auto;
  display:block;
}
.proof-actions{
  display:flex;
  gap:10px;
  flex-wrap:wrap;
}
.proof-link{
  display:inline-flex;align-items:center;gap:8px;
  padding:10px 12px;border-radius:14px;
  border:1px solid rgba(15,23,42,.10);
  background:#fff;
  font-weight:900;
  text-decoration:none;
  color:#0f172a;
}
.proof-link i{color: var(--brand);}
.proof-link:hover{transform: translateY(-1px);}
.proof-note{
  padding:12px;border-radius:16px;
  background: linear-gradient(90deg, rgba(37,99,235,.08), rgba(109,40,217,.08));
  border:1px solid rgba(37,99,235,.18);
  color:#0f172a;
  font-weight:800;
  font-size:13px;
  line-height:1.45;
}

/* ---------- RESPONSIVE ---------- */
@media (max-width: 1100px){
  .stats{grid-template-columns:repeat(2,1fr);}
}
@media (max-width: 680px){
  .admin-top{flex-direction:column;align-items:flex-start;}
  .filter input{min-width:180px;width:100%;}
  .stats{grid-template-columns:1fr;}
}
</style>

<div class="orders-container">

  <div class="admin-top">
    <div class="admin-title">
      <i class="fas fa-box"></i> Manage Orders
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button onclick="history.back()" class="btn btn-back">
        <i class="fas fa-arrow-left"></i> Back
      </button>

      <button onclick="location.reload()" class="btn btn-refresh">
        <i class="fas fa-sync"></i> Refresh
      </button>
    </div>
  </div>

  <?php if(isset($success_msg)): ?>
    <div class="flash success"><?= $success_msg ?></div>
  <?php endif; ?>

  <?php if(isset($error_msg)): ?>
    <div class="flash error"><?= $error_msg ?></div>
  <?php endif; ?>

  <?php
  $stats = $conn->query("
  SELECT
  COUNT(*) total_orders,
  SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) pending_orders,
  SUM(CASE WHEN status='delivered' THEN 1 ELSE 0 END) delivered_orders,
  SUM(total) total_revenue
  FROM orders
  ")->fetch_assoc();
  ?>

  <div class="stats">
    <div class="stat">
      <h4>Total Orders</h4>
      <h2><?= $stats['total_orders'] ?></h2>
    </div>

    <div class="stat">
      <h4>Pending</h4>
      <h2><?= $stats['pending_orders'] ?></h2>
    </div>

    <div class="stat">
      <h4>Delivered</h4>
      <h2><?= $stats['delivered_orders'] ?></h2>
    </div>

    <div class="stat">
      <h4>Revenue</h4>
      <h2>Rs <?= number_format($stats['total_revenue']) ?></h2>
    </div>
  </div>

  <div class="filter">
    <select id="statusFilter" onchange="filterOrders()">
      <option value="">All</option>
      <option value="pending">Pending</option>
      <option value="processing">Processing</option>
      <option value="shipped">Shipped</option>
      <option value="delivered">Delivered</option>
      <option value="verified">Verified</option>
    </select>

    <input type="text" id="searchInput" placeholder="Search..." onkeyup="filterOrders()">
  </div>

  <div class="table">
    <table id="ordersTable">
      <tr>
        <th>ID</th>
        <th>User</th>
        <th>Items</th>
        <th>Total</th>
        <th>Payment</th>
        <th>Status</th>
        <th>Date</th>
        <th>Action</th>
      </tr>

      <?php while($o = $orders->fetch_assoc()): ?>
      <tr class="order-row" data-status="<?= strtolower($o['status']) ?>" data-search="<?= strtolower($o['id'].$o['user_name']) ?>">

        <td><b>#<?= $o['id'] ?></b></td>

        <td>
          <b><?= $o['user_name'] ?></b><br>
          <small><?= $o['user_email'] ?></small>
        </td>

        <td class="items-cell">
          <?php
            $itemsStmt = $conn->prepare("
              SELECT oi.qty,
                     COALESCE(oi.size,'') as size,
                     p.name,
                     p.image
              FROM order_items oi
              JOIN products p ON p.id = oi.product_id
              WHERE oi.order_id = ?
            ");
            $itemsStmt->bind_param("i", $o['id']);
            $itemsStmt->execute();
            $orderItems = $itemsStmt->get_result();

            $itemsArr = [];
            if($orderItems && $orderItems->num_rows > 0){
              while($itx = $orderItems->fetch_assoc()){
                $img = $itx["image"] ?: "no-image.png";
                $itemsArr[] = [
                  "name" => $itx["name"],
                  "qty"  => (int)$itx["qty"],
                  "size" => $itx["size"],
                  "img"  => "../uploads/" . $img
                ];
              }
            }
          ?>

          <?php if(!empty($itemsArr)): ?>
            <div class="items-compact">
              <div class="items-count">
                <b><?= count($itemsArr) ?> item(s)</b>
                <small>Click view to browse</small>
              </div>

              <button
                type="button"
                class="view-btn"
                data-order="<?= (int)$o['id'] ?>"
                data-user="<?= htmlspecialchars($o['user_name']) ?>"
                data-status="<?= htmlspecialchars($o['status']) ?>"
                data-items='<?= htmlspecialchars(json_encode($itemsArr), ENT_QUOTES, "UTF-8") ?>'
              >
                <i class="fas fa-images"></i> View
              </button>
            </div>
          <?php else: ?>
            <span class="empty-items">No items found</span>
          <?php endif; ?>
        </td>

        <td><b>Rs <?= $o['total'] ?></b></td>

        <td><?= $o['payment_method'] ?></td>

        <td>
          <span class="status <?= strtolower($o['status']) ?>">
            <?= $o['status'] ?>
          </span>

          <!-- ✅ NEW: View payment screenshot button shown under "Pending Payment" -->
          <?php
            $pm = strtoupper($o['payment_method'] ?? '');
            $st = strtolower($o['status'] ?? '');
            $proof = $o['payment_proof'] ?? '';
            $showProofBtn = ($pm === 'ESEWA' && $st === 'pending payment');
          ?>
          <?php if($showProofBtn): ?>
            <button
              type="button"
              class="proof-btn <?= ($proof ? '' : 'disabled') ?>"
              <?= ($proof ? '' : 'disabled') ?>
              data-order="<?= (int)$o['id'] ?>"
              data-user="<?= htmlspecialchars($o['user_name']) ?>"
              data-proof="<?= htmlspecialchars($proof) ?>"
            >
              <i class="fa-regular fa-image"></i> View Payment Screenshot
            </button>
          <?php endif; ?>
        </td>

        <td><small><?= $o['created_at'] ?></small></td>

        <td>
          <form method="POST">
            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">

            <select name="status">
              <option value="pending">Pending</option>
              <option value="processing">Processing</option>
              <option value="shipped">Shipped</option>
              <option value="delivered">Delivered</option>
            </select>

            <button name="update_status" class="update-btn">Update</button>
          </form>
        </td>

      </tr>
      <?php endwhile; ?>

    </table>
  </div>

</div>

<!-- ✅ RIGHT SIDE SLIDE PANEL (ITEMS) -->
<div class="drawer-overlay" id="drawerOverlay"></div>
<div class="drawer" id="drawer">
  <div class="drawer-head">
    <div class="drawer-title">
      <b id="drawerTitle">Order Items</b>
      <small id="drawerSub">Browse products</small>
    </div>
    <button class="drawer-close" id="drawerClose" type="button" title="Close">
      <i class="fas fa-times"></i>
    </button>
  </div>

  <div class="drawer-body">
    <div class="viewer" id="viewer">
      <div class="viewer-top">
        <div class="viewer-index" id="viewerIndex">Item 1 of 1</div>
        <div class="viewer-nav">
          <button class="nav-btn" id="prevBtn" type="button" title="Previous">
            <i class="fas fa-chevron-left"></i>
          </button>
          <button class="nav-btn" id="nextBtn" type="button" title="Next">
            <i class="fas fa-chevron-right"></i>
          </button>
        </div>
      </div>

      <div class="viewer-main">
        <div class="big-thumb"><img id="viewerImg" src="" alt="" onerror="this.src='../uploads/no-image.png';"></div>
        <div class="viewer-meta">
          <div class="viewer-name" id="viewerName">-</div>
          <div class="viewer-sub" id="viewerSub"></div>
          <div class="viewer-list" id="viewerDots"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ✅ NEW: Payment Proof Modal -->
<div class="proof-overlay" id="proofOverlay"></div>
<div class="proof-modal" id="proofModal">
  <div class="proof-head">
    <div>
      <b id="proofTitle">Payment Screenshot</b><br>
      <small id="proofSub">-</small>
    </div>
    <button class="proof-close" id="proofClose" type="button" title="Close">
      <i class="fas fa-times"></i>
    </button>
  </div>

  <div class="proof-body">
    <div class="proof-frame">
      <img id="proofImg" src="" alt="Payment Screenshot" onerror="this.style.display='none'; document.getElementById('proofMissing').style.display='block';">
      <div id="proofMissing" style="display:none;padding:14px;font-weight:900;color:#b91c1c;">
        Screenshot not found. (File missing or path not correct)
      </div>
    </div>

    <div class="proof-actions">
      <a class="proof-link" id="proofOpen" href="#" target="_blank" rel="noopener">
        <i class="fas fa-up-right-from-square"></i> Open Full Image
      </a>
    </div>

    <div class="proof-note">
      After verifying the screenshot, change status from <b>Pending Payment</b> to <b>Processing</b> or <b>Delivered</b>.
    </div>
  </div>
</div>

<script>
function filterOrders() {
  let status = document.getElementById("statusFilter").value;
  let search = document.getElementById("searchInput").value.toLowerCase();
  let rows = document.querySelectorAll(".order-row");

  rows.forEach(row => {
    let s = row.getAttribute("data-status");
    let t = row.getAttribute("data-search");
    if((!status || s == status) && (!search || t.includes(search))){
      row.style.display="";
    }else{
      row.style.display="none";
    }
  });
}

/* ---------- Drawer Viewer Logic (Items) ---------- */
const drawer = document.getElementById("drawer");
const overlay = document.getElementById("drawerOverlay");
const closeBtn = document.getElementById("drawerClose");

const drawerTitle = document.getElementById("drawerTitle");
const drawerSub = document.getElementById("drawerSub");

const viewerIndex = document.getElementById("viewerIndex");
const viewerImg = document.getElementById("viewerImg");
const viewerName = document.getElementById("viewerName");
const viewerSub = document.getElementById("viewerSub");
const dotsWrap = document.getElementById("viewerDots");

const prevBtn = document.getElementById("prevBtn");
const nextBtn = document.getElementById("nextBtn");

let currentItems = [];
let currentPos = 0;

function openDrawer(){
  drawer.classList.add("open");
  overlay.classList.add("open");
  document.body.style.overflow = "hidden";
}
function closeDrawer(){
  drawer.classList.remove("open");
  overlay.classList.remove("open");
  document.body.style.overflow = "";
}

function renderItem(){
  if(!currentItems.length) return;
  const it = currentItems[currentPos];

  viewerIndex.textContent = `Item ${currentPos+1} of ${currentItems.length}`;
  viewerImg.src = it.img || "../uploads/no-image.png";
  viewerName.textContent = it.name || "-";

  const sizePart = (it.size && String(it.size).trim() !== "") ? `Size: ${it.size}` : "Size: -";
  viewerSub.innerHTML = `
    <span><i class="fas fa-cubes"></i> Qty: ${it.qty ?? 1}</span>
    <span><i class="fas fa-ruler-combined"></i> ${sizePart}</span>
  `;

  dotsWrap.innerHTML = "";
  currentItems.forEach((_, i) => {
    const d = document.createElement("div");
    d.className = "dot" + (i === currentPos ? " active" : "");
    d.title = `Go to item ${i+1}`;
    d.addEventListener("click", () => {
      currentPos = i;
      renderItem();
    });
    dotsWrap.appendChild(d);
  });

  prevBtn.disabled = (currentPos === 0);
  nextBtn.disabled = (currentPos === currentItems.length - 1);
}

document.querySelectorAll(".view-btn").forEach(btn => {
  btn.addEventListener("click", () => {
    try{
      currentItems = JSON.parse(btn.getAttribute("data-items") || "[]");
    }catch(e){
      currentItems = [];
    }
    currentPos = 0;

    const oid = btn.getAttribute("data-order") || "";
    const uname = btn.getAttribute("data-user") || "User";
    const status = btn.getAttribute("data-status") || "";

    drawerTitle.textContent = `Order #${oid} Items`;
    drawerSub.textContent = `${uname} • Status: ${status}`;

    renderItem();
    openDrawer();
  });
});

prevBtn.addEventListener("click", () => {
  if(currentPos > 0){ currentPos--; renderItem(); }
});
nextBtn.addEventListener("click", () => {
  if(currentPos < currentItems.length - 1){ currentPos++; renderItem(); }
});

overlay.addEventListener("click", closeDrawer);
closeBtn.addEventListener("click", closeDrawer);

/* ---------- Payment Proof Modal Logic ---------- */
const proofOverlay = document.getElementById("proofOverlay");
const proofModal = document.getElementById("proofModal");
const proofClose = document.getElementById("proofClose");
const proofTitle = document.getElementById("proofTitle");
const proofSub = document.getElementById("proofSub");
const proofImg = document.getElementById("proofImg");
const proofOpen = document.getElementById("proofOpen");
const proofMissing = document.getElementById("proofMissing");

function openProof(){
  proofOverlay.classList.add("open");
  proofModal.classList.add("open");
  document.body.style.overflow = "hidden";
}
function closeProof(){
  proofOverlay.classList.remove("open");
  proofModal.classList.remove("open");
  document.body.style.overflow = "";
}

function normalizeProofPath(p){
  if(!p) return "";
  p = String(p).trim();
  // checkout saved like: "uploads/payment_proofs/xxx.png"
  // admin is inside /admin so we need "../" prefix
  if(p.startsWith("../")) return p;
  return "../" + p.replace(/^\/+/, "");
}

document.querySelectorAll(".proof-btn").forEach(btn => {
  btn.addEventListener("click", () => {
    if(btn.classList.contains("disabled")) return;

    const oid = btn.getAttribute("data-order") || "";
    const uname = btn.getAttribute("data-user") || "User";
    const proof = btn.getAttribute("data-proof") || "";

    const src = normalizeProofPath(proof);

    proofTitle.textContent = `Order #${oid} Payment Screenshot`;
    proofSub.textContent = `${uname} • eSewa Pending Payment`;

    proofMissing.style.display = "none";
    proofImg.style.display = "block";
    proofImg.src = src;
    proofOpen.href = src || "#";

    openProof();
  });
});

proofOverlay.addEventListener("click", closeProof);
proofClose.addEventListener("click", closeProof);

document.addEventListener("keydown", (e) => {
  if(drawer.classList.contains("open")){
    if(e.key === "Escape") closeDrawer();
    if(e.key === "ArrowLeft") prevBtn.click();
    if(e.key === "ArrowRight") nextBtn.click();
    return;
  }
  if(proofModal.classList.contains("open")){
    if(e.key === "Escape") closeProof();
  }
});
</script>