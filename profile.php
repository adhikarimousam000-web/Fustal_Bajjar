<?php
require_once "config/db.php";
require_once "includes/auth.php";
requireLogin();
include "includes/header.php";

$uid = $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT name,email,phone,address,role FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$name = $user["name"] ?? "User";
$email = $user["email"] ?? "";
$phone = $user["phone"] ?? "";
$address = $user["address"] ?? "";
$role = $user["role"] ?? "USER";

// initials avatar
$parts = preg_split("/\s+/", trim($name));
$ini = "";
foreach($parts as $p){
  if($p !== "") $ini .= strtoupper($p[0]);
  if(strlen($ini) >= 2) break;
}
if($ini === "") $ini = "U";
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
  :root{
    --bg:#f5f7fb;
    --card:#ffffff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#e5e7eb;

    --brand1:#6d28d9; /* purple */
    --brand2:#2563eb; /* blue */
    --accent:#22c55e; /* green */
    --warn:#f59e0b;
    --danger:#ef4444;
  }

  body{background:var(--bg) !important;}

  .wrap{max-width:1050px;margin:auto;padding:18px;}

  /* Header cover */
  .cover{
    border-radius:18px;
    padding:18px;
    background: linear-gradient(135deg, rgba(109,40,217,1), rgba(37,99,235,1));
    color:#fff;
    box-shadow:0 18px 40px rgba(37,99,235,.25);
    position:relative;
    overflow:hidden;
  }
  .cover:before{
    content:"";
    position:absolute;
    width:380px;height:380px;
    background:rgba(255,255,255,.12);
    border-radius:50%;
    top:-190px;right:-160px;
  }
  .coverTop{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;position:relative;z-index:2}
  .coverTitle{margin:0;font-size:22px;font-weight:900;letter-spacing:-.3px}
  .coverSub{margin:6px 0 0;font-size:13px;opacity:.9}

  .pill{
    display:inline-flex;align-items:center;gap:8px;
    padding:8px 12px;
    border-radius:999px;
    background:rgba(255,255,255,.16);
    border:1px solid rgba(255,255,255,.2);
    font-weight:800;
    font-size:13px;
    backdrop-filter: blur(6px);
  }

  /* Main layout */
  .grid{display:grid;grid-template-columns:1.25fr .75fr;gap:14px;margin-top:14px;}
  @media(max-width:950px){.grid{grid-template-columns:1fr;}}

  .card{
    background:var(--card);
    border:1px solid var(--line);
    border-radius:18px;
    padding:16px;
    box-shadow:0 10px 30px rgba(2,6,23,.04);
    transition:.2s;
  }
  .card:hover{transform:translateY(-2px);box-shadow:0 18px 45px rgba(2,6,23,.08);}

  /* Profile top block */
  .profileTop{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
  .who{display:flex;align-items:center;gap:14px;}
  .avatar{
    width:64px;height:64px;border-radius:18px;
    display:flex;align-items:center;justify-content:center;
    font-weight:900;font-size:18px;color:#fff;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    box-shadow:0 10px 25px rgba(34,197,94,.25);
  }
  .name{margin:0;font-size:18px;font-weight:900;color:var(--text);}
  .email{margin:4px 0 0;color:var(--muted);font-size:13px;}

  .badge{
    display:inline-flex;align-items:center;gap:8px;
    padding:6px 10px;border-radius:999px;
    font-size:12px;font-weight:900;
    border:1px solid var(--line);
    background:#f8fafc;
    color:#0f172a;
    margin-top:8px;
  }
  .badge i{color:var(--accent);}

  /* Info rows */
  .infoGrid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px;}
  @media(max-width:650px){.infoGrid{grid-template-columns:1fr;}}
  .infoBox{
    border:1px solid var(--line);
    border-radius:16px;
    padding:14px;
    background:#ffffff;
  }
  .infoLabel{color:var(--muted);font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.6px}
  .infoValue{margin-top:8px;font-size:14px;font-weight:900;color:var(--text);display:flex;gap:10px;align-items:center}
  .iconBubble{
    width:34px;height:34px;border-radius:12px;
    display:flex;align-items:center;justify-content:center;
    background:#eef2ff;color:#3730a3;
  }
  .iconBubble.orange{background:#fff7ed;color:#9a3412;}
  .iconBubble.blue{background:#eff6ff;color:#1d4ed8;}
  .iconBubble.green{background:#ecfdf5;color:#065f46;}

  /* Buttons */
  .btnRow{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;}
  .btn{
    display:inline-flex;align-items:center;justify-content:center;gap:8px;
    padding:11px 14px;border-radius:14px;
    border:1px solid var(--line);
    font-weight:900;font-size:14px;text-decoration:none;
    transition:.2s;cursor:pointer;
  }
  .btnPrimary{
    background: linear-gradient(135deg, var(--brand1), var(--brand2));
    color:#fff;border:none;
    box-shadow:0 14px 30px rgba(37,99,235,.25);
  }
  .btnPrimary:hover{transform:translateY(-2px);opacity:.96}
  .btnSoft{
    background:#ffffff;color:var(--text);
  }
  .btnSoft:hover{background:#0f172a;color:#fff;border-color:#0f172a}
  .btnDanger{
    background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;
  }
  .btnDanger:hover{background:#ef4444;color:#fff;border-color:#ef4444}

  /* Right side quick links */
  .sideTitle{margin:0 0 10px;font-size:15px;font-weight:900;color:var(--text)}
  .quick{
    display:flex;flex-direction:column;gap:10px;margin-top:10px;
  }
  .qItem{
    display:flex;align-items:center;justify-content:space-between;gap:10px;
    border:1px solid var(--line);
    border-radius:16px;
    padding:12px 14px;
    background:#fff;
    text-decoration:none;
    transition:.2s;
  }
  .qItem:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(2,6,23,.06)}
  .qLeft{display:flex;align-items:center;gap:10px;color:var(--text);font-weight:900}
  .qRight{color:var(--muted);font-size:13px}
  .qIcon{
    width:38px;height:38px;border-radius:14px;
    display:flex;align-items:center;justify-content:center;
    background:#f1f5f9;color:#0f172a;
  }

  .note{
    margin-top:12px;
    padding:12px 14px;
    border-radius:16px;
    background:#f8fafc;
    border:1px solid var(--line);
    color:var(--muted);
    font-size:13px;
    line-height:1.6;
  }
</style>

<div class="wrap">

  <div class="cover">
    <div class="coverTop">
      <div>
        <h2 class="coverTitle">My Profile</h2>
        <p class="coverSub">Manage your info for faster checkout and delivery.</p>
      </div>
      <div class="pill"><i class="fa-solid fa-shield-halved"></i> Account: <?= htmlspecialchars($role) ?></div>
    </div>
  </div>

  <div class="grid">
    <!-- Left: profile -->
    <div class="card">
      <div class="profileTop">
        <div class="who">
          <div class="avatar"><?= htmlspecialchars($ini) ?></div>
          <div>
            <p class="name"><?= htmlspecialchars($name) ?></p>
            <p class="email"><?= htmlspecialchars($email) ?></p>
            <div class="badge"><i class="fa-solid fa-circle-check"></i> Verified Account</div>
          </div>
        </div>
      </div>

      <div class="infoGrid">
        <div class="infoBox">
          <div class="infoLabel">Phone</div>
          <div class="infoValue">
            <span class="iconBubble green"><i class="fa-solid fa-phone"></i></span>
            <?= htmlspecialchars($phone !== "" ? $phone : "Not added") ?>
          </div>
        </div>

        <div class="infoBox">
          <div class="infoLabel">Address</div>
          <div class="infoValue">
            <span class="iconBubble orange"><i class="fa-solid fa-location-dot"></i></span>
            <?= htmlspecialchars($address !== "" ? $address : "Not added") ?>
          </div>
        </div>

        <div class="infoBox">
          <div class="infoLabel">Role</div>
          <div class="infoValue">
            <span class="iconBubble blue"><i class="fa-solid fa-user"></i></span>
            <?= htmlspecialchars($role) ?>
          </div>
        </div>

        <div class="infoBox">
          <div class="infoLabel">Status</div>
          <div class="infoValue">
            <span class="iconBubble green"><i class="fa-solid fa-bolt"></i></span>
            Active
          </div>
        </div>
      </div>

      <div class="btnRow">
        <a class="btn btnPrimary" href="edit_profile.php"><i class="fa-solid fa-pen-to-square"></i> Edit Profile</a>
        <a class="btn btnSoft" href="orders.php"><i class="fa-solid fa-receipt"></i> My Orders</a>
        <a class="btn btnSoft" href="cart.php"><i class="fa-solid fa-cart-shopping"></i> My Cart</a>
        <a class="btn btnDanger" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>

      <div class="note">
        <b>Tip:</b> Add your phone and address so checkout becomes faster and delivery is smooth.
      </div>
    </div>

    <!-- Right: quick actions -->
    <div class="card">
      <h3 class="sideTitle">Quick Actions</h3>

      <div class="quick">
        <a class="qItem" href="products.php">
          <div class="qLeft">
            <div class="qIcon"><i class="fa-solid fa-store"></i></div>
            Continue Shopping
          </div>
          <div class="qRight">Browse</div>
        </a>

        <a class="qItem" href="wishlist.php">
          <div class="qLeft">
            <div class="qIcon"><i class="fa-solid fa-heart"></i></div>
            Wishlist
          </div>
          <div class="qRight">Saved</div>
        </a>

        <a class="qItem" href="orders.php">
          <div class="qLeft">
            <div class="qIcon"><i class="fa-solid fa-truck-fast"></i></div>
            Track Orders
          </div>
          <div class="qRight">Status</div>
        </a>

        <a class="qItem" href="checkout.php">
          <div class="qLeft">
            <div class="qIcon"><i class="fa-solid fa-credit-card"></i></div>
            Checkout
          </div>
          <div class="qRight">COD</div>
        </a>
      </div>

      <div class="note" style="margin-top:14px;">
        Need help? If something looks wrong in your profile, update it from <b>Edit Profile</b>.
      </div>
    </div>
  </div>

</div>

<?php include "includes/footer.php"; ?>