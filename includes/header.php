<?php require_once __DIR__ . "/../config/db.php"; ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Fustal Bajjar</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root{
      --bg:#ffffff;
      --text:#0f172a;
      --muted:#64748b;
      --line:#e5e7eb;

      --brand:#2563eb;
      --brand2:#6d28d9;

      --shadow: 0 18px 45px rgba(2,6,23,.08);
      --radius: 14px;
    }

    *{ margin:0; padding:0; box-sizing:border-box; }
    body{
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background:#fafafa;
      color:var(--text);
    }

    /* HEADER */
    header{
      position: sticky;
      top:0;
      z-index: 1000;
      background: rgba(255,255,255,.86);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--line);
      box-shadow: 0 10px 24px rgba(2,6,23,.04);
    }

    .nav-wrap{
      max-width: 1200px;
      margin:auto;
      padding: 12px 16px;
      display:flex;
      align-items:center;
      justify-content: space-between;
      gap: 14px;
    }

    /* LOGO */
    .logo{
      display:flex;
      align-items:center;
      gap: 10px;
      text-decoration:none;
      color: var(--text);
      min-width: 210px;
    }

    .logo-badge{
      width: 44px;
      height: 44px;
      border-radius: 14px;
      overflow:hidden;               /* ✅ image stays inside */
      display:flex;
      align-items:center;
      justify-content:center;
      background: linear-gradient(135deg,var(--brand),var(--brand2));
      box-shadow: 0 16px 35px rgba(37,99,235,.18);
      border: 1px solid rgba(99,102,241,.20);
      flex: 0 0 44px;
    }

    .logo-badge img{
      width:100%;
      height:100%;
      object-fit: cover;             /* ✅ nice crop */
      display:block;
    }

    .logo-text b{
      display:block;
      font-size: 16px;
      letter-spacing: -.2px;
    }
    .logo-text small{
      display:block;
      font-size: 12px;
      color: var(--muted);
      margin-top: 1px;
      font-weight: 700;
    }

    /* NAV LINKS */
    nav{
      display:flex;
      align-items:center;
      gap: 8px;
      flex-wrap: wrap;
      justify-content: flex-end;
    }

    .navlink{
      display:inline-flex;
      align-items:center;
      gap:10px;
      padding: 9px 12px;
      border-radius: 12px;
      text-decoration:none;
      font-size: 13.5px;
      font-weight: 900;
      color: #334155;
      border: 1px solid transparent;
      transition: .18s ease;
      background: transparent;
    }

    .navlink i{
      width: 18px;
      text-align:center;
      color: #64748b;
    }

    .navlink:hover{
      background: #f8fafc;
      border-color: #e2e8f0;
      transform: translateY(-1px);
    }

    .navlink.primary{
      background: linear-gradient(135deg,var(--brand),var(--brand2));
      color:#fff;
      border-color: transparent;
      box-shadow: 0 14px 30px rgba(37,99,235,.18);
    }
    .navlink.primary i{ color:#fff; }
    .navlink.primary:hover{
      filter: brightness(1.04);
      transform: translateY(-1px);
    }

    /* AUTH BUTTONS */
    .auth-buttons{
      display:flex;
      gap: 8px;
      align-items:center;
      margin-left: 4px;
    }

    .pill{
      display:inline-flex;
      align-items:center;
      gap: 10px;
      padding: 9px 14px;
      border-radius: 999px;
      text-decoration:none;
      font-size: 13px;
      font-weight: 1000;
      border: 1px solid #0f172a;
      transition: .18s ease;
      white-space: nowrap;
    }

    .pill.ghost{
      background: transparent;
      color:#0f172a;
    }
    .pill.ghost:hover{
      background:#0f172a;
      color:#fff;
      transform: translateY(-1px);
    }

    .pill.fill{
      background:#0f172a;
      color:#fff;
    }
    .pill.fill:hover{
      background:#1f2937;
      transform: translateY(-1px);
    }

    /* USER DROPDOWN */
    .user-dropdown{ position:relative; }
    .user-trigger{
      display:inline-flex;
      align-items:center;
      gap:10px;
      padding: 9px 14px;
      border-radius: 999px;
      background: #0f172a;
      color:#fff;
      text-decoration:none;
      font-size: 13px;
      font-weight: 1000;
      border: 1px solid #0f172a;
      cursor:pointer;
      transition: .18s ease;
      white-space: nowrap;
    }
    .user-trigger:hover{ background:#1f2937; }

    .user-trigger .chev{ font-size: 12px; opacity:.9; }

    .dropdown-menu{
      position:absolute;
      top: calc(100% + 10px);
      right: 0;
      width: 240px;
      background:#fff;
      border: 1px solid var(--line);
      border-radius: 16px;
      box-shadow: var(--shadow);
      padding: 10px;
      opacity: 0;
      visibility: hidden;
      transform: translateY(-6px);
      transition: .18s ease;
      z-index: 9999;
    }

    .user-dropdown:hover .dropdown-menu{
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }

    .dd-head{
      padding: 10px 10px 12px;
      border-bottom: 1px solid var(--line);
      margin-bottom: 8px;
    }
    .dd-head b{ display:block; font-size: 13px; }
    .dd-head small{ display:block; color: var(--muted); font-size: 12px; margin-top: 3px; }

    .dd-item{
      display:flex;
      align-items:center;
      gap: 10px;
      padding: 10px 10px;
      border-radius: 12px;
      text-decoration:none;
      color:#334155;
      font-size: 13px;
      font-weight: 900;
      transition: .15s ease;
    }
    .dd-item i{ width: 18px; text-align:center; color:#64748b; }
    .dd-item:hover{ background:#f8fafc; }
    .dd-item:hover i{ color:#0f172a; }

    .dd-divider{
      height:1px;
      background: var(--line);
      margin: 8px 0;
    }

    /* MOBILE */
    @media (max-width: 820px){
      .logo{ min-width: auto; }
      .logo-text small{ display:none; }
    }
    @media (max-width: 600px){
      .nav-wrap{ gap:10px; }
      .navlink span{ display:none; }        /* icons only */
      .navlink{ padding: 10px 12px; }
      .user-trigger span{ display:none; }   /* name hidden */
    }
  </style>
</head>

<body>
<header>
  <div class="nav-wrap">

    <!-- ✅ Logo with image (path exactly: assets/images/logo.png) -->
    <a class="logo" href="index.php">
      <div class="logo-badge">
        <img src="assets/images/logo.png" alt="Fustal Bajjar Logo">
      </div>
      <div class="logo-text">
        <b>Fustal Bajjar</b>
        <small>Official Futsal Store</small>
      </div>
    </a>

    <nav>
      <a class="navlink" href="index.php"><i class="fa-solid fa-house"></i> <span>Home</span></a>
      <a class="navlink" href="products.php"><i class="fa-solid fa-store"></i> <span>Products</span></a>
      <a class="navlink" href="cart.php"><i class="fa-solid fa-cart-shopping"></i> <span>Cart</span></a>

      <!-- ✅ FIXED: Missing IF was the reason of your parse error -->
      <?php if (!empty($_SESSION["user_id"])): ?>

        <div class="user-dropdown">
          <a class="user-trigger" href="javascript:void(0)">
            <i class="fa-solid fa-user"></i>
            <span><?= htmlspecialchars($_SESSION["name"] ?? "Account") ?></span>
            <i class="fa-solid fa-chevron-down chev"></i>
          </a>

          <div class="dropdown-menu">
            <div class="dd-head">
              <b><?= htmlspecialchars($_SESSION["name"] ?? "User") ?></b>
              <small>Logged in</small>
            </div>

            <a class="dd-item" href="orders.php"><i class="fa-solid fa-box"></i> My Orders</a>
            <a class="dd-item" href="profile.php"><i class="fa-solid fa-id-card"></i> Profile</a>

            <div class="dd-divider"></div>

            <a class="dd-item" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
          </div>
        </div>

      <?php else: ?>
        <div class="auth-buttons">
          <a class="pill ghost" href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
          <a class="pill fill" href="register.php"><i class="fa-solid fa-user-plus"></i> Register</a>
        </div>
      <?php endif; ?>

    </nav>
  </div>
</header>